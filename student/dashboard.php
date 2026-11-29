<?php
declare(strict_types=1);
session_start();

/* ============================================================
   DB CONNECTION
   ============================================================ */
$DB_HOST='127.0.0.1'; $DB_NAME='monitor'; $DB_USER='root'; $DB_PASS='';
try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS,
                   [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES=>false]);
} catch (PDOException $e) { die('DB connection failed: '.$e->getMessage()); }

/* ============================================================
   AUTH GUARD
   ============================================================ */
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Student') {
    header('Location: login.php'); exit;
}
$studentId = (int)$_SESSION['user_id'];
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

/* ============================================================
   TIME-GATE HELPER
   ============================================================ */
function isClassInSession(array $class): bool {
    $now = new DateTime();
    $weekday = $now->format('l'); // "Monday", "Tuesday", etc.

    // 1. Day must match
    if (stripos($class['ScheduleDay'] ?? '', $weekday) === false) {
        return false;
    }

    // 2. Valid time window
    if (empty($class['StartTime']) || empty($class['EndTime'])) {
        return false;
    }

    $start      = new DateTime($now->format('Y-m-d') . ' ' . $class['StartTime']);
    $end        = new DateTime($now->format('Y-m-d') . ' ' . $class['EndTime']);
    $graceStart = (clone $start)->modify('-15 minutes');

    return ($now >= $graceStart && $now <= $end);
}

function sessionBlockReason(array $class): string {
    $now = new DateTime();
    $weekday = $now->format('l');

    if (stripos($class['ScheduleDay'] ?? '', $weekday) === false) {
        return "Class is not scheduled for today ({$weekday}).";
    }
    if (empty($class['StartTime']) || empty($class['EndTime'])) {
        return 'Class times are not configured.';
    }

    $start      = new DateTime($now->format('Y-m-d') . ' ' . $class['StartTime']);
    $end        = new DateTime($now->format('Y-m-d') . ' ' . $class['EndTime']);
    $graceStart = (clone $start)->modify('-15 minutes');

    if ($now < $graceStart) {
        return 'Class has not started yet. Attendance opens at ' . $graceStart->format('H:i') . '.';
    }
    if ($now > $end) {
        return 'Class ended at ' . $end->format('H:i') . '.';
    }
    return 'Class is not in session.';
}

/* ============================================================
   HANDLE: Mark attendance via session code
   ============================================================ */
$flash_success = '';
$flash_error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_code') {
    $code = strtoupper(trim($_POST['code'] ?? ''));

    if ($code === '') {
        $flash_error = 'Please enter a session code.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT sc.SessionCodeID, sc.ClassID, sc.ExpiresAt, sc.MaxUses, sc.IsActive,
                    c.ClassName, c.ScheduleDay, c.StartTime, c.EndTime,
                    (SELECT COUNT(*) FROM session_code_usage u WHERE u.SessionCodeID = sc.SessionCodeID) AS uses
                 FROM session_codes sc
                 JOIN classes c ON c.ClassID = sc.ClassID
                 WHERE sc.Code = ? LIMIT 1');
            $stmt->execute([$code]);
            $sc = $stmt->fetch();

            if (!$sc) {
                $flash_error = 'Invalid session code.';
            } elseif (!$sc['IsActive']) {
                $flash_error = 'Code is no longer active.';
            } elseif (strtotime($sc['ExpiresAt']) < time()) {
                $flash_error = 'Code has expired.';
            } elseif ((int)$sc['uses'] >= (int)$sc['MaxUses']) {
                $flash_error = 'Code has reached max uses.';
            } elseif (!isClassInSession($sc)) {
                /* ✅ TIME GATE ENFORCEMENT */
                $flash_error = sessionBlockReason($sc);
            } else {
                // Check enrollment
                $stmt = $pdo->prepare('SELECT 1 FROM class_enrollment WHERE StudentID = ? AND ClassID = ?');
                $stmt->execute([$studentId, $sc['ClassID']]);
                if (!$stmt->fetch()) {
                    $flash_error = 'You are not enrolled in ' . $sc['ClassName'] . '.';
                } else {
                    // Check duplicate use
                    $stmt = $pdo->prepare('SELECT 1 FROM session_code_usage WHERE SessionCodeID = ? AND StudentID = ?');
                    $stmt->execute([$sc['SessionCodeID'], $studentId]);
                    if ($stmt->fetch()) {
                        $flash_error = 'You already used this code.';
                    } else {
                        $today = date('Y-m-d');
                        $now   = date('H:i:s');

                        // Status: Present if within first 15min, else Late
                        $status = 'Present';
                        if ($sc['StartTime'] && strtotime($now) > strtotime($sc['StartTime']) + 900) {
                            $status = 'Late';
                        }

                        $pdo->beginTransaction();
                        $pdo->prepare('INSERT INTO session_code_usage
                            (SessionCodeID, StudentID, IPAddress, DeviceInfo)
                            VALUES (?, ?, ?, ?)')
                            ->execute([$sc['SessionCodeID'], $studentId,
                                       $_SERVER['REMOTE_ADDR'] ?? null,
                                       substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
                        $pdo->prepare('INSERT INTO attendance_records
                            (StudentID, ClassID, Date, CheckInTime, Status, Method, SessionCodeID)
                            VALUES (?, ?, ?, ?, ?, "SessionCode", ?)
                            ON DUPLICATE KEY UPDATE
                                CheckInTime=VALUES(CheckInTime),
                                Status=VALUES(Status),
                                Method="SessionCode",
                                SessionCodeID=VALUES(SessionCodeID)')
                            ->execute([$studentId, $sc['ClassID'], $today, $now, $status, $sc['SessionCodeID']]);
                        $pdo->commit();

                        $flash_success = "Marked $status for {$sc['ClassName']} at $now.";
                    }
                }
            }
        } catch (Throwable $t) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $flash_error = 'Error: ' . $t->getMessage();
        }
    }
}

/* ============================================================
   FETCH DASHBOARD DATA
   ============================================================ */
$stmt = $pdo->prepare('SELECT * FROM students WHERE StudentID = ?');
$stmt->execute([$studentId]);
$student = $stmt->fetch() ?: [];

$stmt = $pdo->prepare('SELECT c.ClassID, c.ClassName, c.CourseName, c.ScheduleDay,
        c.StartTime, c.EndTime, c.RoomNumber, ce.Status,
        CONCAT(i.FirstName," ",i.LastName) AS InstructorName
     FROM class_enrollment ce
     JOIN classes c ON c.ClassID = ce.ClassID
     LEFT JOIN instructors i ON i.InstructorID = c.InstructorID
     WHERE ce.StudentID = ?
     ORDER BY c.ClassName');
$stmt->execute([$studentId]);
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) total,
        COALESCE(SUM(Status='Present'),0) present,
        COALESCE(SUM(Status='Absent'),0) absent,
        COALESCE(SUM(Status='Late'),0) late
     FROM attendance_records WHERE StudentID = ?");
$stmt->execute([$studentId]);
$stats = $stmt->fetch();
$pct = $stats['total'] > 0 ? round(100 * $stats['present'] / $stats['total'], 1) : 0;

$stmt = $pdo->prepare('SELECT ar.Date, ar.CheckInTime, ar.Status, ar.Method, c.ClassName
     FROM attendance_records ar
     JOIN classes c ON c.ClassID = ar.ClassID
     WHERE ar.StudentID = ?
     ORDER BY ar.Date DESC, ar.CheckInTime DESC LIMIT 8');
$stmt->execute([$studentId]);
$attendance = $stmt->fetchAll();

/* Active classes right now */
$activeNow = [];
$upcoming  = [];
$now = new DateTime();
$weekday = $now->format('l');

foreach ($classes as $c) {
    if (isClassInSession($c)) {
        $activeNow[] = $c;
    } elseif (stripos($c['ScheduleDay'] ?? '', $weekday) !== false && !empty($c['StartTime'])) {
        $start = new DateTime($now->format('Y-m-d') . ' ' . $c['StartTime']);
        if ($start > $now) $upcoming[] = $c;
    }
}

/* Badge helper */
function badge(string $s): string {
    $m = ['Present'=>'badge-present','Absent'=>'badge-absent','Late'=>'badge-late','Excused'=>'badge-excused'];
    return '<span class="badge '.($m[$s] ?? 'badge-neutral').'">'.htmlspecialchars($s,ENT_QUOTES).'</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Student Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#0f766e;--accent:#14b8a6;--light:#e6fffa;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;background:#f4f6fa;color:#222;min-height:100vh;}

    /* Navbar */
    .navbar{display:flex;justify-content:space-between;align-items:center;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;
        padding:16px 30px;box-shadow:0 4px 14px rgba(15,118,110,.25);
        flex-wrap:wrap;gap:10px;}
    .brand{font-weight:800;font-size:1.15rem;letter-spacing:-.3px;}
    .nav-right{display:flex;gap:8px;align-items:center;flex-wrap:wrap;}
    .user-tag{font-size:.88rem;opacity:.95;padding-right:10px;
        border-right:1px solid rgba(255,255,255,.3);}
    .nav-right a{color:#fff;text-decoration:none;padding:8px 14px;
        border:1px solid rgba(255,255,255,.35);border-radius:8px;
        font-size:.82rem;font-weight:600;transition:all .2s;
        background:rgba(255,255,255,.08);}
    .nav-right a:hover{background:rgba(255,255,255,.22);transform:translateY(-1px);}
    .nav-right a.logout{border-color:#fca5a5;background:rgba(248,113,113,.25);}
    .nav-right a.logout:hover{background:#ef4444;border-color:#ef4444;}

    /* Layout */
    .container{max-width:1200px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;
        box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;
        animation:fadeIn .5s ease;}
    @keyframes fadeIn{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);}}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:6px;font-weight:800;}
    h2{font-size:1.15rem;color:var(--primary);margin-bottom:16px;
        padding-bottom:10px;border-bottom:2px solid var(--light);font-weight:700;}

    /* Alerts */
    .alert{padding:14px 18px;border-radius:12px;margin-bottom:18px;
        font-size:.92rem;border-left:4px solid transparent;font-weight:500;
        animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}
    .alert-success{background:#f0fdf4;color:#166534;border-color:#16a34a;}
    .alert-error{background:#fef2f2;color:#991b1b;border-color:#dc2626;}

    /* Stats */
    .stats{display:grid;grid-template-columns:repeat(5,1fr);gap:16px;}
    .stat{background:linear-gradient(135deg,#f0fdfa,var(--light));
        border-radius:12px;padding:20px;text-align:center;
        border-left:4px solid var(--accent);transition:transform .2s,box-shadow .2s;}
    .stat:hover{transform:translateY(-3px);box-shadow:0 8px 20px rgba(20,184,166,.15);}
    .stat .num{font-size:1.85rem;font-weight:800;color:var(--primary);}
    .stat .lbl{font-size:.78rem;color:#6b7a90;text-transform:uppercase;
        letter-spacing:.6px;margin-top:4px;font-weight:600;}

    /* Live clock */
    .clock-box{background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;padding:18px;border-radius:12px;text-align:center;margin-bottom:16px;}
    .clock-box .time{font-size:2rem;font-weight:800;letter-spacing:3px;
        font-family:'Courier New',monospace;line-height:1;}
    .clock-box .day{font-size:.8rem;opacity:.9;margin-top:6px;
        letter-spacing:1px;text-transform:uppercase;font-weight:600;}

    /* Status banners */
    .status-banner{padding:14px 18px;border-radius:12px;margin-bottom:16px;
        font-size:.92rem;display:flex;align-items:center;gap:10px;font-weight:600;}
    .status-active{background:#dcfce7;color:#166534;border-left:4px solid #16a34a;}
    .status-none{background:#fef3c7;color:#92400e;border-left:4px solid #f59e0b;}
    .status-item{padding:12px 16px;background:#f0fdfa;
        border-left:4px solid var(--accent);border-radius:8px;
        margin-bottom:8px;font-size:.88rem;line-height:1.5;}
    .status-item strong{color:var(--primary);}

    /* Tables */
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:13px 12px;text-align:left;
        border-bottom:1px solid #f0f4f8;font-size:.9rem;}
    th{background:#f8fafc;color:var(--primary);font-weight:700;
        font-size:.78rem;text-transform:uppercase;letter-spacing:.5px;}
    tr:hover td{background:#f9fdfd;}

    /* Badges */
    .badge{display:inline-block;padding:4px 12px;border-radius:14px;
        font-size:.74rem;font-weight:700;}
    .badge-present{background:#dcfce7;color:#166534;}
    .badge-absent{background:#fee2e2;color:#991b1b;}
    .badge-late{background:#fef3c7;color:#92400e;}
    .badge-excused{background:#dbeafe;color:#1e40af;}
    .badge-neutral{background:#e5e7eb;color:#374151;}

    /* Buttons */
    .btn{display:inline-block;padding:11px 22px;
        background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;border-radius:10px;text-decoration:none;
        font-size:.9rem;font-weight:700;border:none;cursor:pointer;
        transition:all .2s;box-shadow:0 3px 10px rgba(20,184,166,.3);}
    .btn:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(20,184,166,.4);}
    .btn-secondary{background:#64748b;box-shadow:none;}
    .btn-secondary:hover{background:#475569;}

    /* Code form */
    .code-form{display:flex;gap:14px;flex-wrap:wrap;align-items:flex-end;}
    .code-form .field{flex:1 1 260px;}
    .code-form label{display:block;font-weight:700;font-size:.86rem;
        color:var(--primary);margin-bottom:8px;}
    .code-form input{width:100%;padding:16px 18px;border:3px solid #cbd5e1;
        border-radius:12px;font-size:1.5rem;letter-spacing:8px;
        text-transform:uppercase;font-weight:800;
        font-family:'Courier New',monospace;text-align:center;transition:all .2s;
        background:#f8fafc;}
    .code-form input:focus{outline:none;border-color:var(--accent);background:#fff;
        box-shadow:0 0 0 5px rgba(20,184,166,.15);transform:scale(1.01);}
    .code-form input:disabled{background:#f1f5f9;color:#94a3b8;
        cursor:not-allowed;opacity:.7;transform:none;}
    .code-form button{padding:16px 36px;
        background:linear-gradient(135deg,var(--accent),#0d9488);
        color:#fff;border:none;border-radius:12px;cursor:pointer;
        font-size:1rem;font-weight:800;
        box-shadow:0 4px 14px rgba(20,184,166,.4);transition:all .2s;}
    .code-form button:hover:not(:disabled){transform:translateY(-2px);}
    .code-form button:disabled{background:#cbd5e1;box-shadow:none;
        cursor:not-allowed;transform:none;}

    .muted{color:#94a3b8;font-size:.9rem;}

    @media(max-width:800px){
        .stats{grid-template-columns:repeat(2,1fr);}
    }
    @media(max-width:520px){
        .code-form{flex-direction:column;}
        .code-form button{width:100%;}
    }
</style>
</head>
<body>

<nav class="navbar">
    <div class="brand">🎓 Attendance System — Student</div>
    <div class="nav-right">
        <span class="user-tag">👤 <?= $e($_SESSION['full_name'] ?? $_SESSION['username']) ?></span>
        <a href="enroll.php">Enroll</a>
        <a href="classes.php">Classes</a>
        <a href="timetable.php">Timetable</a>
        <a href="history.php">History</a>
        <a href="notifications.php">Alerts</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <?php if ($flash_success): ?>
        <div class="alert alert-success">✅ <?= $e($flash_success) ?></div>
    <?php endif; ?>
    <?php if ($flash_error): ?>
        <div class="alert alert-error">⚠️ <?= $e($flash_error) ?></div>
    <?php endif; ?>

    <!-- WELCOME -->
    <div class="card">
        <h1>Welcome back, <?= $e($student['FirstName'] ?? $_SESSION['username']) ?> 👋</h1>
        <p class="muted">
            Student ID: <strong>#<?= (int)$studentId ?></strong> ·
            Grade: <strong><?= $e($student['GradeLevel'] ?? '—') ?></strong> ·
            Email: <strong><?= $e($student['Email'] ?? '—') ?></strong>
        </p>
    </div>

    <!-- LIVE CLOCK + STATUS -->
    <div class="clock-box">
        <div class="time" id="clock">--:--:--</div>
        <div class="day" id="day">—</div>
    </div>

    <?php if (!empty($activeNow)): ?>
        <div class="status-banner status-active">
            🟢 <strong>Class in session now — you can mark attendance!</strong>
        </div>
        <?php foreach ($activeNow as $a): ?>
            <div class="status-item">
                <strong><?= $e($a['ClassName']) ?></strong> — <?= $e($a['CourseName']) ?><br>
                <small style="color:#6b7a90;">
                    ⏰ <?= $e(substr((string)$a['StartTime'],0,5)) ?>–<?= $e(substr((string)$a['EndTime'],0,5)) ?>
                    · 📍 <?= $e($a['RoomNumber'] ?? '—') ?>
                </small>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="status-banner status-none">
            ⏳ <strong>No class in session right now.</strong>
            Attendance can only be marked during scheduled class hours.
        </div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="card">
        <h2>📊 Attendance Overview</h2>
        <div class="stats">
            <div class="stat"><div class="num counter" data-target="<?= (int)$stats['total'] ?>">0</div><div class="lbl">Total</div></div>
            <div class="stat"><div class="num counter" data-target="<?= (int)$stats['present'] ?>">0</div><div class="lbl">Present</div></div>
            <div class="stat"><div class="num counter" data-target="<?= (int)$stats['absent'] ?>">0</div><div class="lbl">Absent</div></div>
            <div class="stat"><div class="num counter" data-target="<?= (int)$stats['late'] ?>">0</div><div class="lbl">Late</div></div>
            <div class="stat"><div class="num"><?= $pct ?>%</div><div class="lbl">Rate</div></div>
        </div>
    </div>

    <!-- MARK ATTENDANCE (TIME-GATED) -->
    <div class="card">
        <h2>✅ Mark Attendance</h2>
        <?php if (!empty($activeNow)): ?>
            <p class="muted" style="margin-bottom:14px;">
                Enter the session code from your instructor.
            </p>
            <form method="post" class="code-form" autocomplete="off"
                  onsubmit="return markCode(this)">
                <input type="hidden" name="action" value="mark_code">
                <div class="field">
                    <label>Session Code</label>
                    <input type="text" name="code" maxlength="10" required
                           placeholder="A1B2C3" autofocus
                           oninput="this.value=this.value.toUpperCase()">
                </div>
                <button type="submit">Mark Present</button>
            </form>
        <?php else: ?>
            <p class="muted" style="margin-bottom:14px;">
                The session code entry is <strong>disabled</strong> because no class is currently in session.
                Check your timetable or wait for your class to begin.
            </p>
            <a href="timetable.php" class="btn btn-secondary">📅 View My Timetable</a>
        <?php endif; ?>
    </div>

    <!-- UPCOMING TODAY -->
    <?php if (!empty($upcoming)): ?>
    <div class="card">
        <h2>🕐 Upcoming Today</h2>
        <?php foreach ($upcoming as $u): ?>
            <div class="status-item" style="background:#fff7ed;border-left-color:#ea580c;">
                <strong><?= $e($u['ClassName']) ?></strong> — <?= $e($u['CourseName']) ?><br>
                <small style="color:#6b7a90;">
                    ⏰ Starts at <?= $e(substr((string)$u['StartTime'],0,5)) ?>
                    · 📍 <?= $e($u['RoomNumber'] ?? '—') ?>
                </small>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- MY CLASSES -->
    <div class="card">
        <h2>📚 My Classes</h2>
        <?php if (!$classes): ?>
            <p class="muted">Not enrolled yet.
                <a href="enroll.php" style="color:var(--primary);font-weight:600;">Enroll now →</a>
            </p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Class</th><th>Course</th><th>Instructor</th>
                    <th>Schedule</th><th>Status</th>
                </tr>
                <?php foreach ($classes as $c): ?>
                    <tr>
                        <td><strong><?= $e($c['ClassName']) ?></strong></td>
                        <td><?= $e($c['CourseName']) ?></td>
                        <td><?= $e($c['InstructorName'] ?? '—') ?></td>
                        <td>
                            <?= $e($c['ScheduleDay']) ?><br>
                            <small style="color:#94a3b8;">
                                <?= $e(substr((string)$c['StartTime'],0,5)) ?>–<?= $e(substr((string)$c['EndTime'],0,5)) ?>
                            </small>
                        </td>
                        <td><?= badge($c['Status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
        <a href="enroll.php" class="btn" style="margin-top:16px;">➕ Enroll in a Class</a>
        <a href="timetable.php" class="btn btn-secondary" style="margin-top:16px;margin-left:8px;">📅 View Timetable</a>
    </div>

    <!-- RECENT ATTENDANCE -->
    <div class="card">
        <h2>🕒 Recent Attendance</h2>
        <?php if (!$attendance): ?>
            <p class="muted">No attendance records yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Date</th><th>Class</th><th>Check-In</th><th>Method</th><th>Status</th></tr>
                <?php foreach ($attendance as $a): ?>
                    <tr>
                        <td><?= $e($a['Date']) ?></td>
                        <td><?= $e($a['ClassName']) ?></td>
                        <td><?= $e($a['CheckInTime'] ?? '—') ?></td>
                        <td><?= $e($a['Method']) ?></td>
                        <td><?= badge($a['Status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <a href="history.php" class="btn btn-secondary" style="margin-top:16px;">View Full History</a>
        <?php endif; ?>
    </div>
</div>

<script>
/* ============================================================
   LIVE CLOCK
   ============================================================ */
function updateClock() {
    const now = new Date();
    const hh = String(now.getHours()).padStart(2,'0');
    const mm = String(now.getMinutes()).padStart(2,'0');
    const ss = String(now.getSeconds()).padStart(2,'0');
    document.getElementById('clock').textContent = `${hh}:${mm}:${ss}`;
    document.getElementById('day').textContent = now.toLocaleDateString('en-US', {
        weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
    });
}
updateClock();
setInterval(updateClock, 1000);

/* ============================================================
   ANIMATE STAT COUNTERS
   ============================================================ */
document.querySelectorAll('.counter').forEach(el => {
    const target = parseInt(el.dataset.target);
    let current = 0;
    const step = Math.max(1, Math.ceil(target / 30));
    const timer = setInterval(() => {
        current += step;
        if (current >= target) { el.textContent = target; clearInterval(timer); }
        else { el.textContent = current; }
    }, 30);
});

/* ============================================================
   CODE SUBMISSION GUARD
   ============================================================ */
function markCode(form) {
    const code = form.code.value.trim().toUpperCase();
    if (code.length < 4) {
        alert('Please enter a valid code (at least 4 characters).');
        return false;
    }
    const btn = form.querySelector('button');
    btn.textContent = 'Submitting...';
    btn.disabled = true;
    return true;
}
</script>
</body>
</html>
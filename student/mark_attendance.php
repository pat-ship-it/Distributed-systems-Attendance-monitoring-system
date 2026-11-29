<?php
declare(strict_types=1);
session_start();

$DB_HOST='127.0.0.1'; $DB_NAME='monitor'; $DB_USER='root'; $DB_PASS='';
try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS,
                   [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES=>false]);
} catch (PDOException $e) { die('DB connection failed: '.$e->getMessage()); }

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Student') {
    header('Location: login.php'); exit;
}
$studentId = (int)$_SESSION['user_id'];
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$msg=''; $err='';

/* ============================================================
   CORE TIME-CHECK FUNCTION
   Returns true if the class is currently in session:
   - Today's weekday matches ScheduleDay
   - NOW is between (StartTime - 15min grace) and EndTime
   ============================================================ */
function isClassInSession(array $class): bool {
    $now = new DateTime();
    $weekday = $now->format('l'); // "Monday", "Tuesday", etc.

    // 1. Day must match
    $schedule = $class['ScheduleDay'] ?? '';
    if ($schedule === '' || stripos($schedule, $weekday) === false) {
        return false;
    }

    // 2. Time window must be valid
    if (empty($class['StartTime']) || empty($class['EndTime'])) {
        return false;
    }

    $start      = new DateTime($now->format('Y-m-d') . ' ' . $class['StartTime']);
    $end        = new DateTime($now->format('Y-m-d') . ' ' . $class['EndTime']);
    $graceStart = (clone $start)->modify('-15 minutes');

    return ($now >= $graceStart && $now <= $end);
}

/* Returns a human-readable reason if the class is not in session */
function sessionBlockReason(array $class): string {
    $now = new DateTime();
    $weekday = $now->format('l');

    if (stripos($class['ScheduleDay'] ?? '', $weekday) === false) {
        return "This class is not scheduled for today ({$weekday}). Class days: " . ($class['ScheduleDay'] ?? '—');
    }
    if (empty($class['StartTime']) || empty($class['EndTime'])) {
        return 'Class times are not configured.';
    }

    $start      = new DateTime($now->format('Y-m-d') . ' ' . $class['StartTime']);
    $end        = new DateTime($now->format('Y-m-d') . ' ' . $class['EndTime']);
    $graceStart = (clone $start)->modify('-15 minutes');

    if ($now < $graceStart) {
        return 'Class has not started yet. You can mark attendance from ' . $graceStart->format('H:i') . '.';
    }
    if ($now > $end) {
        return 'Class has already ended at ' . $end->format('H:i') . '.';
    }
    return 'Class is not in session.';
}

/* ============================================================
   HANDLE CODE SUBMISSION
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['code'] ?? ''));

    if ($code === '') {
        $err = 'Please enter a session code.';
    } else {
        try {
            // Fetch code + class info in one query
            $stmt = $pdo->prepare('SELECT sc.SessionCodeID, sc.ClassID, sc.ExpiresAt, sc.MaxUses, sc.IsActive,
                    c.ClassName, c.CourseName, c.ScheduleDay, c.StartTime, c.EndTime,
                    (SELECT COUNT(*) FROM session_code_usage u WHERE u.SessionCodeID = sc.SessionCodeID) AS uses
                 FROM session_codes sc
                 JOIN classes c ON c.ClassID = sc.ClassID
                 WHERE sc.Code = ? LIMIT 1');
            $stmt->execute([$code]);
            $sc = $stmt->fetch();

            if (!$sc) {
                $err = 'Invalid session code.';
            } elseif (!$sc['IsActive']) {
                $err = 'Code is no longer active.';
            } elseif (strtotime($sc['ExpiresAt']) < time()) {
                $err = 'Code has expired.';
            } elseif ((int)$sc['uses'] >= (int)$sc['MaxUses']) {
                $err = 'Code has reached max uses.';
            } elseif (!isClassInSession($sc)) {
                /* ✅ TIME GATE ENFORCEMENT */
                $err = sessionBlockReason($sc);
            } else {
                // Verify student is enrolled
                $stmt = $pdo->prepare('SELECT 1 FROM class_enrollment WHERE StudentID = ? AND ClassID = ?');
                $stmt->execute([$studentId, $sc['ClassID']]);
                if (!$stmt->fetch()) {
                    $err = 'You are not enrolled in ' . $sc['ClassName'] . '.';
                } else {
                    // Check if already used
                    $stmt = $pdo->prepare('SELECT 1 FROM session_code_usage WHERE SessionCodeID = ? AND StudentID = ?');
                    $stmt->execute([$sc['SessionCodeID'], $studentId]);
                    if ($stmt->fetch()) {
                        $err = 'You already used this code.';
                    } else {
                        $today = date('Y-m-d');
                        $now   = date('H:i:s');

                        // Present if within first 15 min, else Late
                        $status = 'Present';
                        if ($sc['StartTime'] && strtotime($now) > strtotime($sc['StartTime']) + 900) {
                            $status = 'Late';
                        }

                        $pdo->beginTransaction();
                        $pdo->prepare('INSERT INTO session_code_usage (SessionCodeID, StudentID, IPAddress, DeviceInfo)
                                       VALUES (?, ?, ?, ?)')
                            ->execute([$sc['SessionCodeID'], $studentId,
                                       $_SERVER['REMOTE_ADDR'] ?? null,
                                       substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
                        $pdo->prepare('INSERT INTO attendance_records
                            (StudentID, ClassID, Date, CheckInTime, Status, Method, SessionCodeID)
                            VALUES (?, ?, ?, ?, ?, "SessionCode", ?)
                            ON DUPLICATE KEY UPDATE CheckInTime=VALUES(CheckInTime),
                                Status=VALUES(Status), Method="SessionCode", SessionCodeID=VALUES(SessionCodeID)')
                            ->execute([$studentId, $sc['ClassID'], $today, $now, $status, $sc['SessionCodeID']]);
                        $pdo->commit();

                        $msg = "Marked $status for {$sc['ClassName']} at $now.";
                    }
                }
            }
        } catch (Throwable $t) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = 'Error: ' . $t->getMessage();
        }
    }
}

/* ============================================================
   FETCH CONTEXT FOR DISPLAY
   ============================================================ */
$stmt = $pdo->prepare('SELECT c.ClassID, c.ClassName, c.CourseName, c.ScheduleDay,
        c.StartTime, c.EndTime, c.RoomNumber
     FROM class_enrollment ce
     JOIN classes c ON c.ClassID = ce.ClassID
     WHERE ce.StudentID = ?
     ORDER BY c.StartTime, c.ClassName');
$stmt->execute([$studentId]);
$allClasses = $stmt->fetchAll();

$activeNow = [];
$upcoming  = [];
$now = new DateTime();
$weekday = $now->format('l');

foreach ($allClasses as $c) {
    if (isClassInSession($c)) {
        $activeNow[] = $c;
    } elseif (stripos($c['ScheduleDay'] ?? '', $weekday) !== false && !empty($c['StartTime'])) {
        $start = new DateTime($now->format('Y-m-d') . ' ' . $c['StartTime']);
        if ($start > $now) $upcoming[] = $c;
    }
}

$stmt = $pdo->prepare('SELECT ar.Date, ar.CheckInTime, ar.Status, ar.Method, c.ClassName
     FROM attendance_records ar
     JOIN classes c ON c.ClassID = ar.ClassID
     WHERE ar.StudentID = ? AND ar.Date = CURDATE()
     ORDER BY ar.CheckInTime DESC');
$stmt->execute([$studentId]);
$todayRecords = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Mark Attendance</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#0f766e;--accent:#14b8a6;--light:#e6fffa;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;background:#f4f6fa;color:#222;min-height:100vh;}

    .navbar{display:flex;justify-content:space-between;align-items:center;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;
        padding:16px 30px;box-shadow:0 4px 14px rgba(15,118,110,.25);
        flex-wrap:wrap;gap:10px;}
    .brand{font-weight:800;font-size:1.15rem;}
    .nav-right{display:flex;gap:8px;flex-wrap:wrap;}
    .nav-right a{color:#fff;text-decoration:none;padding:8px 14px;
        border:1px solid rgba(255,255,255,.35);border-radius:8px;
        font-size:.82rem;font-weight:600;background:rgba(255,255,255,.08);
        transition:all .2s;}
    .nav-right a:hover{background:rgba(255,255,255,.22);}
    .nav-right a.logout{border-color:#fca5a5;background:rgba(248,113,113,.25);}

    .container{max-width:850px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:30px;
        box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:8px;font-weight:800;}
    h2{font-size:1.15rem;color:var(--primary);margin-bottom:14px;
        padding-bottom:10px;border-bottom:2px solid var(--light);font-weight:700;}

    .alert{padding:14px 18px;border-radius:12px;margin-bottom:18px;
        font-size:.92rem;border-left:4px solid transparent;font-weight:500;
        animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}
                          to{opacity:1;transform:translateY(0);}}
    .alert-success{background:#f0fdf4;color:#166534;border-color:#16a34a;}
    .alert-error{background:#fef2f2;color:#991b1b;border-color:#dc2626;}

    /* Live clock */
    .clock-box{background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;padding:20px;border-radius:14px;text-align:center;margin-bottom:20px;
        box-shadow:0 4px 14px rgba(15,118,110,.3);}
    .clock-box .time{font-size:2.5rem;font-weight:800;letter-spacing:3px;
        font-family:'Courier New',monospace;line-height:1;}
    .clock-box .day{font-size:.85rem;opacity:.9;margin-top:8px;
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

    /* Code input */
    .code-input{width:100%;padding:24px 18px;border:3px solid #cbd5e1;
        border-radius:14px;font-size:2rem;letter-spacing:10px;
        text-transform:uppercase;font-weight:800;
        font-family:'Courier New',monospace;text-align:center;
        margin-bottom:16px;transition:all .2s;background:#f8fafc;}
    .code-input:focus{outline:none;border-color:var(--accent);background:#fff;
        box-shadow:0 0 0 6px rgba(20,184,166,.15);transform:scale(1.01);}
    .code-input:disabled{background:#f1f5f9;color:#94a3b8;cursor:not-allowed;opacity:.7;}

    button{width:100%;padding:16px;
        background:linear-gradient(135deg,var(--accent),#0d9488);color:#fff;
        border:none;border-radius:12px;cursor:pointer;font-size:1rem;
        font-weight:800;box-shadow:0 4px 14px rgba(20,184,166,.4);
        transition:all .2s;}
    button:hover:not(:disabled){transform:translateY(-2px);
        box-shadow:0 8px 20px rgba(20,184,166,.5);}
    button:disabled{background:#cbd5e1;box-shadow:none;cursor:not-allowed;transform:none;}

    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #f0f4f8;
        font-size:.9rem;}
    th{background:#f8fafc;color:var(--primary);font-weight:700;
        font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#f9fdfd;}

    .badge{display:inline-block;padding:4px 12px;border-radius:14px;
        font-size:.74rem;font-weight:700;}
    .badge-present{background:#dcfce7;color:#166534;}
    .badge-absent{background:#fee2e2;color:#991b1b;}
    .badge-late{background:#fef3c7;color:#92400e;}

    .muted{color:#94a3b8;font-size:.9rem;}
    .btn-sm{display:inline-block;padding:10px 18px;
        background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;border-radius:10px;text-decoration:none;
        font-size:.85rem;font-weight:700;transition:all .2s;border:none;cursor:pointer;}
    .btn-sm:hover{transform:translateY(-2px);}
    .btn-secondary{background:#64748b;}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🎓 Attendance System — Student</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="timetable.php">Timetable</a>
        <a href="history.php">History</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <?php if ($msg): ?>
        <div class="alert alert-success">✅ <?= $e($msg) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="alert alert-error">⚠️ <?= $e($err) ?></div>
    <?php endif; ?>

    <!-- LIVE CLOCK -->
    <div class="clock-box">
        <div class="time" id="clock">--:--:--</div>
        <div class="day" id="day">—</div>
    </div>

    <!-- ACTIVE SESSION BANNER -->
    <?php if (!empty($activeNow)): ?>
        <div class="status-banner status-active">
            🟢 <strong>Class in session now — you can mark attendance!</strong>
        </div>
        <?php foreach ($activeNow as $a): ?>
            <div class="status-item">
                <strong><?= $e($a['ClassName']) ?></strong>
                — <?= $e($a['CourseName']) ?>
                <br>
                <small style="color:#6b7a90;">
                    ⏰ <?= $e(substr($a['StartTime'],0,5)) ?>–<?= $e(substr($a['EndTime'],0,5)) ?>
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

    <!-- MARK ATTENDANCE FORM -->
    <div class="card">
        <h1>✅ Mark Attendance</h1>
        <p class="muted" style="margin-bottom:16px;">
            Enter the session code from your instructor <strong>while your class is in session</strong>.
        </p>
        <form method="post" autocomplete="off" onsubmit="return submitCode(this)">
            <input class="code-input" type="text" name="code" maxlength="10" required
                   placeholder="ABC123" autofocus
                   <?= empty($activeNow) ? 'disabled' : '' ?>
                   oninput="this.value=this.value.toUpperCase()">
            <button type="submit" <?= empty($activeNow) ? 'disabled' : '' ?>>
                <?= empty($activeNow) ? '⏳ Wait for class to start' : 'Submit Code' ?>
            </button>
        </form>
    </div>

    <!-- UPCOMING TODAY -->
    <?php if (!empty($upcoming)): ?>
    <div class="card">
        <h2>🕐 Upcoming Today</h2>
        <?php foreach ($upcoming as $u): ?>
            <div class="status-item" style="background:#fff7ed;border-left-color:#ea580c;">
                <strong><?= $e($u['ClassName']) ?></strong>
                — <?= $e($u['CourseName']) ?>
                <br>
                <small style="color:#6b7a90;">
                    ⏰ Starts at <?= $e(substr($u['StartTime'],0,5)) ?>
                    · 📍 <?= $e($u['RoomNumber'] ?? '—') ?>
                </small>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- TODAY'S RECORDS -->
    <div class="card">
        <h2>📅 Today's Attendance</h2>
        <?php if (!$todayRecords): ?>
            <p class="muted">No attendance recorded today yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Class</th><th>Check-In</th><th>Method</th><th>Status</th></tr>
                <?php foreach ($todayRecords as $t): ?>
                    <tr>
                        <td><strong><?= $e($t['ClassName']) ?></strong></td>
                        <td><?= $e($t['CheckInTime']) ?></td>
                        <td><?= $e($t['Method']) ?></td>
                        <td><span class="badge badge-<?= strtolower($t['Status']) ?>">
                            <?= $e($t['Status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
        <a href="timetable.php" class="btn-sm btn-secondary" style="margin-top:16px;">
            📅 View Full Timetable
        </a>
    </div>
</div>

<script>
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

function submitCode(form) {
    const code = form.code.value.trim().toUpperCase();
    if (code.length < 4) { alert('Please enter a valid code'); return false; }
    const btn = form.querySelector('button');
    btn.textContent = 'Submitting...';
    btn.disabled = true;
    return true;
}
</script>
</body>
</html>
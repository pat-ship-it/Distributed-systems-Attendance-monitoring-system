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
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Instructor') {
    header('Location: login.php'); exit;
}
$instructorId = (int)$_SESSION['user_id'];
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$stmt = $pdo->prepare('SELECT * FROM instructors WHERE InstructorID = ?');
$stmt->execute([$instructorId]); $instructor = $stmt->fetch() ?: [];

$stmt = $pdo->prepare('SELECT c.ClassID, c.ClassName, c.CourseName, c.RoomNumber, c.ScheduleDay,
        c.StartTime, c.EndTime,
        (SELECT COUNT(*) FROM class_enrollment ce WHERE ce.ClassID = c.ClassID) AS student_count,
        (SELECT COUNT(*) FROM attendance_records ar WHERE ar.ClassID = c.ClassID AND ar.Date = CURDATE()) AS today_records
     FROM classes c WHERE c.InstructorID = ? ORDER BY c.ClassName');
$stmt->execute([$instructorId]); $classes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) total, COALESCE(SUM(Status='Present'),0) present,
        COALESCE(SUM(Status='Absent'),0) absent, COALESCE(SUM(Status='Late'),0) late
     FROM attendance_records ar JOIN classes c ON c.ClassID = ar.ClassID
     WHERE c.InstructorID = ?");
$stmt->execute([$instructorId]); $stats = $stmt->fetch();

$stmt = $pdo->prepare('SELECT sc.SessionCodeID, sc.Code, sc.ExpiresAt, sc.MaxUses, sc.IsActive,
        c.ClassName,
        (SELECT COUNT(*) FROM session_code_usage u WHERE u.SessionCodeID = sc.SessionCodeID) AS uses
     FROM session_codes sc JOIN classes c ON c.ClassID = sc.ClassID
     WHERE c.InstructorID = ? AND sc.IsActive = 1 AND sc.ExpiresAt > NOW()
     ORDER BY sc.ExpiresAt ASC');
$stmt->execute([$instructorId]); $codes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Instructor Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#c2410c;--accent:#ea580c;--light:#fff7ed;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;background:#f4f6fa;color:#222;min-height:100vh;}
    .navbar{display:flex;justify-content:space-between;align-items:center;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;padding:16px 30px;
        box-shadow:0 4px 14px rgba(194,65,12,.25);flex-wrap:wrap;gap:10px;}
    .brand{font-weight:800;font-size:1.15rem;}
    .nav-right{display:flex;gap:8px;align-items:center;flex-wrap:wrap;}
    .user-tag{font-size:.88rem;opacity:.95;padding-right:10px;border-right:1px solid rgba(255,255,255,.3);}
    .nav-right a{color:#fff;text-decoration:none;padding:8px 14px;
        border:1px solid rgba(255,255,255,.35);border-radius:8px;font-size:.82rem;font-weight:600;
        transition:all .2s;background:rgba(255,255,255,.08);}
    .nav-right a:hover{background:rgba(255,255,255,.22);transform:translateY(-1px);}
    .nav-right a.logout{border-color:#fca5a5;background:rgba(248,113,113,.25);}
    .nav-right a.logout:hover{background:#ef4444;border-color:#ef4444;}
    .container{max-width:1200px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);
        margin-bottom:22px;animation:fadeIn .5s ease;}
    @keyframes fadeIn{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);}}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:6px;font-weight:800;}
    h2{font-size:1.15rem;color:var(--primary);margin-bottom:16px;padding-bottom:10px;
        border-bottom:2px solid var(--light);font-weight:700;}
    .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;}
    .stat{background:linear-gradient(135deg,var(--light),#ffedd5);border-radius:12px;padding:20px;
        text-align:center;border-left:4px solid var(--accent);transition:transform .2s;}
    .stat:hover{transform:translateY(-3px);box-shadow:0 8px 20px rgba(234,88,12,.15);}
    .stat .num{font-size:1.85rem;font-weight:800;color:var(--primary);}
    .stat .lbl{font-size:.78rem;color:#6b7a90;text-transform:uppercase;letter-spacing:.6px;margin-top:4px;font-weight:600;}
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #f1f5f9;font-size:.9rem;}
    th{background:var(--light);color:var(--primary);font-weight:700;font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#fffbf5;}
    .btn{display:inline-block;padding:9px 18px;background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;border-radius:10px;text-decoration:none;font-size:.85rem;font-weight:700;
        box-shadow:0 3px 10px rgba(234,88,12,.3);transition:all .2s;border:none;cursor:pointer;}
    .btn:hover{transform:translateY(-2px);}
    .btn-secondary{background:#64748b;box-shadow:none;}
    .btn-sm{padding:6px 12px;font-size:.78rem;}
    .tag{display:inline-block;padding:4px 12px;border-radius:14px;font-size:.74rem;font-weight:700;
        background:#dcfce7;color:#166534;}
    .tag-warn{background:#fef3c7;color:#92400e;}
    .muted{color:#94a3b8;font-size:.9rem;}
    @media(max-width:780px){.stats{grid-template-columns:repeat(2,1fr);}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🧑‍🏫 Attendance System — Instructor</div>
    <div class="nav-right">
        <span class="user-tag">👤 <?= $e($_SESSION['full_name'] ?? $_SESSION['username']) ?></span>
        <a href="classes.php">Classes</a>
        <a href="session_codes.php">Codes</a>
        <a href="reports.php">Reports</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h1>Welcome, <?= $e($instructor['FirstName'] ?? $_SESSION['username']) ?> 👋</h1>
        <p class="muted">Department: <strong><?= $e($instructor['Department'] ?? '—') ?></strong> ·
            Email: <strong><?= $e($instructor['Email'] ?? '—') ?></strong></p>
    </div>

    <div class="card">
        <h2>📊 Overall Attendance</h2>
        <div class="stats">
            <div class="stat"><div class="num counter" data-target="<?= (int)$stats['total'] ?>">0</div><div class="lbl">Total Records</div></div>
            <div class="stat"><div class="num counter" data-target="<?= (int)$stats['present'] ?>">0</div><div class="lbl">Present</div></div>
            <div class="stat"><div class="num counter" data-target="<?= (int)$stats['absent'] ?>">0</div><div class="lbl">Absent</div></div>
            <div class="stat"><div class="num counter" data-target="<?= (int)$stats['late'] ?>">0</div><div class="lbl">Late</div></div>
        </div>
    </div>

    <div class="card">
        <h2>🔑 Active Session Codes</h2>
        <?php if (!$codes): ?>
            <p class="muted">No active codes. <a href="classes.php" style="color:var(--primary);font-weight:600;">Generate one →</a></p>
        <?php else: ?>
            <table>
                <tr><th>Class</th><th>Code</th><th>Expires</th><th>Uses</th><th>Action</th></tr>
                <?php foreach ($codes as $sc): ?>
                    <tr>
                        <td><strong><?= $e($sc['ClassName']) ?></strong></td>
                        <td style="font-family:'Courier New',monospace;font-size:1.1rem;font-weight:700;
                            letter-spacing:2px;color:var(--primary);"><?= $e($sc['Code']) ?></td>
                        <td><?= $e($sc['ExpiresAt']) ?></td>
                        <td><?= (int)$sc['uses'] ?> / <?= (int)$sc['MaxUses'] ?></td>
                        <td>
                            <form method="post" action="session_codes.php" style="display:inline;">
                                <input type="hidden" name="action" value="deactivate">
                                <input type="hidden" name="code_id" value="<?= (int)$sc['SessionCodeID'] ?>">
                                <button class="btn btn-secondary btn-sm" type="submit">Deactivate</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>📚 My Classes</h2>
        <?php if (!$classes): ?>
            <p class="muted">You have no classes assigned yet. Contact the administrator.</p>
        <?php else: ?>
            <table>
                <tr><th>Class</th><th>Course</th><th>Schedule</th><th>Room</th><th>Students</th><th>Today</th><th>Actions</th></tr>
                <?php foreach ($classes as $c): ?>
                    <tr>
                        <td><strong><?= $e($c['ClassName']) ?></strong></td>
                        <td><?= $e($c['CourseName']) ?></td>
                        <td><?= $e($c['ScheduleDay']) ?><br><small style="color:#94a3b8;"><?= $e(substr((string)$c['StartTime'],0,5)) ?>–<?= $e(substr((string)$c['EndTime'],0,5)) ?></small></td>
                        <td><?= $e($c['RoomNumber'] ?? '—') ?></td>
                        <td><?= (int)$c['student_count'] ?></td>
                        <td><?= (int)$c['today_records'] ?></td>
                        <td>
                            <a class="btn btn-sm" href="class_details.php?id=<?= (int)$c['ClassID'] ?>">Open</a>
                            <a class="btn btn-sm" href="generate_code.php?id=<?= (int)$c['ClassID'] ?>">Code</a>
                            <a class="btn btn-secondary btn-sm" href="mark_attendance.php?id=<?= (int)$c['ClassID'] ?>">Mark</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
<script>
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
</script>
</body>
</html>
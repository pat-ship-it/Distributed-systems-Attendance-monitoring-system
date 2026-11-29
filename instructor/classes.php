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

$stmt = $pdo->prepare('SELECT c.ClassID, c.ClassName, c.CourseName, c.RoomNumber, c.ScheduleDay,
        c.StartTime, c.EndTime, c.Semester, c.AcademicYear,
        (SELECT COUNT(*) FROM class_enrollment ce WHERE ce.ClassID = c.ClassID) AS student_count,
        (SELECT COUNT(*) FROM session_codes sc WHERE sc.ClassID = c.ClassID AND sc.IsActive = 1 AND sc.ExpiresAt > NOW()) AS active_codes,
        (SELECT COUNT(*) FROM attendance_records ar WHERE ar.ClassID = c.ClassID AND ar.Date = CURDATE()) AS today_records
     FROM classes c WHERE c.InstructorID = ? ORDER BY c.ClassName');
$stmt->execute([$instructorId]); $classes = $stmt->fetchAll();

$totalStudents = 0;
foreach ($classes as $c) $totalStudents += (int)$c['student_count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>My Classes</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#c2410c;--accent:#ea580c;--light:#fff7ed;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;background:#f4f6fa;color:#222;min-height:100vh;}
    .navbar{display:flex;justify-content:space-between;align-items:center;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;padding:16px 30px;
        box-shadow:0 4px 14px rgba(194,65,12,.25);flex-wrap:wrap;gap:10px;}
    .brand{font-weight:800;font-size:1.15rem;}
    .nav-right{display:flex;gap:8px;flex-wrap:wrap;}
    .nav-right a{color:#fff;text-decoration:none;padding:8px 14px;
        border:1px solid rgba(255,255,255,.35);border-radius:8px;font-size:.82rem;font-weight:600;
        background:rgba(255,255,255,.08);transition:all .2s;}
    .nav-right a:hover{background:rgba(255,255,255,.22);}
    .nav-right a.active{background:rgba(255,255,255,.25);border-color:#fff;}
    .nav-right a.logout{border-color:#fca5a5;background:rgba(248,113,113,.25);}
    .container{max-width:1200px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:6px;font-weight:800;}
    .stats{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:16px;}
    .stat{background:linear-gradient(135deg,var(--light),#ffedd5);border-radius:12px;padding:20px;
        text-align:center;border-left:4px solid var(--accent);}
    .stat .num{font-size:1.85rem;font-weight:800;color:var(--primary);}
    .stat .lbl{font-size:.78rem;color:#6b7a90;text-transform:uppercase;letter-spacing:.6px;margin-top:4px;font-weight:600;}
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:18px;margin-top:16px;}
    .class-card{background:linear-gradient(135deg,var(--light),#ffedd5);border-radius:14px;padding:22px;
        border-left:5px solid var(--accent);transition:all .3s;}
    .class-card:hover{transform:translateY(-4px);box-shadow:0 10px 24px rgba(234,88,12,.2);}
    .class-card h3{color:var(--primary);font-size:1.1rem;margin-bottom:4px;font-weight:800;}
    .class-card .course{color:#94a3b8;font-size:.88rem;margin-bottom:14px;}
    .class-card .row{display:flex;justify-content:space-between;font-size:.85rem;padding:5px 0;
        color:#475569;border-bottom:1px dashed #fed7aa;}
    .class-card .row:last-of-type{border-bottom:none;}
    .class-card .row strong{color:#1e293b;font-weight:600;}
    .tag{display:inline-block;padding:4px 10px;border-radius:14px;font-size:.72rem;font-weight:700;
        background:#fef3c7;color:#92400e;}
    .tag-live{background:#dcfce7;color:#166534;}
    .tag-empty{background:#e2e8f0;color:#475569;}
    .actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;}
    .btn{display:inline-block;padding:9px 14px;background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;border-radius:10px;text-decoration:none;font-size:.82rem;font-weight:700;
        box-shadow:0 3px 10px rgba(234,88,12,.3);transition:all .2s;border:none;cursor:pointer;}
    .btn:hover{transform:translateY(-2px);}
    .btn-secondary{background:#64748b;box-shadow:none;}
    .btn-outline{background:#fff;color:var(--primary);border:2px solid var(--accent);box-shadow:none;}
    .btn-outline:hover{background:var(--accent);color:#fff;}
    .empty{text-align:center;padding:48px 24px;background:var(--light);border-radius:14px;border:2px dashed #fdba74;}
    .empty .icon{font-size:3rem;margin-bottom:12px;}
    .empty h3{color:var(--primary);margin-bottom:8px;}
    .empty p{color:#94a3b8;font-size:.9rem;}
    @media(max-width:700px){.stats{grid-template-columns:1fr;}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🧑‍🏫 Attendance System — Instructor</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="classes.php" class="active">Classes</a>
        <a href="session_codes.php">Codes</a>
        <a href="reports.php">Reports</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h1>📚 My Classes</h1>
        <p class="muted">Classes assigned to you by the administrator.</p>
        <div class="stats">
            <div class="stat"><div class="num"><?= count($classes) ?></div><div class="lbl">Total Classes</div></div>
            <div class="stat"><div class="num"><?= $totalStudents ?></div><div class="lbl">Total Students</div></div>
            <div class="stat"><div class="num"><?= array_sum(array_column($classes, 'active_codes')) ?></div><div class="lbl">Active Codes</div></div>
        </div>
    </div>

    <?php if (!$classes): ?>
        <div class="empty">
            <div class="icon">📭</div>
            <h3>No classes assigned yet</h3>
            <p>Contact the administrator to be assigned to a class.</p>
        </div>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($classes as $c):
                $hasCodes = (int)$c['active_codes'] > 0;
            ?>
                <div class="class-card">
                    <h3><?= $e($c['ClassName']) ?></h3>
                    <div class="course"><?= $e($c['CourseName']) ?></div>
                    <div class="row"><span>Schedule</span><strong><?= $e($c['ScheduleDay'] ?? '—') ?></strong></div>
                    <div class="row"><span>Time</span><strong><?= $e(substr((string)$c['StartTime'],0,5)) ?>–<?= $e(substr((string)$c['EndTime'],0,5)) ?></strong></div>
                    <div class="row"><span>Room</span><strong><?= $e($c['RoomNumber'] ?? '—') ?></strong></div>
                    <div class="row"><span>Students</span><strong><?= (int)$c['student_count'] ?></strong></div>
                    <div class="row"><span>Session Codes</span><span class="tag <?= $hasCodes ? 'tag-live' : 'tag-empty' ?>"><?= $hasCodes ? (int)$c['active_codes'].' active' : 'none' ?></span></div>
                    <div class="row"><span>Today</span><strong><?= (int)$c['today_records'] ?> marked</strong></div>
                    <div class="actions">
                        <a href="class_details.php?id=<?= (int)$c['ClassID'] ?>" class="btn">📋 Details</a>
                        <a href="generate_code.php?id=<?= (int)$c['ClassID'] ?>" class="btn btn-outline">🔑 Code</a>
                        <a href="mark_attendance.php?id=<?= (int)$c['ClassID'] ?>" class="btn btn-secondary">✅ Mark</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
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
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header('Location: login.php'); exit;
}
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$counts = [];
foreach ([
    'Students'    => 'students',
    'Instructors' => 'instructors',
    'Parents'     => 'parents_guardians',
    'Classes'     => 'classes',
    'Enrollments' => 'class_enrollment',
    'Attendance'  => 'attendance_records',
] as $label => $table) {
    $counts[$label] = (int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
}

$orphanClasses = (int)$pdo->query('SELECT COUNT(*) FROM classes WHERE InstructorID IS NULL')->fetchColumn();

$recent = $pdo->query(
    'SELECT c.ClassID, c.ClassName, c.CourseName, c.ScheduleDay, c.StartTime, c.EndTime,
            CONCAT(i.FirstName," ",i.LastName) AS InstructorName
     FROM classes c LEFT JOIN instructors i ON i.InstructorID = c.InstructorID
     ORDER BY c.ClassID DESC LIMIT 8'
)->fetchAll();

$recentAttendance = $pdo->query(
    'SELECT ar.Date, ar.CheckInTime, ar.Status, ar.Method,
            CONCAT(s.FirstName," ",s.LastName) AS StudentName, c.ClassName
     FROM attendance_records ar
     JOIN students s ON s.StudentID = ar.StudentID
     JOIN classes c ON c.ClassID = ar.ClassID
     ORDER BY ar.RecordID DESC LIMIT 8'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Admin Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#1e293b;--accent:#334155;--light:#f1f5f9;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;background:#f1f5f9;color:#222;min-height:100vh;}
    .navbar{display:flex;justify-content:space-between;align-items:center;
        background:linear-gradient(135deg,#0f172a,var(--primary));color:#fff;padding:16px 30px;
        box-shadow:0 4px 14px rgba(15,23,42,.4);flex-wrap:wrap;gap:10px;}
    .brand{font-weight:800;font-size:1.15rem;}
    .nav-right{display:flex;gap:8px;align-items:center;flex-wrap:wrap;}
    .user-tag{font-size:.88rem;opacity:.95;padding-right:10px;border-right:1px solid rgba(255,255,255,.3);}
    .nav-right a{color:#fff;text-decoration:none;padding:8px 14px;
        border:1px solid rgba(255,255,255,.35);border-radius:8px;font-size:.82rem;font-weight:600;
        background:rgba(255,255,255,.08);transition:all .2s;}
    .nav-right a:hover{background:rgba(255,255,255,.22);transform:translateY(-1px);}
    .nav-right a.active{background:rgba(255,255,255,.25);border-color:#fff;}
    .nav-right a.logout{border-color:#fca5a5;background:rgba(248,113,113,.25);}
    .nav-right a.logout:hover{background:#ef4444;}
    .container{max-width:1250px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);
        margin-bottom:22px;animation:fadeIn .5s ease;}
    @keyframes fadeIn{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);}}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:6px;font-weight:800;}
    h2{font-size:1.15rem;color:var(--primary);margin-bottom:16px;padding-bottom:10px;
        border-bottom:2px solid #e2e8f0;font-weight:700;}
    .stats{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
    .stat{background:linear-gradient(135deg,#f8fafc,var(--light));border-radius:12px;padding:20px;
        text-align:center;border-left:4px solid var(--accent);transition:transform .2s;cursor:default;}
    .stat:hover{transform:translateY(-3px);box-shadow:0 8px 20px rgba(30,41,59,.1);}
    .stat .num{font-size:1.85rem;font-weight:800;color:var(--primary);}
    .stat .lbl{font-size:.78rem;color:#6b7a90;text-transform:uppercase;letter-spacing:.6px;margin-top:4px;font-weight:600;}
    .stat.alert-box{background:#fef2f2;border-left-color:#dc2626;}
    .stat.alert-box .num{color:#dc2626;}
    .grid-actions{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;}
    .action-card{background:linear-gradient(135deg,#f8fafc,var(--light));border-radius:12px;
        padding:24px;text-decoration:none;color:var(--primary);text-align:center;
        border-left:4px solid var(--accent);transition:all .3s;}
    .action-card:hover{transform:translateY(-4px);box-shadow:0 10px 24px rgba(30,41,59,.15);}
    .action-card .icon{font-size:2.2rem;margin-bottom:10px;}
    .action-card .label{font-weight:700;font-size:.95rem;}
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #f1f5f9;font-size:.9rem;}
    th{background:#f8fafc;color:var(--primary);font-weight:700;font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#f8fafc;}
    .badge{display:inline-block;padding:4px 12px;border-radius:14px;font-size:.74rem;font-weight:700;}
    .badge-present{background:#dcfce7;color:#166534;}
    .badge-absent{background:#fee2e2;color:#991b1b;}
    .badge-late{background:#fef3c7;color:#92400e;}
    .badge-excused{background:#dbeafe;color:#1e40af;}
    .muted{color:#94a3b8;font-size:.9rem;}
    @media(max-width:780px){.stats{grid-template-columns:repeat(2,1fr);}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🛡️ Attendance System — Admin</div>
    <div class="nav-right">
        <span class="user-tag">👤 <?= $e($_SESSION['full_name'] ?? $_SESSION['username']) ?></span>
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="manage_instructors.php">Instructors</a>
        <a href="manage_students.php">Students</a>
        <a href="manage_classes.php">Classes</a>
        <a href="audit_logs.php">Audit</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h1>Welcome, <?= $e($_SESSION['full_name'] ?? 'Admin') ?> 👋</h1>
        <p class="muted">System overview and quick actions.</p>
    </div>

    <div class="card">
        <h2>📊 System Stats</h2>
        <div class="stats">
            <?php foreach ($counts as $label => $n): ?>
                <div class="stat">
                    <div class="num counter" data-target="<?= $n ?>">0</div>
                    <div class="lbl"><?= $e($label) ?></div>
                </div>
            <?php endforeach; ?>
            <?php if ($orphanClasses > 0): ?>
                <div class="stat alert-box">
                    <div class="num"><?= $orphanClasses ?></div>
                    <div class="lbl">⚠ Unassigned Classes</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h2>⚡ Quick Actions</h2>
        <div class="grid-actions">
            <a href="manage_instructors.php" class="action-card">
                <div class="icon">🧑‍🏫</div>
                <div class="label">Manage Instructors</div>
            </a>
            <a href="manage_students.php" class="action-card">
                <div class="icon">🎓</div>
                <div class="label">Manage Students</div>
            </a>
            <a href="manage_classes.php" class="action-card">
                <div class="icon">🏫</div>
                <div class="label">Manage Classes</div>
            </a>
            <a href="audit_logs.php" class="action-card">
                <div class="icon">📜</div>
                <div class="label">Audit Logs</div>
            </a>
        </div>
    </div>

    <div class="card">
        <h2>📚 Recent Classes</h2>
        <?php if (!$recent): ?>
            <p class="muted">No classes yet. <a href="manage_classes.php#add" style="color:var(--primary);font-weight:700;">Add one →</a></p>
        <?php else: ?>
            <table>
                <tr><th>Class</th><th>Course</th><th>Instructor</th><th>Schedule</th><th>Time</th></tr>
                <?php foreach ($recent as $c): ?>
                    <tr>
                        <td><strong><?= $e($c['ClassName']) ?></strong></td>
                        <td><?= $e($c['CourseName']) ?></td>
                        <td><?= $e($c['InstructorName'] ?? '— unassigned —') ?></td>
                        <td><?= $e($c['ScheduleDay'] ?? '—') ?></td>
                        <td><?= $e(substr((string)$c['StartTime'],0,5)) ?>–<?= $e(substr((string)$c['EndTime'],0,5)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>🕒 Recent Attendance Activity</h2>
        <?php if (!$recentAttendance): ?>
            <p class="muted">No attendance records yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Date</th><th>Student</th><th>Class</th><th>Check-In</th><th>Method</th><th>Status</th></tr>
                <?php foreach ($recentAttendance as $a): ?>
                    <tr>
                        <td><?= $e($a['Date']) ?></td>
                        <td><strong><?= $e($a['StudentName']) ?></strong></td>
                        <td><?= $e($a['ClassName']) ?></td>
                        <td><?= $e($a['CheckInTime'] ?? '—') ?></td>
                        <td><?= $e($a['Method']) ?></td>
                        <td><span class="badge badge-<?= strtolower($a['Status']) ?>"><?= $e($a['Status']) ?></span></td>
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
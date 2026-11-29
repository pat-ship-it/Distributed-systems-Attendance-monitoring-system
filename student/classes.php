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

$stmt = $pdo->prepare("SELECT c.ClassID, c.ClassName, c.CourseName, c.RoomNumber, c.ScheduleDay,
        c.StartTime, c.EndTime, c.Semester, c.AcademicYear,
        CONCAT(i.FirstName,' ',i.LastName) AS InstructorName,
        ce.EnrollmentDate, ce.Status,
        (SELECT COUNT(*) FROM attendance_records ar WHERE ar.ClassID=c.ClassID AND ar.StudentID=ce.StudentID) AS total,
        (SELECT COALESCE(SUM(Status='Present'),0) FROM attendance_records ar WHERE ar.ClassID=c.ClassID AND ar.StudentID=ce.StudentID) AS present
     FROM class_enrollment ce JOIN classes c ON c.ClassID = ce.ClassID
     LEFT JOIN instructors i ON i.InstructorID = c.InstructorID
     WHERE ce.StudentID = ? ORDER BY c.ClassName");
$stmt->execute([$studentId]); $classes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>My Classes</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#0f766e;--accent:#14b8a6;--light:#e6fffa;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;background:#f4f6fa;color:#222;min-height:100vh;}
    .navbar{display:flex;justify-content:space-between;align-items:center;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;padding:16px 30px;
        box-shadow:0 4px 14px rgba(15,118,110,.25);flex-wrap:wrap;gap:10px;}
    .brand{font-weight:800;font-size:1.15rem;}
    .nav-right{display:flex;gap:8px;flex-wrap:wrap;}
    .nav-right a{color:#fff;text-decoration:none;padding:8px 14px;
        border:1px solid rgba(255,255,255,.35);border-radius:8px;font-size:.82rem;font-weight:600;
        background:rgba(255,255,255,.08);transition:all .2s;}
    .nav-right a:hover{background:rgba(255,255,255,.22);}
    .nav-right a.logout{border-color:#fca5a5;background:rgba(248,113,113,.25);}
    .container{max-width:1200px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:14px;font-weight:800;}
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:18px;}
    .class-card{background:linear-gradient(135deg,#f0fdfa,var(--light));border-radius:14px;padding:22px;
        border-left:5px solid var(--accent);transition:all .3s;}
    .class-card:hover{transform:translateY(-4px);box-shadow:0 10px 24px rgba(20,184,166,.2);}
    .class-card h3{color:var(--primary);font-size:1.1rem;margin-bottom:4px;font-weight:800;}
    .class-card .course{color:#94a3b8;font-size:.88rem;margin-bottom:14px;}
    .class-card .row{display:flex;justify-content:space-between;font-size:.85rem;padding:5px 0;color:#475569;}
    .class-card .row strong{color:#1e293b;font-weight:600;}
    .bar{background:#e2e8f0;height:8px;border-radius:4px;overflow:hidden;margin-top:10px;}
    .bar > span{display:block;height:100%;background:linear-gradient(90deg,var(--accent),var(--primary));
        transition:width 1s ease;}
    .badge{display:inline-block;padding:4px 12px;border-radius:14px;font-size:.74rem;font-weight:700;
        background:#dcfce7;color:#166534;}
    .btn{display:inline-block;margin-top:14px;padding:9px 18px;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;border-radius:10px;
        text-decoration:none;font-size:.85rem;font-weight:700;box-shadow:0 3px 10px rgba(20,184,166,.3);
        transition:all .2s;}
    .btn:hover{transform:translateY(-2px);}
    .muted{color:#94a3b8;font-size:.9rem;padding:12px 0;}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🎓 Attendance System — Student</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="enroll.php">Enroll</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h1>📚 My Classes</h1>
        <?php if (!$classes): ?>
            <p class="muted">You are not enrolled in any class yet.
                <a href="enroll.php" style="color:var(--primary);font-weight:600;">Enroll now →</a></p>
        <?php else: ?>
            <div class="grid">
                <?php foreach ($classes as $c):
                    $pct = $c['total'] > 0 ? round(100 * $c['present'] / $c['total'], 1) : 0;
                ?>
                    <div class="class-card">
                        <h3><?= $e($c['ClassName']) ?></h3>
                        <div class="course"><?= $e($c['CourseName']) ?></div>
                        <div class="row"><span>Instructor</span><strong><?= $e($c['InstructorName'] ?? '—') ?></strong></div>
                        <div class="row"><span>Schedule</span><strong><?= $e($c['ScheduleDay']) ?> · <?= $e(substr((string)$c['StartTime'],0,5)) ?>–<?= $e(substr((string)$c['EndTime'],0,5)) ?></strong></div>
                        <div class="row"><span>Room</span><strong><?= $e($c['RoomNumber'] ?? '—') ?></strong></div>
                        <div class="row"><span>Status</span><span class="badge"><?= $e($c['Status']) ?></span></div>
                        <div class="row" style="margin-top:10px;"><span>Attendance</span><strong><?= (int)$c['present'] ?>/<?= (int)$c['total'] ?> (<?= $pct ?>%)</strong></div>
                        <div class="bar"><span style="width:<?= $pct ?>%"></span></div>
                        <a href="class_details.php?id=<?= (int)$c['ClassID'] ?>" class="btn">View Details →</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
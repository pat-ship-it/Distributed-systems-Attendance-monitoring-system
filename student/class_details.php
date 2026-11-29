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
$classId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$stmt = $pdo->prepare('SELECT 1 FROM class_enrollment WHERE StudentID = ? AND ClassID = ?');
$stmt->execute([$studentId, $classId]);
if (!$stmt->fetch()) { http_response_code(403); die('You are not enrolled in this class.'); }

$stmt = $pdo->prepare("SELECT c.*, CONCAT(i.FirstName,' ',i.LastName) AS InstructorName, i.Email AS InstructorEmail
     FROM classes c LEFT JOIN instructors i ON i.InstructorID = c.InstructorID
     WHERE c.ClassID = ?");
$stmt->execute([$classId]); $c = $stmt->fetch() ?: [];

$stmt = $pdo->prepare('SELECT ar.Date, ar.CheckInTime, ar.Status, ar.Method, ar.Remarks
     FROM attendance_records ar WHERE ar.StudentID = ? AND ar.ClassID = ?
     ORDER BY ar.Date DESC LIMIT 100');
$stmt->execute([$studentId, $classId]); $records = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) total, COALESCE(SUM(Status='Present'),0) present,
        COALESCE(SUM(Status='Absent'),0) absent, COALESCE(SUM(Status='Late'),0) late
     FROM attendance_records WHERE StudentID = ? AND ClassID = ?");
$stmt->execute([$studentId, $classId]); $s = $stmt->fetch();
$pct = $s['total'] > 0 ? round(100 * $s['present'] / $s['total'], 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Class Details</title>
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
    .container{max-width:1050px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:6px;font-weight:800;}
    h2{font-size:1.1rem;color:var(--primary);margin:14px 0 12px;padding-bottom:8px;
        border-bottom:2px solid var(--light);font-weight:700;}
    .info-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:14px;}
    .info-item{background:linear-gradient(135deg,#f0fdfa,var(--light));padding:14px;border-radius:10px;}
    .info-item .k{font-size:.75rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;}
    .info-item .v{font-size:.96rem;font-weight:700;color:var(--primary);margin-top:4px;}
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #f0f4f8;font-size:.9rem;}
    th{background:#f8fafc;color:var(--primary);font-weight:700;font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#f9fdfd;}
    .badge{display:inline-block;padding:4px 12px;border-radius:14px;font-size:.74rem;font-weight:700;}
    .badge-present{background:#dcfce7;color:#166534;}
    .badge-absent{background:#fee2e2;color:#991b1b;}
    .badge-late{background:#fef3c7;color:#92400e;}
    .badge-excused{background:#dbeafe;color:#1e40af;}
    .stat-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-top:14px;}
    .stat{background:linear-gradient(135deg,#f0fdfa,var(--light));border-radius:12px;padding:18px;
        text-align:center;border-left:4px solid var(--accent);}
    .stat .num{font-size:1.6rem;font-weight:800;color:var(--primary);}
    .stat .lbl{font-size:.75rem;color:#94a3b8;text-transform:uppercase;margin-top:4px;font-weight:600;}
    .muted{color:#94a3b8;font-size:.9rem;padding:12px 0;}
    .back{display:inline-block;margin-bottom:14px;color:var(--primary);font-weight:700;text-decoration:none;}
    .back:hover{text-decoration:underline;}
    @media(max-width:640px){.info-grid,.stat-row{grid-template-columns:1fr 1fr;}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🎓 Attendance System — Student</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="classes.php">Classes</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <a href="classes.php" class="back">← Back to Classes</a>

    <div class="card">
        <h1><?= $e($c['ClassName'] ?? 'Unknown') ?></h1>
        <p class="muted"><?= $e($c['CourseName'] ?? '') ?></p>
        <div class="info-grid">
            <div class="info-item"><div class="k">Instructor</div><div class="v"><?= $e($c['InstructorName'] ?? '—') ?></div></div>
            <div class="info-item"><div class="k">Room</div><div class="v"><?= $e($c['RoomNumber'] ?? '—') ?></div></div>
            <div class="info-item"><div class="k">Schedule</div><div class="v"><?= $e($c['ScheduleDay'] ?? '—') ?></div></div>
            <div class="info-item"><div class="k">Start</div><div class="v"><?= $e(substr((string)$c['StartTime'],0,5)) ?></div></div>
            <div class="info-item"><div class="k">End</div><div class="v"><?= $e(substr((string)$c['EndTime'],0,5)) ?></div></div>
            <div class="info-item"><div class="k">Semester</div><div class="v"><?= $e($c['Semester'] ?? '—') ?></div></div>
        </div>
        <h2>My Attendance in This Class</h2>
        <div class="stat-row">
            <div class="stat"><div class="num"><?= (int)$s['total'] ?></div><div class="lbl">Total</div></div>
            <div class="stat"><div class="num"><?= (int)$s['present'] ?></div><div class="lbl">Present</div></div>
            <div class="stat"><div class="num"><?= (int)$s['absent'] ?></div><div class="lbl">Absent</div></div>
            <div class="stat"><div class="num"><?= $pct ?>%</div><div class="lbl">Rate</div></div>
        </div>
    </div>

    <div class="card">
        <h2>Attendance Records</h2>
        <?php if (!$records): ?>
            <p class="muted">No records for this class yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Date</th><th>Check-In</th><th>Method</th><th>Status</th><th>Remarks</th></tr>
                <?php foreach ($records as $r): ?>
                    <tr>
                        <td><?= $e($r['Date']) ?></td>
                        <td><?= $e($r['CheckInTime'] ?? '—') ?></td>
                        <td><?= $e($r['Method']) ?></td>
                        <td><span class="badge badge-<?= strtolower($r['Status']) ?>"><?= $e($r['Status']) ?></span></td>
                        <td><?= $e($r['Remarks'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
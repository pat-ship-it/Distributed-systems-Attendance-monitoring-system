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
$classId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$stmt = $pdo->prepare('SELECT * FROM classes WHERE ClassID = ? AND InstructorID = ?');
$stmt->execute([$classId, $instructorId]);
$c = $stmt->fetch();
if (!$c) { http_response_code(403); die('Class not found or not yours.'); }

$stmt = $pdo->prepare('SELECT s.StudentID, s.FirstName, s.LastName, s.Email, s.GradeLevel,
        ce.Status AS EnrollStatus, ce.EnrollmentDate,
        ar.Status AS TodayStatus, ar.CheckInTime
     FROM class_enrollment ce
     JOIN students s ON s.StudentID = ce.StudentID
     LEFT JOIN attendance_records ar ON ar.StudentID = s.StudentID AND ar.ClassID = ce.ClassID AND ar.Date = CURDATE()
     WHERE ce.ClassID = ? ORDER BY s.LastName, s.FirstName');
$stmt->execute([$classId]); $roster = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Class Details</title>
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
    .nav-right a.logout{border-color:#fca5a5;background:rgba(248,113,113,.25);}
    .container{max-width:1150px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:6px;font-weight:800;}
    h2{font-size:1.1rem;color:var(--primary);margin:14px 0 12px;padding-bottom:8px;
        border-bottom:2px solid var(--light);font-weight:700;}
    .info-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:14px;}
    .info-item{background:var(--light);padding:14px;border-radius:10px;}
    .info-item .k{font-size:.75rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;}
    .info-item .v{font-size:.96rem;font-weight:700;color:var(--primary);margin-top:4px;}
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #f1f5f9;font-size:.9rem;}
    th{background:var(--light);color:var(--primary);font-weight:700;font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#fffbf5;}
    .badge{display:inline-block;padding:4px 12px;border-radius:14px;font-size:.74rem;font-weight:700;}
    .badge-present{background:#dcfce7;color:#166534;}
    .badge-absent{background:#fee2e2;color:#991b1b;}
    .badge-late{background:#fef3c7;color:#92400e;}
    .badge-excused{background:#dbeafe;color:#1e40af;}
    .badge-none{background:#e2e8f0;color:#475569;}
    .btn{display:inline-block;margin-top:12px;margin-right:6px;padding:10px 20px;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;
        border-radius:10px;text-decoration:none;font-size:.88rem;font-weight:700;
        box-shadow:0 3px 10px rgba(234,88,12,.3);transition:all .2s;}
    .btn:hover{transform:translateY(-2px);}
    .btn-secondary{background:#64748b;box-shadow:none;}
    .back{display:inline-block;margin-bottom:14px;color:var(--primary);font-weight:700;text-decoration:none;}
    .back:hover{text-decoration:underline;}
    .muted{color:#94a3b8;font-size:.9rem;}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🧑‍🏫 Attendance System — Instructor</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="classes.php">Classes</a>
        <a href="session_codes.php">Codes</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <a href="classes.php" class="back">← Back to Classes</a>
    <div class="card">
        <h1><?= $e($c['ClassName']) ?></h1>
        <p class="muted"><?= $e($c['CourseName']) ?></p>
        <div class="info-grid">
            <div class="info-item"><div class="k">Room</div><div class="v"><?= $e($c['RoomNumber'] ?? '—') ?></div></div>
            <div class="info-item"><div class="k">Schedule</div><div class="v"><?= $e($c['ScheduleDay'] ?? '—') ?></div></div>
            <div class="info-item"><div class="k">Time</div><div class="v"><?= $e(substr((string)$c['StartTime'],0,5)) ?>–<?= $e(substr((string)$c['EndTime'],0,5)) ?></div></div>
            <div class="info-item"><div class="k">Semester</div><div class="v"><?= $e($c['Semester'] ?? '—') ?></div></div>
            <div class="info-item"><div class="k">Year</div><div class="v"><?= $e($c['AcademicYear'] ?? '—') ?></div></div>
            <div class="info-item"><div class="k">Enrolled</div><div class="v"><?= count($roster) ?> students</div></div>
        </div>
        <a href="generate_code.php?id=<?= (int)$classId ?>" class="btn">🔑 Generate Code</a>
        <a href="mark_attendance.php?id=<?= (int)$classId ?>" class="btn btn-secondary">✅ Mark Attendance</a>
    </div>

    <div class="card">
        <h2>👥 Class Roster (<?= count($roster) ?>)</h2>
        <?php if (!$roster): ?>
            <p class="muted">No students enrolled in this class yet.</p>
        <?php else: ?>
            <table>
                <tr><th>#</th><th>Name</th><th>Grade</th><th>Email</th><th>Enrolled</th><th>Today</th><th>Check-In</th></tr>
                <?php foreach ($roster as $i => $s): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= $e($s['FirstName'].' '.$s['LastName']) ?></strong></td>
                        <td><?= $e($s['GradeLevel'] ?? '—') ?></td>
                        <td><?= $e($s['Email'] ?? '—') ?></td>
                        <td><?= $e($s['EnrollmentDate']) ?></td>
                        <td>
                            <?php if ($s['TodayStatus']): ?>
                                <span class="badge badge-<?= strtolower($s['TodayStatus']) ?>"><?= $e($s['TodayStatus']) ?></span>
                            <?php else: ?>
                                <span class="badge badge-none">Not marked</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $e($s['CheckInTime'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
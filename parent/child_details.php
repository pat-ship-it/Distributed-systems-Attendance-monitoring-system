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
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Parent') {
    header('Location: login.php'); exit;
}
$parentId = (int)$_SESSION['user_id'];
$studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$stmt = $pdo->prepare('SELECT 1 FROM student_parent_relationship WHERE ParentID = ? AND StudentID = ?');
$stmt->execute([$parentId, $studentId]);
if (!$stmt->fetch()) { http_response_code(403); die('Not your child.'); }

$stmt = $pdo->prepare('SELECT * FROM students WHERE StudentID = ?');
$stmt->execute([$studentId]); $s = $stmt->fetch() ?: [];

$stmt = $pdo->prepare("SELECT c.ClassID, c.ClassName, c.CourseName,
        COUNT(ar.RecordID) AS total,
        COALESCE(SUM(ar.Status='Present'),0) AS present,
        COALESCE(SUM(ar.Status='Absent'),0) AS absent,
        COALESCE(SUM(ar.Status='Late'),0) AS late
     FROM class_enrollment ce
     JOIN classes c ON c.ClassID = ce.ClassID
     LEFT JOIN attendance_records ar ON ar.StudentID = ce.StudentID AND ar.ClassID = ce.ClassID
     WHERE ce.StudentID = ?
     GROUP BY c.ClassID, c.ClassName, c.CourseName
     ORDER BY c.ClassName");
$stmt->execute([$studentId]); $classes = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT ar.Date, ar.CheckInTime, ar.Status, c.ClassName
     FROM attendance_records ar JOIN classes c ON c.ClassID = ar.ClassID
     WHERE ar.StudentID = ? ORDER BY ar.Date DESC LIMIT 30');
$stmt->execute([$studentId]); $records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Child Details</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#6d28d9;--accent:#7c3aed;--light:#faf5ff;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;background:#f4f6fa;color:#222;min-height:100vh;}
    .navbar{display:flex;justify-content:space-between;align-items:center;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;padding:16px 30px;
        box-shadow:0 4px 14px rgba(109,40,217,.25);flex-wrap:wrap;gap:10px;}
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
    .info-item{background:var(--light);padding:14px;border-radius:10px;}
    .info-item .k{font-size:.75rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;}
    .info-item .v{font-size:.96rem;font-weight:700;color:var(--primary);margin-top:4px;}
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #f1f5f9;font-size:.9rem;}
    th{background:var(--light);color:var(--primary);font-weight:700;font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#faf5ff;}
    .badge{display:inline-block;padding:4px 12px;border-radius:14px;font-size:.74rem;font-weight:700;}
    .badge-present{background:#dcfce7;color:#166534;}
    .badge-absent{background:#fee2e2;color:#991b1b;}
    .badge-late{background:#fef3c7;color:#92400e;}
    .bar{background:#e2e8f0;height:6px;border-radius:3px;overflow:hidden;margin-top:4px;}
    .bar > span{display:block;height:100%;background:linear-gradient(90deg,var(--accent),var(--primary));}
    .back{display:inline-block;margin-bottom:14px;color:var(--primary);font-weight:700;text-decoration:none;}
    .back:hover{text-decoration:underline;}
    .muted{color:#94a3b8;font-size:.9rem;padding:12px 0;}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">👨‍👩‍👧 Attendance System — Parent</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="notifications.php">Alerts</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <a href="dashboard.php" class="back">← Back to Dashboard</a>
    <div class="card">
        <h1><?= $e($s['FirstName'].' '.$s['LastName']) ?></h1>
        <p class="muted"><?= $e($s['GradeLevel'] ?? '—') ?> · <?= $e($s['Email'] ?? '—') ?></p>
        <div class="info-grid">
            <div class="info-item"><div class="k">Enrolled On</div><div class="v"><?= $e($s['EnrollmentDate'] ?? '—') ?></div></div>
            <div class="info-item"><div class="k">Phone</div><div class="v"><?= $e($s['Phone'] ?? '—') ?></div></div>
            <div class="info-item"><div class="k">Status</div><div class="v"><?= $s['IsActive'] ? 'Active' : 'Inactive' ?></div></div>
        </div>
    </div>

    <div class="card">
        <h2>📚 Per-Class Attendance</h2>
        <?php if (!$classes): ?>
            <p class="muted">Not enrolled in any class yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Class</th><th>Course</th><th>Total</th><th>Present</th><th>Absent</th><th>Late</th><th>Rate</th></tr>
                <?php foreach ($classes as $c):
                    $pct = $c['total'] > 0 ? round(100 * $c['present'] / $c['total'], 1) : 0;
                ?>
                    <tr>
                        <td><strong><?= $e($c['ClassName']) ?></strong></td>
                        <td><?= $e($c['CourseName']) ?></td>
                        <td><?= (int)$c['total'] ?></td>
                        <td><?= (int)$c['present'] ?></td>
                        <td><?= (int)$c['absent'] ?></td>
                        <td><?= (int)$c['late'] ?></td>
                        <td style="min-width:140px;">
                            <?= $pct ?>%
                            <div class="bar"><span style="width:<?= $pct ?>%"></span></div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>🕒 Recent Attendance</h2>
        <?php if (!$records): ?>
            <p class="muted">No attendance records yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Date</th><th>Class</th><th>Check-In</th><th>Status</th></tr>
                <?php foreach ($records as $r): ?>
                    <tr>
                        <td><?= $e($r['Date']) ?></td>
                        <td><?= $e($r['ClassName']) ?></td>
                        <td><?= $e($r['CheckInTime'] ?? '—') ?></td>
                        <td><span class="badge badge-<?= strtolower($r['Status']) ?>"><?= $e($r['Status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
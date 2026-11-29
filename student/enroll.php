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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['class_id'])) {
    $classId = (int)$_POST['class_id'];
    try {
        $pdo->prepare('INSERT INTO class_enrollment (StudentID, ClassID, Status) VALUES (?, ?, "Enrolled")')
            ->execute([$studentId, $classId]);
        $msg = 'Successfully enrolled!';
    } catch (PDOException $ex) {
        $err = $ex->getCode() === '23000' ? 'You are already enrolled in that class.' : 'Enrollment failed: '.$ex->getMessage();
    }
}

$stmt = $pdo->prepare('SELECT c.ClassID, c.ClassName, c.CourseName, c.RoomNumber,
        c.ScheduleDay, c.StartTime, c.EndTime, c.Semester, c.AcademicYear,
        CONCAT(i.FirstName," ",i.LastName) AS InstructorName
     FROM classes c LEFT JOIN instructors i ON i.InstructorID = c.InstructorID
     WHERE c.ClassID NOT IN (SELECT ClassID FROM class_enrollment WHERE StudentID = ?)
     ORDER BY c.ClassName');
$stmt->execute([$studentId]); $available = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT c.ClassID, c.ClassName, c.CourseName, ce.EnrollmentDate, ce.Status
     FROM class_enrollment ce JOIN classes c ON c.ClassID = ce.ClassID
     WHERE ce.StudentID = ? ORDER BY c.ClassName');
$stmt->execute([$studentId]); $enrolled = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Enroll in a Class</title>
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
    .container{max-width:1150px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:14px;font-weight:800;}
    h2{font-size:1.15rem;color:var(--primary);margin-bottom:14px;padding-bottom:10px;
        border-bottom:2px solid var(--light);font-weight:700;}
    .alert{padding:14px 18px;border-radius:12px;margin-bottom:18px;font-size:.92rem;
        border-left:4px solid transparent;font-weight:500;animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}
    .alert-success{background:#f0fdf4;color:#166534;border-color:#16a34a;}
    .alert-error{background:#fef2f2;color:#991b1b;border-color:#dc2626;}
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #f0f4f8;font-size:.9rem;}
    th{background:#f8fafc;color:var(--primary);font-weight:700;font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#f9fdfd;}
    .btn{padding:9px 18px;background:linear-gradient(135deg,var(--accent),#0d9488);color:#fff;
        border-radius:10px;font-size:.82rem;font-weight:700;border:none;cursor:pointer;transition:all .2s;}
    .btn:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(20,184,166,.4);}
    .muted{color:#94a3b8;font-size:.9rem;}
    .tag{display:inline-block;padding:4px 10px;border-radius:12px;
        font-size:.72rem;font-weight:700;background:#dcfce7;color:#166534;}
    @media(max-width:700px){table{font-size:.82rem;}th,td{padding:10px 8px;}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🎓 Attendance System — Student</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="classes.php">Classes</a>
        <a href="history.php">History</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">⚠️ <?= $e($err) ?></div><?php endif; ?>

    <div class="card">
        <h1>📚 Available Classes</h1>
        <?php if (!$available): ?>
            <p class="muted">You are enrolled in every available class. 🎉</p>
        <?php else: ?>
            <table>
                <tr><th>Class</th><th>Course</th><th>Instructor</th><th>Schedule</th><th>Room</th><th>Action</th></tr>
                <?php foreach ($available as $c): ?>
                    <tr>
                        <td><strong><?= $e($c['ClassName']) ?></strong></td>
                        <td><?= $e($c['CourseName']) ?></td>
                        <td><?= $e($c['InstructorName'] ?? '—') ?></td>
                        <td><?= $e($c['ScheduleDay']) ?><br><small style="color:#94a3b8;"><?= $e(substr((string)$c['StartTime'],0,5)) ?>–<?= $e(substr((string)$c['EndTime'],0,5)) ?></small></td>
                        <td><?= $e($c['RoomNumber'] ?? '—') ?></td>
                        <td>
                            <form method="post" style="display:inline;" onsubmit="return enrollClick(this)">
                                <input type="hidden" name="class_id" value="<?= (int)$c['ClassID'] ?>">
                                <button type="submit" class="btn">Enroll</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>✅ My Enrollments</h2>
        <?php if (!$enrolled): ?>
            <p class="muted">You haven't enrolled in any class yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Class</th><th>Course</th><th>Enrolled On</th><th>Status</th></tr>
                <?php foreach ($enrolled as $en): ?>
                    <tr>
                        <td><strong><?= $e($en['ClassName']) ?></strong></td>
                        <td><?= $e($en['CourseName']) ?></td>
                        <td><?= $e($en['EnrollmentDate']) ?></td>
                        <td><span class="tag"><?= $e($en['Status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
<script>
function enrollClick(form) {
    const btn = form.querySelector('button');
    btn.textContent = 'Enrolling...';
    btn.disabled = true;
    return true;
}
</script>
</body>
</html>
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
$classId = isset($_GET['class']) ? (int)$_GET['class'] : 0;
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$stmt = $pdo->prepare('SELECT ClassID, ClassName, CourseName FROM classes WHERE InstructorID = ? ORDER BY ClassName');
$stmt->execute([$instructorId]); $myClasses = $stmt->fetchAll();
if ($classId === 0 && $myClasses) $classId = (int)$myClasses[0]['ClassID'];
$selected = null;
foreach ($myClasses as $c) if ((int)$c['ClassID'] === $classId) $selected = $c;

$studentStats = [];
$totalStudents = $totalRecords = $totalPresent = $overallPct = 0;
if ($selected) {
    $stmt = $pdo->prepare("SELECT s.StudentID, CONCAT(s.FirstName,' ',s.LastName) AS StudentName, s.GradeLevel,
            COUNT(ar.RecordID) AS total,
            COALESCE(SUM(ar.Status='Present'),0) AS present,
            COALESCE(SUM(ar.Status='Absent'),0)  AS absent,
            COALESCE(SUM(ar.Status='Late'),0)    AS late,
            COALESCE(SUM(ar.Status='Excused'),0) AS excused
         FROM class_enrollment ce
         JOIN students s ON s.StudentID = ce.StudentID
         LEFT JOIN attendance_records ar ON ar.StudentID = ce.StudentID AND ar.ClassID = ce.ClassID
         WHERE ce.ClassID = ?
         GROUP BY s.StudentID, s.FirstName, s.LastName, s.GradeLevel
         ORDER BY s.LastName, s.FirstName");
    $stmt->execute([$classId]); $studentStats = $stmt->fetchAll();
    $totalStudents = count($studentStats);
    $totalRecords = array_sum(array_column($studentStats, 'total'));
    $totalPresent = array_sum(array_column($studentStats, 'present'));
    $overallPct = $totalRecords > 0 ? round(100 * $totalPresent / $totalRecords, 1) : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Reports</title>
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
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:14px;font-weight:800;}
    .class-select{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-bottom:16px;}
    .class-select label{display:block;font-weight:600;font-size:.85rem;color:var(--primary);margin-bottom:6px;}
    .class-select select{padding:11px 16px;border:2px solid #e2e8f0;border-radius:10px;
        font-size:.92rem;background:#f8fafc;transition:all .2s;}
    .class-select select:focus{outline:none;border-color:var(--accent);background:#fff;}
    .class-select button{padding:11px 24px;background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;border:none;border-radius:10px;cursor:pointer;font-size:.92rem;font-weight:700;
        box-shadow:0 3px 10px rgba(234,88,12,.3);transition:all .2s;}
    .class-select button:hover{transform:translateY(-1px);}
    .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;}
    .stat{background:linear-gradient(135deg,var(--light),#ffedd5);border-radius:12px;padding:20px;
        text-align:center;border-left:4px solid var(--accent);}
    .stat .num{font-size:1.7rem;font-weight:800;color:var(--primary);}
    .stat .lbl{font-size:.75rem;color:#6b7a90;text-transform:uppercase;margin-top:4px;font-weight:600;}
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:12px 10px;text-align:left;border-bottom:1px solid #f1f5f9;font-size:.9rem;}
    th{background:var(--light);color:var(--primary);font-weight:700;font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#fffbf5;}
    .bar{background:#ffedd5;height:8px;border-radius:4px;overflow:hidden;margin-top:4px;}
    .bar > span{display:block;height:100%;background:linear-gradient(90deg,var(--accent),var(--primary));
        transition:width 1s ease;}
    .pct-good{color:#16a34a;font-weight:700;}
    .pct-mid{color:#f59e0b;font-weight:700;}
    .pct-low{color:#dc2626;font-weight:700;}
    .muted{color:#94a3b8;font-size:.9rem;padding:12px 0;}
    @media(max-width:780px){.stats{grid-template-columns:repeat(2,1fr);}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🧑‍🏫 Attendance System — Instructor</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="classes.php">Classes</a>
        <a href="session_codes.php">Codes</a>
        <a href="reports.php" class="active">Reports</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h1>📊 Attendance Reports</h1>
        <?php if (!$myClasses): ?>
            <p class="muted">You have no classes assigned yet.</p>
        <?php else: ?>
            <form method="get" class="class-select">
                <div>
                    <label>Class</label>
                    <select name="class">
                        <?php foreach ($myClasses as $c): ?>
                            <option value="<?= (int)$c['ClassID'] ?>" <?= (int)$c['ClassID'] === $classId ? 'selected' : '' ?>>
                                <?= $e($c['ClassName']) ?> — <?= $e($c['CourseName']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit">View Report</button>
            </form>

            <div class="stats">
                <div class="stat"><div class="num"><?= $totalStudents ?></div><div class="lbl">Students</div></div>
                <div class="stat"><div class="num"><?= $totalRecords ?></div><div class="lbl">Records</div></div>
                <div class="stat"><div class="num"><?= $totalPresent ?></div><div class="lbl">Present</div></div>
                <div class="stat"><div class="num"><?= $overallPct ?>%</div><div class="lbl">Class Rate</div></div>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($selected): ?>
        <div class="card">
            <h1>👥 Per-Student Attendance</h1>
            <?php if (!$studentStats): ?>
                <p class="muted">No students enrolled.</p>
            <?php else: ?>
                <table>
                    <tr><th>#</th><th>Student</th><th>Grade</th><th>Total</th><th>Present</th><th>Absent</th><th>Late</th><th>Excused</th><th>Rate</th></tr>
                    <?php foreach ($studentStats as $i => $s):
                        $pct = $s['total'] > 0 ? round(100 * $s['present'] / $s['total'], 1) : 0;
                        $cls = $pct >= 80 ? 'pct-good' : ($pct >= 60 ? 'pct-mid' : 'pct-low');
                    ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><strong><?= $e($s['StudentName']) ?></strong></td>
                            <td><?= $e($s['GradeLevel'] ?? '—') ?></td>
                            <td><?= (int)$s['total'] ?></td>
                            <td><?= (int)$s['present'] ?></td>
                            <td><?= (int)$s['absent'] ?></td>
                            <td><?= (int)$s['late'] ?></td>
                            <td><?= (int)$s['excused'] ?></td>
                            <td style="min-width:140px;">
                                <span class="<?= $cls ?>"><?= $pct ?>%</span>
                                <div class="bar"><span style="width:<?= $pct ?>%"></span></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
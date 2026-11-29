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

$classFilter  = isset($_GET['class'])  ? (int)$_GET['class']  : 0;
$statusFilter = $_GET['status'] ?? '';

$sql = 'SELECT ar.Date, ar.CheckInTime, ar.Status, ar.Method, ar.Remarks,
               c.ClassID, c.ClassName, c.CourseName
        FROM attendance_records ar JOIN classes c ON c.ClassID = ar.ClassID
        WHERE ar.StudentID = ?';
$params = [$studentId];
if ($classFilter > 0) { $sql .= ' AND ar.ClassID = ?'; $params[] = $classFilter; }
if (in_array($statusFilter, ['Present','Absent','Late','Excused'], true)) {
    $sql .= ' AND ar.Status = ?'; $params[] = $statusFilter;
}
$sql .= ' ORDER BY ar.Date DESC, ar.CheckInTime DESC LIMIT 200';
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$records = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT c.ClassID, c.ClassName FROM class_enrollment ce
                       JOIN classes c ON c.ClassID = ce.ClassID
                       WHERE ce.StudentID = ? ORDER BY c.ClassName');
$stmt->execute([$studentId]); $allClasses = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Attendance History</title>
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
    .container{max-width:1100px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:14px;font-weight:800;}
    .filters{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-bottom:16px;}
    .filters label{display:block;font-weight:600;font-size:.82rem;color:var(--primary);margin-bottom:6px;}
    .filters select{padding:10px 14px;border:2px solid #e2e8f0;border-radius:10px;font-size:.9rem;background:#f8fafc;}
    .filters select:focus{outline:none;border-color:var(--accent);background:#fff;}
    .filters button{padding:10px 20px;background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;border:none;border-radius:10px;cursor:pointer;font-size:.9rem;font-weight:700;transition:all .2s;}
    .filters button:hover{transform:translateY(-1px);}
    .filters .reset{padding:10px 14px;color:var(--primary);font-weight:600;text-decoration:none;align-self:flex-end;}
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #f0f4f8;font-size:.9rem;}
    th{background:#f8fafc;color:var(--primary);font-weight:700;font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#f9fdfd;}
    .badge{display:inline-block;padding:4px 12px;border-radius:14px;font-size:.74rem;font-weight:700;}
    .badge-present{background:#dcfce7;color:#166534;}
    .badge-absent{background:#fee2e2;color:#991b1b;}
    .badge-late{background:#fef3c7;color:#92400e;}
    .badge-excused{background:#dbeafe;color:#1e40af;}
    .muted{color:#94a3b8;font-size:.9rem;padding:12px 0;}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🎓 Attendance System — Student</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="classes.php">Classes</a>
        <a href="notifications.php">Alerts</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h1>🕒 Full Attendance History</h1>
        <form method="get" class="filters">
            <div>
                <label>Class</label>
                <select name="class">
                    <option value="">All Classes</option>
                    <?php foreach ($allClasses as $c): ?>
                        <option value="<?= (int)$c['ClassID'] ?>" <?= $classFilter === (int)$c['ClassID'] ? 'selected' : '' ?>>
                            <?= $e($c['ClassName']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Status</label>
                <select name="status">
                    <option value="">All</option>
                    <?php foreach (['Present','Absent','Late','Excused'] as $s): ?>
                        <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit">Filter</button>
            <a href="history.php" class="reset">Reset</a>
        </form>

        <?php if (!$records): ?>
            <p class="muted">No attendance records match your filter.</p>
        <?php else: ?>
            <p class="muted">Showing <?= count($records) ?> most recent records.</p>
            <table>
                <tr><th>Date</th><th>Class</th><th>Check-In</th><th>Method</th><th>Status</th><th>Remarks</th></tr>
                <?php foreach ($records as $r): ?>
                    <tr>
                        <td><?= $e($r['Date']) ?></td>
                        <td><strong><?= $e($r['ClassName']) ?></strong><br><small style="color:#94a3b8;"><?= $e($r['CourseName']) ?></small></td>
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
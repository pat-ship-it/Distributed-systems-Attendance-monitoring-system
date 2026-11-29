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

$logs = $pdo->query(
    'SELECT LogID, Action, TableAffected, RecordID, OldValue, NewValue, Timestamp, IPAddress
     FROM audit_logs ORDER BY LogID DESC LIMIT 200'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Audit Logs</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#1e293b;--accent:#334155;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;background:#f1f5f9;color:#222;min-height:100vh;}
    .navbar{display:flex;justify-content:space-between;align-items:center;
        background:linear-gradient(135deg,#0f172a,var(--primary));color:#fff;padding:16px 30px;
        box-shadow:0 4px 14px rgba(15,23,42,.4);flex-wrap:wrap;gap:10px;}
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
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:11px 10px;text-align:left;border-bottom:1px solid #f1f5f9;font-size:.85rem;}
    th{background:#f8fafc;color:var(--primary);font-weight:700;font-size:.76rem;text-transform:uppercase;}
    tr:hover td{background:#f8fafc;}
    .badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:.7rem;font-weight:700;}
    .badge-insert{background:#dcfce7;color:#166534;}
    .badge-update{background:#fef3c7;color:#92400e;}
    .badge-delete{background:#fee2e2;color:#991b1b;}
    .muted{color:#94a3b8;font-size:.9rem;padding:12px 0;}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🛡️ Attendance System — Admin</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_instructors.php">Instructors</a>
        <a href="manage_students.php">Students</a>
        <a href="manage_classes.php">Classes</a>
        <a href="audit_logs.php" class="active">Audit</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h1>📜 Audit Logs</h1>
        <?php if (!$logs): ?>
            <p class="muted">No audit log entries yet. (Audit triggers need to be wired up in the DB.)</p>
        <?php else: ?>
            <table>
                <tr><th>ID</th><th>Action</th><th>Table</th><th>Record</th><th>Old</th><th>New</th><th>Timestamp</th><th>IP</th></tr>
                <?php foreach ($logs as $l):
                    $action = strtoupper($l['Action'] ?? '');
                    $cls = str_starts_with($action, 'INSERT') ? 'badge-insert'
                         : (str_starts_with($action, 'UPDATE') ? 'badge-update' : 'badge-delete');
                ?>
                    <tr>
                        <td><?= (int)$l['LogID'] ?></td>
                        <td><span class="badge <?= $cls ?>"><?= $e($l['Action']) ?></span></td>
                        <td><?= $e($l['TableAffected'] ?? '—') ?></td>
                        <td><?= (int)$l['RecordID'] ?></td>
                        <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= $e($l['OldValue'] ?? '—') ?></td>
                        <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= $e($l['NewValue'] ?? '—') ?></td>
                        <td><?= $e($l['Timestamp']) ?></td>
                        <td><?= $e($l['IPAddress'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
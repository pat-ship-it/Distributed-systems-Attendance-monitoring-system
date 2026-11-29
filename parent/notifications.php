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
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$stmt = $pdo->prepare(
    'SELECT n.Date, n.NotificationType, n.NotificationText, n.DeliveryMethod, n.DeliveryStatus,
            CONCAT(s.FirstName," ",s.LastName) AS StudentName, c.ClassName
     FROM notifications n
     JOIN students s ON s.StudentID = n.StudentID
     JOIN classes c ON c.ClassID = n.ClassID
     WHERE n.ParentID = ? ORDER BY n.Date DESC LIMIT 100');
$stmt->execute([$parentId]); $notifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>My Notifications</title>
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
    .container{max-width:1000px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:14px;font-weight:800;}
    .notif{border-left:4px solid var(--accent);background:#faf5ff;padding:16px 18px;
        border-radius:12px;margin-bottom:14px;transition:all .2s;}
    .notif:hover{transform:translateX(4px);box-shadow:0 4px 12px rgba(0,0,0,.06);}
    .notif.absent{border-left-color:#dc2626;background:#fef2f2;}
    .notif.late{border-left-color:#f59e0b;background:#fffbeb;}
    .notif-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;}
    .notif-type{font-weight:800;font-size:.95rem;text-transform:uppercase;}
    .notif.absent .notif-type{color:#991b1b;}
    .notif.late .notif-type{color:#92400e;}
    .notif-date{font-size:.82rem;color:#94a3b8;}
    .notif-text{font-size:.92rem;color:#334155;margin:8px 0;}
    .notif-meta{font-size:.8rem;color:#94a3b8;}
    .muted{color:#94a3b8;font-size:.9rem;padding:12px 0;}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">👨‍👩‍👧 Attendance System — Parent</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h1>🔔 My Notifications</h1>
        <p class="muted">All alerts about your child(ren).</p>
        <?php if (!$notifications): ?>
            <p class="muted">No notifications yet. Great attendance! 🎉</p>
        <?php else: ?>
            <?php foreach ($notifications as $n):
                $cls = strtolower($n['NotificationType']) === 'absent' ? 'absent'
                     : (strtolower($n['NotificationType']) === 'late' ? 'late' : '');
            ?>
                <div class="notif <?= $cls ?>">
                    <div class="notif-top">
                        <span class="notif-type"><?= $e($n['NotificationType']) ?></span>
                        <span class="notif-date"><?= $e($n['Date']) ?></span>
                    </div>
                    <div class="notif-text"><?= $e($n['NotificationText']) ?></div>
                    <div class="notif-meta">
                        <?= $e($n['StudentName']) ?> · <?= $e($n['ClassName']) ?>
                        · via <?= $e($n['DeliveryMethod'] ?? 'SMS') ?>
                        · Status: <strong><?= $e($n['DeliveryStatus']) ?></strong>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
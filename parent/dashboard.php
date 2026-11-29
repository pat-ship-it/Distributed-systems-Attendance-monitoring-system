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

$stmt = $pdo->prepare('SELECT * FROM parents_guardians WHERE ParentID = ?');
$stmt->execute([$parentId]); $parent = $stmt->fetch() ?: [];

$stmt = $pdo->prepare(
    'SELECT s.StudentID, s.FirstName, s.LastName, s.GradeLevel, s.Email,
            spr.IsPrimaryContact,
            (SELECT COUNT(*) FROM attendance_records ar WHERE ar.StudentID = s.StudentID) AS total,
            (SELECT COALESCE(SUM(Status="Present"),0) FROM attendance_records ar WHERE ar.StudentID = s.StudentID) AS present,
            (SELECT COALESCE(SUM(Status="Absent"),0) FROM attendance_records ar WHERE ar.StudentID = s.StudentID) AS absent
     FROM student_parent_relationship spr
     JOIN students s ON s.StudentID = spr.StudentID
     WHERE spr.ParentID = ? ORDER BY s.FirstName');
$stmt->execute([$parentId]); $children = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT n.Date, n.NotificationType, n.NotificationText, n.DeliveryMethod, n.DeliveryStatus,
            CONCAT(s.FirstName," ",s.LastName) AS StudentName, c.ClassName
     FROM notifications n
     JOIN students s ON s.StudentID = n.StudentID
     JOIN classes c ON c.ClassID = n.ClassID
     WHERE n.ParentID = ? ORDER BY n.Date DESC LIMIT 10');
$stmt->execute([$parentId]); $notifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Parent Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#6d28d9;--accent:#7c3aed;--light:#faf5ff;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;background:#f4f6fa;color:#222;min-height:100vh;}
    .navbar{display:flex;justify-content:space-between;align-items:center;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;padding:16px 30px;
        box-shadow:0 4px 14px rgba(109,40,217,.25);flex-wrap:wrap;gap:10px;}
    .brand{font-weight:800;font-size:1.15rem;}
    .nav-right{display:flex;gap:8px;align-items:center;flex-wrap:wrap;}
    .user-tag{font-size:.88rem;opacity:.95;padding-right:10px;border-right:1px solid rgba(255,255,255,.3);}
    .nav-right a{color:#fff;text-decoration:none;padding:8px 14px;
        border:1px solid rgba(255,255,255,.35);border-radius:8px;font-size:.82rem;font-weight:600;
        background:rgba(255,255,255,.08);transition:all .2s;}
    .nav-right a:hover{background:rgba(255,255,255,.22);transform:translateY(-1px);}
    .nav-right a.logout{border-color:#fca5a5;background:rgba(248,113,113,.25);}
    .nav-right a.logout:hover{background:#ef4444;}
    .container{max-width:1200px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);
        margin-bottom:22px;animation:fadeIn .5s ease;}
    @keyframes fadeIn{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);}}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:6px;font-weight:800;}
    h2{font-size:1.15rem;color:var(--primary);margin-bottom:16px;padding-bottom:10px;
        border-bottom:2px solid var(--light);font-weight:700;}
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:18px;}
    .child-card{background:linear-gradient(135deg,#faf5ff,#f3e8ff);border-radius:14px;padding:22px;
        border-left:5px solid var(--accent);transition:all .3s;}
    .child-card:hover{transform:translateY(-4px);box-shadow:0 10px 24px rgba(124,58,237,.2);}
    .child-card h3{color:var(--primary);font-size:1.1rem;margin-bottom:4px;font-weight:800;}
    .child-card .grade{color:#94a3b8;font-size:.88rem;margin-bottom:14px;}
    .child-card .row{display:flex;justify-content:space-between;font-size:.85rem;padding:5px 0;color:#475569;}
    .child-card .row strong{color:#1e293b;font-weight:600;}
    .bar{background:#e2e8f0;height:8px;border-radius:4px;overflow:hidden;margin-top:10px;}
    .bar > span{display:block;height:100%;background:linear-gradient(90deg,var(--accent),var(--primary));
        transition:width 1s ease;}
    .stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:10px;}
    .stat{background:linear-gradient(135deg,#faf5ff,#f3e8ff);border-radius:10px;padding:14px;
        text-align:center;border-left:4px solid var(--accent);}
    .stat .num{font-size:1.5rem;font-weight:800;color:var(--primary);}
    .stat .lbl{font-size:.72rem;color:#6b7a90;text-transform:uppercase;margin-top:2px;font-weight:600;}
    .notif{border-left:4px solid var(--accent);background:#faf5ff;padding:14px 16px;
        border-radius:10px;margin-bottom:12px;}
    .notif.absent{border-left-color:#dc2626;background:#fef2f2;}
    .notif.late{border-left-color:#f59e0b;background:#fffbeb;}
    .notif-top{display:flex;justify-content:space-between;margin-bottom:6px;}
    .notif-type{font-weight:800;font-size:.85rem;text-transform:uppercase;}
    .notif.absent .notif-type{color:#991b1b;}
    .notif.late .notif-type{color:#92400e;}
    .notif-date{font-size:.78rem;color:#94a3b8;}
    .notif-text{font-size:.88rem;color:#334155;margin:6px 0;}
    .notif-meta{font-size:.75rem;color:#94a3b8;}
    .btn{display:inline-block;margin-top:14px;padding:9px 18px;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;border-radius:10px;
        text-decoration:none;font-size:.85rem;font-weight:700;box-shadow:0 3px 10px rgba(124,58,237,.3);
        transition:all .2s;}
    .btn:hover{transform:translateY(-2px);}
    .muted{color:#94a3b8;font-size:.9rem;padding:12px 0;}
    @media(max-width:700px){.stats{grid-template-columns:1fr;}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">👨‍👩‍👧 Attendance System — Parent</div>
    <div class="nav-right">
        <span class="user-tag">👤 <?= $e($_SESSION['full_name'] ?? $_SESSION['username']) ?></span>
        <a href="notifications.php">Alerts</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h1>Welcome, <?= $e($parent['FirstName'] ?? $_SESSION['username']) ?> 👋</h1>
        <p class="muted">Relationship: <strong><?= $e($parent['Relationship'] ?? '—') ?></strong> ·
            Preferred contact: <strong><?= $e($parent['PreferredContactMethod'] ?? 'SMS') ?></strong></p>
    </div>

    <div class="card">
        <h2>👶 My Children (<?= count($children) ?>)</h2>
        <?php if (!$children): ?>
            <p class="muted">No children linked yet. Contact the school administrator to link your account.</p>
        <?php else: ?>
            <div class="grid">
                <?php foreach ($children as $c):
                    $pct = $c['total'] > 0 ? round(100 * $c['present'] / $c['total'], 1) : 0;
                ?>
                    <div class="child-card">
                        <h3><?= $e($c['FirstName'].' '.$c['LastName']) ?></h3>
                        <div class="grade"><?= $e($c['GradeLevel'] ?? '—') ?>
                            <?= $c['IsPrimaryContact'] ? ' · ⭐ Primary' : '' ?></div>
                        <div class="row"><span>Email</span><strong><?= $e($c['Email'] ?? '—') ?></strong></div>
                        <div class="row"><span>Total Records</span><strong><?= (int)$c['total'] ?></strong></div>
                        <div class="row"><span>Present</span><strong><?= (int)$c['present'] ?></strong></div>
                        <div class="row"><span>Absent</span><strong><?= (int)$c['absent'] ?></strong></div>
                        <div class="row" style="margin-top:10px;"><span>Rate</span><strong><?= $pct ?>%</strong></div>
                        <div class="bar"><span style="width:<?= $pct ?>%"></span></div>
                        <a href="child_details.php?id=<?= (int)$c['StudentID'] ?>" class="btn">View Details →</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>🔔 Recent Notifications</h2>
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
                        · <?= $e($n['DeliveryStatus']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
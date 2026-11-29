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
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$msg=''; $err='';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'deactivate') {
    $codeId = (int)($_POST['code_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT sc.SessionCodeID FROM session_codes sc
                           JOIN classes c ON c.ClassID = sc.ClassID
                           WHERE sc.SessionCodeID = ? AND c.InstructorID = ?');
    $stmt->execute([$codeId, $instructorId]);
    if ($stmt->fetch()) {
        $pdo->prepare('UPDATE session_codes SET IsActive = 0 WHERE SessionCodeID = ?')->execute([$codeId]);
        $msg = 'Session code deactivated.';
    } else { $err = 'Session code not found or not yours.'; }
}

$stmt = $pdo->prepare('SELECT sc.SessionCodeID, sc.Code, sc.GeneratedAt, sc.ExpiresAt, sc.MaxUses, sc.IsActive,
        c.ClassName,
        (SELECT COUNT(*) FROM session_code_usage u WHERE u.SessionCodeID = sc.SessionCodeID) AS uses
     FROM session_codes sc JOIN classes c ON c.ClassID = sc.ClassID
     WHERE c.InstructorID = ? ORDER BY sc.GeneratedAt DESC LIMIT 100');
$stmt->execute([$instructorId]); $codes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Session Codes</title>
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
    .container{max-width:1150px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:14px;font-weight:800;}
    .alert{padding:14px 18px;border-radius:12px;margin-bottom:18px;font-size:.92rem;
        border-left:4px solid transparent;animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}
    .alert-success{background:#f0fdf4;color:#166534;border-color:#16a34a;}
    .alert-error{background:#fef2f2;color:#991b1b;border-color:#dc2626;}
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:12px 10px;text-align:left;border-bottom:1px solid #f1f5f9;font-size:.9rem;}
    th{background:var(--light);color:var(--primary);font-weight:700;font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#fffbf5;}
    .btn{padding:7px 14px;background:#dc2626;color:#fff;border:none;border-radius:8px;
        cursor:pointer;font-size:.78rem;font-weight:700;transition:all .2s;}
    .btn:hover{transform:translateY(-1px);background:#b91c1c;}
    .btn-disabled{background:#e2e8f0;color:#94a3b8;cursor:not-allowed;}
    .tag{display:inline-block;padding:4px 12px;border-radius:14px;font-size:.72rem;font-weight:700;}
    .tag-live{background:#dcfce7;color:#166534;}
    .tag-expired{background:#fee2e2;color:#991b1b;}
    .tag-inactive{background:#e2e8f0;color:#475569;}
    .muted{color:#94a3b8;font-size:.9rem;padding:12px 0;}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🧑‍🏫 Attendance System — Instructor</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="classes.php">Classes</a>
        <a href="session_codes.php" class="active">Codes</a>
        <a href="reports.php">Reports</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">⚠️ <?= $e($err) ?></div><?php endif; ?>

    <div class="card">
        <h1>🔑 All Session Codes</h1>
        <?php if (!$codes): ?>
            <p class="muted">No session codes generated yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Class</th><th>Code</th><th>Generated</th><th>Expires</th><th>Uses</th><th>Status</th><th>Action</th></tr>
                <?php foreach ($codes as $sc):
                    $expired = strtotime($sc['ExpiresAt']) < time();
                    $status = !$sc['IsActive'] ? 'Inactive' : ($expired ? 'Expired' : 'Active');
                    $cls = $status === 'Active' ? 'tag-live' : ($status === 'Expired' ? 'tag-expired' : 'tag-inactive');
                ?>
                    <tr>
                        <td><strong><?= $e($sc['ClassName']) ?></strong></td>
                        <td style="font-family:'Courier New',monospace;font-weight:700;
                            letter-spacing:2px;color:var(--primary);"><?= $e($sc['Code']) ?></td>
                        <td><?= $e($sc['GeneratedAt']) ?></td>
                        <td><?= $e($sc['ExpiresAt']) ?></td>
                        <td><?= (int)$sc['uses'] ?> / <?= (int)$sc['MaxUses'] ?></td>
                        <td><span class="tag <?= $cls ?>"><?= $status ?></span></td>
                        <td>
                            <?php if ($sc['IsActive'] && !$expired): ?>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Deactivate this code?')">
                                    <input type="hidden" name="action" value="deactivate">
                                    <input type="hidden" name="code_id" value="<?= (int)$sc['SessionCodeID'] ?>">
                                    <button class="btn" type="submit">Deactivate</button>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-disabled" disabled>—</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
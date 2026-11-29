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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cur = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    $cnf = $_POST['confirm'] ?? '';
    if ($cur === '' || $new === '' || $cnf === '') $err = 'Please fill in all fields.';
    elseif (strlen($new) < 6) $err = 'New password must be at least 6 characters.';
    elseif ($new !== $cnf) $err = 'New passwords do not match.';
    else {
        $stmt = $pdo->prepare('SELECT PasswordHash FROM instructors WHERE InstructorID = ?');
        $stmt->execute([$instructorId]);
        $hash = $stmt->fetchColumn();
        if (!$hash || !password_verify($cur, $hash)) $err = 'Current password is incorrect.';
        else {
            $pdo->prepare('UPDATE instructors SET PasswordHash = ? WHERE InstructorID = ?')
                ->execute([password_hash($new, PASSWORD_BCRYPT), $instructorId]);
            $msg = 'Password changed successfully.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Change Password</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#c2410c;--accent:#ea580c;}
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
    .container{max-width:520px;margin:40px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:34px;box-shadow:0 2px 10px rgba(0,0,0,.05);}
    h1{font-size:1.4rem;color:var(--primary);margin-bottom:18px;text-align:center;font-weight:800;}
    label{display:block;margin-top:14px;font-weight:600;font-size:.86rem;color:var(--primary);}
    input{width:100%;padding:12px 13px;margin-top:6px;border:2px solid #e2e8f0;border-radius:10px;
        font-size:.95rem;background:#f8fafc;transition:all .2s;}
    input:focus{outline:none;border-color:var(--accent);background:#fff;
        box-shadow:0 0 0 4px rgba(234,88,12,.12);}
    button{width:100%;margin-top:24px;padding:13px;background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;border:none;border-radius:10px;cursor:pointer;font-size:1rem;font-weight:700;
        box-shadow:0 4px 14px rgba(234,88,12,.3);transition:all .2s;}
    button:hover{transform:translateY(-1px);}
    .alert{padding:14px 18px;border-radius:12px;margin-bottom:16px;font-size:.9rem;
        text-align:center;border-left:4px solid transparent;animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}
    .alert-success{background:#f0fdf4;color:#166534;border-color:#16a34a;}
    .alert-error{background:#fef2f2;color:#991b1b;border-color:#dc2626;}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🧑‍🏫 Attendance System — Instructor</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>
<div class="container">
    <div class="card">
        <h1>🔒 Change Password</h1>
        <?php if ($msg): ?><div class="alert alert-success">✅ <?= $e($msg) ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-error">⚠️ <?= $e($err) ?></div><?php endif; ?>
        <form method="post" novalidate onsubmit="return validate(this)">
            <label>Current Password</label>
            <input type="password" name="current" required>
            <label>New Password (min 6)</label>
            <input type="password" name="new" required minlength="6">
            <label>Confirm New Password</label>
            <input type="password" name="confirm" required minlength="6">
            <button type="submit">Update Password</button>
        </form>
    </div>
</div>
<script>
function validate(f) {
    if (f.new.value !== f.confirm.value) { alert('Passwords do not match'); return false; }
    if (f.new.value.length < 6) { alert('Password must be at least 6 characters'); return false; }
    return true;
}
</script>
</body>
</html>
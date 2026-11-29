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

$errors = [];
$old = ['first_name'=>'','last_name'=>'','username'=>'','email'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) $old[$k] = trim($_POST[$k] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if ($old['first_name'] === '') $errors[] = 'First name is required.';
    if ($old['last_name']  === '') $errors[] = 'Last name is required.';
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $old['username'])) $errors[] = 'Username must be 3-30 chars.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT 1 FROM admins WHERE Username = ? OR Email = ?');
        $stmt->execute([$old['username'], $old['email']]);
        if ($stmt->fetch()) $errors[] = 'Username or email already taken.';
    }
    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO admins (FirstName, LastName, Email, Username, PasswordHash)
                                   VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([
                $old['first_name'], $old['last_name'], $old['email'],
                $old['username'], password_hash($password, PASSWORD_BCRYPT),
            ]);
            $_SESSION['flash_success'] = 'Admin created! Please log in.';
            header('Location: login.php'); exit;
        } catch (Throwable $t) { $errors[] = 'Registration failed: '.$t->getMessage(); }
    }
}
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Admin Registration</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#1e293b;--accent:#334155;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;
        background:linear-gradient(135deg,#0f172a,var(--primary),var(--accent));
        min-height:100vh;padding:40px 20px;color:#222;}
    .card{background:#fff;border-radius:20px;padding:40px 36px;
        width:100%;max-width:540px;margin:0 auto;box-shadow:0 25px 60px rgba(0,0,0,.5);
        animation:slideUp .6s cubic-bezier(.4,0,.2,1);}
    @keyframes slideUp{from{opacity:0;transform:translateY(30px);}to{opacity:1;transform:translateY(0);}}
    .logo{text-align:center;font-size:2.8rem;margin-bottom:8px;}
    h1{text-align:center;color:var(--primary);font-size:1.55rem;margin-bottom:6px;font-weight:800;}
    .subtitle{text-align:center;color:#6b7a90;font-size:.88rem;margin-bottom:26px;}
    label{display:block;margin-top:14px;font-weight:600;font-size:.85rem;color:var(--primary);}
    input{width:100%;padding:11px 13px;margin-top:6px;border:2px solid #e2e8f0;border-radius:12px;
        font-size:.94rem;background:#f8fafc;transition:all .2s;}
    input:focus{outline:none;border-color:var(--accent);background:#fff;
        box-shadow:0 0 0 4px rgba(51,65,85,.12);}
    button{width:100%;margin-top:26px;padding:14px;background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;border:none;border-radius:12px;cursor:pointer;font-size:1rem;font-weight:700;
        box-shadow:0 4px 14px rgba(30,41,59,.4);transition:all .2s;}
    button:hover{transform:translateY(-2px);}
    .alert{padding:12px 16px;border-radius:12px;margin-bottom:10px;font-size:.86rem;
        background:#fef2f2;color:#991b1b;border-left:4px solid #dc2626;animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}
    .row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
    .note{background:#f1f5f9;color:var(--primary);padding:10px 14px;border-radius:10px;
        font-size:.82rem;margin-bottom:14px;border-left:4px solid var(--accent);}
    .hint{text-align:center;margin-top:18px;font-size:.85rem;color:#94a3b8;}
    .hint a{color:var(--primary);font-weight:600;text-decoration:none;}
    @media(max-width:520px){.row{grid-template-columns:1fr;}}
</style>
</head>
<body>
<div class="card">
    <div class="logo">🛡️</div>
    <h1>Create Admin Account</h1>
    <p class="subtitle">Setup — usually run once</p>
    <div class="note">🔒 If an admin already exists, you can delete this file from the server.</div>
    <?php foreach ($errors as $err): ?>
        <div class="alert">⚠️ <?= $e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" novalidate autocomplete="off" onsubmit="return validate(this)">
        <div class="row">
            <div><label>First Name *</label><input type="text" name="first_name" required value="<?= $e($old['first_name']) ?>" placeholder="Mercy"></div>
            <div><label>Last Name *</label><input type="text" name="last_name" required value="<?= $e($old['last_name']) ?>" placeholder="Achieng"></div>
        </div>
        <label>Username *</label>
        <input type="text" name="username" required pattern="[a-zA-Z0-9_]{3,30}" value="<?= $e($old['username']) ?>" placeholder="3-30 chars">
        <label>Email *</label>
        <input type="email" name="email" required value="<?= $e($old['email']) ?>" placeholder="admin@school.edu">
        <div class="row">
            <div><label>Password *</label><input type="password" name="password" required minlength="6"></div>
            <div><label>Confirm *</label><input type="password" name="confirm" required minlength="6"></div>
        </div>
        <button type="submit">Create Admin Account →</button>
        <p class="hint">Already have an account? <a href="login.php">Log in</a></p>
    </form>
</div>
<script>
function validate(f) {
    if (f.password.value !== f.confirm.value) { alert('Passwords do not match'); return false; }
    if (f.password.value.length < 6) { alert('Password must be at least 6 characters'); return false; }
    return true;
}
</script>
</body>
</html>
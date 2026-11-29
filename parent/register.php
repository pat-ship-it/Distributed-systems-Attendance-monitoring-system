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
$old = ['first_name'=>'','last_name'=>'','username'=>'','email'=>'','phone'=>'','relationship'=>'Guardian'];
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
        $stmt = $pdo->prepare('SELECT 1 FROM parents_guardians WHERE Username = ?');
        $stmt->execute([$old['username']]);
        if ($stmt->fetch()) $errors[] = 'Username already taken.';
    }
    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO parents_guardians
                (FirstName, LastName, Relationship, Email, Phone, Username, PasswordHash)
                VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $old['first_name'], $old['last_name'], $old['relationship'],
                $old['email'], $old['phone'] ?: null,
                $old['username'], password_hash($password, PASSWORD_BCRYPT),
            ]);
            $_SESSION['flash_success'] = 'Registration successful! Please log in.';
            header('Location: login.php'); exit;
        } catch (Throwable $t) { $errors[] = 'Registration failed: '.$t->getMessage(); }
    }
}
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Parent Registration</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#6d28d9;--accent:#7c3aed;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;
        background:linear-gradient(135deg,var(--primary),var(--accent),#a855f7);
        min-height:100vh;padding:40px 20px;color:#222;}
    .card{background:#fff;border-radius:20px;padding:40px 36px;
        width:100%;max-width:620px;margin:0 auto;box-shadow:0 25px 60px rgba(0,0,0,.35);
        animation:slideUp .6s cubic-bezier(.4,0,.2,1);}
    @keyframes slideUp{from{opacity:0;transform:translateY(30px);}to{opacity:1;transform:translateY(0);}}
    .logo{text-align:center;font-size:2.8rem;margin-bottom:8px;}
    h1{text-align:center;color:var(--primary);font-size:1.55rem;margin-bottom:6px;font-weight:800;}
    .subtitle{text-align:center;color:#6b7a90;font-size:.88rem;margin-bottom:26px;}
    label{display:block;margin-top:14px;font-weight:600;font-size:.85rem;color:var(--primary);}
    input,select{width:100%;padding:11px 13px;margin-top:6px;border:2px solid #e2e8f0;
        border-radius:12px;font-size:.94rem;background:#f8fafc;transition:all .2s;font-family:inherit;}
    input:focus,select:focus{outline:none;border-color:var(--accent);background:#fff;
        box-shadow:0 0 0 4px rgba(124,58,237,.12);}
    button{width:100%;margin-top:26px;padding:14px;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;border:none;
        border-radius:12px;cursor:pointer;font-size:1rem;font-weight:700;
        box-shadow:0 4px 14px rgba(124,58,237,.35);transition:all .2s;}
    button:hover{transform:translateY(-2px);}
    .alert{padding:12px 16px;border-radius:12px;margin-bottom:10px;font-size:.86rem;
        background:#fef2f2;color:#991b1b;border-left:4px solid #dc2626;animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}
    .row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
    .note{background:#faf5ff;color:var(--primary);padding:10px 14px;border-radius:10px;
        font-size:.82rem;margin-bottom:14px;border-left:4px solid var(--accent);}
    .hint{text-align:center;margin-top:18px;font-size:.85rem;color:#94a3b8;}
    .hint a{color:var(--primary);font-weight:600;text-decoration:none;}
    @media(max-width:520px){.row{grid-template-columns:1fr;}}
</style>
</head>
<body>
<div class="card">
    <div class="logo">👨‍👩‍👧</div>
    <h1>Parent Registration</h1>
    <p class="subtitle">Create your parent account</p>
    <div class="note">🔒 After registering, the school admin will link your account to your child(ren).</div>
    <?php foreach ($errors as $err): ?>
        <div class="alert">⚠️ <?= $e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" novalidate autocomplete="off" onsubmit="return validate(this)">
        <div class="row">
            <div><label>First Name *</label><input type="text" name="first_name" required value="<?= $e($old['first_name']) ?>" placeholder="Mary"></div>
            <div><label>Last Name *</label><input type="text" name="last_name" required value="<?= $e($old['last_name']) ?>" placeholder="Smith"></div>
        </div>
        <div class="row">
            <div><label>Relationship</label>
                <select name="relationship">
                    <option value="Mother" <?= $old['relationship']==='Mother'?'selected':'' ?>>Mother</option>
                    <option value="Father" <?= $old['relationship']==='Father'?'selected':'' ?>>Father</option>
                    <option value="Guardian" <?= $old['relationship']==='Guardian'?'selected':'' ?>>Guardian</option>
                </select></div>
            <div><label>Phone</label><input type="text" name="phone" value="<?= $e($old['phone']) ?>" placeholder="+256 700 000000"></div>
        </div>
        <label>Email *</label>
        <input type="email" name="email" required value="<?= $e($old['email']) ?>" placeholder="mary@gmail.com">
        <label>Username *</label>
        <input type="text" name="username" required pattern="[a-zA-Z0-9_]{3,30}" value="<?= $e($old['username']) ?>" placeholder="3-30 chars">
        <div class="row">
            <div><label>Password *</label><input type="password" name="password" required minlength="6" placeholder="min 6 chars"></div>
            <div><label>Confirm *</label><input type="password" name="confirm" required minlength="6" placeholder="retype"></div>
        </div>
        <button type="submit">Create Account →</button>
        <p class="hint">Already registered? <a href="login.php">Log in</a></p>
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
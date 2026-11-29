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

if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'Student') {
    header('Location: dashboard.php'); exit;
}
$error=''; $success = $_SESSION['flash_success'] ?? ''; unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') $error = 'Please fill in both fields.';
    else {
        $stmt = $pdo->prepare('SELECT StudentID, FirstName, LastName, Username, Email, PasswordHash, IsActive
                               FROM students WHERE Username = ? OR Email = ? LIMIT 1');
        $stmt->execute([$username, $username]);
        $u = $stmt->fetch();
        if (!$u || empty($u['PasswordHash']))                    $error = 'Invalid credentials.';
        elseif (isset($u['IsActive']) && !$u['IsActive'])        $error = 'Your account has been deactivated.';
        elseif (!password_verify($password, $u['PasswordHash'])) $error = 'Invalid credentials.';
        else {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$u['StudentID'];
            $_SESSION['username']  = $u['Username'] ?: $u['Email'];
            $_SESSION['full_name'] = $u['FirstName'].' '.$u['LastName'];
            $_SESSION['role']      = 'Student';
            $pdo->prepare('UPDATE students SET LastLogin = NOW() WHERE StudentID = ?')->execute([$u['StudentID']]);
            header('Location: dashboard.php'); exit;
        }
    }
}
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Student Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root {
        --primary: #0f766e;
        --accent: #14b8a6;
        --light: #e6fffa;
        --dark: #134e4a;
    }
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,-apple-system,'Segoe UI',Arial,sans-serif;
        background:linear-gradient(135deg,var(--primary) 0%,var(--accent) 50%,#5eead4 100%);
        min-height:100vh;display:flex;align-items:center;justify-content:center;
        padding:20px;color:#222;overflow:hidden;position:relative;}
    body::before, body::after {
        content:'';position:absolute;border-radius:50%;
        background:rgba(255,255,255,.08);animation:float 8s ease-in-out infinite;
    }
    body::before {width:400px;height:400px;top:-100px;right:-100px;}
    body::after {width:300px;height:300px;bottom:-80px;left:-80px;animation-delay:2s;}
    @keyframes float {
        0%,100%{transform:translateY(0) scale(1);}
        50%{transform:translateY(-20px) scale(1.05);}
    }
    .card{background:#fff;border-radius:20px;padding:44px 38px;
        width:100%;max-width:440px;box-shadow:0 25px 60px rgba(0,0,0,.35);
        animation:slideUp .6s cubic-bezier(.4,0,.2,1);position:relative;z-index:2;}
    @keyframes slideUp{from{opacity:0;transform:translateY(30px);}to{opacity:1;transform:translateY(0);}}
    .logo{text-align:center;font-size:3.2rem;margin-bottom:12px;
        animation:bounce 2s ease-in-out infinite;}
    @keyframes bounce{0%,100%{transform:translateY(0);}50%{transform:translateY(-6px);}}
    h1{text-align:center;color:var(--primary);font-size:1.65rem;margin-bottom:6px;font-weight:800;}
    .subtitle{text-align:center;color:#6b7a90;font-size:.9rem;margin-bottom:26px;}
    label{display:block;margin-top:16px;font-weight:600;font-size:.88rem;color:var(--primary);}
    .input-wrap{position:relative;margin-top:6px;}
    input{width:100%;padding:13px 44px 13px 14px;border:2px solid #e2e8f0;
        border-radius:12px;font-size:.95rem;transition:all .2s;background:#f8fafc;}
    input:focus{outline:none;border-color:var(--accent);background:#fff;
        box-shadow:0 0 0 4px rgba(20,184,166,.12);transform:translateY(-1px);}
    .toggle{position:absolute;right:12px;top:50%;transform:translateY(-50%);
        background:none;border:none;cursor:pointer;font-size:1.2rem;color:#64748b;padding:6px;transition:color .2s;}
    .toggle:hover{color:var(--primary);}
    button.submit{width:100%;margin-top:26px;padding:14px;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;border:none;
        border-radius:12px;cursor:pointer;font-size:1rem;font-weight:700;
        box-shadow:0 4px 14px rgba(20,184,166,.35);transition:all .2s;position:relative;}
    button.submit:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(20,184,166,.5);}
    button.submit:active{transform:translateY(0);}
    .btn-create{display:block;text-align:center;text-decoration:none;
        margin-top:16px;padding:12px;background:#fff;color:var(--primary);
        border:2px solid var(--primary);border-radius:12px;font-size:.95rem;font-weight:700;
        transition:all .2s;}
    .btn-create:hover{background:var(--primary);color:#fff;transform:translateY(-1px);}
    .divider{display:flex;align-items:center;gap:10px;margin:24px 0 16px;
        color:#94a3b8;font-size:.75rem;text-transform:uppercase;letter-spacing:1px;font-weight:600;}
    .divider::before,.divider::after{content:'';flex:1;height:1px;background:#e2e8f0;}
    .alert{padding:12px 16px;border-radius:12px;margin-bottom:16px;font-size:.88rem;
        display:flex;align-items:center;gap:8px;animation:slideDown .4s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}
    .alert-error{background:#fef2f2;color:#991b1b;border-left:4px solid #dc2626;}
    .alert-success{background:#f0fdf4;color:#166534;border-left:4px solid #16a34a;}
    .hint{text-align:center;margin-top:18px;font-size:.82rem;color:#94a3b8;}
</style>
</head>
<body>
<div class="card">
    <div class="logo">🎓</div>
    <h1>Student Login</h1>
    <p class="subtitle">Welcome back — sign in to continue</p>
    <?php if ($error): ?><div class="alert alert-error">⚠️ <?= $e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success">✅ <?= $e($success) ?></div><?php endif; ?>
    <form method="post" novalidate onsubmit="return validateForm(this)">
        <label>Username or Email</label>
        <div class="input-wrap">
            <input type="text" name="username" required autofocus
                   value="<?= $e($_POST['username'] ?? '') ?>" placeholder="e.g. ACE">
        </div>
        <label>Password</label>
        <div class="input-wrap">
            <input type="password" name="password" id="pwd" required placeholder="••••••••">
            <button type="button" class="toggle" onclick="togglePwd()" aria-label="Show password">👁️</button>
        </div>
        <button type="submit" class="submit">Log In →</button>
        <div class="divider">New here?</div>
        <a href="register.php" class="btn-create">➕ Create Student Account</a>
    </form>
    <p class="hint">Forgot password? Contact your administrator.</p>
</div>
<script>
function togglePwd(){
    const p = document.getElementById('pwd');
    p.type = p.type === 'password' ? 'text' : 'password';
    event.target.textContent = p.type === 'password' ? '👁️' : '🙈';
}
function validateForm(form) {
    const u = form.username.value.trim();
    const p = form.password.value;
    if (!u || !p) {
        showToast('Please fill in both fields.', 'error');
        return false;
    }
    const btn = form.querySelector('button.submit');
    btn.textContent = 'Signing in...';
    btn.disabled = true;
    return true;
}
function showToast(msg, type) {
    const el = document.createElement('div');
    el.className = 'alert alert-' + type;
    el.textContent = (type === 'error' ? '⚠️ ' : '✅ ') + msg;
    el.style.position = 'fixed';
    el.style.top = '20px';
    el.style.left = '50%';
    el.style.transform = 'translateX(-50%)';
    el.style.zIndex = '9999';
    el.style.maxWidth = '90%';
    document.body.appendChild(el);
    setTimeout(() => el.remove(), 3000);
}
</script>
</body>
</html>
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
$old = ['first_name'=>'','last_name'=>'','username'=>'','email'=>'','phone'=>'','grade'=>'','dob'=>'','gender'=>''];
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
        $stmt = $pdo->prepare('SELECT 1 FROM students WHERE Username = ? OR Email = ?');
        $stmt->execute([$old['username'], $old['email']]);
        if ($stmt->fetch()) $errors[] = 'Username or email already taken.';
    }
    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO students
                (FirstName, LastName, DateOfBirth, Gender, Email, Phone, GradeLevel,
                 EnrollmentDate, Username, PasswordHash)
                VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?)');
            $stmt->execute([
                $old['first_name'], $old['last_name'],
                $old['dob'] ?: null, $old['gender'] ?: null,
                $old['email'], $old['phone'] ?: null, $old['grade'] ?: null,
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
<meta charset="UTF-8"><title>Student Registration</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#0f766e;--accent:#14b8a6;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;
        background:linear-gradient(135deg,var(--primary),var(--accent),#5eead4);
        min-height:100vh;padding:40px 20px;color:#222;position:relative;overflow-x:hidden;}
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
        box-shadow:0 0 0 4px rgba(20,184,166,.12);}
    button{width:100%;margin-top:26px;padding:14px;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;border:none;
        border-radius:12px;cursor:pointer;font-size:1rem;font-weight:700;
        box-shadow:0 4px 14px rgba(20,184,166,.35);transition:all .2s;}
    button:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(20,184,166,.5);}
    .alert{padding:12px 16px;border-radius:12px;margin-bottom:10px;font-size:.86rem;
        background:#fef2f2;color:#991b1b;border-left:4px solid #dc2626;animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}
    .row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
    .pw-wrap{position:relative;}
    .pw-wrap .toggle{position:absolute;right:12px;top:50%;transform:translateY(-50%);
        background:none;border:none;cursor:pointer;font-size:1.1rem;color:#64748b;padding:6px;}
    .pw-wrap input{padding-right:44px;}
    .strength{height:4px;background:#e2e8f0;border-radius:2px;margin-top:6px;overflow:hidden;}
    .strength-bar{height:100%;width:0;background:#dc2626;transition:all .3s;}
    .hint{text-align:center;margin-top:18px;font-size:.85rem;color:#94a3b8;}
    .hint a{color:var(--primary);font-weight:600;text-decoration:none;}
    @media(max-width:520px){.row{grid-template-columns:1fr;}}
</style>
</head>
<body>
<div class="card">
    <div class="logo">📝</div>
    <h1>Student Registration</h1>
    <p class="subtitle">Create your account to get started</p>
    <?php foreach ($errors as $err): ?>
        <div class="alert">⚠️ <?= $e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" novalidate autocomplete="off" onsubmit="return submitForm(this)">
        <div class="row">
            <div><label>First Name *</label>
                <input type="text" name="first_name" required value="<?= $e($old['first_name']) ?>" placeholder="John"></div>
            <div><label>Last Name *</label>
                <input type="text" name="last_name" required value="<?= $e($old['last_name']) ?>" placeholder="Smith"></div>
        </div>
        <div class="row">
            <div><label>Date of Birth</label><input type="date" name="dob" value="<?= $e($old['dob']) ?>"></div>
            <div><label>Gender</label>
                <select name="gender">
                    <option value="">— Select —</option>
                    <option value="Male"   <?= $old['gender']==='Male'?'selected':'' ?>>Male</option>
                    <option value="Female" <?= $old['gender']==='Female'?'selected':'' ?>>Female</option>
                    <option value="Other"  <?= $old['gender']==='Other'?'selected':'' ?>>Other</option>
                </select></div>
        </div>
        <div class="row">
            <div><label>Grade Level</label><input type="text" name="grade" value="<?= $e($old['grade']) ?>" placeholder="e.g. Year One"></div>
            <div><label>Phone</label><input type="text" name="phone" value="<?= $e($old['phone']) ?>" placeholder="+256 700 000000"></div>
        </div>
        <label>Email *</label>
        <input type="email" name="email" required value="<?= $e($old['email']) ?>" placeholder="you@student.edu">
        <label>Username *</label>
        <input type="text" name="username" id="uname" required pattern="[a-zA-Z0-9_]{3,30}"
               value="<?= $e($old['username']) ?>" placeholder="3-30 chars">
        <div class="row">
            <div><label>Password *</label>
                <div class="pw-wrap">
                    <input type="password" name="password" id="p1" required minlength="6"
                           oninput="checkStrength(this.value)" placeholder="min 6 chars">
                    <button type="button" class="toggle" onclick="togglePw('p1')">👁️</button>
                </div>
                <div class="strength"><div class="strength-bar" id="bar"></div></div>
            </div>
            <div><label>Confirm *</label>
                <div class="pw-wrap">
                    <input type="password" name="confirm" id="p2" required minlength="6" placeholder="retype">
                    <button type="button" class="toggle" onclick="togglePw('p2')">👁️</button>
                </div>
            </div>
        </div>
        <button type="submit">Create Account →</button>
        <p class="hint">Already registered? <a href="login.php">Log in</a></p>
    </form>
</div>
<script>
function togglePw(id){
    const el = document.getElementById(id);
    el.type = el.type === 'password' ? 'text' : 'password';
    event.target.textContent = el.type === 'password' ? '👁️' : '🙈';
}
function checkStrength(v){
    const bar = document.getElementById('bar');
    let score = 0;
    if (v.length >= 6) score++;
    if (v.length >= 10) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;
    const colors = ['#dc2626','#f59e0b','#eab308','#22c55e','#16a34a'];
    const widths = ['20%','40%','60%','80%','100%'];
    bar.style.width = widths[Math.max(0, score-1)] || '0';
    bar.style.background = colors[Math.max(0, score-1)] || '#dc2626';
}
function submitForm(form){
    const p1 = form.password.value, p2 = form.confirm.value;
    if (p1 !== p2) { alert('Passwords do not match'); return false; }
    if (p1.length < 6) { alert('Password must be at least 6 characters'); return false; }
    const btn = form.querySelector('button[type=submit]');
    btn.textContent = 'Creating account...';
    btn.disabled = true;
    return true;
}
</script>
</body>
</html>
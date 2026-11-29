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
$msg=''; $err='';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $gender  = $_POST['gender'] ?? '';
    $dob     = $_POST['dob'] ?? '';
    try {
        $pdo->prepare('UPDATE students SET Phone = ?, Address = ?, Gender = ?, DateOfBirth = ?
                       WHERE StudentID = ?')
            ->execute([$phone ?: null, $address ?: null,
                       in_array($gender, ['Male','Female','Other'], true) ? $gender : null,
                       $dob ?: null, $studentId]);
        $msg = 'Profile updated successfully.';
    } catch (Throwable $t) { $err = 'Update failed: '.$t->getMessage(); }
}

$stmt = $pdo->prepare('SELECT * FROM students WHERE StudentID = ?');
$stmt->execute([$studentId]); $s = $stmt->fetch() ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>My Profile</title>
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
    .container{max-width:780px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:30px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:6px;font-weight:800;}
    h2{font-size:1.05rem;color:var(--primary);margin-top:22px;margin-bottom:10px;
        padding-bottom:6px;border-bottom:2px solid var(--light);}
    label{display:block;margin-top:14px;font-weight:600;font-size:.86rem;color:var(--primary);}
    input,select,textarea{width:100%;padding:11px 13px;margin-top:6px;border:2px solid #e2e8f0;
        border-radius:10px;font-size:.95rem;font-family:inherit;background:#f8fafc;transition:all .2s;}
    input:focus,select:focus,textarea:focus{outline:none;border-color:var(--accent);background:#fff;
        box-shadow:0 0 0 4px rgba(20,184,166,.12);}
    input[disabled]{background:#f1f5f9;color:#94a3b8;cursor:not-allowed;}
    button{margin-top:22px;padding:13px 32px;background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;border:none;border-radius:10px;cursor:pointer;font-size:.95rem;font-weight:700;
        box-shadow:0 4px 14px rgba(20,184,166,.3);transition:all .2s;}
    button:hover{transform:translateY(-1px);}
    .alert{padding:14px 18px;border-radius:12px;margin-bottom:16px;font-size:.92rem;
        border-left:4px solid transparent;animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}
    .alert-success{background:#f0fdf4;color:#166534;border-color:#16a34a;}
    .alert-error{background:#fef2f2;color:#991b1b;border-color:#dc2626;}
    .row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
    .muted{color:#94a3b8;font-size:.88rem;margin-top:6px;}
    .link-row{margin-top:18px;}
    .link-row a{color:var(--primary);font-weight:600;text-decoration:none;font-size:.92rem;}
    .link-row a:hover{text-decoration:underline;}
    @media(max-width:520px){.row{grid-template-columns:1fr;}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🎓 Attendance System — Student</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="change_password.php">Password</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">⚠️ <?= $e($err) ?></div><?php endif; ?>

    <div class="card">
        <h1>👤 My Profile</h1>
        <p class="muted">Fields marked 🔒 cannot be edited by you.</p>
        <form method="post">
            <h2>Account</h2>
            <div class="row">
                <div><label>Username 🔒</label>
                    <input type="text" value="<?= $e($s['Username'] ?? '—') ?>" disabled></div>
                <div><label>Email 🔒</label>
                    <input type="text" value="<?= $e($s['Email'] ?? '—') ?>" disabled></div>
            </div>
            <h2>Personal</h2>
            <div class="row">
                <div><label>First Name 🔒</label>
                    <input type="text" value="<?= $e($s['FirstName'] ?? '') ?>" disabled></div>
                <div><label>Last Name 🔒</label>
                    <input type="text" value="<?= $e($s['LastName'] ?? '') ?>" disabled></div>
            </div>
            <div class="row">
                <div><label>Date of Birth</label>
                    <input type="date" name="dob" value="<?= $e($s['DateOfBirth'] ?? '') ?>"></div>
                <div><label>Gender</label>
                    <select name="gender">
                        <option value="">— Select —</option>
                        <option value="Male"   <?= ($s['Gender'] ?? '')==='Male'   ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($s['Gender'] ?? '')==='Female' ? 'selected' : '' ?>>Female</option>
                        <option value="Other"  <?= ($s['Gender'] ?? '')==='Other'  ? 'selected' : '' ?>>Other</option>
                    </select></div>
            </div>
            <h2>Contact</h2>
            <label>Phone</label>
            <input type="text" name="phone" value="<?= $e($s['Phone'] ?? '') ?>" placeholder="+256 700 000000">
            <label>Address</label>
            <textarea name="address" rows="2" placeholder="Your address"><?= $e($s['Address'] ?? '') ?></textarea>
            <h2>Enrollment Info 🔒</h2>
            <div class="row">
                <div><label>Grade Level</label>
                    <input type="text" value="<?= $e($s['GradeLevel'] ?? '—') ?>" disabled></div>
                <div><label>Enrollment Date</label>
                    <input type="text" value="<?= $e($s['EnrollmentDate'] ?? '—') ?>" disabled></div>
            </div>
            <button type="submit">Save Changes</button>
        </form>
        <div class="link-row">
            <a href="change_password.php">🔒 Change Password →</a>
        </div>
    </div>
</div>
</body>
</html>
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
$msg=''; $err='';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)$_POST['instructor_id'];
    try {
        $pdo->prepare('UPDATE classes SET InstructorID = NULL WHERE InstructorID = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM instructors WHERE InstructorID = ?')->execute([$id]);
        $msg = 'Instructor deleted.';
    } catch (Throwable $t) { $err = 'Delete failed: '.$t->getMessage(); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $fn = trim($_POST['first_name'] ?? '');
    $ln = trim($_POST['last_name']  ?? '');
    $em = trim($_POST['email']      ?? '');
    $ph = trim($_POST['phone']      ?? '');
    $dp = trim($_POST['department'] ?? '');
    $un = trim($_POST['username']   ?? '');
    $pw = $_POST['password'] ?? '';

    if ($fn === '' || $ln === '' || $un === '' || $pw === '') $err = 'Name, username, password required.';
    elseif (!filter_var($em, FILTER_VALIDATE_EMAIL)) $err = 'Valid email required.';
    elseif (strlen($pw) < 6) $err = 'Password min 6 chars.';
    else {
        try {
            $stmt = $pdo->prepare('SELECT 1 FROM instructors WHERE Username = ? OR Email = ?');
            $stmt->execute([$un, $em]);
            if ($stmt->fetch()) $err = 'Username or email already taken.';
            else {
                $pdo->prepare('INSERT INTO instructors
                    (FirstName, LastName, Email, Phone, Department, Username, PasswordHash)
                    VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$fn, $ln, $em ?: null, $ph ?: null, $dp ?: null, $un,
                               password_hash($pw, PASSWORD_BCRYPT)]);
                $msg = "Instructor $fn $ln added.";
            }
        } catch (Throwable $t) { $err = 'Add failed: '.$t->getMessage(); }
    }
}

$instructors = $pdo->query(
    'SELECT i.InstructorID, i.FirstName, i.LastName, i.Email, i.Phone, i.Department,
            i.Username, i.IsActive, i.CreatedAt,
            (SELECT COUNT(*) FROM classes c WHERE c.InstructorID = i.InstructorID) AS class_count
     FROM instructors i ORDER BY i.LastName, i.FirstName'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Manage Instructors</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#1e293b;--accent:#334155;--light:#f1f5f9;}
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
    .container{max-width:1250px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:8px;font-weight:800;}
    h2{font-size:1.15rem;color:var(--primary);margin-bottom:16px;padding-bottom:10px;border-bottom:2px solid #e2e8f0;}
    label{display:block;margin-top:14px;font-weight:600;font-size:.85rem;color:var(--accent);}
    input{width:100%;padding:11px 13px;margin-top:6px;border:2px solid #e2e8f0;
        border-radius:10px;font-size:.94rem;background:#f8fafc;transition:all .2s;}
    input:focus{outline:none;border-color:var(--accent);background:#fff;
        box-shadow:0 0 0 4px rgba(51,65,85,.12);}
    button{padding:12px 26px;background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;border:none;
        border-radius:10px;cursor:pointer;font-size:.92rem;font-weight:700;margin-top:18px;
        box-shadow:0 3px 10px rgba(30,41,59,.3);transition:all .2s;}
    button:hover{transform:translateY(-2px);}
    .row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
    .row3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;}
    .alert{padding:14px 18px;border-radius:12px;margin-bottom:18px;font-size:.92rem;
        border-left:4px solid transparent;animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}
    .alert-success{background:#f0fdf4;color:#166534;border-color:#16a34a;}
    .alert-error{background:#fef2f2;color:#991b1b;border-color:#dc2626;}
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #f1f5f9;font-size:.9rem;}
    th{background:#f8fafc;color:var(--primary);font-weight:700;font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#f8fafc;}
    .btn-danger{padding:7px 14px;background:#dc2626;color:#fff;border:none;
        border-radius:8px;cursor:pointer;font-size:.78rem;font-weight:700;transition:all .2s;}
    .btn-danger:hover{transform:translateY(-1px);background:#b91c1c;}
    .badge{display:inline-block;padding:4px 10px;border-radius:14px;font-size:.72rem;font-weight:700;
        background:#dcfce7;color:#166534;}
    .badge-inactive{background:#fee2e2;color:#991b1b;}
    .muted{color:#94a3b8;font-size:.9rem;}
    @media(max-width:640px){.row,.row3{grid-template-columns:1fr;}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🛡️ Attendance System — Admin</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_instructors.php" class="active">Instructors</a>
        <a href="manage_students.php">Students</a>
        <a href="manage_classes.php">Classes</a>
        <a href="audit_logs.php">Audit</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">⚠️ <?= $e($err) ?></div><?php endif; ?>

    <div class="card" id="add">
        <h1>➕ Add Instructor</h1>
        <p class="muted">Create a new instructor account.</p>
        <form method="post" onsubmit="return validate(this)">
            <input type="hidden" name="action" value="add">
            <div class="row">
                <div><label>First Name *</label><input type="text" name="first_name" required placeholder="Jane"></div>
                <div><label>Last Name *</label><input type="text" name="last_name" required placeholder="Doe"></div>
            </div>
            <div class="row3">
                <div><label>Email</label><input type="email" name="email" placeholder="jane@school.edu"></div>
                <div><label>Phone</label><input type="text" name="phone" placeholder="+256 700 000000"></div>
                <div><label>Department</label><input type="text" name="department" placeholder="Science"></div>
            </div>
            <div class="row">
                <div><label>Username *</label><input type="text" name="username" required pattern="[a-zA-Z0-9_]{3,30}"></div>
                <div><label>Password *</label><input type="password" name="password" required minlength="6"></div>
            </div>
            <button type="submit">Add Instructor →</button>
        </form>
    </div>

    <div class="card">
        <h2>🧑‍🏫 All Instructors (<?= count($instructors) ?>)</h2>
        <?php if (!$instructors): ?>
            <p class="muted">No instructors yet. Add one above.</p>
        <?php else: ?>
            <table>
                <tr><th>ID</th><th>Name</th><th>Email</th><th>Department</th><th>Username</th><th>Classes</th><th>Status</th><th>Action</th></tr>
                <?php foreach ($instructors as $i): ?>
                    <tr>
                        <td><?= (int)$i['InstructorID'] ?></td>
                        <td><strong><?= $e($i['FirstName'].' '.$i['LastName']) ?></strong></td>
                        <td><?= $e($i['Email'] ?? '—') ?></td>
                        <td><?= $e($i['Department'] ?? '—') ?></td>
                        <td><?= $e($i['Username'] ?? '—') ?></td>
                        <td><?= (int)$i['class_count'] ?></td>
                        <td><span class="badge <?= $i['IsActive'] ? '' : 'badge-inactive' ?>"><?= $i['IsActive'] ? 'Active' : 'Inactive' ?></span></td>
                        <td>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Delete this instructor?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="instructor_id" value="<?= (int)$i['InstructorID'] ?>">
                                <button class="btn-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
<script>
function validate(f) {
    if (f.password.value.length < 6) { alert('Password must be at least 6 characters'); return false; }
    return true;
}
</script>
</body>
</html>
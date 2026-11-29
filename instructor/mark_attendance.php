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
$classId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$e = fn(?string $v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$stmt = $pdo->prepare('SELECT * FROM classes WHERE ClassID = ? AND InstructorID = ?');
$stmt->execute([$classId, $instructorId]);
$c = $stmt->fetch();
if (!$c) { http_response_code(403); die('Class not found or not yours.'); }

$msg=''; $err='';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk') {
    $date = $_POST['date'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'Present';
    if (!in_array($status, ['Present','Absent','Late','Excused'], true)) $status = 'Present';
    $time = date('H:i:s');
    $stmt = $pdo->prepare('SELECT StudentID FROM class_enrollment WHERE ClassID = ?');
    $stmt->execute([$classId]);
    $studentIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $pdo->beginTransaction();
    foreach ($studentIds as $sid) {
        $pdo->prepare('INSERT INTO attendance_records
            (StudentID, ClassID, Date, CheckInTime, Status, Method)
            VALUES (?, ?, ?, ?, ?, "Manual")
            ON DUPLICATE KEY UPDATE Status=VALUES(Status), Method="Manual"')
            ->execute([$sid, $classId, $date, $time, $status]);
    }
    $pdo->commit();
    $msg = "Bulk marked ".count($studentIds)." students as $status for $date.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'single') {
    $sid = (int)$_POST['student_id'];
    $status = $_POST['status'] ?? 'Present';
    if (!in_array($status, ['Present','Absent','Late','Excused'], true)) $status = 'Present';
    $date = $_POST['date'] ?? date('Y-m-d');
    $time = date('H:i:s');
    try {
        $pdo->prepare('INSERT INTO attendance_records
            (StudentID, ClassID, Date, CheckInTime, Status, Method)
            VALUES (?, ?, ?, ?, ?, "Manual")
            ON DUPLICATE KEY UPDATE Status=VALUES(Status), CheckInTime=VALUES(CheckInTime), Method="Manual"')
            ->execute([$sid, $classId, $date, $time, $status]);
        $msg = "Marked student as $status.";
    } catch (Throwable $t) { $err = 'Failed: '.$t->getMessage(); }
}

$stmt = $pdo->prepare('SELECT s.StudentID, s.FirstName, s.LastName, s.GradeLevel,
        ar.RecordID, ar.Status AS CurrentStatus, ar.CheckInTime
     FROM class_enrollment ce
     JOIN students s ON s.StudentID = ce.StudentID
     LEFT JOIN attendance_records ar ON ar.StudentID = s.StudentID AND ar.ClassID = ce.ClassID AND ar.Date = CURDATE()
     WHERE ce.ClassID = ? ORDER BY s.LastName, s.FirstName');
$stmt->execute([$classId]); $roster = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Mark Attendance</title>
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
    .nav-right a.logout{border-color:#fca5a5;background:rgba(248,113,113,.25);}
    .container{max-width:1100px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:6px;font-weight:800;}
    h2{font-size:1.1rem;color:var(--primary);margin:14px 0 12px;padding-bottom:8px;
        border-bottom:2px solid var(--light);font-weight:700;}
    .alert{padding:14px 18px;border-radius:12px;margin-bottom:18px;font-size:.92rem;
        border-left:4px solid transparent;animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}
    .alert-success{background:#f0fdf4;color:#166534;border-color:#16a34a;}
    .alert-error{background:#fef2f2;color:#991b1b;border-color:#dc2626;}
    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #f1f5f9;font-size:.9rem;}
    th{background:var(--light);color:var(--primary);font-weight:700;font-size:.78rem;text-transform:uppercase;}
    tr:hover td{background:#fffbf5;}
    .badge{display:inline-block;padding:4px 12px;border-radius:14px;font-size:.74rem;font-weight:700;}
    .badge-present{background:#dcfce7;color:#166534;}
    .badge-absent{background:#fee2e2;color:#991b1b;}
    .badge-late{background:#fef3c7;color:#92400e;}
    .badge-excused{background:#dbeafe;color:#1e40af;}
    .badge-none{background:#e2e8f0;color:#475569;}
    .btn{padding:7px 14px;border:none;border-radius:8px;cursor:pointer;font-size:.8rem;
        font-weight:700;margin-right:4px;transition:all .15s;}
    .btn:hover{transform:translateY(-1px);}
    .btn-p{background:#16a34a;color:#fff;}
    .btn-a{background:#dc2626;color:#fff;}
    .btn-l{background:#f59e0b;color:#fff;}
    .btn-e{background:#3b82f6;color:#fff;}
    .bulk-form{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;}
    .bulk-form label{display:block;font-weight:600;font-size:.82rem;color:var(--primary);margin-bottom:4px;}
    .bulk-form select,.bulk-form input{padding:9px 14px;border:2px solid #e2e8f0;border-radius:10px;
        font-size:.9rem;background:#f8fafc;transition:all .2s;}
    .bulk-form select:focus,.bulk-form input:focus{outline:none;border-color:var(--accent);background:#fff;}
    .bulk-form button{padding:11px 22px;background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;border:none;border-radius:10px;cursor:pointer;font-size:.92rem;font-weight:700;
        box-shadow:0 3px 10px rgba(234,88,12,.3);transition:all .2s;}
    .bulk-form button:hover{transform:translateY(-2px);}
    .back{display:inline-block;margin-bottom:14px;color:var(--primary);font-weight:700;text-decoration:none;}
    .muted{color:#94a3b8;font-size:.9rem;}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🧑‍🏫 Attendance System — Instructor</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="classes.php">Classes</a>
        <a href="class_details.php?id=<?= $classId ?>">Class</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <a href="class_details.php?id=<?= $classId ?>" class="back">← Back to Class</a>
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">⚠️ <?= $e($err) ?></div><?php endif; ?>

    <div class="card">
        <h1>✅ Mark Attendance — <?= $e($c['ClassName']) ?></h1>
        <p class="muted">Date: <?= date('Y-m-d') ?></p>

        <h2>Bulk Action</h2>
        <form method="post" class="bulk-form" onsubmit="return confirmBulk(this)">
            <input type="hidden" name="action" value="bulk">
            <div>
                <label>Date</label>
                <input type="date" name="date" value="<?= date('Y-m-d') ?>">
            </div>
            <div>
                <label>Status for all</label>
                <select name="status">
                    <option>Present</option><option>Absent</option><option>Late</option><option>Excused</option>
                </select>
            </div>
            <button type="submit">Apply to All</button>
        </form>

        <h2>Individual</h2>
        <?php if (!$roster): ?>
            <p class="muted">No students enrolled.</p>
        <?php else: ?>
            <table>
                <tr><th>#</th><th>Name</th><th>Grade</th><th>Current</th><th>Check-In</th><th>Actions</th></tr>
                <?php foreach ($roster as $i => $s): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= $e($s['FirstName'].' '.$s['LastName']) ?></strong></td>
                        <td><?= $e($s['GradeLevel'] ?? '—') ?></td>
                        <td>
                            <?php if ($s['CurrentStatus']): ?>
                                <span class="badge badge-<?= strtolower($s['CurrentStatus']) ?>"><?= $e($s['CurrentStatus']) ?></span>
                            <?php else: ?>
                                <span class="badge badge-none">Not marked</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $e($s['CheckInTime'] ?? '—') ?></td>
                        <td>
                            <?php foreach (['Present'=>'p','Absent'=>'a','Late'=>'l','Excused'=>'e'] as $st => $cls): ?>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="action" value="single">
                                    <input type="hidden" name="student_id" value="<?= (int)$s['StudentID'] ?>">
                                    <input type="hidden" name="status" value="<?= $st ?>">
                                    <input type="hidden" name="date" value="<?= date('Y-m-d') ?>">
                                    <button class="btn btn-<?= $cls ?>" type="submit" title="<?= $st ?>"><?= substr($st,0,1) ?></button>
                                </form>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
<script>
function confirmBulk(form) {
    const count = <?= count($roster) ?>;
    const status = form.status.value;
    if (!confirm(`Mark ALL ${count} students as ${status}?`)) return false;
    const btn = form.querySelector('button');
    btn.textContent = 'Processing...';
    btn.disabled = true;
    return true;
}
</script>
</body>
</html>
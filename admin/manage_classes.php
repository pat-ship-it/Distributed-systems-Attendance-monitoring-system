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
    $id = (int)$_POST['class_id'];
    try {
        $pdo->prepare('DELETE FROM classes WHERE ClassID = ?')->execute([$id]);
        $msg = 'Class deleted.';
    } catch (Throwable $t) { $err = 'Delete failed: '.$t->getMessage(); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reassign') {
    $id = (int)$_POST['class_id'];
    $newInst = $_POST['instructor_id'] === '' ? null : (int)$_POST['instructor_id'];
    try {
        $pdo->prepare('UPDATE classes SET InstructorID = ? WHERE ClassID = ?')->execute([$newInst, $id]);
        $msg = 'Instructor updated.';
    } catch (Throwable $t) { $err = 'Reassign failed: '.$t->getMessage(); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $cn  = trim($_POST['class_name']    ?? '');
    $cr  = trim($_POST['course_name']   ?? '');
    $ins = $_POST['instructor_id'] === '' ? null : (int)$_POST['instructor_id'];
    $rm  = trim($_POST['room_number']   ?? '');
    $day = trim($_POST['schedule_day']  ?? '');
    $st  = trim($_POST['start_time']    ?? '');
    $et  = trim($_POST['end_time']      ?? '');
    $sem = trim($_POST['semester']      ?? '');
    $yr  = trim($_POST['academic_year'] ?? '');

    if ($cn === '' || $cr === '') $err = 'Class name and course name required.';
    elseif ($st && $et && strtotime($st) >= strtotime($et)) $err = 'End time must be after start time.';
    else {
        try {
            $pdo->prepare('INSERT INTO classes
                (ClassName, CourseName, InstructorID, RoomNumber, ScheduleDay,
                 StartTime, EndTime, Semester, AcademicYear)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    $cn, $cr, $ins,
                    $rm ?: null, $day ?: null,
                    $st ?: null, $et ?: null,
                    $sem ?: null, $yr ?: null,
                ]);
            $msg = "Class '$cn' added.";
        } catch (Throwable $t) { $err = 'Add failed: '.$t->getMessage(); }
    }
}

$instructors = $pdo->query('SELECT InstructorID, FirstName, LastName, Department FROM instructors ORDER BY LastName, FirstName')->fetchAll();
$classes = $pdo->query(
    'SELECT c.*, CONCAT(i.FirstName," ",i.LastName) AS InstructorName,
            (SELECT COUNT(*) FROM class_enrollment ce WHERE ce.ClassID = c.ClassID) AS student_count
     FROM classes c LEFT JOIN instructors i ON i.InstructorID = c.InstructorID
     ORDER BY c.ClassName'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Manage Classes</title>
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
    input,select{width:100%;padding:11px 13px;margin-top:6px;border:2px solid #e2e8f0;
        border-radius:10px;font-size:.94rem;background:#f8fafc;transition:all .2s;font-family:inherit;}
    input:focus,select:focus{outline:none;border-color:var(--accent);background:#fff;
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
    th,td{padding:13px 10px;text-align:left;border-bottom:1px solid #f1f5f9;font-size:.88rem;}
    th{background:#f8fafc;color:var(--primary);font-weight:700;font-size:.76rem;text-transform:uppercase;}
    tr:hover td{background:#f8fafc;}
    .btn-danger{padding:7px 12px;background:#dc2626;color:#fff;border:none;
        border-radius:8px;cursor:pointer;font-size:.75rem;font-weight:700;transition:all .2s;}
    .btn-danger:hover{transform:translateY(-1px);background:#b91c1c;}
    .inline-form{display:inline;}
    .inline-form select{padding:6px 10px;font-size:.8rem;width:auto;min-width:150px;margin-top:0;}
    .inline-form button{padding:6px 12px;font-size:.76rem;margin-top:0;}
    .tag{display:inline-block;padding:4px 10px;border-radius:14px;
        font-size:.72rem;font-weight:700;background:#e2e8f0;color:var(--accent);}
    .tag-warn{background:#fee2e2;color:#991b1b;}
    .muted{color:#94a3b8;font-size:.9rem;}
    @media(max-width:780px){.row,.row3{grid-template-columns:1fr;}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🛡️ Attendance System — Admin</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_instructors.php">Instructors</a>
        <a href="manage_students.php">Students</a>
        <a href="manage_classes.php" class="active">Classes</a>
        <a href="audit_logs.php">Audit</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">⚠️ <?= $e($err) ?></div><?php endif; ?>

    <div class="card" id="add">
        <h1>➕ Add New Class</h1>
        <p class="muted">Create a class and assign it to an instructor.</p>
        <?php if (!$instructors): ?>
            <div class="alert alert-error">
                You have no instructors yet.
                <a href="manage_instructors.php" style="color:#991b1b;font-weight:700;">Add one first →</a>
            </div>
        <?php endif; ?>
        <form method="post" onsubmit="return validate(this)">
            <input type="hidden" name="action" value="add">
            <div class="row">
                <div><label>Class Name *</label>
                    <input type="text" name="class_name" required placeholder="e.g. GIT3100"></div>
                <div><label>Course Name *</label>
                    <input type="text" name="course_name" required placeholder="e.g. Introduction to IT"></div>
            </div>
            <div class="row">
                <div><label>Instructor</label>
                    <select name="instructor_id">
                        <option value="">— unassigned —</option>
                        <?php foreach ($instructors as $i): ?>
                            <option value="<?= (int)$i['InstructorID'] ?>">
                                <?= $e($i['FirstName'].' '.$i['LastName']) ?>
                                <?= $i['Department'] ? ' (' . $e($i['Department']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select></div>
                <div><label>Room</label>
                    <input type="text" name="room_number" placeholder="e.g. Lab II"></div>
            </div>
            <div class="row3">
                <div><label>Day(s)</label>
                    <input type="text" name="schedule_day" placeholder="e.g. Monday, Tuesday"></div>
                <div><label>Start Time</label>
                    <input type="time" name="start_time"></div>
                <div><label>End Time</label>
                    <input type="time" name="end_time"></div>
            </div>
            <div class="row">
                <div><label>Semester</label>
                    <input type="text" name="semester" placeholder="e.g. Semester II"></div>
                <div><label>Academic Year</label>
                    <input type="text" name="academic_year" placeholder="e.g. 2026/2027"></div>
            </div>
            <button type="submit" <?= !$instructors ? 'disabled' : '' ?>>Add Class →</button>
        </form>
    </div>

    <div class="card">
        <h2>🏫 All Classes (<?= count($classes) ?>)</h2>
        <?php if (!$classes): ?>
            <p class="muted">No classes yet. Add one above.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>ID</th><th>Class</th><th>Course</th><th>Instructor</th>
                    <th>Schedule</th><th>Room</th><th>Students</th><th>Actions</th>
                </tr>
                <?php foreach ($classes as $c): ?>
                    <tr>
                        <td><?= (int)$c['ClassID'] ?></td>
                        <td><strong><?= $e($c['ClassName']) ?></strong></td>
                        <td><?= $e($c['CourseName']) ?></td>
                        <td>
                            <?php if ($c['InstructorName']): ?>
                                <span class="tag"><?= $e($c['InstructorName']) ?></span>
                            <?php else: ?>
                                <span class="tag tag-warn">unassigned</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $e($c['ScheduleDay'] ?? '—') ?><br>
                            <small style="color:#94a3b8;"><?= $e(substr((string)$c['StartTime'],0,5)) ?>–<?= $e(substr((string)$c['EndTime'],0,5)) ?></small></td>
                        <td><?= $e($c['RoomNumber'] ?? '—') ?></td>
                        <td><?= (int)$c['student_count'] ?></td>
                        <td>
                            <form method="post" class="inline-form" style="margin-bottom:6px;">
                                <input type="hidden" name="action" value="reassign">
                                <input type="hidden" name="class_id" value="<?= (int)$c['ClassID'] ?>">
                                <select name="instructor_id">
                                    <option value="">— unassign —</option>
                                    <?php foreach ($instructors as $i): ?>
                                        <option value="<?= (int)$i['InstructorID'] ?>"
                                            <?= (int)$c['InstructorID'] === (int)$i['InstructorID'] ? 'selected' : '' ?>>
                                            <?= $e($i['FirstName'].' '.$i['LastName']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Save</button>
                            </form>
                            <form method="post" class="inline-form"
                                  onsubmit="return confirm('Delete this class?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="class_id" value="<?= (int)$c['ClassID'] ?>">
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
    const st = f.start_time.value;
    const et = f.end_time.value;
    if (st && et && st >= et) { alert('End time must be after start time'); return false; }
    return true;
}
</script>
</body>
</html>
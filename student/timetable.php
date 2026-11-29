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

/* Student info */
$stmt = $pdo->prepare('SELECT * FROM students WHERE StudentID = ?');
$stmt->execute([$studentId]);
$student = $stmt->fetch() ?: [];

/* Enrolled classes */
$stmt = $pdo->prepare('SELECT c.ClassID, c.ClassName, c.CourseName, c.RoomNumber,
        c.ScheduleDay, c.StartTime, c.EndTime, c.Semester, c.AcademicYear,
        CONCAT(i.FirstName," ",i.LastName) AS InstructorName,
        i.Email AS InstructorEmail
     FROM class_enrollment ce
     JOIN classes c ON c.ClassID = ce.ClassID
     LEFT JOIN instructors i ON i.InstructorID = c.InstructorID
     WHERE ce.StudentID = ?
     ORDER BY c.StartTime, c.ClassName');
$stmt->execute([$studentId]);
$classes = $stmt->fetchAll();

/* Organize by day */
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
$grid = array_fill_keys($days, []);
foreach ($classes as $c) {
    $schedule = $c['ScheduleDay'] ?? '';
    foreach ($days as $day) {
        if (stripos($schedule, $day) !== false) {
            $grid[$day][] = $c;
        }
    }
}
foreach ($grid as &$dayClasses) {
    usort($dayClasses, fn($a, $b) => strcmp($a['StartTime'] ?? '', $b['StartTime'] ?? ''));
}
unset($dayClasses);

$today = date('l');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>My Timetable</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#0f766e;--accent:#14b8a6;--light:#e6fffa;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;background:#f4f6fa;
        color:#222;min-height:100vh;}

    .navbar{display:flex;justify-content:space-between;align-items:center;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;
        padding:16px 30px;box-shadow:0 4px 14px rgba(15,118,110,.25);
        flex-wrap:wrap;gap:10px;}
    .brand{font-weight:800;font-size:1.15rem;}
    .nav-right{display:flex;gap:8px;flex-wrap:wrap;}
    .nav-right a{color:#fff;text-decoration:none;padding:8px 14px;
        border:1px solid rgba(255,255,255,.35);border-radius:8px;
        font-size:.82rem;font-weight:600;background:rgba(255,255,255,.08);
        transition:all .2s;}
    .nav-right a:hover{background:rgba(255,255,255,.22);}
    .nav-right a.logout{border-color:#fca5a5;background:rgba(248,113,113,.25);}

    .container{max-width:1200px;margin:28px auto;padding:0 20px;}

    /* Header */
    .page-header{background:#fff;border-radius:14px;padding:24px 28px;
        box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;
        display:flex;justify-content:space-between;align-items:center;
        flex-wrap:wrap;gap:16px;}
    .page-header h1{font-size:1.5rem;color:var(--primary);font-weight:800;}
    .page-header .subtitle{color:#6b7a90;font-size:.9rem;margin-top:4px;}

    .actions{display:flex;gap:10px;flex-wrap:wrap;}
    .btn{padding:11px 22px;border:none;border-radius:10px;cursor:pointer;
        font-size:.9rem;font-weight:700;transition:all .2s;
        display:inline-flex;align-items:center;gap:6px;
        text-decoration:none;font-family:inherit;}
    .btn-primary{background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;box-shadow:0 3px 10px rgba(20,184,166,.3);}
    .btn-primary:hover{transform:translateY(-2px);
        box-shadow:0 6px 16px rgba(20,184,166,.4);}
    .btn-secondary{background:#fff;color:var(--primary);
        border:2px solid var(--primary);}
    .btn-secondary:hover{background:var(--primary);color:#fff;}
    .btn-print{background:linear-gradient(135deg,#ea580c,#c2410c);
        color:#fff;box-shadow:0 3px 10px rgba(234,88,12,.3);}
    .btn-print:hover{transform:translateY(-2px);
        box-shadow:0 6px 16px rgba(234,88,12,.4);}

    /* Timetable */
    .timetable{background:#fff;border-radius:14px;padding:24px;
        box-shadow:0 2px 10px rgba(0,0,0,.05);overflow-x:auto;}
    .day-block{margin-bottom:20px;border-radius:12px;overflow:hidden;
        border:2px solid #e2e8f0;transition:all .2s;}
    .day-block.today{border-color:var(--accent);
        box-shadow:0 0 0 4px rgba(20,184,166,.1);}
    .day-block:last-child{margin-bottom:0;}

    .day-header{padding:14px 20px;
        background:linear-gradient(135deg,#f8fafc,#f1f5f9);
        font-weight:800;color:var(--primary);font-size:1rem;
        display:flex;justify-content:space-between;align-items:center;}
    .day-block.today .day-header{
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;}
    .day-header .badge-today{background:rgba(255,255,255,.25);color:#fff;
        padding:3px 10px;border-radius:12px;font-size:.72rem;font-weight:700;
        letter-spacing:.5px;}

    .day-body{padding:8px 20px;}

    /* Class row */
    .class-row{display:grid;grid-template-columns:150px 1fr auto;
        gap:16px;padding:16px 0;border-bottom:1px solid #f0f4f8;
        align-items:center;}
    .class-row:last-child{border-bottom:none;}
    .class-time{font-weight:800;color:var(--primary);font-size:1rem;
        font-family:'Courier New',monospace;letter-spacing:.5px;}
    .class-time small{display:block;color:#94a3b8;font-size:.72rem;
        font-weight:600;margin-top:2px;letter-spacing:0;}
    .class-info h3{color:#1e293b;font-size:1rem;font-weight:700;
        margin-bottom:4px;}
    .class-info .course{color:#6b7a90;font-size:.85rem;margin-bottom:6px;}
    .class-info .meta{color:#94a3b8;font-size:.78rem;
        display:flex;gap:14px;flex-wrap:wrap;}
    .class-info .meta span{display:flex;align-items:center;gap:4px;}
    .class-badge{padding:6px 14px;background:var(--light);color:var(--primary);
        border-radius:20px;font-size:.72rem;font-weight:800;
        letter-spacing:.5px;text-transform:uppercase;white-space:nowrap;}

    .empty-day{color:#94a3b8;font-size:.88rem;
        font-style:italic;padding:14px 0;}

    /* Empty state */
    .empty-state{text-align:center;padding:60px 24px;}
    .empty-state .icon{font-size:4rem;margin-bottom:16px;opacity:.4;}
    .empty-state h3{color:var(--primary);margin-bottom:8px;font-size:1.2rem;}
    .empty-state p{color:#94a3b8;margin-bottom:20px;}

    /* Print styles */
    @media print {
        body{background:#fff;color:#000;}
        .navbar, .no-print, .page-header .actions{display:none !important;}
        .container{margin:0;padding:0;max-width:100%;}
        .page-header{box-shadow:none;border-bottom:3px solid #000;
            border-radius:0;margin-bottom:20px;padding:16px 0;}
        .page-header h1{color:#000;}
        .timetable{box-shadow:none;padding:0;border-radius:0;}
        .day-block{page-break-inside:avoid;margin-bottom:16px;
            border:1px solid #333 !important;box-shadow:none !important;}
        .day-header{background:#f0f0f0 !important;color:#000 !important;
            border-bottom:1px solid #333;}
        .class-time{color:#000 !important;}
        .class-info h3{color:#000 !important;}
        .class-badge{background:#eee !important;color:#000 !important;
            border:1px solid #333;}
        .empty-day{color:#666 !important;}
        @page{margin:1.5cm;size:A4;}
    }

    @media (max-width:600px) {
        .class-row{grid-template-columns:1fr;gap:8px;}
        .class-badge{justify-self:start;}
    }
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🎓 Attendance System — Student</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="mark_attendance.php">Mark Attendance</a>
        <a href="history.php">History</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">

    <div class="page-header">
        <div>
            <h1>📅 My Weekly Timetable</h1>
            <p class="subtitle">
                <?= $e($student['FirstName'] ?? '') ?>
                <?= $e($student['LastName'] ?? '') ?>
                · <?= $e($student['GradeLevel'] ?? '—') ?>
                · <?= count($classes) ?> class<?= count($classes) === 1 ? '' : 'es' ?>
            </p>
        </div>
        <div class="actions no-print">
            <button class="btn btn-print" onclick="window.print()">
                🖨️ Print Timetable
            </button>
            <a href="dashboard.php" class="btn btn-secondary">← Back</a>
        </div>
    </div>

    <?php if (!$classes): ?>
        <div class="timetable">
            <div class="empty-state">
                <div class="icon">📭</div>
                <h3>No classes enrolled</h3>
                <p>Enroll in a class to see your timetable.</p>
                <a href="enroll.php" class="btn btn-primary">➕ Enroll Now</a>
            </div>
        </div>
    <?php else: ?>
        <div class="timetable">
            <?php foreach ($days as $day):
                $isToday = ($day === $today);
                $dayClasses = $grid[$day];
            ?>
                <div class="day-block <?= $isToday ? 'today' : '' ?>">
                    <div class="day-header">
                        <span><?= $e($day) ?></span>
                        <?php if ($isToday): ?>
                            <span class="badge-today">TODAY</span>
                        <?php endif; ?>
                    </div>
                    <div class="day-body">
                        <?php if (!$dayClasses): ?>
                            <p class="empty-day">No classes scheduled</p>
                        <?php else: ?>
                            <?php foreach ($dayClasses as $c): ?>
                                <div class="class-row">
                                    <div class="class-time">
                                        <?= $e(substr((string)$c['StartTime'],0,5)) ?>
                                        <small>to <?= $e(substr((string)$c['EndTime'],0,5)) ?></small>
                                    </div>
                                    <div class="class-info">
                                        <h3><?= $e($c['ClassName']) ?></h3>
                                        <div class="course"><?= $e($c['CourseName']) ?></div>
                                        <div class="meta">
                                            <span>👨‍🏫 <?= $e($c['InstructorName'] ?? '—') ?></span>
                                            <span>📍 <?= $e($c['RoomNumber'] ?? '—') ?></span>
                                            <span>📚 <?= $e($c['Semester'] ?? '—') ?></span>
                                        </div>
                                    </div>
                                    <div class="class-badge">
                                        <?= $e(substr((string)$c['StartTime'],0,5)) ?>
                                        – <?= $e(substr((string)$c['EndTime'],0,5)) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div style="text-align:center;padding:20px;color:#94a3b8;
                        font-size:.82rem;border-top:1px solid #f0f4f8;
                        margin-top:12px;">
                Generated on <?= date('l, F j, Y \a\t g:i A') ?> ·
                <?= $e($student['FirstName'] . ' ' . $student['LastName']) ?> ·
                Student ID: #<?= (int)$studentId ?>
            </div>
        </div>
    <?php endif; ?>

</div>
</body>
</html>
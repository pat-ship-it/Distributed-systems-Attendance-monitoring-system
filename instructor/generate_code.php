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

/* Fetch class (ownership check) */
$stmt = $pdo->prepare('SELECT * FROM classes WHERE ClassID = ? AND InstructorID = ?');
$stmt->execute([$classId, $instructorId]);
$c = $stmt->fetch();
if (!$c) { http_response_code(403); die('Class not found or not yours.'); }

/* ============================================================
   TIME-CHECK FUNCTION
   ============================================================ */
function isClassInSession(array $class): bool {
    $now = new DateTime();
    $weekday = $now->format('l');
    if (stripos($class['ScheduleDay'] ?? '', $weekday) === false) return false;
    if (empty($class['StartTime']) || empty($class['EndTime'])) return false;
    $start = new DateTime($now->format('Y-m-d') . ' ' . $class['StartTime']);
    $end   = new DateTime($now->format('Y-m-d') . ' ' . $class['EndTime']);
    $graceStart = (clone $start)->modify('-15 minutes');
    return ($now >= $graceStart && $now <= $end);
}

function sessionBlockReason(array $class): string {
    $now = new DateTime();
    $weekday = $now->format('l');
    if (stripos($class['ScheduleDay'] ?? '', $weekday) === false) {
        return "Class is not scheduled for today ({$weekday}). Schedule: " . ($class['ScheduleDay'] ?? '—');
    }
    if (empty($class['StartTime']) || empty($class['EndTime'])) {
        return 'Class times are not configured.';
    }
    $start = new DateTime($now->format('Y-m-d') . ' ' . $class['StartTime']);
    $end   = new DateTime($now->format('Y-m-d') . ' ' . $class['EndTime']);
    $graceStart = (clone $start)->modify('-15 minutes');
    if ($now < $graceStart) {
        return 'Code generation opens at ' . $graceStart->format('H:i') . ' (15 min before class).';
    }
    if ($now > $end) {
        return 'Class ended at ' . $end->format('H:i') . '. No new codes allowed.';
    }
    return 'Class is not in session.';
}

$msg=''; $err=''; $newCode='';

function genCode(int $len = 6): string {
    $a = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $o = '';
    for ($i = 0; $i < $len; $i++) $o .= $a[random_int(0, strlen($a) - 1)];
    return $o;
}

$canGenerate = isClassInSession($c);
$statusText  = $canGenerate
    ? '🟢 Class is in session — you can generate codes now.'
    : sessionBlockReason($c);

/* Handle POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canGenerate) {
        $err = sessionBlockReason($c);
    } else {
        $minutes = (int)($_POST['minutes'] ?? 15);
        $maxUses = (int)($_POST['max_uses'] ?? 50);
        if ($minutes < 1 || $minutes > 240) $minutes = 15;
        if ($maxUses < 1 || $maxUses > 500) $maxUses = 50;

        try {
            do {
                $code = genCode(6);
                $stmt = $pdo->prepare('SELECT 1 FROM session_codes WHERE Code = ?');
                $stmt->execute([$code]);
            } while ($stmt->fetch());

            $pdo->prepare('INSERT INTO session_codes
                (ClassID, Code, GeneratedAt, ExpiresAt, MaxUses, IsActive)
                VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? MINUTE), ?, 1)')
                ->execute([$classId, $code, $minutes, $maxUses]);

            $newCode = $code;
            $msg = "Session code generated: $code (expires in $minutes min, max $maxUses uses).";
        } catch (Throwable $t) {
            $err = 'Failed: ' . $t->getMessage();
        }
    }
}

/* Recent codes */
$stmt = $pdo->prepare('SELECT sc.*,
        (SELECT COUNT(*) FROM session_code_usage u WHERE u.SessionCodeID = sc.SessionCodeID) AS uses
     FROM session_codes sc WHERE sc.ClassID = ?
     ORDER BY sc.GeneratedAt DESC LIMIT 10');
$stmt->execute([$classId]);
$codes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><title>Generate Session Code</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    :root{--primary:#c2410c;--accent:#ea580c;--light:#fff7ed;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,Arial,sans-serif;background:#f4f6fa;
        color:#222;min-height:100vh;}

    .navbar{display:flex;justify-content:space-between;align-items:center;
        background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;
        padding:16px 30px;box-shadow:0 4px 14px rgba(194,65,12,.25);
        flex-wrap:wrap;gap:10px;}
    .brand{font-weight:800;font-size:1.15rem;}
    .nav-right{display:flex;gap:8px;flex-wrap:wrap;}
    .nav-right a{color:#fff;text-decoration:none;padding:8px 14px;
        border:1px solid rgba(255,255,255,.35);border-radius:8px;
        font-size:.82rem;font-weight:600;background:rgba(255,255,255,.08);
        transition:all .2s;}
    .nav-right a:hover{background:rgba(255,255,255,.22);}
    .nav-right a.logout{border-color:#fca5a5;background:rgba(248,113,113,.25);}

    .container{max-width:900px;margin:28px auto;padding:0 20px;}
    .card{background:#fff;border-radius:14px;padding:26px;
        box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;}
    h1{font-size:1.5rem;color:var(--primary);margin-bottom:6px;font-weight:800;}
    h2{font-size:1.1rem;color:var(--primary);margin:14px 0 12px;
        padding-bottom:8px;border-bottom:2px solid var(--light);font-weight:700;}

    .status-banner{padding:14px 18px;border-radius:12px;margin-bottom:18px;
        font-size:.92rem;font-weight:600;display:flex;align-items:center;gap:10px;}
    .status-ok{background:#dcfce7;color:#166534;border-left:4px solid #16a34a;}
    .status-wait{background:#fef3c7;color:#92400e;border-left:4px solid #f59e0b;}
    .status-blocked{background:#fef2f2;color:#991b1b;border-left:4px solid #dc2626;}

    .alert{padding:14px 18px;border-radius:12px;margin-bottom:18px;
        font-size:.92rem;border-left:4px solid transparent;font-weight:500;
        animation:slideDown .3s ease;}
    @keyframes slideDown{from{opacity:0;transform:translateY(-10px);}
                          to{opacity:1;transform:translateY(0);}}
    .alert-success{background:#f0fdf4;color:#166534;border-color:#16a34a;}
    .alert-error{background:#fef2f2;color:#991b1b;border-color:#dc2626;}

    .code-box{background:linear-gradient(135deg,var(--light),#ffedd5);
        border:3px dashed var(--accent);border-radius:16px;
        padding:36px;text-align:center;margin-bottom:22px;position:relative;}
    .code-box .code{font-family:'Courier New',monospace;font-size:3.5rem;
        font-weight:800;letter-spacing:12px;color:var(--primary);margin:12px 0;}
    .code-box .hint{color:#6b7a90;font-size:.9rem;}
    .copy-btn{position:absolute;top:14px;right:14px;padding:8px 14px;
        background:#fff;color:var(--primary);border:2px solid var(--primary);
        border-radius:8px;cursor:pointer;font-size:.8rem;font-weight:700;
        transition:all .2s;font-family:inherit;}
    .copy-btn:hover{background:var(--primary);color:#fff;}

    .gen-form{display:grid;grid-template-columns:1fr 1fr auto;
        gap:14px;align-items:flex-end;}
    .gen-form label{display:block;font-weight:600;font-size:.85rem;
        color:var(--primary);margin-bottom:6px;}
    .gen-form input{padding:11px 14px;border:2px solid #e2e8f0;
        border-radius:10px;font-size:.94rem;width:100%;background:#f8fafc;
        transition:all .2s;font-family:inherit;}
    .gen-form input:focus{outline:none;border-color:var(--accent);background:#fff;}
    .gen-form button{padding:13px 28px;
        background:linear-gradient(135deg,var(--primary),var(--accent));
        color:#fff;border:none;border-radius:10px;cursor:pointer;
        font-size:.95rem;font-weight:700;white-space:nowrap;
        box-shadow:0 3px 10px rgba(234,88,12,.3);transition:all .2s;
        font-family:inherit;}
    .gen-form button:hover:not(:disabled){transform:translateY(-2px);}
    .gen-form button:disabled{background:#cbd5e1;box-shadow:none;
        cursor:not-allowed;transform:none;}

    table{width:100%;border-collapse:collapse;margin-top:12px;}
    th,td{padding:12px 10px;text-align:left;
        border-bottom:1px solid #f1f5f9;font-size:.9rem;}
    th{background:var(--light);color:var(--primary);font-weight:700;
        font-size:.78rem;text-transform:uppercase;}

    .tag{display:inline-block;padding:4px 12px;border-radius:14px;
        font-size:.72rem;font-weight:700;}
    .tag-live{background:#dcfce7;color:#166534;}
    .tag-expired{background:#fee2e2;color:#991b1b;}
    .tag-inactive{background:#e2e8f0;color:#475569;}

    .back{display:inline-block;margin-bottom:14px;color:var(--primary);
        font-weight:700;text-decoration:none;}
    .muted{color:#94a3b8;font-size:.9rem;}

    @media(max-width:640px){.gen-form{grid-template-columns:1fr;}}
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">🧑‍🏫 Attendance System — Instructor</div>
    <div class="nav-right">
        <a href="dashboard.php">Dashboard</a>
        <a href="classes.php">Classes</a>
        <a href="session_codes.php">Codes</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="container">
    <a href="class_details.php?id=<?= $classId ?>" class="back">← Back to Class</a>

    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">⚠️ <?= $e($err) ?></div><?php endif; ?>

    <div class="card">
        <h1>🔑 Generate Session Code</h1>
        <p class="muted"><?= $e($c['ClassName']) ?> — <?= $e($c['CourseName']) ?></p>
        <p class="muted" style="margin-top:4px;">
            📅 <?= $e($c['ScheduleDay'] ?? '—') ?>
            · ⏰ <?= $e(substr((string)$c['StartTime'],0,5)) ?>–<?= $e(substr((string)$c['EndTime'],0,5)) ?>
        </p>

        <!-- TIME-GATE STATUS BANNER -->
        <div class="status-banner <?= $canGenerate ? 'status-ok' : (strpos($statusText,'opens at') !== false ? 'status-wait' : 'status-blocked') ?>"
             style="margin-top:16px;">
            <?= $canGenerate ? '🟢' : '⏳' ?> <?= $e($statusText) ?>
        </div>

        <?php if ($newCode): ?>
            <div class="code-box">
                <button class="copy-btn" onclick="copyCode()">📋 Copy</button>
                <div class="hint">Share this code with your students:</div>
                <div class="code" id="theCode"><?= $e($newCode) ?></div>
                <div class="hint">They enter it on their dashboard during class time.</div>
            </div>
        <?php endif; ?>

        <h2>Generate New Code</h2>
        <form method="post" class="gen-form" onsubmit="return genSubmit(this)">
            <div>
                <label>Valid for (minutes)</label>
                <input type="number" name="minutes" value="15" min="1" max="240"
                       required <?= $canGenerate ? '' : 'disabled' ?>>
            </div>
            <div>
                <label>Max uses</label>
                <input type="number" name="max_uses" value="50" min="1" max="500"
                       required <?= $canGenerate ? '' : 'disabled' ?>>
            </div>
            <button type="submit" <?= $canGenerate ? '' : 'disabled' ?>>
                <?= $canGenerate ? 'Generate' : '🔒 Locked' ?>
            </button>
        </form>
    </div>

    <div class="card">
        <h2>Recent Codes</h2>
        <?php if (!$codes): ?>
            <p class="muted">No codes generated yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Code</th><th>Generated</th><th>Expires</th>
                    <th>Uses</th><th>Status</th></tr>
                <?php foreach ($codes as $sc):
                    $expired = strtotime($sc['ExpiresAt']) < time();
                    $status = !$sc['IsActive'] ? 'Inactive'
                            : ($expired ? 'Expired' : 'Active');
                    $cls = $status === 'Active' ? 'tag-live'
                         : ($status === 'Expired' ? 'tag-expired' : 'tag-inactive');
                ?>
                    <tr>
                        <td style="font-family:'Courier New',monospace;
                            font-weight:700;letter-spacing:2px;
                            color:var(--primary);"><?= $e($sc['Code']) ?></td>
                        <td><?= $e($sc['GeneratedAt']) ?></td>
                        <td><?= $e($sc['ExpiresAt']) ?></td>
                        <td><?= (int)$sc['uses'] ?> / <?= (int)$sc['MaxUses'] ?></td>
                        <td><span class="tag <?= $cls ?>"><?= $status ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
function copyCode() {
    const code = document.getElementById('theCode').textContent;
    navigator.clipboard.writeText(code).then(() => {
        const btn = document.querySelector('.copy-btn');
        btn.textContent = '✅ Copied!';
        setTimeout(() => btn.textContent = '📋 Copy', 2000);
    });
}
function genSubmit(form) {
    const btn = form.querySelector('button');
    btn.textContent = 'Generating...';
    btn.disabled = true;
    return true;
}
</script>
</body>
</html>
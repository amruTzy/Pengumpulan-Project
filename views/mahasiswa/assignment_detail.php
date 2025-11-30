<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: ../../login.php');
    exit;
}

function e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
function formatDate($d) { if (!$d) return '-'; return date('d M Y H:i', strtotime($d)); }

$assignment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($assignment_id <= 0) {
    echo "Invalid assignment ID.";
    exit;
}

$student_id = (int)$_SESSION['user_id'];

// Load assignment with course and lecturers
$stmt = $conn->prepare(
    "SELECT a.*, c.course_name, GROUP_CONCAT(u.name SEPARATOR ', ') AS lecturers
     FROM assignments a
     LEFT JOIN courses c ON a.course_id = c.id
     LEFT JOIN lecturer_course lc ON lc.course_id = c.id
     LEFT JOIN users u ON u.id = lc.lecturer_id
     WHERE a.id = ?
     GROUP BY a.id"
);
$stmt->bind_param('i', $assignment_id);
$stmt->execute();
$res = $stmt->get_result();
$assignment = $res->fetch_assoc();
$stmt->close();

if (!$assignment) {
    echo "Assignment not found.";
    exit;
}

$course_id = (int)$assignment['course_id'];

// Verify student is enrolled in course
$stmt = $conn->prepare('SELECT id FROM student_course WHERE student_id = ? AND course_id = ? LIMIT 1');
$stmt->bind_param('ii', $student_id, $course_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    $stmt->close();
    echo "You are not enrolled in this course.";
    exit;
}
$stmt->close();

// Fetch student's submission for this assignment (if any)
$stmt = $conn->prepare('SELECT * FROM submissions WHERE assignment_id = ? AND student_id = ? LIMIT 1');
$stmt->bind_param('ii', $assignment_id, $student_id);
$stmt->execute();
$submission = $stmt->get_result()->fetch_assoc();
$stmt->close();

$now = new DateTime();
$deadline = $assignment['deadline'] ? new DateTime($assignment['deadline']) : null;
$is_late = false;
if ($submission && $deadline) {
    $submitted = new DateTime($submission['submitted_at']);
    $is_late = $submitted > $deadline;
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Assignment Detail - <?= e($assignment['title']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{
            --bg:#f7f7f8; --card:#fff; --text:#222; --muted:#666; --accent:#0066cc; --danger:#c0392b;
        }
        .dark{--bg:#0f1720;--card:#0b1220;--text:#e6eef8;--muted:#9fb3d5;--accent:#4aa3ff;--danger:#ff6b6b}
        body{margin:0;font-family:Inter,Segoe UI,Arial;background:var(--bg);color:var(--text)}
        .container{max-width:900px;margin:32px auto;padding:0 16px}
        .card{background:var(--card);padding:20px;border-radius:8px;box-shadow:0 6px 18px rgba(10,10,10,0.06)}
        h1{margin:0 0 8px;font-size:20px}
        .meta{color:var(--muted);font-size:14px;margin-bottom:12px}
        .controls{display:flex;gap:8px;align-items:center;margin-top:14px}
        .btn{background:var(--accent);color:white;padding:8px 12px;border-radius:6px;text-decoration:none}
        .btn.secondary{background:transparent;color:var(--accent);border:1px solid rgba(0,0,0,0.06)}
        .status{display:inline-block;padding:4px 8px;border-radius:6px;font-size:13px}
        .status.ok{background:#daf5d9;color:#2a7a2a}
        .status.warn{background:#fff4d6;color:#8a5b00}
        .status.late{background:var(--danger);color:white}
        .theme-toggle{margin-left:auto}
        pre.desc{white-space:pre-wrap;background:rgba(0,0,0,0.03);padding:12px;border-radius:6px}
        .small{font-size:13px;color:var(--muted)}
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div style="display:flex;align-items:center;gap:12px">
            <div>
                <h1><?= e($assignment['title']) ?></h1>
                <div class="meta">Course: <strong><?= e($assignment['course_name']) ?></strong> &middot; Lecturer(s): <?= e($assignment['lecturers']) ?></div>
            </div>
            <div class="theme-toggle">
                <button id="themeBtn" title="Toggle theme" style="background:none;border:0;color:var(--muted);font-size:18px"><i class="fa-regular fa-moon"></i></button>
            </div>
        </div>

        <div style="margin-top:12px">
            <div class="small">Deadline: <strong><?= e(formatDate($assignment['deadline'])) ?></strong></div>
            <?php if ($submission): ?>
                <div style="margin-top:8px">
                    <span class="status <?= $is_late ? 'late' : 'ok' ?>"><?= $is_late ? 'Submitted (Late)' : 'Submitted' ?></span>
                    <span class="small" style="margin-left:8px">on <?= e(formatDate($submission['submitted_at'])) ?> · 
                    <?php
                        $filePath = __DIR__ . '/../../uploads/assignments/' . ($submission['file'] ?? '');
                        $sizeKb = (is_file($filePath) ? round(filesize($filePath)/1024,2) : '-');
                        echo e($sizeKb) . ' KB';
                    ?>
                    </span>
                </div>
            <?php else: ?>
                <div style="margin-top:8px"><span class="status warn">Not Submitted</span></div>
            <?php endif; ?>
        </div>

        <hr style="margin:16px 0;border:none;border-top:1px solid rgba(0,0,0,0.06)">

        <div>
            <div class="small">Description</div>
            <pre class="desc"><?= e($assignment['description']) ?></pre>
        </div>

        <div style="margin-top:14px;display:flex;align-items:center">
            <?php if ($submission): ?>
                <a class="btn" href="my_submission.php?id=<?= $assignment_id ?>">Lihat Submission Saya</a>
                <a class="btn secondary" style="margin-left:8px" href="submit_assignment.php?id=<?= $assignment_id ?>">Ganti Upload</a>
            <?php else: ?>
                <a class="btn" href="submit_assignment.php?id=<?= $assignment_id ?>">Submit Tugas</a>
            <?php endif; ?>

            <?php if (!empty($assignment['attachment'])): ?>
                <a class="btn secondary" style="margin-left:12px" href="../../uploads/assignments/<?= e($assignment['attachment']) ?>" download>Download Attachment</a>
            <?php endif; ?>

            <div style="margin-left:auto;color:var(--muted);font-size:13px">Created: <?= e(formatDate($assignment['created_at'])) ?></div>
        </div>
    </div>
    <div style="margin-top:12px;color:var(--muted);font-size:13px">&laquo; <a href="course_detail.php?id=<?= $course_id ?>">Back to course</a></div>
</div>

<script>
// theme toggle (persist)
(() => {
    const prefer = localStorage.getItem('theme') || 'light';
    if (prefer === 'dark') document.body.classList.add('dark');
    const btn = document.getElementById('themeBtn');
    btn.addEventListener('click', ()=>{
        document.body.classList.toggle('dark');
        localStorage.setItem('theme', document.body.classList.contains('dark') ? 'dark' : 'light');
    });
})();
</script>
</body>
</html>

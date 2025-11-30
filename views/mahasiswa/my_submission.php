<?php

session_start();

if (!file_exists(__DIR__ . '/../../config/db.php')) {
    die('Missing config/db.php');
}
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header('Location: ../../login.php');
    exit;
}

$student_id = (int) $_SESSION['user_id'];
$assignment_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($assignment_id <= 0) {
    die('Invalid assignment ID');
}

// fetch submission for this student
$stmt = $conn->prepare("SELECT s.id, s.file, s.submitted_at, a.title, a.course_id, c.course_name, a.deadline FROM submissions s JOIN assignments a ON a.id = s.assignment_id JOIN courses c ON c.id = a.course_id WHERE s.assignment_id = ? AND s.student_id = ? LIMIT 1");
$stmt->bind_param('ii', $assignment_id, $student_id);
$stmt->execute();
$submission = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$submission) {
    // no submission yet — redirect to submit page
    header('Location: submit_assignment.php?id=' . $assignment_id);
    exit;
}

function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function formatDate($d){ return $d ? date('d M Y H:i', strtotime($d)) : '-'; }

$uploadUrl = '../../uploads/assignments/' . $submission['file'];
$downloadName = basename($submission['file']);

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Submission — <?= e($submission['title']) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  :root{--bg:#f3f4f6;--card:#fff;--text:#0f172a;--muted:#6b7280;--accent:#0b5ed7;--radius:12px}
  :root.dark-mode{--bg:#0b1220;--card:#0f1724;--text:#f8fafc;--muted:#94a3b8;--accent:#3b82f6}
  body{font-family:Inter, Arial, sans-serif;background:var(--bg);color:var(--text);padding:28px}
  .wrap{max-width:900px;margin:0 auto}
  .card{background:var(--card);padding:22px;border-radius:var(--radius);border:1px solid rgba(0,0,0,0.04)}
  .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
  h2{margin:0}
  .meta{color:var(--muted);font-size:14px}
  .file-box{display:flex;align-items:center;gap:14px;padding:14px;border-radius:10px;border:1px dashed rgba(0,0,0,0.06);margin-top:12px}
  .file-name{font-weight:700;color:var(--text)}
  .file-actions{display:flex;gap:8px}
  .btn{background:var(--accent);color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none;font-weight:700}
  .btn.secondary{background:transparent;color:var(--text);border:1px solid rgba(0,0,0,0.06)}
  .small{font-size:13px;color:var(--muted)}
</style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="header">
        <div>
          <a class="small" href="course_detail.php?id=<?= (int)$submission['course_id'] ?>">← Kembali ke Mata Kuliah</a>
          <h2><?= e($submission['title']) ?></h2>
          <div class="meta">Kelas: <?= e($submission['course_name']) ?> · Deadline: <?= formatDate($submission['deadline']) ?></div>
        </div>
        <div>
          <button id="themeToggle" class="btn secondary" style="padding:8px 10px"><i class="fas fa-moon"></i></button>
        </div>
      </div>

      <div>
        <div class="small">Anda submit pada:</div>
        <div style="margin-top:6px;font-weight:700"><?= formatDate($submission['submitted_at']) ?></div>

        <div class="file-box">
          <div>
            <div class="file-name"><?= e($downloadName) ?></div>
            <div class="small">Ukuran file: <?php echo is_file(__DIR__ . '/../../uploads/assignments/' . $submission['file']) ? filesize(__DIR__ . '/../../uploads/assignments/' . $submission['file']) . ' bytes' : '-' ?></div>
          </div>

          <div class="file-actions">
            <a class="btn" href="<?= e($uploadUrl) ?>" download="<?= e($downloadName) ?>">Download</a>
            <a class="btn secondary" href="submit_assignment.php?id=<?= (int)$assignment_id ?>">Ganti Upload</a>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
  (function(){
    const themeToggle = document.getElementById('themeToggle');
    const html = document.documentElement;
    const storageKey = 'app-theme-mode';
    const saved = localStorage.getItem(storageKey);
    if (saved === 'dark' || (!saved && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      html.classList.add('dark-mode');
      updateIcon();
    }
    themeToggle.addEventListener('click', function(){
      html.classList.toggle('dark-mode');
      localStorage.setItem(storageKey, html.classList.contains('dark-mode') ? 'dark' : 'light');
      updateIcon();
    });
    function updateIcon(){
      const i = themeToggle.querySelector('i');
      if (!i) return;
      if (html.classList.contains('dark-mode')) { i.classList.remove('fa-moon'); i.classList.add('fa-sun'); }
      else { i.classList.remove('fa-sun'); i.classList.add('fa-moon'); }
    }
  })();
</script>
</body>
</html>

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
$assignment_id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['assignment_id']) ? (int)$_POST['assignment_id'] : 0);

if ($assignment_id <= 0) {
    die('Invalid assignment ID');
}

// Get assignment + course
$st = $conn->prepare("SELECT a.id, a.title, a.description, a.deadline, a.course_id, c.course_name FROM assignments a JOIN courses c ON c.id = a.course_id WHERE a.id = ?");
$st->bind_param('i', $assignment_id);
$st->execute();
$assignment = $st->get_result()->fetch_assoc();
$st->close();

if (!$assignment) {
    die('Assignment not found');
}

$course_id = (int)$assignment['course_id'];

// verify student enrolled
$vs = $conn->prepare("SELECT id FROM student_course WHERE student_id = ? AND course_id = ?");
$vs->bind_param('ii', $student_id, $course_id);
$vs->execute();
$enrolled = $vs->get_result()->num_rows > 0;
$vs->close();

if (!$enrolled) {
    die('You are not enrolled in this course');
}

// check existing submission
$sub_stmt = $conn->prepare("SELECT id, file, submitted_at FROM submissions WHERE assignment_id = ? AND student_id = ? LIMIT 1");
$sub_stmt->bind_param('ii', $assignment_id, $student_id);
$sub_stmt->execute();
$existing = $sub_stmt->get_result()->fetch_assoc();
$sub_stmt->close();

$err = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $err = 'Pilih file untuk diupload.';
    } else {
        $file = $_FILES['file'];
        $allowed = ['pdf','doc','docx','zip','rar','txt'];
        $maxBytes = 10 * 1024 * 1024; // 10MB
        if ($file['size'] > $maxBytes) {
            $err = 'Ukuran file maksimal 10MB.';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $err = 'Tipe file tidak diperbolehkan.';
            } else {
                // prepare upload dir
                $uploadDir = __DIR__ . '/../../uploads/assignments';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                // generate safe filename
                $safeBase = preg_replace('/[^a-zA-Z0-9-_\.]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
                $newName = time() . '_' . bin2hex(random_bytes(4)) . '_' . $safeBase . '.' . $ext;
                $dest = $uploadDir . '/' . $newName;

                if (!move_uploaded_file($file['tmp_name'], $dest)) {
                    $err = 'Gagal menyimpan file.';
                } else {
                    // insert or update submission
                    if ($existing) {
                        // delete old file
                        if (!empty($existing['file'])) {
                            $oldPath = __DIR__ . '/../../uploads/assignments/' . $existing['file'];
                            if (is_file($oldPath)) @unlink($oldPath);
                        }

                        $up = $conn->prepare("UPDATE submissions SET file = ?, submitted_at = NOW() WHERE id = ?");
                        $up->bind_param('si', $newName, $existing['id']);
                        if ($up->execute()) {
                            $success = 'Berhasil mengganti submission.';
                            // refresh existing info
                            $existing['file'] = $newName;
                            $existing['submitted_at'] = date('Y-m-d H:i:s');
                        } else {
                            $err = 'Gagal update database: ' . $up->error;
                        }
                        $up->close();
                    } else {
                        $ins = $conn->prepare("INSERT INTO submissions (assignment_id, student_id, file) VALUES (?, ?, ?)");
                        $ins->bind_param('iis', $assignment_id, $student_id, $newName);
                        if ($ins->execute()) {
                            $success = 'Berhasil submit tugas.';
                            // reload existing
                            $existing = ['id' => $ins->insert_id, 'file' => $newName, 'submitted_at' => date('Y-m-d H:i:s')];
                        } else {
                            $err = 'Gagal insert ke database: ' . $ins->error;
                        }
                        $ins->close();
                    }
                }
            }
        }
    }
}

function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function formatDate($d){ return $d ? date('d M Y H:i', strtotime($d)) : '-'; }

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Submit Tugas — <?= e($assignment['title']) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    :root{--bg:#f3f4f6;--card:#fff;--text:#0f172a;--muted:#6b7280;--accent:#0b5ed7;--danger:#ef4444;--success:#065f46;--radius:12px}
    :root.dark-mode{--bg:#0b1220;--card:#0f1724;--text:#f8fafc;--muted:#94a3b8;--accent:#3b82f6;--danger:#fca5a5;--success:#86efac}
    *{box-sizing:border-box}
    body{font-family:Inter, Arial, sans-serif;background:var(--bg);color:var(--text);padding:28px;transition:background-color .25s,color .25s}
    .container{max-width:820px;margin:0 auto}
    .card{background:var(--card);padding:22px;border-radius:var(--radius);border:1px solid rgba(0,0,0,0.04);box-shadow:0 6px 18px rgba(15,23,42,0.06)}
    .header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:10px;gap:12px}
    h2{margin:0;font-size:20px}
    .meta{color:var(--muted);margin-top:6px;margin-bottom:14px}
    .alert{padding:12px;border-radius:8px;margin-bottom:12px}
    .alert.error{background:rgba(254,202,202,0.18);color:var(--danger);border:1px solid rgba(254,202,202,0.3)}
    .alert.success{background:rgba(203,250,199,0.15);color:var(--success);border:1px solid rgba(134,239,172,0.2)}
    .form-group{margin-bottom:14px}
    input[type=file]{display:block}
    .btn{background:var(--accent);color:#fff;padding:10px 16px;border-radius:8px;border:0;cursor:pointer;font-weight:700}
    .btn.secondary{background:transparent;color:var(--text);border:1px solid rgba(0,0,0,0.06)}
    a.file-link{color:var(--accent);text-decoration:none}
    .theme-toggle{width:40px;height:40px;border-radius:8px;border:1px solid rgba(0,0,0,0.06);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;background:transparent}
    .small{font-size:13px;color:var(--muted)}
    @media(max-width:480px){body{padding:16px}}
</style>
</head>
<body>
    <div class="container">
    <div class="card">
        <div class="header">
            <div>
                <a class="small" href="course_detail.php?id=<?= $course_id ?>">← Kembali ke Mata Kuliah</a>
                <h2>Submit: <?= e($assignment['title']) ?></h2>
                <div class="meta">Deadline: <?= formatDate($assignment['deadline']) ?></div>
            </div>
            <button id="themeToggle" class="theme-toggle" title="Toggle theme"><i class="fas fa-moon"></i></button>
        </div>

    <?php if ($err): ?>
      <div class="alert error"><?= e($err) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($existing): ?>
      <div class="form-group">
        <strong>Anda sudah submit pada:</strong> <?= formatDate($existing['submitted_at']) ?><br>
        <strong>File:</strong> <a href="../../uploads/assignments/<?= e($existing['file']) ?>" target="_blank"><?= e($existing['file']) ?></a>
      </div>
    <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="assignment_id" value="<?= $assignment_id ?>">
            <div class="form-group">
                <label>Pilih file (pdf, doc, docx, zip, rar, txt) — maksimal 10MB</label><br>
                <input type="file" name="file" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn">Upload & Submit</button>
            </div>
        </form>
    </div>
    </div>

    <script>
        (function(){
            const themeToggle = document.getElementById('themeToggle');
            if (!themeToggle) return;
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

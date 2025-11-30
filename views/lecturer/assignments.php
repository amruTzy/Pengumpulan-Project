<?php

session_start();

if (!file_exists(__DIR__ . '/../../config/db.php')) {
    die('Missing config/db.php');
}

require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'lecturer') {
    header('Location: ../../login.php');
    exit;
}

$lecturer_id = (int) $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? (int) $_GET['course_id'] : 0;

if ($course_id <= 0) {
    die('Invalid course ID');
}

// ======= VERIFY COURSE BELONGS TO LECTURER =======
$verify_stmt = $conn->prepare("
    SELECT c.id FROM courses c
    JOIN lecturer_course lc ON lc.course_id = c.id
    WHERE c.id = ? AND lc.lecturer_id = ?
");
$verify_stmt->bind_param('ii', $course_id, $lecturer_id);
$verify_stmt->execute();
if ($verify_stmt->get_result()->num_rows === 0) {
    die('Unauthorized access');
}
$verify_stmt->close();

// ======= GET COURSE INFO =======
$course_stmt = $conn->prepare("
    SELECT c.id, c.course_name, c.class_code, c.semester
    FROM courses c
    WHERE c.id = ?
");
$course_stmt->bind_param('i', $course_id);
$course_stmt->execute();
$course = $course_stmt->get_result()->fetch_assoc();
$course_stmt->close();

// ======= HANDLE CREATE ASSIGNMENT =======
$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $deadline = $_POST['deadline'] ?? '';

    if (empty($title) || empty($deadline)) {
        $msg = 'Judul dan deadline harus diisi';
        $msg_type = 'error';
    } else {
        $create_stmt = $conn->prepare("
            INSERT INTO assignments (course_id, title, description, deadline)
            VALUES (?, ?, ?, ?)
        ");
        $create_stmt->bind_param('isss', $course_id, $title, $description, $deadline);
        
        if ($create_stmt->execute()) {
            $msg = 'Tugas berhasil dibuat';
            $msg_type = 'success';
        } else {
            $msg = 'Gagal membuat tugas: ' . $create_stmt->error;
            $msg_type = 'error';
        }
        $create_stmt->close();
    }
}

// ======= HANDLE DELETE ASSIGNMENT =======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $assignment_id = (int) $_POST['assignment_id'];
    
    $delete_stmt = $conn->prepare("
        DELETE FROM assignments
        WHERE id = ? AND course_id = ?
    ");
    $delete_stmt->bind_param('ii', $assignment_id, $course_id);
    
    if ($delete_stmt->execute()) {
        $msg = 'Tugas berhasil dihapus';
        $msg_type = 'success';
    } else {
        $msg = 'Gagal menghapus tugas';
        $msg_type = 'error';
    }
    $delete_stmt->close();
}

// ======= GET ASSIGNMENTS =======
$assign_stmt = $conn->prepare("
    SELECT a.id, a.title, a.description, a.deadline, a.created_at,
           COUNT(s.id) as submission_count
    FROM assignments a
    LEFT JOIN submissions s ON s.assignment_id = a.id
    WHERE a.course_id = ?
    GROUP BY a.id
    ORDER BY a.deadline DESC
");
$assign_stmt->bind_param('i', $course_id);
$assign_stmt->execute();
$assignments = $assign_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$assign_stmt->close();

function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function formatDate($date) { return date('d M Y H:i', strtotime($date)); }

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Manajemen Tugas — <?= e($course['course_name']) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  :root {
    --bg: #f8fafc;
    --bg-secondary: #f1f5f9;
    --card: #fff;
    --card-border: #e2e8f0;
    --text: #1e293b;
    --text-muted: #64748b;
    --accent: #0b5ed7;
    --accent-hover: #0a58ca;
    --success: #22c55e;
    --danger: #ef4444;
    --shadow: 0 1px 3px rgba(0,0,0,0.1), 0 1px 2px rgba(0,0,0,0.06);
    --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
    --radius: 12px;
  }

  :root.dark-mode {
    --bg: #0f172a;
    --bg-secondary: #1e293b;
    --card: #1a2332;
    --card-border: #334155;
    --text: #f1f5f9;
    --text-muted: #cbd5e1;
    --accent: #3b82f6;
    --accent-hover: #2563eb;
  }

  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }

  body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    background: var(--bg);
    color: var(--text);
    transition: background-color 0.3s, color 0.3s;
    line-height: 1.6;
  }

  .container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 24px 16px;
  }

  header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 32px;
    gap: 16px;
  }

  .back-link {
    width: 44px;
    height: 44px;
    border-radius: 8px;
    border: 1px solid var(--card-border);
    background: var(--card);
    color: var(--text);
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    font-size: 18px;
    transition: all 0.2s;
  }

  .back-link:hover {
    background: var(--bg-secondary);
    transform: translateX(-4px);
  }

  .header-content {
    flex: 1;
  }

  .header-content h1 {
    font-size: 28px;
    margin: 0 0 4px 0;
  }

  .header-sub {
    color: var(--text-muted);
    font-size: 14px;
  }

  .btn-icon {
    width: 44px;
    height: 44px;
    border-radius: 8px;
    border: 1px solid var(--card-border);
    background: var(--card);
    color: var(--text);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    transition: all 0.2s;
  }

  .btn-icon:hover {
    background: var(--bg-secondary);
    transform: scale(1.05);
  }

  /* ===== ALERT ===== */
  .alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .alert-success {
    background: rgba(34, 197, 94, 0.15);
    color: var(--success);
    border: 1px solid rgba(34, 197, 94, 0.3);
  }

  .alert-error {
    background: rgba(239, 68, 68, 0.15);
    color: var(--danger);
    border: 1px solid rgba(239, 68, 68, 0.3);
  }

  .alert i {
    font-size: 18px;
  }

  /* ===== CREATE FORM ===== */
  .form-card {
    background: var(--card);
    border: 1px solid var(--card-border);
    border-radius: var(--radius);
    padding: 24px;
    margin-bottom: 32px;
    box-shadow: var(--shadow);
  }

  .form-title {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 20px;
    color: var(--text);
  }

  .form-group {
    margin-bottom: 16px;
  }

  .form-label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 6px;
    color: var(--text);
  }

  .form-input,
  .form-textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--card-border);
    border-radius: 6px;
    background: var(--bg);
    color: var(--text);
    font-family: inherit;
    font-size: 14px;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  .form-input:focus,
  .form-textarea:focus {
    outline: none;
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(11, 94, 215, 0.1);
  }

  .form-textarea {
    resize: vertical;
    min-height: 100px;
  }

  .form-actions {
    display: flex;
    gap: 12px;
  }

  .btn {
    padding: 10px 20px;
    border-radius: 6px;
    border: none;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s;
  }

  .btn-primary {
    background: var(--accent);
    color: white;
  }

  .btn-primary:hover {
    background: var(--accent-hover);
    transform: translateY(-2px);
  }

  .btn-secondary {
    background: var(--bg-secondary);
    color: var(--text);
    border: 1px solid var(--card-border);
  }

  .btn-secondary:hover {
    background: var(--card-border);
  }

  /* ===== ASSIGNMENTS LIST ===== */
  .section-title {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 20px;
    color: var(--text);
  }

  .assignments-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
  }

  .assignment-item {
    background: var(--card);
    border: 1px solid var(--card-border);
    border-radius: var(--radius);
    padding: 20px;
    box-shadow: var(--shadow);
    transition: all 0.3s;
  }

  .assignment-item:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
    border-color: var(--accent);
  }

  .assignment-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 12px;
  }

  .assignment-title {
    font-size: 16px;
    font-weight: 700;
    color: var(--accent);
    margin: 0;
  }

  .assignment-meta {
    display: flex;
    gap: 16px;
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 12px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--card-border);
  }

  .meta-item {
    display: flex;
    align-items: center;
    gap: 4px;
  }

  .meta-item i {
    color: var(--accent);
  }

  .assignment-description {
    color: var(--text-muted);
    font-size: 14px;
    line-height: 1.5;
    margin-bottom: 12px;
  }

  .assignment-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .submission-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: rgba(11, 94, 215, 0.15);
    color: var(--accent);
    padding: 4px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 13px;
  }

  .assignment-actions {
    display: flex;
    gap: 8px;
  }

  .btn-sm {
    padding: 6px 12px;
    border-radius: 4px;
    border: none;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 4px;
    transition: all 0.2s;
  }

  .btn-sm.primary {
    background: var(--accent);
    color: white;
  }

  .btn-sm.primary:hover {
    background: var(--accent-hover);
  }

  .btn-sm.danger {
    background: rgba(239, 68, 68, 0.15);
    color: var(--danger);
  }

  .btn-sm.danger:hover {
    background: var(--danger);
    color: white;
  }

  /* ===== EMPTY STATE ===== */
  .empty-state {
    text-align: center;
    padding: 48px 32px;
    background: var(--bg-secondary);
    border: 2px dashed var(--card-border);
    border-radius: var(--radius);
  }

  .empty-icon {
    font-size: 48px;
    color: var(--text-muted);
    margin-bottom: 16px;
  }

  .empty-title {
    font-size: 18px;
    font-weight: 600;
    color: var(--text);
  }

  /* ===== MODAL ===== */
  .modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
  }

  .modal.active {
    display: flex;
  }

  .modal-content {
    background: var(--card);
    border-radius: var(--radius);
    padding: 24px;
    max-width: 400px;
    width: 90%;
  }

  .modal-title {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 16px;
  }

  .modal-text {
    color: var(--text-muted);
    margin-bottom: 20px;
  }

  .modal-actions {
    display: flex;
    gap: 12px;
  }

  .modal-actions .btn {
    flex: 1;
  }

  @media (max-width: 768px) {
    header {
      flex-direction: column;
      align-items: flex-start;
    }

    .header-content h1 {
      font-size: 22px;
    }

    .form-actions {
      flex-direction: column;
    }

    .assignment-header {
      flex-direction: column;
    }

    .assignment-footer {
      flex-direction: column;
      align-items: flex-start;
      gap: 12px;
    }

    .assignment-actions {
      width: 100%;
    }
  }

  @media (max-width: 480px) {
    .container {
      padding: 16px;
    }

    header h1 {
      font-size: 20px;
    }

    .form-card {
      padding: 16px;
    }

    .assignment-meta {
      flex-direction: column;
      gap: 8px;
    }
  }
</style>
</head>
<body>
  <div class="container">
    <!-- Header -->
    <header>
      <a href="dashboard.php" class="back-link" title="Kembali">
        <i class="fas fa-arrow-left"></i>
      </a>
      <div class="header-content">
        <h1>Manajemen Tugas</h1>
        <div class="header-sub"><?= e($course['course_name']) ?> (<?= e($course['class_code']) ?>)</div>
      </div>
      <button class="btn-icon" id="themeToggle" title="Toggle dark mode">
        <i class="fas fa-moon"></i>
      </button>
    </header>

    <!-- Alert Messages -->
    <?php if ($msg): ?>
      <div class="alert <?= $msg_type === 'success' ? 'alert-success' : 'alert-error' ?>">
        <i class="fas <?= $msg_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
        <span><?= e($msg) ?></span>
      </div>
    <?php endif; ?>

    <!-- Create Assignment Form -->
    <div class="form-card">
      <h3 class="form-title">
        <i class="fas fa-plus"></i> Buat Tugas Baru
      </h3>

      <form method="POST">
        <input type="hidden" name="action" value="create">

        <div class="form-group">
          <label class="form-label">Judul Tugas <span style="color: var(--danger);">*</span></label>
          <input type="text" name="title" class="form-input" placeholder="Contoh: Laporan Analisis Sistem" required>
        </div>

        <div class="form-group">
          <label class="form-label">Deskripsi</label>
          <textarea name="description" class="form-textarea" placeholder="Jelaskan detail tugas..."></textarea>
        </div>

        <div class="form-group">
          <label class="form-label">Deadline <span style="color: var(--danger);">*</span></label>
          <input type="datetime-local" name="deadline" class="form-input" required>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-check"></i> Buat Tugas
          </button>
          <button type="reset" class="btn btn-secondary">
            <i class="fas fa-redo"></i> Reset
          </button>
        </div>
      </form>
    </div>

    <!-- Assignments List -->
    <h2 class="section-title">Daftar Tugas (<?= count($assignments) ?>)</h2>

    <?php if (empty($assignments)): ?>
      <div class="empty-state">
        <div class="empty-icon"><i class="fas fa-inbox"></i></div>
        <div class="empty-title">Belum ada tugas</div>
      </div>
    <?php else: ?>
      <div class="assignments-list">
        <?php foreach($assignments as $a): ?>
          <div class="assignment-item">
            <div class="assignment-header">
              <h3 class="assignment-title"><?= e($a['title']) ?></h3>
            </div>

            <?php if ($a['description']): ?>
              <div class="assignment-description">
                <?= nl2br(e(substr($a['description'], 0, 150))) ?><?= strlen($a['description']) > 150 ? '...' : '' ?>
              </div>
            <?php endif; ?>

            <div class="assignment-meta">
              <div class="meta-item">
                <i class="fas fa-calendar"></i>
                <span>Deadline: <strong><?= formatDate($a['deadline']) ?></strong></span>
              </div>
              <div class="meta-item">
                <i class="fas fa-file-upload"></i>
                <span>Dibuat: <strong><?= formatDate($a['created_at']) ?></strong></span>
              </div>
            </div>

            <div class="assignment-footer">
              <span class="submission-badge">
                <i class="fas fa-file-download"></i>
                <?= (int)$a['submission_count'] ?> submission
              </span>

              <div class="assignment-actions">
                <a href="submissions.php?assignment_id=<?= (int)$a['id'] ?>" class="btn-sm primary">
                  <i class="fas fa-file-download"></i> Lihat Submission
                </a>
                <button class="btn-sm danger" onclick="showDeleteModal(<?= (int)$a['id'] ?>, '<?= e($a['title']) ?>')">
                  <i class="fas fa-trash"></i> Hapus
                </button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Delete Modal -->
  <div class="modal" id="deleteModal">
    <div class="modal-content">
      <h3 class="modal-title">Hapus Tugas?</h3>
      <p class="modal-text">Anda yakin ingin menghapus tugas "<span id="deleteTitleSpan"></span>"?</p>
      <div class="modal-actions">
        <form method="POST" style="flex: 1;">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="assignment_id" id="deleteAssignmentId">
          <button type="submit" class="btn btn-danger" style="width: 100%; background: var(--danger); color: white;">
            Hapus
          </button>
        </form>
        <button class="btn btn-secondary" onclick="closeDeleteModal()">Batal</button>
      </div>
    </div>
  </div>

  <script>
    function showDeleteModal(id, title) {
      document.getElementById('deleteAssignmentId').value = id;
      document.getElementById('deleteTitleSpan').textContent = title;
      document.getElementById('deleteModal').classList.add('active');
    }

    function closeDeleteModal() {
      document.getElementById('deleteModal').classList.remove('active');
    }

    const themeToggle = document.getElementById('themeToggle');
    const html = document.documentElement;
    const storageKey = 'app-theme-mode';

    const savedTheme = localStorage.getItem(storageKey);
    if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      html.classList.add('dark-mode');
      updateThemeIcon();
    }

    themeToggle.addEventListener('click', function() {
      html.classList.toggle('dark-mode');
      localStorage.setItem(storageKey, html.classList.contains('dark-mode') ? 'dark' : 'light');
      updateThemeIcon();
    });

    function updateThemeIcon() {
      const icon = themeToggle.querySelector('i');
      if (html.classList.contains('dark-mode')) {
        icon.classList.remove('fa-moon');
        icon.classList.add('fa-sun');
      } else {
        icon.classList.remove('fa-sun');
        icon.classList.add('fa-moon');
      }
    }
  </script>
</body>
</html>

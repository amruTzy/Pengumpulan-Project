<?php

session_start();

// ======= CONFIG & AUTH CHECK =======
if (!file_exists(__DIR__ . '/../../config/db.php')) {
    die('Missing config/db.php');
}

require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header('Location: ../../login.php');
    exit;
}

$student_id = (int) $_SESSION['user_id'];
$course_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($course_id <= 0) {
    die('Invalid course ID');
}

// ======= GET COURSE DETAIL =======
$course_stmt = $conn->prepare("
    SELECT c.id, c.course_name, c.class_code, c.sks, c.day, c.semester, c.room,
           GROUP_CONCAT(u.name SEPARATOR ', ') AS lecturers
    FROM courses c
    LEFT JOIN lecturer_course lc ON lc.course_id = c.id
    LEFT JOIN users u ON u.id = lc.lecturer_id
    WHERE c.id = ?
    GROUP BY c.id
");
$course_stmt->bind_param('i', $course_id);
$course_stmt->execute();
$course_result = $course_stmt->get_result();
$course = $course_result->fetch_assoc();
$course_stmt->close();

if (!$course) {
    die('Course not found');
}

// Verify student is enrolled
$verify_stmt = $conn->prepare("SELECT id FROM student_course WHERE student_id = ? AND course_id = ?");
$verify_stmt->bind_param('ii', $student_id, $course_id);
$verify_stmt->execute();
if ($verify_stmt->get_result()->num_rows === 0) {
    die('You are not enrolled in this course');
}
$verify_stmt->close();

// ======= GET ASSIGNMENTS =======
$assign_stmt = $conn->prepare("
    SELECT a.id, a.title, a.description, a.deadline, a.created_at,
           COUNT(s.id) as submission_count,
           MAX(CASE WHEN s.student_id = ? THEN 1 ELSE 0 END) as has_submitted
    FROM assignments a
    LEFT JOIN submissions s ON s.assignment_id = a.id
    WHERE a.course_id = ?
    GROUP BY a.id
    ORDER BY a.deadline DESC
");
$assign_stmt->bind_param('ii', $student_id, $course_id);
$assign_stmt->execute();
$assign_result = $assign_stmt->get_result();
$assignments = $assign_result->fetch_all(MYSQLI_ASSOC);
$assign_stmt->close();

function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function formatDate($date) { return date('d M Y H:i', strtotime($date)); }

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title><?= e($course['course_name']) ?> — Detail Mata Kuliah</title>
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
    --warning: #f59e0b;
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

  /* ===== HEADER ===== */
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
    margin: 0 0 8px 0;
  }

  .header-meta {
    display: flex;
    gap: 20px;
    font-size: 14px;
    color: var(--text-muted);
  }

  .theme-toggle {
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

  .theme-toggle:hover {
    background: var(--bg-secondary);
    transform: scale(1.05);
  }

  /* ===== COURSE INFO CARD ===== */
  .course-info {
    background: var(--card);
    border: 1px solid var(--card-border);
    border-radius: var(--radius);
    padding: 24px;
    margin-bottom: 32px;
    box-shadow: var(--shadow);
  }

  .info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
  }

  .info-item {
    display: flex;
    flex-direction: column;
  }

  .info-label {
    font-size: 13px;
    color: var(--text-muted);
    font-weight: 600;
    margin-bottom: 4px;
    text-transform: uppercase;
  }

  .info-value {
    font-size: 16px;
    font-weight: 500;
    color: var(--text);
  }

  /* ===== SECTION TITLE ===== */
  .section-title {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 20px;
    color: var(--text);
  }

  /* ===== ASSIGNMENTS LIST ===== */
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
    transition: all 0.3s;
  }

  .assignment-item:hover {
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
    font-size: 18px;
    font-weight: 600;
    color: var(--accent);
    margin: 0;
  }

  .assignment-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
  }

  .status-submitted {
    background: rgba(34, 197, 94, 0.15);
    color: var(--success);
  }

  .status-pending {
    background: rgba(245, 158, 11, 0.15);
    color: var(--warning);
  }

  .assignment-description {
    color: var(--text-muted);
    font-size: 14px;
    margin-bottom: 12px;
    line-height: 1.5;
  }

  .assignment-meta {
    display: flex;
    gap: 20px;
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--card-border);
  }

  .meta-item {
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .meta-item i {
    color: var(--accent);
  }

  .assignment-actions {
    display: flex;
    gap: 12px;
  }

  .btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: 6px;
    border: none;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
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
    margin-bottom: 8px;
  }

  .empty-text {
    color: var(--text-muted);
    font-size: 14px;
  }

  /* ===== RESPONSIVE ===== */
  @media (max-width: 768px) {
    header {
      flex-direction: column;
      align-items: flex-start;
    }

    .header-content h1 {
      font-size: 22px;
    }

    .header-meta {
      flex-wrap: wrap;
      gap: 12px;
    }

    .info-grid {
      grid-template-columns: 1fr;
    }

    .assignment-header {
      flex-direction: column;
    }

    .assignment-actions {
      flex-direction: column;
    }

    .btn {
      justify-content: center;
    }
  }

  @media (max-width: 480px) {
    .container {
      padding: 16px;
    }

    .header-content h1 {
      font-size: 20px;
    }

    .section-title {
      font-size: 18px;
    }

    .assignment-title {
      font-size: 16px;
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
        <h1><?= e($course['course_name']) ?></h1>
        <div class="header-meta">
          <span><i class="fas fa-tag"></i> <?= e($course['class_code']) ?></span>
          <span><i class="fas fa-book"></i> <?= e($course['sks']) ?> SKS</span>
          <span><i class="fas fa-calendar"></i> <?= e($course['day']) ?></span>
        </div>
      </div>
      <button class="theme-toggle" id="themeToggle" title="Toggle dark mode">
        <i class="fas fa-moon"></i>
      </button>
    </header>

    <!-- Course Info -->
    <div class="course-info">
      <div class="info-grid">
        <div class="info-item">
          <div class="info-label">Kode Kelas</div>
          <div class="info-value"><?= e($course['class_code']) ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">Dosen Pengampu</div>
          <div class="info-value"><?= e($course['lecturers'] ?: '-') ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">Ruangan</div>
          <div class="info-value"><?= e($course['room'] ?: '-') ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">Semester</div>
          <div class="info-value">Semester <?= e($course['semester']) ?></div>
        </div>
      </div>
    </div>

    <!-- Assignments Section -->
    <section>
      <h2 class="section-title">Daftar Tugas (<?= count($assignments) ?>)</h2>

      <?php if (empty($assignments)): ?>
        <div class="empty-state">
          <div class="empty-icon">
            <i class="fas fa-inbox"></i>
          </div>
          <div class="empty-title">Belum ada tugas</div>
          <div class="empty-text">Dosen belum membuat tugas untuk mata kuliah ini.</div>
        </div>
      <?php else: ?>
        <div class="assignments-list">
          <?php foreach($assignments as $a): 
            $is_submitted = (int)$a['has_submitted'] === 1;
            $deadline = strtotime($a['deadline']);
            $is_overdue = time() > $deadline && !$is_submitted;
          ?>
            <div class="assignment-item">
              <div class="assignment-header">
                <h3 class="assignment-title"><?= e($a['title']) ?></h3>
                <span class="assignment-status <?= $is_submitted ? 'status-submitted' : 'status-pending' ?>">
                  <i class="fas <?= $is_submitted ? 'fa-check-circle' : 'fa-clock' ?>"></i>
                  <?= $is_submitted ? 'Sudah submit' : ($is_overdue ? 'Terlambat' : 'Belum submit') ?>
                </span>
              </div>

              <?php if ($a['description']): ?>
                <div class="assignment-description">
                  <?= nl2br(e($a['description'])) ?>
                </div>
              <?php endif; ?>

              <div class="assignment-meta">
                <div class="meta-item">
                  <i class="fas fa-calendar"></i>
                  Deadline: <strong><?= formatDate($a['deadline']) ?></strong>
                </div>
                <div class="meta-item">
                  <i class="fas fa-users"></i>
                  Submit: <strong><?= $a['submission_count'] ?></strong> dari siswa
                </div>
              </div>

              <div class="assignment-actions">
                <a href="assignment_detail.php?id=<?= (int)$a['id'] ?>" class="btn btn-primary">
                  <i class="fas fa-file-alt"></i> Lihat Detail
                </a>
                <?php if (!$is_submitted): ?>
                  <a href="submit_assignment.php?id=<?= (int)$a['id'] ?>" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Submit Tugas
                  </a>
                <?php else: ?>
                  <a href="my_submission.php?id=<?= (int)$a['id'] ?>" class="btn btn-secondary">
                    <i class="fas fa-eye"></i> Lihat Submission
                  </a>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <script>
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

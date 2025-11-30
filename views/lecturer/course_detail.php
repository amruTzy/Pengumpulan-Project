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
$course_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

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

// ======= GET COURSE DETAIL =======
$course_stmt = $conn->prepare("
    SELECT c.id, c.course_name, c.class_code, c.sks, c.day, c.semester, c.room
    FROM courses c
    WHERE c.id = ?
");
$course_stmt->bind_param('i', $course_id);
$course_stmt->execute();
$course = $course_stmt->get_result()->fetch_assoc();
$course_stmt->close();

// ======= GET ENROLLED STUDENTS =======
$students_stmt = $conn->prepare("
    SELECT u.id, u.name, u.email,
           COUNT(s.id) as submission_count,
           COUNT(DISTINCT a.id) as assignment_count
    FROM student_course sc
    JOIN users u ON u.id = sc.student_id
    LEFT JOIN submissions s ON s.student_id = u.id
    LEFT JOIN assignments a ON a.course_id = ?
    WHERE sc.course_id = ?
    GROUP BY u.id
    ORDER BY u.name
");
$students_stmt->bind_param('ii', $course_id, $course_id);
$students_stmt->execute();
$students = $students_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$students_stmt->close();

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
    max-width: 1200px;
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
    margin: 0 0 8px 0;
  }

  .header-meta {
    display: flex;
    gap: 20px;
    font-size: 14px;
    color: var(--text-muted);
  }

  .toolbar {
    display: flex;
    gap: 12px;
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
    text-decoration: none;
    transition: all 0.2s;
  }

  .btn-icon:hover {
    background: var(--bg-secondary);
    transform: scale(1.05);
  }

  .info-card {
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

  .section-title {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 20px;
    margin-top: 32px;
    color: var(--text);
  }

  .section-title:first-of-type {
    margin-top: 0;
  }

  /* ===== TABS ===== */
  .tabs {
    display: flex;
    gap: 0;
    border-bottom: 2px solid var(--card-border);
    margin-bottom: 24px;
  }

  .tab {
    padding: 12px 20px;
    background: transparent;
    border: none;
    color: var(--text-muted);
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    position: relative;
    transition: color 0.2s;
  }

  .tab:hover {
    color: var(--text);
  }

  .tab.active {
    color: var(--accent);
  }

  .tab.active::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    right: 0;
    height: 2px;
    background: var(--accent);
  }

  .tab-content {
    display: none;
  }

  .tab-content.active {
    display: block;
  }

  /* ===== TABLE ===== */
  .table-wrapper {
    background: var(--card);
    border: 1px solid var(--card-border);
    border-radius: var(--radius);
    overflow: hidden;
    box-shadow: var(--shadow);
  }

  .table-container {
    overflow-x: auto;
  }

  table {
    width: 100%;
    border-collapse: collapse;
  }

  thead {
    background: var(--bg-secondary);
    border-bottom: 2px solid var(--card-border);
  }

  th {
    padding: 12px 16px;
    text-align: left;
    font-weight: 600;
    font-size: 13px;
    color: var(--text-muted);
    text-transform: uppercase;
  }

  tbody tr {
    border-bottom: 1px solid var(--card-border);
    transition: background-color 0.2s;
  }

  tbody tr:hover {
    background: var(--bg-secondary);
  }

  tbody tr:last-child {
    border-bottom: none;
  }

  td {
    padding: 12px 16px;
    font-size: 14px;
  }

  .name-cell {
    font-weight: 600;
    color: var(--text);
  }

  .email-cell {
    color: var(--text-muted);
    font-size: 13px;
  }

  .stat-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(11, 94, 215, 0.15);
    color: var(--accent);
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 600;
    font-size: 13px;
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

    table {
      font-size: 12px;
    }

    th, td {
      padding: 8px 12px;
    }
  }

  @media (max-width: 480px) {
    .container {
      padding: 16px;
    }

    header h1 {
      font-size: 20px;
    }

    .tabs {
      overflow-x: auto;
    }

    .tab {
      padding: 10px 16px;
      font-size: 13px;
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
          <span><i class="fas fa-calendar"></i> <?= e($course['day']) ?></span>
          <span><i class="fas fa-book"></i> <?= e($course['sks']) ?> SKS</span>
        </div>
      </div>
      <div class="toolbar">
        <button class="btn-icon" id="themeToggle" title="Toggle dark mode">
          <i class="fas fa-moon"></i>
        </button>
      </div>
    </header>

    <!-- Info Card -->
    <div class="info-card">
      <div class="info-grid">
        <div class="info-item">
          <div class="info-label">Kode Kelas</div>
          <div class="info-value"><?= e($course['class_code']) ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">SKS</div>
          <div class="info-value"><?= e($course['sks']) ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">Hari</div>
          <div class="info-value"><?= e($course['day']) ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">Ruangan</div>
          <div class="info-value"><?= e($course['room'] ?: '-') ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">Semester</div>
          <div class="info-value">Semester <?= e($course['semester']) ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">Total Mahasiswa</div>
          <div class="info-value"><?= count($students) ?></div>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
      <button class="tab active" onclick="switchTab(event, 'students')">
        <i class="fas fa-users"></i> Daftar Mahasiswa (<?= count($students) ?>)
      </button>
      <button class="tab" onclick="switchTab(event, 'assignments')">
        <i class="fas fa-tasks"></i> Tugas (<?= count($assignments) ?>)
      </button>
    </div>

    <!-- Students Tab -->
    <div id="students" class="tab-content active">
      <?php if (empty($students)): ?>
        <div class="empty-state">
          <div class="empty-icon"><i class="fas fa-inbox"></i></div>
          <div class="empty-title">Belum ada mahasiswa</div>
        </div>
      <?php else: ?>
        <div class="table-wrapper">
          <div class="table-container">
            <table>
              <thead>
                <tr>
                  <th>Nama Mahasiswa</th>
                  <th>Email</th>
                  <th>Submission</th>
                  <th>Progress</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($students as $s): 
                  $progress = $s['assignment_count'] > 0 
                    ? round(($s['submission_count'] / $s['assignment_count']) * 100) 
                    : 0;
                ?>
                  <tr>
                    <td><div class="name-cell"><?= e($s['name']) ?></div></td>
                    <td><div class="email-cell"><?= e($s['email']) ?></div></td>
                    <td><span class="stat-badge"><?= (int)$s['submission_count'] ?>/<?= (int)$s['assignment_count'] ?></span></td>
                    <td><?= $progress ?>%</td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Assignments Tab -->
    <div id="assignments" class="tab-content">
      <?php if (empty($assignments)): ?>
        <div class="empty-state">
          <div class="empty-icon"><i class="fas fa-inbox"></i></div>
          <div class="empty-title">Belum ada tugas</div>
        </div>
      <?php else: ?>
        <div class="table-wrapper">
          <div class="table-container">
            <table>
              <thead>
                <tr>
                  <th>Judul Tugas</th>
                  <th>Deadline</th>
                  <th>Submission</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($assignments as $a): ?>
                  <tr>
                    <td><strong><?= e($a['title']) ?></strong></td>
                    <td><?= formatDate($a['deadline']) ?></td>
                    <td><span class="stat-badge"><?= (int)$a['submission_count'] ?></span></td>
                    <td>
                      <a href="submissions.php?assignment_id=<?= (int)$a['id'] ?>" style="color: var(--accent); text-decoration: none;">
                        <i class="fas fa-file-download"></i> Lihat
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script>
    function switchTab(e, tabName) {
      const tabs = document.querySelectorAll('.tab');
      const contents = document.querySelectorAll('.tab-content');

      tabs.forEach(tab => tab.classList.remove('active'));
      contents.forEach(content => content.classList.remove('active'));

      e.target.closest('.tab').classList.add('active');
      document.getElementById(tabName).classList.add('active');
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

<?php

session_start();

// ======= CONFIG & AUTH CHECK =======
if (!file_exists(__DIR__ . '/../../config/db.php')) {
    die('Missing config/db.php');
}

require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'lecturer') {
    header('Location: ../../login.php');
    exit;
}

$lecturer_id = (int) $_SESSION['user_id'];

// ======= GET LECTURER'S COURSES =======
$courses_stmt = $conn->prepare("
    SELECT c.id, c.course_name, c.class_code, c.sks, c.day, c.semester, c.room,
           COUNT(DISTINCT sc.student_id) as student_count,
           COUNT(DISTINCT a.id) as assignment_count,
           COUNT(DISTINCT s.id) as submission_count
    FROM courses c
    LEFT JOIN lecturer_course lc ON lc.course_id = c.id
    LEFT JOIN student_course sc ON sc.course_id = c.id
    LEFT JOIN assignments a ON a.course_id = c.id
    LEFT JOIN submissions s ON s.assignment_id = a.id
    WHERE lc.lecturer_id = ?
    GROUP BY c.id
    ORDER BY c.semester DESC, c.course_name
");
$courses_stmt->bind_param('i', $lecturer_id);
$courses_stmt->execute();
$courses_result = $courses_stmt->get_result();
$courses = $courses_result->fetch_all(MYSQLI_ASSOC);
$courses_stmt->close();

// ======= GET RECENT SUBMISSIONS =======
$recent_stmt = $conn->prepare("
    SELECT s.id, s.submitted_at, a.title, c.course_name, u.name,
           a.deadline, a.id as assignment_id, c.id as course_id
    FROM submissions s
    JOIN assignments a ON a.id = s.assignment_id
    JOIN courses c ON c.id = a.course_id
    JOIN users u ON u.id = s.student_id
    JOIN lecturer_course lc ON lc.course_id = c.id
    WHERE lc.lecturer_id = ?
    ORDER BY s.submitted_at DESC
    LIMIT 10
");
$recent_stmt->bind_param('i', $lecturer_id);
$recent_stmt->execute();
$recent_result = $recent_stmt->get_result();
$recent_submissions = $recent_result->fetch_all(MYSQLI_ASSOC);
$recent_stmt->close();

// ======= GET STATISTICS =======
$total_students = 0;
$total_assignments = 0;
$total_submissions = 0;

foreach ($courses as $c) {
    $total_students += (int)$c['student_count'];
    $total_assignments += (int)$c['assignment_count'];
    $total_submissions += (int)$c['submission_count'];
}

function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function formatDate($date) { return date('d M Y H:i', strtotime($date)); }

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Dashboard Dosen</title>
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
    max-width: 1200px;
    margin: 0 auto;
    padding: 24px 16px;
  }

  /* ===== HEADER ===== */
  header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 32px;
    gap: 20px;
    flex-wrap: wrap;
  }

  .brand {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
    min-width: 200px;
  }

  .brand img {
    height: 40px;
    width: 40px;
    border-radius: 8px;
  }

  .brand-info h1 {
    font-size: 24px;
    font-weight: 700;
    margin: 0;
  }

  .brand-info p {
    font-size: 13px;
    color: var(--text-muted);
    margin: 4px 0 0 0;
  }

  .toolbar {
    display: flex;
    align-items: center;
    gap: 12px;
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

  .btn-logout {
    width: 44px;
    height: 44px;
    border-radius: 8px;
    border: 1px solid var(--card-border);
    background: var(--card);
    color: #ef4444;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    text-decoration: none;
    transition: all 0.2s;
  }

  .btn-logout:hover {
    background: #fef2f2;
    border-color: #fecaca;
    transform: scale(1.05);
  }

  :root.dark-mode .btn-logout:hover {
    background: rgba(239, 68, 68, 0.15);
    border-color: #7f1d1d;
  }

  /* ===== STATS GRID ===== */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 32px;
  }

  .stat-card {
    background: var(--card);
    border: 1px solid var(--card-border);
    border-radius: var(--radius);
    padding: 20px;
    box-shadow: var(--shadow);
  }

  .stat-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
  }

  .stat-label {
    font-size: 13px;
    color: var(--text-muted);
    font-weight: 600;
    text-transform: uppercase;
  }

  .stat-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
  }

  .stat-icon.blue {
    background: rgba(11, 94, 215, 0.15);
    color: var(--accent);
  }

  .stat-icon.green {
    background: rgba(34, 197, 94, 0.15);
    color: var(--success);
  }

  .stat-icon.yellow {
    background: rgba(245, 158, 11, 0.15);
    color: var(--warning);
  }

  .stat-value {
    font-size: 32px;
    font-weight: 700;
    color: var(--text);
  }

  /* ===== SECTION TITLE ===== */
  .section-title {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 20px;
    color: var(--text);
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .section-title a {
    font-size: 14px;
    color: var(--accent);
    text-decoration: none;
    font-weight: 500;
  }

  .section-title a:hover {
    text-decoration: underline;
  }

  /* ===== COURSES GRID ===== */
  .courses-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
    margin-bottom: 32px;
  }

  .course-card {
    background: var(--card);
    border: 1px solid var(--card-border);
    border-radius: var(--radius);
    padding: 20px;
    box-shadow: var(--shadow);
    transition: all 0.3s;
  }

  .course-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
    border-color: var(--accent);
  }

  .course-header {
    margin-bottom: 16px;
  }

  .course-title {
    font-size: 18px;
    font-weight: 700;
    color: var(--accent);
    margin: 0 0 4px 0;
  }

  .course-code {
    font-size: 13px;
    color: var(--text-muted);
  }

  .course-meta {
    display: flex;
    flex-direction: column;
    gap: 8px;
    font-size: 13px;
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--card-border);
  }

  .meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--text-muted);
  }

  .meta-item i {
    color: var(--accent);
    width: 16px;
  }

  .course-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 16px;
  }

  .stat-mini {
    text-align: center;
    padding: 8px;
    background: var(--bg-secondary);
    border-radius: 6px;
  }

  .stat-mini-value {
    font-size: 18px;
    font-weight: 700;
    color: var(--accent);
  }

  .stat-mini-label {
    font-size: 11px;
    color: var(--text-muted);
    margin-top: 2px;
  }

  .course-actions {
    display: flex;
    gap: 8px;
  }

  .btn-sm {
    flex: 1;
    padding: 8px 12px;
    border-radius: 6px;
    border: none;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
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

  .btn-sm.secondary {
    background: var(--bg-secondary);
    color: var(--text);
    border: 1px solid var(--card-border);
  }

  .btn-sm.secondary:hover {
    background: var(--card-border);
  }

  /* ===== RECENT SUBMISSIONS TABLE ===== */
  .submissions-table {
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

  .submission-student {
    font-weight: 600;
    color: var(--text);
  }

  .submission-course {
    color: var(--text-muted);
    font-size: 13px;
  }

  .submission-assignment {
    color: var(--text);
  }

  .submission-time {
    color: var(--text-muted);
    font-size: 13px;
  }

  .status-on-time {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 8px;
    border-radius: 4px;
    background: rgba(34, 197, 94, 0.15);
    color: var(--success);
    font-size: 12px;
    font-weight: 600;
  }

  .status-late {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 8px;
    border-radius: 4px;
    background: rgba(239, 68, 68, 0.15);
    color: var(--danger);
    font-size: 12px;
    font-weight: 600;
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
  }

  /* ===== RESPONSIVE ===== */
  @media (max-width: 768px) {
    header {
      flex-direction: column;
      align-items: flex-start;
    }

    .stats-grid {
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    }

    .courses-grid {
      grid-template-columns: 1fr;
    }

    .course-stats {
      grid-template-columns: repeat(3, 1fr);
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

    .stats-grid {
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
    }

    .stat-value {
      font-size: 24px;
    }

    .courses-grid {
      grid-template-columns: 1fr;
    }

    .course-stats {
      grid-template-columns: repeat(3, 1fr);
    }
  }
</style>
</head>
<body>
  <div class="container">
    <!-- Header -->
    <header>
      <div class="brand">
        <img src="../../assets/logo.png" alt="logo" onerror="this.style.display='none'">
        <div class="brand-info">
          <h1>Dashboard Dosen</h1>
          <p>Selamat datang — <?= e($_SESSION['name'] ?? 'Dosen') ?></p>
        </div>
      </div>

      <div class="toolbar">
        <button class="theme-toggle" id="themeToggle" title="Toggle dark mode">
          <i class="fas fa-moon"></i>
        </button>
        <a href="../../logout.php" class="btn-logout" title="Logout">
          <i class="fas fa-sign-out-alt"></i>
        </a>
      </div>
    </header>

    <!-- Statistics -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-label">Mata Kuliah</div>
          <div class="stat-icon blue">
            <i class="fas fa-book"></i>
          </div>
        </div>
        <div class="stat-value"><?= count($courses) ?></div>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-label">Total Mahasiswa</div>
          <div class="stat-icon green">
            <i class="fas fa-users"></i>
          </div>
        </div>
        <div class="stat-value"><?= $total_students ?></div>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-label">Tugas Dibuat</div>
          <div class="stat-icon yellow">
            <i class="fas fa-tasks"></i>
          </div>
        </div>
        <div class="stat-value"><?= $total_assignments ?></div>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-label">Total Submission</div>
          <div class="stat-icon blue">
            <i class="fas fa-file-upload"></i>
          </div>
        </div>
        <div class="stat-value"><?= $total_submissions ?></div>
      </div>
    </div>

    <!-- Courses Section -->
    <section>
      <h2 class="section-title">
        Mata Kuliah Saya
        <?php if (count($courses) > 0): ?>
          <a href="courses.php"></a>
        <?php endif; ?>
      </h2>

      <?php if (empty($courses)): ?>
        <div class="empty-state">
          <div class="empty-icon">
            <i class="fas fa-inbox"></i>
          </div>
          <div class="empty-title">Belum ada mata kuliah</div>
          <div class="empty-text">Hubungi admin untuk menambahkan mata kuliah.</div>
        </div>
      <?php else: ?>
        <div class="courses-grid">
          <?php foreach($courses as $c): ?>
            <div class="course-card">
              <div class="course-header">
                <h3 class="course-title"><?= e($c['course_name']) ?></h3>
                <div class="course-code"><?= e($c['class_code']) ?></div>
              </div>

              <div class="course-meta">
                <div class="meta-item">
                  <i class="fas fa-calendar"></i>
                  <span><?= e($c['day']) ?> — Semester <?= e($c['semester']) ?></span>
                </div>
                <div class="meta-item">
                  <i class="fas fa-book"></i>
                  <span><?= e($c['sks']) ?> SKS</span>
                </div>
                <?php if ($c['room']): ?>
                  <div class="meta-item">
                    <i class="fas fa-door-open"></i>
                    <span><?= e($c['room']) ?></span>
                  </div>
                <?php endif; ?>
              </div>

              <div class="course-stats">
                <div class="stat-mini">
                  <div class="stat-mini-value"><?= (int)$c['student_count'] ?></div>
                  <div class="stat-mini-label">Mahasiswa</div>
                </div>
                <div class="stat-mini">
                  <div class="stat-mini-value"><?= (int)$c['assignment_count'] ?></div>
                  <div class="stat-mini-label">Tugas</div>
                </div>
                <div class="stat-mini">
                  <div class="stat-mini-value"><?= (int)$c['submission_count'] ?></div>
                  <div class="stat-mini-label">Submit</div>
                </div>
              </div>

              <div class="course-actions">
                <a href="course_detail.php?id=<?= (int)$c['id'] ?>" class="btn-sm primary">
                  <i class="fas fa-eye"></i> Detail
                </a>
                <a href="assignments.php?course_id=<?= (int)$c['id'] ?>" class="btn-sm secondary">
                  <i class="fas fa-tasks"></i> Tugas
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Recent Submissions -->
    <?php if (!empty($recent_submissions)): ?>
      <section style="margin-top: 32px;">
        <h2 class="section-title">Submission Terbaru</h2>

        <div class="submissions-table">
          <div class="table-container">
            <table>
              <thead>
                <tr>
                  <th>Mahasiswa</th>
                  <th>Tugas</th>
                  <th>Mata Kuliah</th>
                  <th>Waktu Submit</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($recent_submissions as $sub): 
                  $is_late = strtotime($sub['submitted_at']) > strtotime($sub['deadline']);
                ?>
                  <tr>
                    <td class="submission-student"><?= e($sub['name']) ?></td>
                    <td class="submission-assignment"><?= e($sub['title']) ?></td>
                    <td class="submission-course"><?= e($sub['course_name']) ?></td>
                    <td class="submission-time"><?= formatDate($sub['submitted_at']) ?></td>
                    <td>
                      <span class="<?= $is_late ? 'status-late' : 'status-on-time' ?>">
                        <i class="fas <?= $is_late ? 'fa-exclamation-circle' : 'fa-check-circle' ?>"></i>
                        <?= $is_late ? 'Terlambat' : 'Tepat Waktu' ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    <?php endif; ?>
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

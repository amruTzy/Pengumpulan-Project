<?php

session_start();

// ======= CONFIG & AUTH CHECK =======
// ubah path kalau configmu di tempat lain
if (!file_exists(__DIR__ . '/../../config/db.php')) {
    die('Missing config/db.php — pastikan file koneksi ada.');
}

require_once __DIR__ . '/../../config/db.php';


// cek login + role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header('Location: login.php');
    exit;
}

$student_id = (int) $_SESSION['user_id'];

// ======= INPUT FILTERS =======
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$semester = isset($_GET['semester']) ? (int) $_GET['semester'] : 0;

// ======= BUILD QUERY =======
// Kita ambil semua course yang di-enroll student ini.
// Dapatkan nama dosen (jika ada) lewat lecturer_course -> users.
// Jika satu course punya banyak dosen, query ini hanya mengembalikan satu (GROUP_CONCAT bisa dipakai kalau mau semua).
$sql = "
SELECT c.id, c.course_name, c.class_code, c.sks, c.day, c.semester,
       GROUP_CONCAT(u.name SEPARATOR ', ') AS lecturers
FROM student_course sc
JOIN courses c ON sc.course_id = c.id
LEFT JOIN lecturer_course lc ON lc.course_id = c.id
LEFT JOIN users u ON u.id = lc.lecturer_id
WHERE sc.student_id = ?
";

$params = [];
$params[] = $student_id;

if ($q !== '') {
    $sql .= " AND (c.course_name LIKE ? OR c.class_code LIKE ? OR u.name LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($semester > 0) {
    $sql .= " AND c.semester = ?";
    $params[] = $semester;
}

$sql .= " GROUP BY c.id ORDER BY c.day, c.course_name";

// prepare + bind dynamic params (mysqli)
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die('Prepare failed: ' . htmlspecialchars($conn->error));
}

// build types string
$types = '';
foreach ($params as $p) {
    if (is_int($p)) $types .= 'i';
    else $types .= 's';
}

// bind params
if (count($params) > 0) {
    $refs = [];
    $refs[] = & $types;
    for ($i = 0; $i < count($params); $i++) {
        $refs[] = & $params[$i];
    }
    // call_user_func_array expects references
    call_user_func_array([$stmt, 'bind_param'], $refs);
}

$stmt->execute();
$res = $stmt->get_result();
$courses = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ambil daftar semester yang tersedia (untuk dropdown filter)
$sem_stmt = $conn->prepare("SELECT DISTINCT semester FROM courses ORDER BY semester");
$sem_stmt->execute();
$sem_res = $sem_stmt->get_result();
$semesters = $sem_res->fetch_all(MYSQLI_ASSOC);
$sem_stmt->close();

function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Dashboard Mahasiswa</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  /* ===== CSS VARIABLES ===== */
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

  /* ===== DARK MODE ===== */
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

  /* ===== BASE STYLES ===== */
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

  /* ===== CONTAINER & LAYOUT ===== */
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
    color: var(--text);
  }

  .brand-info p {
    font-size: 13px;
    color: var(--text-muted);
    margin: 4px 0 0 0;
  }

  /* ===== TOOLBAR ===== */
  .toolbar {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
  }

  .searchbar {
    display: flex;
    gap: 8px;
    align-items: center;
    flex: 1;
    min-width: 250px;
  }

  .searchbar input,
  .searchbar select {
    padding: 10px 14px;
    border: 1px solid var(--card-border);
    border-radius: 8px;
    background: var(--card);
    color: var(--text);
    font-size: 14px;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  .searchbar input:focus,
  .searchbar select:focus {
    outline: none;
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(11, 94, 215, 0.1);
  }

  .searchbar input::placeholder {
    color: var(--text-muted);
  }

  .btn-search {
    padding: 10px 20px;
    background: var(--accent);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.2s, transform 0.2s;
  }

  .btn-search:hover {
    background: var(--accent-hover);
    transform: translateY(-2px);
  }

  .btn-search:active {
    transform: translateY(0);
  }

  /* ===== THEME TOGGLE ===== */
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

  /* ===== LOGOUT BUTTON ===== */
  .btn-logout {
    width: 44px;
    height: 44px;
    border-radius: 8px;
    border: 1px solid var(--card-border);
    background: var(--card);
    color: #ef4444;
    cursor: pointer;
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

  /* ===== SECTION ===== */
  section {
    margin: 32px 0;
  }

  .section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
  }

  .course-count {
    font-size: 14px;
    color: var(--text-muted);
  }

  .course-count strong {
    color: var(--text);
    font-weight: 600;
  }

  /* ===== GRID & CARDS ===== */
  .grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
  }

  .card {
    background: var(--card);
    border: 1px solid var(--card-border);
    border-radius: var(--radius);
    padding: 20px;
    position: relative;
    min-height: 160px;
    box-shadow: var(--shadow);
    transition: all 0.3s;
    display: flex;
    flex-direction: column;
  }

  .card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
    border-color: var(--accent);
  }

  .card h3 {
    font-size: 16px;
    font-weight: 700;
    color: var(--accent);
    margin: 0 0 12px 0;
    word-wrap: break-word;
  }

  .card-meta {
    flex: 1;
    font-size: 13px;
    margin-bottom: 16px;
  }

  .meta-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--card-border);
  }

  .meta-item:last-child {
    border-bottom: none;
  }

  .meta-label {
    font-weight: 600;
    color: var(--text);
  }

  .meta-value {
    color: var(--text-muted);
  }

  .view-link {
    align-self: flex-end;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid var(--accent);
    background: transparent;
    text-decoration: none;
    color: var(--accent);
    font-size: 16px;
    transition: all 0.2s;
  }

  .view-link:hover {
    background: var(--accent);
    color: white;
    transform: scale(1.1);
  }

  /* ===== EMPTY STATE ===== */
  .no-data {
    text-align: center;
    padding: 48px 32px;
    background: var(--bg-secondary);
    border: 2px dashed var(--card-border);
    border-radius: var(--radius);
    margin: 32px 0;
  }

  .no-data p {
    font-size: 16px;
    color: var(--text);
    margin: 0 0 8px 0;
  }

  .no-data .small {
    font-size: 14px;
    color: var(--text-muted);
  }

  /* ===== FOOTER ===== */
  footer {
    margin-top: 48px;
    padding-top: 24px;
    border-top: 1px solid var(--card-border);
    color: var(--text-muted);
    font-size: 13px;
    text-align: center;
  }

  /* ===== RESPONSIVE ===== */
  @media (max-width: 768px) {
    header {
      flex-direction: column;
      align-items: flex-start;
    }

    .toolbar {
      width: 100%;
    }

    .searchbar {
      flex-direction: column;
      width: 100%;
    }

    .searchbar input,
    .searchbar select {
      width: 100%;
    }

    .grid {
      grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    }
  }

  @media (max-width: 480px) {
    .container {
      padding: 16px;
    }

    header {
      margin-bottom: 20px;
    }

    .brand {
      gap: 12px;
    }

    .brand-info h1 {
      font-size: 20px;
    }

    .grid {
      grid-template-columns: 1fr;
    }

    .card {
      min-height: auto;
    }
  }
</style>
</head>
<body>
  <div class="container">
    <header>
      <div class="brand">
        <img src="../../assets/logo.png" alt="logo" onerror="this.style.display='none'">
        <div class="brand-info">
          <h1>Dashboard Mahasiswa</h1>
          <p>Selamat datang — <?= e($_SESSION['name'] ?? 'Mahasiswa') ?></p>
        </div>
      </div>

      <div class="toolbar">
        <form class="searchbar" method="get" action="dashboard.php">
          <input type="text" name="q" placeholder="Cari mata kuliah atau dosen..." value="<?= e($q) ?>">
          <select name="semester">
            <option value="0">Semua Semester</option>
            <?php foreach($semesters as $s): $semv = (int)$s['semester']; ?>
              <option value="<?= $semv ?>" <?= $semester === $semv ? 'selected' : '' ?>>Semester <?= e($semv) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn-search">Cari</button>
        </form>
        <button class="theme-toggle" id="themeToggle" title="Toggle dark mode">
          <i class="fas fa-moon"></i>
        </button>
        <a href="../../logout.php" class="btn-logout" title="Logout">
          <i class="fas fa-sign-out-alt"></i>
        </a>
      </div>
    </header>

    <section>
      <div class="section-header">
        <div class="course-count">
          Menampilkan <strong><?= count($courses) ?></strong> mata kuliah.
        </div>
      </div>

      <?php if (empty($courses)): ?>
        <div class="no-data">
          <p>Tidak ada mata kuliah untuk filter ini.</p>
          <p class="small">Coba hapus pencarian atau pilih semester lain.</p>
        </div>
      <?php else: ?>
      <div class="grid">
        <?php foreach($courses as $c): ?>
          <article class="card" aria-label="<?= e($c['course_name']) ?>">
            <h3><?= e($c['course_name']) ?></h3>
            <div class="card-meta">
              <div class="meta-item">
                <span class="meta-label">Kode Kelas</span>
                <span class="meta-value"><?= e($c['class_code']) ?></span>
              </div>
              <div class="meta-item">
                <span class="meta-label">SKS</span>
                <span class="meta-value"><?= e($c['sks']) ?></span>
              </div>
              <div class="meta-item">
                <span class="meta-label">Hari</span>
                <span class="meta-value"><?= e($c['day']) ?: '-' ?></span>
              </div>
              <div class="meta-item">
                <span class="meta-label">Semester</span>
                <span class="meta-value">Sem. <?= e($c['semester']) ?></span>
              </div>
              <div class="meta-item">
                <span class="meta-label">Dosen</span>
                <span class="meta-value"><?= e($c['lecturers'] ?: '-') ?></span>
              </div>
            </div>
            <a class="view-link" href="course_detail.php?id=<?= (int)$c['id'] ?>" title="Buka mata kuliah">
              <i class="fas fa-arrow-right"></i>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>

    <footer>
      &copy; <?= date('Y') ?> - Sistem Informasi Akademik
    </footer>
  </div>

  <script>
    // ===== DARK MODE TOGGLE =====
    const themeToggle = document.getElementById('themeToggle');
    const html = document.documentElement;
    const storageKey = 'app-theme-mode';

    // Load saved theme preference
    const savedTheme = localStorage.getItem(storageKey);
    if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      html.classList.add('dark-mode');
      updateThemeIcon();
    }

    // Toggle theme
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

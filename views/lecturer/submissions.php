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
$assignment_id = isset($_GET['assignment_id']) ? (int) $_GET['assignment_id'] : 0;

if ($assignment_id <= 0) die('Invalid assignment id');

// verify assignment belongs to lecturer's course
$verify = $conn->prepare("SELECT a.id, a.title, a.deadline, c.id as course_id, c.course_name FROM assignments a JOIN courses c ON c.id = a.course_id JOIN lecturer_course lc ON lc.course_id = c.id WHERE a.id = ? AND lc.lecturer_id = ? LIMIT 1");
$verify->bind_param('ii', $assignment_id, $lecturer_id);
$verify->execute();
$assignment = $verify->get_result()->fetch_assoc();
$verify->close();

if (!$assignment) die('Unauthorized or assignment not found');

// fetch submissions
$q = $conn->prepare("SELECT s.id, s.file, s.submitted_at, u.id as student_id, u.name, u.email, a.deadline FROM submissions s JOIN users u ON u.id = s.student_id JOIN assignments a ON a.id = s.assignment_id WHERE s.assignment_id = ? ORDER BY s.submitted_at DESC");
$q->bind_param('i', $assignment_id);
$q->execute();
$subs = $q->get_result()->fetch_all(MYSQLI_ASSOC);
$q->close();

function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function formatDate($d){ return $d ? date('d M Y H:i', strtotime($d)) : '-'; }

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Submissions — <?= e($assignment['title']) ?></title>
<style>
  body{font-family:Arial, sans-serif;background:#f8fafc;color:#111;padding:24px}
  .wrap{max-width:1100px;margin:0 auto;background:#fff;padding:18px;border-radius:10px;border:1px solid #e6e6e6}
  table{width:100%;border-collapse:collapse}
  th,td{padding:10px;border-bottom:1px solid #eee;text-align:left}
  th{background:#fafafa;color:#6b7280;text-transform:uppercase;font-size:12px}
  .badge{display:inline-block;padding:6px 10px;border-radius:16px;font-weight:700}
  .on-time{background:#ecfdf5;color:#065f46}
  .late{background:#fff1f2;color:#9b1c1c}
  a.download{color:#0b5ed7;text-decoration:none}
  .actions a{margin-right:8px}
</style>
</head>
<body>
  <div class="wrap">
    <a href="course_detail.php?id=<?= (int)$assignment['course_id'] ?>">← Kembali ke Mata Kuliah</a>
    <h2>Submissions: <?= e($assignment['title']) ?></h2>
    <p>Deadline: <?= formatDate($assignment['deadline']) ?></p>

    <?php if (empty($subs)): ?>
      <div style="padding:30px;text-align:center;color:#6b7280">Belum ada submission</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Mahasiswa</th>
            <th>Email</th>
            <th>Waktu Submit</th>
            <th>File</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($subs as $s): 
            $isLate = strtotime($s['submitted_at']) > strtotime($s['deadline']);
          ?>
            <tr>
              <td><?= e($s['name']) ?></td>
              <td><?= e($s['email']) ?></td>
              <td><?= formatDate($s['submitted_at']) ?></td>
              <td><a class="download" href="../../uploads/assignments/<?= e($s['file']) ?>" target="_blank"><?= e($s['file']) ?></a></td>
              <td><span class="badge <?= $isLate ? 'late' : 'on-time' ?>"><?= $isLate ? 'Terlambat' : 'Tepat Waktu' ?></span></td>
              <td class="actions">
                <a href="../../uploads/assignments/<?= e($s['file']) ?>" target="_blank">Download</a>
                <a href="mailto:<?= e($s['email']) ?>?subject=About%20your%20submission">Email</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</body>
</html>

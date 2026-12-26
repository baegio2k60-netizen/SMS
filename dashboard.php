<?php
/**
 * SMS-IF-002: Trang tổng quan (UC-03)
 * 4 số liệu: tổng số sinh viên, số lớp, điểm trung bình (làm tròn 2 chữ số), điểm cao nhất
 * Bảng Top 3 sinh viên điểm cao nhất (Hạng, MSSV, Họ tên, Lớp, Điểm)
 * Yêu cầu hiệu suất: hiển thị tối đa 1 giây.
 */
declare(strict_types=1);
$active_menu = 'tongquan';
$page_title = 'Trang tổng quan';
require_once __DIR__ . '/includes/template_header.php';

$stats = $conn->query(
    'SELECT COUNT(*) AS total, COUNT(DISTINCT lop) AS classes, '
    . 'ROUND(COALESCE(AVG(diem), 0), 2) AS avg_score, '
    . 'COALESCE(MAX(diem), 0) AS max_score FROM students'
)->fetch_assoc();

$top = $conn->query(
    'SELECT mssv, ho_ten, lop, diem FROM students ORDER BY diem DESC, mssv ASC LIMIT 3'
)->fetch_all(MYSQLI_ASSOC);
?>
<h1 class="page-title">Tổng quan</h1>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-label">Tổng số sinh viên</div><div class="stat-value" id="stat-total"><?= (int)$stats['total'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Số lớp</div><div class="stat-value" id="stat-classes"><?= (int)$stats['classes'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Điểm trung bình</div><div class="stat-value" id="stat-avg"><?= (int)$stats['total'] === 0 ? '0' : e(number_format((float)$stats['avg_score'], 2, '.', '')) ?></div></div>
  <div class="stat-card"><div class="stat-label">Điểm cao nhất</div><div class="stat-value" id="stat-max"><?= e(format_score((float)$stats['max_score'])) ?></div></div>
</div>

<h2 class="section-title">Top 3 sinh viên điểm cao nhất</h2>
<div class="table-wrap">
  <table class="data-table">
    <thead><tr><th>Hạng</th><th>MSSV</th><th>Họ tên</th><th>Lớp</th><th>Điểm</th></tr></thead>
    <tbody>
      <?php if (!$top): ?>
        <tr class="empty-row"><td colspan="5">Chưa có sinh viên nào</td></tr>
      <?php else: ?>
        <?php foreach ($top as $i => $row): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($row['mssv']) ?></td>
            <td><?= e($row['ho_ten']) ?></td>
            <td><?= e($row['lop']) ?></td>
            <td><?= e(format_score((float)$row['diem'])) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/template_footer.php'; ?>

<?php
/**
 * SMS-IF-003: Quản lý sinh viên (UC-06, UC-07; khởi đầu UC-04, UC-05)
 * - Danh sách sắp theo MSSV tăng dần; bấm dòng để chọn (xanh cyan) và hiện panel thông tin
 * - Tìm theo MSSV hoặc họ tên, Enter hoặc nút [Tìm kiếm], tối đa 2 giây
 * - [Sửa]/[Xóa] vô hiệu hóa khi chưa chọn; [Xóa] mở hộp thoại xác nhận
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$msg = (string)($_GET['msg'] ?? '');
$success = '';
if ($msg === 'added')   $success = 'Thêm sinh viên thành công';
if ($msg === 'updated') $success = 'Sửa thông tin sinh viên thành công';
if ($msg === 'deleted') $success = 'Đã xóa sinh viên thành công';

// --- UC-06: Xóa sinh viên sau hộp thoại xác nhận ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $mssv = trim((string)($_POST['mssv'] ?? ''));
    if ($mssv !== '') {
        $stmt = $conn->prepare('DELETE FROM students WHERE mssv = ?');
        $stmt->bind_param('s', $mssv);
        $stmt->execute();
        $stmt->close();
    }
    redirect('students.php?msg=deleted');
}

// --- UC-07: Tìm kiếm ---
$searchSubmitted = isset($_GET['search']);
$q = trim((string)($_GET['q'] ?? ''));
$searchError = '';
$students = [];

if ($searchSubmitted && $q === '') {
    // TC_047: báo lỗi; vẫn hiển thị toàn bộ danh sách để TC_049 và thao tác khác không bị mất dữ liệu
    $searchError = 'Vui lòng nhập nội dung tìm kiếm';
    $res = $conn->query('SELECT mssv, ho_ten, lop, diem FROM students ORDER BY mssv ASC');
    $students = $res->fetch_all(MYSQLI_ASSOC);
} elseif ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $conn->prepare('SELECT mssv, ho_ten, lop, diem FROM students WHERE mssv LIKE ? OR ho_ten LIKE ? ORDER BY mssv ASC');
    $stmt->bind_param('ss', $like, $like);
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if (!$students) {
        $searchError = 'Không có kết quả phù hợp';
    }
} else {
    $res = $conn->query('SELECT mssv, ho_ten, lop, diem FROM students ORDER BY mssv ASC');
    $students = $res->fetch_all(MYSQLI_ASSOC);
}

$active_menu = 'sinhvien';
$page_title = 'Quản lý sinh viên';
require_once __DIR__ . '/includes/template_header.php';
?>

<h1 class="page-title">Quản lý sinh viên</h1>

<?php if ($success !== ''): ?>
  <div class="alert alert-success" role="status">✓ <?= e($success) ?></div>
<?php endif; ?>

<div class="action-row">
  <a class="btn btn-cyan" href="student_add.php">+ Thêm sinh viên</a>
  <button class="btn" id="btn-edit" type="button" disabled>Sửa</button>
  <button class="btn btn-danger" id="btn-delete" type="button" disabled>Xóa</button>
</div>

<div class="manage-layout">
  <div>
    <div class="panel-box" style="margin-bottom:16px">
      <h2 class="section-title">Tìm kiếm sinh viên</h2>
      <form method="get" action="students.php" class="search-row">
        <input class="form-control" type="text" name="q" placeholder="MSSV hoặc họ tên" value="<?= e($q) ?>" aria-label="Tìm kiếm sinh viên">
        <button class="btn" type="submit" name="search" value="1">Tìm kiếm</button>
      </form>
      <?php if ($searchError !== ''): ?>
        <div class="field-error" style="margin:0"><span class="invalid-icon">!</span><?= e($searchError) ?></div>
      <?php endif; ?>
    </div>

    <div class="panel-box info-panel">
      <h2 class="section-title">Thông tin sinh viên</h2>
      <div id="info-panel">
        <div class="kv"><span>Trạng thái</span><span>Chưa chọn sinh viên</span></div>
      </div>
    </div>
  </div>

  <div>
    <h2 class="section-title">DANH SÁCH SINH VIÊN</h2>
    <div class="table-wrap">
      <table class="data-table" id="student-table">
        <thead><tr><th>MSSV</th><th>Họ tên</th><th>Lớp</th><th>Điểm</th></tr></thead>
        <tbody>
          <?php if (!$students): ?>
            <tr class="empty-row"><td colspan="4">Không có kết quả phù hợp</td></tr>
          <?php else: ?>
            <?php foreach ($students as $s): ?>
              <tr data-mssv="<?= e($s['mssv']) ?>"
                  data-hoten="<?= e($s['ho_ten']) ?>"
                  data-lop="<?= e($s['lop']) ?>"
                  data-diem="<?= e(format_score((float)$s['diem'])) ?>">
                <td><?= e($s['mssv']) ?></td>
                <td><?= e($s['ho_ten']) ?></td>
                <td><?= e($s['lop']) ?></td>
                <td><?= e(format_score((float)$s['diem'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Hộp thoại xác nhận xóa (UC-06) -->
<div class="modal-backdrop" id="delete-modal" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
  <div class="modal-box">
    <h3 id="delete-modal-title">Xác nhận xóa</h3>
    <p id="delete-modal-text"></p>
    <form method="post" action="students.php" id="delete-form">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="mssv" id="delete-mssv" value="">
      <div class="modal-actions">
        <button class="btn" type="button" id="btn-delete-no">Không</button>
        <button class="btn btn-danger" type="button" id="btn-delete-yes">Có</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/template_footer.php'; ?>

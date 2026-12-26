<?php
/**
 * SMS-IF-004: Thêm mới sinh viên (UC-04)
 * - Các ô bắt buộc, điểm số 0..10, MSSV duy nhất
 * - Lỗi hiển thị màu đỏ ngay bên cạnh ô, viền đỏ + dấu !, con trỏ vào ô lỗi đầu tiên
 * - [Hủy] không lưu, quay về Quản lý sinh viên
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/validation.php';

$values = ['mssv' => '', 'ho_ten' => '', 'lop' => '', 'diem' => ''];
$errors = ['mssv' => '', 'ho_ten' => '', 'lop' => '', 'diem' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'mssv'   => trim((string)($_POST['mssv'] ?? '')),
        'ho_ten' => trim((string)($_POST['ho_ten'] ?? '')),
        'lop'    => trim((string)($_POST['lop'] ?? '')),
        'diem'   => trim((string)($_POST['diem'] ?? '')),
    ];
    $errors = validate_student($conn, $values, false);

    if (!array_filter($errors)) {
        $stmt = $conn->prepare('INSERT INTO students (mssv, ho_ten, lop, diem) VALUES (?, ?, ?, ?)');
        $diem = (float)$values['diem'];
        $stmt->bind_param('sssd', $values['mssv'], $values['ho_ten'], $values['lop'], $diem);
        $stmt->execute();
        $stmt->close();
        redirect('students.php?msg=added');
    }
}

$active_menu = 'sinhvien';
$page_title = 'Thêm mới sinh viên';
require_once __DIR__ . '/includes/template_header.php';
?>

<h1 class="page-title">Thêm mới sinh viên</h1>
<form class="form-card" method="post" action="student_add.php" novalidate>
  <?php foreach (['mssv' => 'Mã số sinh viên', 'ho_ten' => 'Họ tên', 'lop' => 'Lớp', 'diem' => 'Điểm'] as $key => $label): ?>
    <?php $err = $errors[$key]; ?>
    <div class="form-group">
      <label for="<?= $key ?>"><?= $label ?></label>
      <input class="form-control <?= $err !== '' ? 'is-invalid' : '' ?>"
             id="<?= $key ?>" name="<?= $key ?>" type="text"
             value="<?= e($values[$key]) ?>">
      <?php if ($err !== ''): ?>
        <div class="field-error"><span class="invalid-icon">!</span><?= e($err) ?></div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <div class="form-actions">
    <button class="btn btn-cyan" type="submit">Lưu</button>
    <a class="btn" href="students.php">Hủy</a>
  </div>
</form>

<?php require_once __DIR__ . '/includes/template_footer.php'; ?>

<?php
/**
 * SMS-IF-005: Sửa thông tin sinh viên (UC-05)
 * - Ô MSSV nền xám, readonly (không cho sửa)
 * - Họ tên, Lớp, Điểm đổ sẵn dữ liệu hiện tại; kiểm tra giống màn hình Thêm mới
 * - [Hủy] không lưu thay đổi, quay về Quản lý sinh viên
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/validation.php';

$mssv = trim((string)($_GET['mssv'] ?? $_POST['mssv'] ?? ''));
if ($mssv === '') {
    redirect('students.php');
}

$stmt = $conn->prepare('SELECT mssv, ho_ten, lop, diem FROM students WHERE mssv = ? LIMIT 1');
$stmt->bind_param('s', $mssv);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$student) {
    redirect('students.php');
}

$values = [
    'mssv'   => (string)$student['mssv'],
    'ho_ten' => (string)$student['ho_ten'],
    'lop'    => (string)$student['lop'],
    'diem'   => format_score((float)$student['diem']),
];
$errors = ['mssv' => '', 'ho_ten' => '', 'lop' => '', 'diem' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'mssv'   => $mssv, // khóa chính không đổi dù POST có gửi khác đi
        'ho_ten' => trim((string)($_POST['ho_ten'] ?? '')),
        'lop'    => trim((string)($_POST['lop'] ?? '')),
        'diem'   => trim((string)($_POST['diem'] ?? '')),
    ];
    $errors = validate_student($conn, $values, true);

    if (!array_filter($errors)) {
        $upd = $conn->prepare('UPDATE students SET ho_ten = ?, lop = ?, diem = ? WHERE mssv = ?');
        $diem = (float)$values['diem'];
        $upd->bind_param('ssds', $values['ho_ten'], $values['lop'], $diem, $mssv);
        $upd->execute();
        $upd->close();
        redirect('students.php?msg=updated');
    }
}

$active_menu = 'sinhvien';
$page_title = 'Sửa thông tin sinh viên';
require_once __DIR__ . '/includes/template_header.php';
?>

<h1 class="page-title">Sửa thông tin sinh viên</h1>
<form class="form-card" method="post" action="student_edit.php?mssv=<?= e($mssv) ?>" novalidate>
  <?php foreach (['mssv' => 'Mã số sinh viên', 'ho_ten' => 'Họ tên', 'lop' => 'Lớp', 'diem' => 'Điểm'] as $key => $label): ?>
    <?php $err = $errors[$key]; ?>
    <div class="form-group">
      <label for="<?= $key ?>"><?= $label ?></label>
      <input class="form-control <?= $err !== '' ? 'is-invalid' : '' ?>"
             id="<?= $key ?>" name="<?= $key ?>" type="text"
             value="<?= e($values[$key]) ?>" <?= $key === 'mssv' ? 'readonly tabindex="-1"' : '' ?>>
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

<?php
/**
 * SMS-IF-001: Đăng nhập (UC-01)
 * - Bỏ trống -> "Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu"
 * - Sai tài khoản -> "Tên đăng nhập hoặc mật khẩu không đúng"
 * - Sau khi sai: giữ tên đăng nhập, xóa trống mật khẩu
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$username = '';
$invalidUser = false;
$invalidPass = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu';
        $invalidUser = ($username === '');
        $invalidPass = ($password === '');
    } else {
        $stmt = $conn->prepare('SELECT id, username, password_hash, display_name FROM admins WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$admin || !password_verify($password, (string)$admin['password_hash'])) {
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng';
            $invalidUser = true;
            $invalidPass = true;
            $password = ''; // xóa trống ô mật khẩu sau khi đăng nhập sai
        } else {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_username'] = (string)$admin['username'];
            $_SESSION['admin_display'] = (string)$admin['display_name'];
            redirect('dashboard.php');
        }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập · SMS</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <form class="login-card" method="post" action="login.php" novalidate>
    <div class="login-brand">
      <div class="brand-logo" aria-hidden="true">🎓</div>
      <h1>HỆ THỐNG QUẢN LÝ SINH VIÊN</h1>
      <p>ĐĂNG NHẬP</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert"><span class="invalid-icon">!</span><?= e($error) ?></div>
    <?php endif; ?>

    <div class="form-group">
      <label for="username">Tên đăng nhập</label>
      <input class="form-control <?= $invalidUser ? 'is-invalid' : '' ?>" id="username" name="username"
             type="text" autocomplete="username" value="<?= e($username) ?>" autofocus>
      <?php if ($invalidUser): ?><div class="field-error"><span class="invalid-icon">!</span>Thông tin bắt buộc</div><?php endif; ?>
    </div>

    <div class="form-group">
      <label for="password">Mật khẩu</label>
      <input class="form-control <?= $invalidPass ? 'is-invalid' : '' ?>" id="password" name="password"
             type="password" autocomplete="current-password" value="">
      <?php if ($invalidPass): ?><div class="field-error"><span class="invalid-icon">!</span>Thông tin bắt buộc</div><?php endif; ?>
    </div>

    <button class="btn btn-cyan btn-block" type="submit">Đăng nhập</button>
  </form>
</div>
</body>
</html>

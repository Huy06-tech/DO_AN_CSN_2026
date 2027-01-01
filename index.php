<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('trangchu.php');
}

$username = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ tài khoản và mật khẩu.';
    } else {
        $pdo = get_pdo();
        $sql = 'SELECT u.id, u.username, u.password_hash, u.full_name, u.status, r.code AS role_code
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
          WHERE LOWER(u.username) = LOWER(?)
                LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username]);
        $userRow = $stmt->fetch();

        if (!$userRow || !password_verify($password, $userRow['password_hash'])) {
            $error = 'Sai tài khoản hoặc mật khẩu.';
        } elseif ($userRow['status'] !== 'active') {
            $error = 'Tài khoản này đang bị khóa. Vui lòng liên hệ thủ thư.';
        } else {
            login_user($userRow);
            redirect('trangchu.php');
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập - Thư viện Đại Học Trà Vinh</title>
  <link rel="icon" href="asset/logo.png" type="image/png">
  <link rel="stylesheet" href="asset/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="asset/bootstrap-icons/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body class="login-split">
<main class="login-split-shell login-single-shell">
  <header class="login-split-brand">
    <img src="asset/logo.png" alt="Logo Trường Đại học Trà Vinh" width="60" height="60">
    <div>
      <p>THƯ VIỆN ĐẠI HỌC TRÀ VINH</p>
      <h1>Đăng nhập hệ thống</h1>
    </div>
  </header>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> small py-2 login-split-alert" role="alert">
      <?= e($flash['message']) ?>
    </div>
  <?php endif; ?>

  <div class="login-choice-grid login-single-grid">
    <section class="login-choice" aria-labelledby="loginTitle">
      <div class="login-choice-heading">
        <span class="login-choice-icon"><i class="bi bi-person-lock" aria-hidden="true"></i></span>
        <div><p>SINH VIÊN VÀ NHÂN VIÊN THƯ VIỆN</p><h2 id="loginTitle">Đăng nhập</h2></div>
      </div>
      <p class="login-choice-description">Nhập username và mật khẩu. Hệ thống sẽ tự mở đúng quyền tài khoản.</p>
      <form method="post" action="index.php" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label for="loginUsername" class="form-label">Username / Mã sinh viên</label>
          <input type="text" class="form-control" id="loginUsername" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
        </div>
        <div class="mb-3">
          <label for="loginPassword" class="form-label">Mật khẩu</label>
          <input type="password" class="form-control" id="loginPassword" name="password" autocomplete="current-password" required>
        </div>
        <?php if ($error !== ''): ?>
          <div class="alert alert-danger py-2 small mb-3" role="alert">
            <i class="bi bi-exclamation-circle me-1"></i><?= e($error) ?>
          </div>
        <?php endif; ?>
        <button class="btn btn-primary w-100 login-choice-submit" type="submit">
          <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Đăng nhập
        </button>
      </form>
    </section>
  </div>

  <p class="login-split-hint">Dùng thử: sinh viên <code>SV2026001</code> hoặc <code>SV2026010</code>; thủ thư <code>thuthu</code>. Mật khẩu chung <code>123456</code>.</p>
</main>

<script src="asset/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>

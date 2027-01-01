<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_login();
$pdo = get_pdo();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $oldPass = (string) ($_POST['old_password'] ?? '');
    $newPass = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if ($oldPass === '' || $newPass === '' || $confirm === '') {
        $error = 'Vui lòng nhập đầy đủ các trường.';
    } elseif (strlen($newPass) < 6) {
        $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
    } elseif ($newPass !== $confirm) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($oldPass, $row['password_hash'])) {
            $error = 'Mật khẩu hiện tại không chính xác.';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$hash, $user['id']]);
            set_flash('Đã cập nhật mật khẩu thành công.');
            redirect('doimatkhau.php');
        }
    }
}

$pageTitle = 'Đổi mật khẩu';
$activePage = 'password';
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-6 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header bg-white py-3">
        <h2 class="h5 mb-0 fw-semibold"><i class="bi bi-key me-2 text-teal"></i>Đổi mật khẩu</h2>
      </div>
      <div class="card-body p-4">
        <?php if ($error !== ''): ?>
          <div class="alert alert-danger small py-2"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="doimatkhau.php">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label small text-muted">Tài khoản</label>
            <input type="text" class="form-control bg-light" value="<?= e($user['username']) ?> - <?= e($user['full_name']) ?>" readonly>
          </div>
          <div class="mb-3">
            <label for="oldPw" class="form-label small text-muted">Mật khẩu hiện tại</label>
            <input type="password" class="form-control" id="oldPw" name="old_password" required>
          </div>
          <div class="mb-3">
            <label for="newPw" class="form-label small text-muted">Mật khẩu mới (tối thiểu 6 ký tự)</label>
            <input type="password" class="form-control" id="newPw" name="new_password" minlength="6" required>
          </div>
          <div class="mb-3">
            <label for="confirmPw" class="form-label small text-muted">Nhập lại mật khẩu mới</label>
            <input type="password" class="form-control" id="confirmPw" name="confirm_password" minlength="6" required>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Cập nhật</button>
            <a href="trangchu.php" class="btn btn-outline-secondary">Quay lại</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

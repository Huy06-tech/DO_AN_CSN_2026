<?php
declare(strict_types=1);

/** @var array $user */
/** @var string $pageTitle */
/** @var string $activePage */

$isLib = is_librarian($user);
$navItems = $isLib
    ? [
        ['trangchu.php', 'Trang chủ', 'home', 'bi-speedometer2'],
        ['quanlysach.php', 'Quản lý sách', 'books', 'bi-book'],
        ['kesach.php', 'Vị trí kệ sách', 'shelves', 'bi-bookshelf'],
        ['muonsach.php', 'Cho mượn sách', 'loans', 'bi-arrow-left-right'],
        ['sinhvien.php', 'Tài khoản sinh viên', 'students', 'bi-people'],
    ]
    : [
        ['trangchu.php', 'Trang chủ', 'home', 'bi-speedometer2'],
        ['quanlysach.php', 'Tra cứu sách', 'books', 'bi-search'],
        ['kesach.php', 'Vị trí kệ sách', 'shelves', 'bi-bookshelf'],
        ['muonsach.php', 'Sách tôi mượn', 'loans', 'bi-journal-bookmark'],
    ];

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'Thư viện trường đại học') ?> - Thư viện trường đại học</title>
  <link rel="icon" href="asset/logo.png" type="image/png">
  <link rel="stylesheet" href="asset/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="asset/bootstrap-icons/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body class="bg-app d-flex flex-column min-vh-100">
<header class="app-header shadow-sm">
  <div class="container-xl">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 border-bottom border-white border-opacity-10">
      <a href="trangchu.php" class="d-flex align-items-center gap-2 text-white text-decoration-none">
        <img src="asset/logo.png" alt="Logo" width="34" height="34">
        <span class="fs-5 fw-semibold">Quản lý thư viện - Trường đại học</span>
      </a>
      <div class="d-flex align-items-center gap-2">
        <div class="dropdown">
          <button class="btn btn-sm btn-outline-light dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-person-circle"></i>
            <span><?= e($user['full_name']) ?></span>
            <span class="badge bg-white bg-opacity-25 text-white fw-normal"><?= e(ROLE_NAMES[$user['role']] ?? $user['role']) ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <li><h6 class="dropdown-header">Mã tài khoản: <?= e($user['username']) ?></h6></li>
            <li><a class="dropdown-item" href="doimatkhau.php"><i class="bi bi-key me-2"></i>Đổi mật khẩu</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</a></li>
          </ul>
        </div>
      </div>
    </div>

    <nav class="navbar navbar-expand-lg navbar-dark p-0" aria-label="Menu chính">
      <button class="navbar-toggler my-2 border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu">
        <span class="navbar-toggler-icon"></span>
        <span class="ms-2 small">Danh mục</span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav me-auto gap-lg-1">
          <?php foreach ($navItems as [$href, $label, $key, $icon]): ?>
            <li class="nav-item">
              <a class="nav-link app-nav-link px-3 py-2 <?= ($activePage ?? '') === $key ? 'active' : '' ?>"
                 href="<?= e($href) ?>"
                 <?= ($activePage ?? '') === $key ? 'aria-current="page"' : '' ?>>
                <i class="bi <?= e($icon) ?> me-1"></i><?= e($label) ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </nav>
  </div>
</header>

<main class="container-xl py-4 flex-grow-1">
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
      <i class="bi <?= $flash['type'] === 'danger' ? 'bi-exclamation-triangle-fill' : ($flash['type'] === 'warning' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill') ?> me-2"></i>
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    </div>
  <?php endif; ?>

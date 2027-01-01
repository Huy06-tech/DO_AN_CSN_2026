<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_login();
$pdo = get_pdo();
$isLib = is_librarian($user);

$totalBooks = (int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
$totalShelves = (int) $pdo->query('SELECT COUNT(*) FROM shelves')->fetchColumn();

if ($isLib) {
    $totalStudents = (int) $pdo->query("SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.code = 'sinhvien'")->fetchColumn();
    $activeLoans = (int) $pdo->query('SELECT COUNT(*) FROM loan_details WHERE return_date IS NULL')->fetchColumn();
    $lateLoans = (int) $pdo->query('SELECT COUNT(*) FROM loan_details WHERE return_date IS NULL AND due_date < CURDATE()')->fetchColumn();

    $lateList = $pdo->query(
        'SELECT l.loan_code, u.username AS student_code, u.full_name AS student_name,
                b.code AS book_code, b.title AS book_title,
                l.borrow_date, ld.due_date, DATEDIFF(CURDATE(), ld.due_date) AS late_days
         FROM loan_details ld
         INNER JOIN loans l ON l.id = ld.loan_id
         INNER JOIN users u ON u.id = l.student_id
         INNER JOIN books b ON b.id = ld.book_id
         WHERE ld.return_date IS NULL AND ld.due_date < CURDATE()
         ORDER BY ld.due_date ASC
         LIMIT 5'
    )->fetchAll();

      $recentLoans = $pdo->query(
        'SELECT l.loan_code, u.username AS student_code, u.full_name AS student_name,
            b.code AS book_code, b.title AS book_title,
            l.borrow_date, ld.due_date, ld.return_date
         FROM loan_details ld
         INNER JOIN loans l ON l.id = ld.loan_id
         INNER JOIN users u ON u.id = l.student_id
         INNER JOIN books b ON b.id = ld.book_id
         ORDER BY COALESCE(ld.return_date, l.borrow_date) DESC, ld.id DESC
         LIMIT 5'
      )->fetchAll();
} else {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM loan_details ld
         INNER JOIN loans l ON l.id = ld.loan_id
         WHERE l.student_id = ? AND ld.return_date IS NULL'
    );
    $stmt->execute([$user['id']]);
    $activeLoans = (int) $stmt->fetchColumn();

    $stmtLate = $pdo->prepare(
        'SELECT COUNT(*)
         FROM loan_details ld
         INNER JOIN loans l ON l.id = ld.loan_id
         WHERE l.student_id = ? AND ld.return_date IS NULL AND ld.due_date < CURDATE()'
    );
    $stmtLate->execute([$user['id']]);
    $lateLoans = (int) $stmtLate->fetchColumn();

    $stmtMine = $pdo->prepare(
        'SELECT l.loan_code, b.code AS book_code, b.title AS book_title,
                l.borrow_date, ld.due_date, DATEDIFF(CURDATE(), ld.due_date) AS late_days
         FROM loan_details ld
         INNER JOIN loans l ON l.id = ld.loan_id
         INNER JOIN books b ON b.id = ld.book_id
         WHERE l.student_id = ? AND ld.return_date IS NULL
         ORDER BY ld.due_date ASC
         LIMIT 5'
    );
    $stmtMine->execute([$user['id']]);
    $myActiveBooks = $stmtMine->fetchAll();

    $studentCategories = get_categories($pdo);
    $recentBooks = $pdo->query(
      'SELECT b.code, b.title, b.cover_image, b.quantity,
          c.id AS category_id, c.name AS category_name,
          a.name AS author_name, py.year_value AS publish_year,
          (b.quantity - COALESCE((SELECT COUNT(*) FROM loan_details ld WHERE ld.book_id = b.id AND ld.return_date IS NULL), 0)) AS available_qty
       FROM books b
       INNER JOIN categories c ON c.id = b.category_id
       LEFT JOIN authors a ON a.id = b.author_id
       INNER JOIN publish_years py ON py.id = b.publish_year_id
       ORDER BY b.created_at DESC, b.id DESC
       LIMIT 4'
    )->fetchAll();
}

$shelfStats = $pdo->query(
    'SELECT s.code, loc.floor, loc.area_name,
            COALESCE(GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ", "), "Chưa phân thể loại") AS category_names,
            s.capacity, COALESCE(SUM(b.quantity), 0) AS total_copies
     FROM shelves s
     INNER JOIN locations loc ON loc.id = s.location_id
     LEFT JOIN category_shelves cs ON cs.shelf_id = s.id
     LEFT JOIN categories c ON c.id = cs.category_id
     LEFT JOIN books b ON b.category_id = cs.category_id
     GROUP BY s.id, s.code, loc.floor, loc.area_name, s.capacity
     ORDER BY s.code ASC'
)->fetchAll();

$pageTitle = 'Trang chủ';
$activePage = 'home';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h2 class="h4 mb-1 fw-semibold">Xin chào, <?= e($user['full_name']) ?>.</h2>
    <p class="text-muted small mb-0">Tổng quan hoạt động thư viện hôm nay (<?= date('d/m/Y') ?>)</p>
  </div>
</div>

<?php if (!$isLib): ?>
  <div class="student-home">
    <section class="student-search" aria-labelledby="studentSearchTitle">
      <div class="student-search-heading">
        <p class="section-kicker">THƯ VIỆN ĐẠI HỌC TRÀ VINH</p>
        <h3 id="studentSearchTitle">Tìm sách bạn cần</h3>
      </div>
      <form class="home-search" method="get" action="quanlysach.php" role="search">
        <label class="visually-hidden" for="homeQuery">Tìm theo tên sách, tác giả, mã sách hoặc ISBN</label>
        <i class="bi bi-search" aria-hidden="true"></i>
        <input id="homeQuery" name="q" type="search" placeholder="Tên sách, tác giả, mã sách..." autocomplete="off">
        <button type="submit"><i class="bi bi-arrow-right" aria-hidden="true"></i><span>Tìm sách</span></button>
      </form>
      <div class="category-shortcuts">
        <span class="category-label">Thể loại</span>
        <div class="category-links">
          <?php foreach ($studentCategories as $category): ?>
            <a class="category-link" href="quanlysach.php?category_id=<?= (int) $category['id'] ?>"><?= e($category['name']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <div class="student-home-primary">
      <section class="home-section new-books-section" aria-labelledby="newBooksTitle">
        <header class="home-section-heading">
          <div><p class="section-kicker">GỢI Ý ĐỌC</p><h3 id="newBooksTitle">Sách mới về</h3></div>
          <a href="quanlysach.php">Tất cả sách <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        </header>
        <div class="new-books-grid">
          <?php if (empty($recentBooks)): ?>
            <p class="home-empty">Chưa có sách trong danh mục.</p>
          <?php else: ?>
            <?php foreach ($recentBooks as $book): ?>
              <a class="home-book" href="quanlysach.php?q=<?= rawurlencode($book['code']) ?>">
                <span class="home-book-art"><img src="<?= e(cover_url($book['cover_image'])) ?>" alt="Bìa <?= e($book['title']) ?>"></span>
                <span class="home-book-category"><?= e($book['category_name']) ?></span>
                <strong><?= e($book['title']) ?></strong>
                <span class="home-book-meta"><?= e($book['author_name'] ?: 'Chưa cập nhật tác giả') ?> · <?= (int) $book['publish_year'] ?></span>
                <span class="home-book-stock <?= (int) $book['available_qty'] > 0 ? 'is-available' : 'is-unavailable' ?>">
                  <?= (int) $book['available_qty'] > 0 ? 'Còn ' . (int) $book['available_qty'] . ' cuốn' : 'Đang mượn hết' ?>
                </span>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </section>

      <section class="home-section my-books-section" aria-labelledby="myBooksTitle">
        <header class="home-section-heading">
          <div><p class="section-kicker">THEO DÕI CÁ NHÂN</p><h3 id="myBooksTitle">Sách của tôi</h3></div>
          <a href="muonsach.php" aria-label="Xem toàn bộ lượt mượn"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        </header>
        <?php if (empty($myActiveBooks)): ?>
          <div class="loan-empty">
            <i class="bi bi-journal-bookmark" aria-hidden="true"></i>
            <p>Bạn chưa mượn sách nào.</p>
            <a href="quanlysach.php">Tìm sách <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
          </div>
        <?php else: ?>
          <div class="loan-summary">
            <strong><?= $activeLoans ?></strong>
            <span>cuốn đang mượn</span>
            <span class="loan-overdue"><?= $lateLoans > 0 ? $lateLoans . ' cuốn quá hạn' : 'Không có sách quá hạn' ?></span>
          </div>
          <ul class="home-loan-list">
            <?php foreach ($myActiveBooks as $book): ?>
              <li>
                <a href="muonsach.php">
                  <span class="home-loan-title"><?= e($book['book_title']) ?></span>
                  <span class="home-loan-due"><?= (int) $book['late_days'] > 0 ? 'Quá hạn · ' : 'Hạn trả · ' ?><?= e(fmt_date($book['due_date'])) ?></span>
                  <span class="loan-indicator <?= (int) $book['late_days'] > 0 ? 'is-late' : '' ?>" aria-label="<?= (int) $book['late_days'] > 0 ? 'Quá hạn' : 'Đang mượn' ?>"></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>

    <div class="student-home-secondary">
      <section class="home-section shelves-section" aria-labelledby="shelvesTitle">
        <header class="home-section-heading">
          <div><p class="section-kicker">TÌM SÁCH TẠI THƯ VIỆN</p><h3 id="shelvesTitle">Sơ đồ kệ sách</h3></div>
          <a href="kesach.php">Vị trí kệ <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        </header>
        <div class="shelf-map">
          <?php if (empty($shelfStats)): ?>
            <p class="home-empty">Chưa có thông tin kệ sách.</p>
          <?php else: ?>
            <?php foreach ($shelfStats as $shelf): ?>
              <?php $shelfPercent = (int) $shelf['capacity'] > 0 ? min(100, (int) round($shelf['total_copies'] * 100 / $shelf['capacity'])) : 0; ?>
              <a class="shelf-slot" href="kesach.php">
                <span class="shelf-code">Kệ <?= e($shelf['code']) ?></span>
                <span class="shelf-category"><?= e($shelf['category_names']) ?></span>
                <span class="shelf-detail">Tầng <?= (int) $shelf['floor'] ?> · <?= (int) $shelf['total_copies'] ?> / <?= (int) $shelf['capacity'] ?> cuốn</span>
                <span class="shelf-progress"><i style="width: <?= $shelfPercent ?>%"></i></span>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <p class="home-collection-total"><?= $totalBooks ?> đầu sách <span>·</span> <?= $totalShelves ?> kệ</p>
      </section>

      <aside class="home-info-column">
        <section class="home-section hours-section" aria-labelledby="hoursTitle">
          <div class="info-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></div>
          <div><p class="section-kicker">THỜI GIAN PHỤC VỤ</p><h3 id="hoursTitle">Giờ mở cửa</h3><p>Liên hệ thư viện để biết lịch phục vụ hiện hành.</p></div>
        </section>
        <section class="home-section notice-section" aria-labelledby="noticeTitle">
          <div class="info-icon notice-icon"><i class="bi bi-megaphone" aria-hidden="true"></i></div>
          <div><p class="section-kicker">CẬP NHẬT</p><h3 id="noticeTitle">Thông báo</h3><p>Chưa có thông báo mới.</p></div>
        </section>
      </aside>
    </div>
  </div>
<?php else: ?>
  <div class="librarian-home">
    <section class="librarian-tools" aria-label="Tìm kiếm và thao tác nhanh">
      <form class="librarian-search" method="get" action="muonsach.php" role="search">
        <label class="visually-hidden" for="librarianQuery">Tìm theo mã sinh viên, tên sinh viên, mã sách hoặc tên sách</label>
        <i class="bi bi-search" aria-hidden="true"></i>
        <input id="librarianQuery" name="q" type="search" placeholder="Mã SV, tên sinh viên hoặc tên sách..." autocomplete="off">
        <button type="submit">Tìm</button>
      </form>
      <nav class="librarian-actions" aria-label="Thao tác nhanh">
        <a href="muonsach.php"><i class="bi bi-journal-plus" aria-hidden="true"></i><span>Cho mượn</span></a>
        <a href="muonsach.php?status=borrowing"><i class="bi bi-arrow-return-left" aria-hidden="true"></i><span>Nhận trả</span></a>
        <a href="quanlysach.php"><i class="bi bi-plus-square" aria-hidden="true"></i><span>Thêm sách</span></a>
      </nav>
    </section>

    <div class="librarian-primary-grid">
      <section class="home-section overdue-section" aria-labelledby="overdueTitle">
        <header class="home-section-heading">
          <div><p class="section-kicker">ƯU TIÊN XỬ LÝ</p><h3 id="overdueTitle">Cần xử lý</h3></div>
          <span class="overdue-count"><?= $lateLoans ?></span>
        </header>
        <?php if (empty($lateList)): ?>
          <div class="dashboard-empty"><i class="bi bi-check2-circle" aria-hidden="true"></i><span>Không có sách quá hạn.</span></div>
        <?php else: ?>
          <?php foreach ($lateList as $row): ?>
            <article class="overdue-entry">
              <div>
                <strong><?= e($row['student_name']) ?></strong>
                <span><?= e($row['student_code']) ?></span>
                <small><?= e($row['book_title']) ?> · Hạn <?= e(fmt_date($row['due_date'])) ?></small>
              </div>
              <a href="muonsach.php?status=late&amp;q=<?= rawurlencode($row['loan_code']) ?>">Nhận trả</a>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>

      <section class="home-section overview-section" aria-labelledby="overviewTitle">
        <header class="home-section-heading">
          <div><p class="section-kicker">HÔM NAY</p><h3 id="overviewTitle">Tổng quan</h3></div>
        </header>
        <div class="librarian-metrics">
          <a href="quanlysach.php"><strong><?= $totalBooks ?></strong><span>Đầu sách</span></a>
          <a href="kesach.php"><strong><?= $totalShelves ?></strong><span>Kệ sách</span></a>
          <a href="muonsach.php?status=borrowing"><strong><?= $activeLoans ?></strong><span>Đang mượn</span></a>
          <a class="metric-alert" href="muonsach.php?status=late"><strong><?= $lateLoans ?></strong><span>Quá hạn</span></a>
        </div>
        <p class="text-muted small mt-3 mb-0"><a href="sinhvien.php"><?= $totalStudents ?> tài khoản sinh viên</a></p>
      </section>
    </div>

    <div class="librarian-secondary-grid">
      <section class="home-section recent-section" aria-labelledby="recentTitle">
        <header class="home-section-heading">
          <div><p class="section-kicker">HOẠT ĐỘNG</p><h3 id="recentTitle">Mượn / trả gần đây</h3></div>
          <a href="muonsach.php">Tất cả lượt mượn <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        </header>
        <?php if (empty($recentLoans)): ?>
          <div class="dashboard-empty"><i class="bi bi-journal" aria-hidden="true"></i><span>Chưa có lượt mượn nào.</span></div>
        <?php else: ?>
          <div class="recent-loans">
            <?php foreach ($recentLoans as $loan): ?>
              <?php
              $loanStatus = $loan['return_date'] !== null ? 'returned' : ($loan['due_date'] < date('Y-m-d') ? 'overdue' : 'active');
              $loanStatusLabel = $loanStatus === 'returned' ? 'Đã trả' : ($loanStatus === 'overdue' ? 'Quá hạn' : 'Đang mượn');
              ?>
              <article class="recent-loan">
                <div class="recent-student"><strong><?= e($loan['student_name']) ?></strong><small><?= e($loan['student_code']) ?></small></div>
                <div class="recent-book"><span><?= e($loan['book_title']) ?></span><small><?= e(fmt_date($loan['borrow_date'])) ?></small></div>
                <span class="recent-status <?= e($loanStatus) ?>"><?= e($loanStatusLabel) ?></span>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <section class="home-section shelf-status-section" aria-labelledby="shelfStatusTitle">
        <header class="home-section-heading">
          <div><p class="section-kicker">SỨC CHỨA</p><h3 id="shelfStatusTitle">Tình trạng kệ</h3></div>
          <a href="kesach.php" aria-label="Quản lý kệ sách"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        </header>
        <?php if (empty($shelfStats)): ?>
          <div class="dashboard-empty"><span>Chưa có dữ liệu kệ.</span></div>
        <?php else: ?>
          <div class="shelf-status-list">
            <?php foreach ($shelfStats as $shelf): ?>
              <?php $shelfPercent = (int) $shelf['capacity'] > 0 ? min(100, (int) round($shelf['total_copies'] * 100 / $shelf['capacity'])) : 0; ?>
              <a class="shelf-status" href="kesach.php">
                <span class="shelf-status-heading"><strong>Kệ <?= e($shelf['code']) ?></strong><small><?= (int) $shelf['total_copies'] ?> / <?= (int) $shelf['capacity'] ?> cuốn</small></span>
                <span class="shelf-status-category"><?= e($shelf['category_names']) ?> · Tầng <?= (int) $shelf['floor'] ?></span>
                <span class="shelf-progress"><i style="width: <?= $shelfPercent ?>%"></i></span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

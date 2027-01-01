<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_login();
$pdo = get_pdo();
$isLib = is_librarian($user);

$categories = get_categories($pdo);
$publishers = get_publishers($pdo);
$authors = get_authors($pdo);

$shelfRows = $pdo->query(
    'SELECT cs.category_id, s.code, loc.floor, loc.area_name
     FROM category_shelves cs
     INNER JOIN shelves s ON s.id = cs.shelf_id
     INNER JOIN locations loc ON loc.id = s.location_id'
)->fetchAll();
$shelfLabelByCat = [];
foreach ($shelfRows as $sr) {
    $shelfLabelByCat[(int) $sr['category_id']] = 'Kệ ' . $sr['code'] . ' - Tầng ' . $sr['floor'] . ' (' . $sr['area_name'] . ')';
}

$form = [
    'id'           => 0,
    'code'         => '',
    'isbn'         => '',
    'title'        => '',
    'quantity'     => '1',
    'category_id'  => $categories ? (int) $categories[0]['id'] : 0,
    'publisher'    => '',
    'author'       => '',
    'publish_year' => date('Y'),
    'edition'      => '0',
    'cover_image'  => '',
];
$editMode = false;

if ($isLib && isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmt = $pdo->prepare(
        'SELECT b.*, p.name AS publisher_name, a.name AS author_name,
                py.year_value, ed.edition_number
         FROM books b
         LEFT JOIN publishers p ON p.id = b.publisher_id
         LEFT JOIN authors a ON a.id = b.author_id
         INNER JOIN publish_years py ON py.id = b.publish_year_id
         INNER JOIN editions ed ON ed.id = b.edition_id
         WHERE b.id = ? LIMIT 1'
    );
    $stmt->execute([$editId]);
    $editBook = $stmt->fetch();
    if ($editBook) {
        $editMode = true;
        $form = [
            'id'           => (int) $editBook['id'],
            'code'         => $editBook['code'],
            'isbn'         => (string) ($editBook['isbn'] ?? ''),
            'title'        => $editBook['title'],
            'quantity'     => (string) $editBook['quantity'],
            'category_id'  => (int) $editBook['category_id'],
            'publisher'    => (string) ($editBook['publisher_name'] ?? ''),
            'author'       => (string) ($editBook['author_name'] ?? ''),
            'publish_year' => (string) $editBook['year_value'],
            'edition'      => (string) $editBook['edition_number'],
            'cover_image'  => (string) $editBook['cover_image'],
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isLib) {
        set_flash('Chỉ thủ thư mới có quyền chỉnh sửa sách.', 'danger');
        redirect('quanlysach.php');
    }
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $delId = (int) ($_POST['book_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, title FROM books WHERE id = ? LIMIT 1');
        $stmt->execute([$delId]);
        $book = $stmt->fetch();

        if (!$book) {
            set_flash('Không tìm thấy sách cần xóa.', 'danger');
            redirect('quanlysach.php');
        }

        $activeChk = $pdo->prepare('SELECT COUNT(*) FROM loan_details WHERE book_id = ? AND return_date IS NULL');
        $activeChk->execute([$delId]);
        if ((int) $activeChk->fetchColumn() > 0) {
            set_flash('Sách đang được mượn, chưa thể xóa.', 'danger');
            redirect('quanlysach.php');
        }

        $historyChk = $pdo->prepare('SELECT COUNT(*) FROM loan_details WHERE book_id = ?');
        $historyChk->execute([$delId]);
        if ((int) $historyChk->fetchColumn() > 0) {
            set_flash('Sách đã có lịch sử trong phiếu mượn nên không thể xóa để bảo toàn dữ liệu.', 'warning');
            redirect('quanlysach.php');
        }

        $pdo->prepare('DELETE FROM books WHERE id = ?')->execute([$delId]);
        set_flash('Đã xóa sách "' . $book['title'] . '".');
        redirect('quanlysach.php');
    }

    if ($action === 'save') {
        $bookId = (int) ($_POST['book_id'] ?? 0);
        $isUpdate = $bookId > 0;

        $code = trim((string) ($_POST['code'] ?? ''));
        $isbn = trim((string) ($_POST['isbn'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? ''));
        $quantity = (int) ($_POST['quantity'] ?? 1);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $publisherName = trim((string) ($_POST['publisher'] ?? ''));
        $authorName = trim((string) ($_POST['author'] ?? ''));
        $publishYear = (int) ($_POST['publish_year'] ?? 0);
        $edition = (int) ($_POST['edition'] ?? 0);
        $coverText = trim((string) ($_POST['cover_image'] ?? ''));

        $form = [
            'id'           => $bookId,
            'code'         => $code,
            'isbn'         => $isbn,
            'title'        => $title,
            'quantity'     => (string) ($_POST['quantity'] ?? '1'),
            'category_id'  => $categoryId,
            'publisher'    => $publisherName,
            'author'       => $authorName,
            'publish_year' => (string) ($_POST['publish_year'] ?? ''),
            'edition'      => (string) ($_POST['edition'] ?? '0'),
            'cover_image'  => $coverText,
        ];
        $editMode = $isUpdate;

        $err = '';
        $maxYear = (int) date('Y');
        if (!$isUpdate && $code === '') {
            $err = 'Vui lòng nhập mã sách.';
        } elseif ($title === '') {
            $err = 'Vui lòng nhập tên sách.';
        } elseif ($quantity < 1) {
            $err = 'Số lượng sách phải từ 1 trở lên.';
        } elseif ($categoryId <= 0) {
            $err = 'Vui lòng chọn thể loại.';
        } elseif ($publishYear < 1900 || $publishYear > $maxYear) {
            $err = 'Năm xuất bản phải từ 1900 đến ' . $maxYear . '.';
        } elseif ($edition < 0) {
            $err = 'Số lần tái bản phải từ 0 trở lên.';
        }

        if ($err === '' && $isUpdate) {
            $borrowedStmt = $pdo->prepare('SELECT COUNT(*) FROM loan_details WHERE book_id = ? AND return_date IS NULL');
            $borrowedStmt->execute([$bookId]);
            $currentlyBorrowed = (int) $borrowedStmt->fetchColumn();
            if ($quantity < $currentlyBorrowed) {
                $err = 'Hiện có ' . $currentlyBorrowed . ' cuốn đang được mượn, số lượng tổng không thể nhỏ hơn ' . $currentlyBorrowed . '.';
            }
        }

        $uploadedFile = null;
        if ($err === '') {
            $uploadErr = null;
            $uploadedFile = handle_cover_upload('cover_file', $uploadErr);
            if ($uploadErr !== null) {
                $err = $uploadErr;
            }
        }

        if ($err === '' && !$isUpdate) {
            $dup = $pdo->prepare('SELECT id FROM books WHERE LOWER(code) = LOWER(?) LIMIT 1');
            $dup->execute([$code]);
            if ($dup->fetch()) {
                $err = 'Mã sách "' . $code . '" đã tồn tại.';
            }
        }

        if ($err === '' && $isbn !== '') {
            $dupIsbn = $pdo->prepare('SELECT id FROM books WHERE isbn = ? AND id <> ? LIMIT 1');
            $dupIsbn->execute([$isbn, $bookId]);
            if ($dupIsbn->fetch()) {
                $err = 'Mã ISBN "' . $isbn . '" đã tồn tại ở đầu sách khác.';
            }
        }

        if ($err !== '') {
            set_flash($err, 'danger');
        } else {
            $publisherId = resolve_publisher_id($pdo, $publisherName);
            $authorId = resolve_author_id($pdo, $authorName);
            $publishYearId = resolve_publish_year_id($pdo, $publishYear);
            $editionId = resolve_edition_id($pdo, $edition);
            $isbnParam = $isbn !== '' ? $isbn : null;
            $finalCover = $uploadedFile ?? ($coverText !== '' ? basename($coverText) : 'macdinh.svg');

            if ($isUpdate) {
                if ($uploadedFile === null && $coverText === '') {
                    $cur = $pdo->prepare('SELECT cover_image FROM books WHERE id = ?');
                    $cur->execute([$bookId]);
                    $finalCover = (string) ($cur->fetchColumn() ?: 'macdinh.svg');
                }
                $upd = $pdo->prepare(
                    'UPDATE books
                     SET isbn = ?, title = ?, quantity = ?, category_id = ?, publisher_id = ?, author_id = ?, publish_year_id = ?, edition_id = ?, cover_image = ?
                     WHERE id = ?'
                );
                $upd->execute([$isbnParam, $title, $quantity, $categoryId, $publisherId, $authorId, $publishYearId, $editionId, $finalCover, $bookId]);
                set_flash('Đã cập nhật sách "' . $title . '".');
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO books (code, isbn, title, quantity, category_id, publisher_id, author_id, publish_year_id, edition_id, cover_image)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([$code, $isbnParam, $title, $quantity, $categoryId, $publisherId, $authorId, $publishYearId, $editionId, $finalCover]);
                set_flash('Đã thêm sách "' . $title . '".');
            }
            redirect('quanlysach.php');
        }
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$catFilter = (int) ($_GET['category_id'] ?? 0);
$availFilter = (string) ($_GET['avail'] ?? 'all');

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(b.title LIKE ? OR a.name LIKE ? OR b.code LIKE ? OR b.isbn LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($catFilter > 0) {
    $where[] = 'b.category_id = ?';
    $params[] = $catFilter;
}
if ($availFilter === 'available') {
    $where[] = '(b.quantity - COALESCE((SELECT COUNT(*) FROM loan_details ld WHERE ld.book_id = b.id AND ld.return_date IS NULL), 0)) > 0';
} elseif ($availFilter === 'borrowed') {
    $where[] = '(b.quantity - COALESCE((SELECT COUNT(*) FROM loan_details ld WHERE ld.book_id = b.id AND ld.return_date IS NULL), 0)) <= 0';
}

$sql = 'SELECT b.*, c.name AS category_name, p.name AS publisher_name, a.name AS author_name,
               py.year_value AS publish_year, ed.edition_number AS edition,
               s.code AS shelf_code, loc.floor AS shelf_floor,
               (SELECT COUNT(*) FROM loan_details ld WHERE ld.book_id = b.id AND ld.return_date IS NULL) AS borrowed_count
        FROM books b
        INNER JOIN categories c ON c.id = b.category_id
        LEFT JOIN publishers p ON p.id = b.publisher_id
        LEFT JOIN authors a ON a.id = b.author_id
        INNER JOIN publish_years py ON py.id = b.publish_year_id
        INNER JOIN editions ed ON ed.id = b.edition_id
        LEFT JOIN category_shelves cs ON cs.category_id = b.category_id
        LEFT JOIN shelves s ON s.id = cs.shelf_id
        LEFT JOIN locations loc ON loc.id = s.location_id';

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY b.code ASC';

$stmtBooks = $pdo->prepare($sql);
$stmtBooks->execute($params);
$books = $stmtBooks->fetchAll();

$pageTitle = $isLib ? 'Quản lý sách' : 'Tra cứu sách';
$activePage = 'books';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h2 class="h4 mb-0 fw-semibold">
    <i class="bi bi-book me-2 text-teal"></i><?= $isLib ? 'Quản lý sách' : 'Tra cứu sách' ?>
  </h2>
  <span class="text-muted small">Tổng cộng: <strong><?= count($books) ?></strong> đầu sách</span>
</div>

<?php if ($isLib): ?>
  <div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
      <span class="fw-semibold small text-teal">
        <i class="bi <?= $editMode ? 'bi-pencil-square' : 'bi-plus-circle' ?> me-1"></i>
        <?= $editMode ? 'Đang sửa sách: ' . e($form['code']) : 'Thêm đầu sách mới' ?>
      </span>
      <?php if ($editMode): ?>
        <a href="quanlysach.php" class="btn btn-sm btn-outline-secondary">Hủy sửa</a>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <form method="post" action="quanlysach.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="book_id" value="<?= (int) $form['id'] ?>">

        <div class="row g-3">
          <div class="col-sm-6 col-md-2">
            <label for="bMa" class="form-label small text-muted mb-1">Mã sách <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?= $editMode ? 'bg-light' : '' ?>" id="bMa" name="code"
                   value="<?= e($form['code']) ?>" <?= $editMode ? 'readonly' : 'required' ?> placeholder="VD: S0011">
          </div>
          <div class="col-sm-6 col-md-3">
            <label for="bIsbn" class="form-label small text-muted mb-1">Mã ISBN</label>
            <input type="text" class="form-control" id="bIsbn" name="isbn" value="<?= e($form['isbn']) ?>" placeholder="VD: 978-604-...">
          </div>
          <div class="col-sm-8 col-md-5">
            <label for="bTen" class="form-label small text-muted mb-1">Tên sách <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="bTen" name="title" value="<?= e($form['title']) ?>" required>
          </div>
          <div class="col-sm-4 col-md-2">
            <label for="bQty" class="form-label small text-muted mb-1">Số lượng <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="bQty" name="quantity" min="1" value="<?= e($form['quantity']) ?>" required>
          </div>

          <div class="col-sm-6 col-md-3">
            <label for="bTl" class="form-label small text-muted mb-1">Thể loại</label>
            <select class="form-select" id="bTl" name="category_id">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (int) $form['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                  <?= e($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-6 col-md-3">
            <label for="bNxb" class="form-label small text-muted mb-1">Nhà xuất bản</label>
            <input type="text" class="form-control" id="bNxb" name="publisher" list="nxbList" value="<?= e($form['publisher']) ?>" autocomplete="off">
            <datalist id="nxbList">
              <?php foreach ($publishers as $pub): ?>
                <option value="<?= e($pub['name']) ?>">
              <?php endforeach; ?>
            </datalist>
          </div>
          <div class="col-sm-6 col-md-3">
            <label for="bTg" class="form-label small text-muted mb-1">Tác giả</label>
            <input type="text" class="form-control" id="bTg" name="author" list="tgList" value="<?= e($form['author']) ?>" autocomplete="off">
            <datalist id="tgList">
              <?php foreach ($authors as $au): ?>
                <option value="<?= e($au['name']) ?>">
              <?php endforeach; ?>
            </datalist>
          </div>
          <div class="col-6 col-md-2">
            <label for="bNam" class="form-label small text-muted mb-1">Năm XB <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="bNam" name="publish_year" min="1900" max="<?= date('Y') ?>" value="<?= e($form['publish_year']) ?>" required>
          </div>
          <div class="col-6 col-md-1">
            <label for="bTb" class="form-label small text-muted mb-1">Tái bản</label>
            <input type="number" class="form-control" id="bTb" name="edition" min="0" value="<?= e($form['edition']) ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Vị trí kệ (tự động theo thể loại)</label>
            <input type="text" class="form-control bg-light" id="bVt"
                   value="<?= e($shelfLabelByCat[(int) $form['category_id']] ?? 'Chưa xếp kệ') ?>" readonly>
          </div>
          <div class="col-md-8">
            <div class="d-flex flex-wrap align-items-end gap-3">
              <img class="book-cover-preview" id="bCover" src="<?= e(cover_url($form['cover_image'])) ?>" alt="Ảnh bìa">
              <div class="flex-grow-1" style="min-width: 170px;">
                <label for="bImg" class="form-label small text-muted mb-1">Tên file trong asset/bia</label>
                <input type="text" class="form-control" id="bImg" name="cover_image" value="<?= e($form['cover_image']) ?>" placeholder="VD: s001.svg">
              </div>
              <div class="flex-grow-1" style="min-width: 200px;">
                <label for="bFile" class="form-label small text-muted mb-1">Hoặc tải ảnh từ máy (&le; 2 MB)</label>
                <input type="file" class="form-control" id="bFile" name="cover_file" accept="image/*">
              </div>
            </div>
          </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top">
          <button type="submit" class="btn btn-primary">
            <i class="bi <?= $editMode ? 'bi-save' : 'bi-plus-lg' ?> me-1"></i>
            <?= $editMode ? 'Lưu thay đổi' : 'Thêm sách' ?>
          </button>
          <a href="quanlysach.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Làm mới
          </a>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="get" action="quanlysach.php" class="row g-2 align-items-end mb-3">
      <div class="col-md-5">
        <label for="bFind" class="form-label small text-muted mb-1">Tìm theo tên sách, mã sách, ISBN hoặc tác giả</label>
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
          <input type="text" class="form-control" id="bFind" name="q" value="<?= e($q) ?>" placeholder="Nhập từ khóa...">
        </div>
      </div>
      <div class="col-sm-6 col-md-3">
        <label for="fCat" class="form-label small text-muted mb-1">Thể loại</label>
        <select class="form-select" id="fCat" name="category_id">
          <option value="0">Tất cả thể loại</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>" <?= $catFilter === (int) $cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 col-md-2">
        <label for="fAvail" class="form-label small text-muted mb-1">Tình trạng</label>
        <select class="form-select" id="fAvail" name="avail">
          <option value="all" <?= $availFilter === 'all' ? 'selected' : '' ?>>Tất cả</option>
          <option value="available" <?= $availFilter === 'available' ? 'selected' : '' ?>>Còn trên kệ</option>
          <option value="borrowed" <?= $availFilter === 'borrowed' ? 'selected' : '' ?>>Đã mượn hết</option>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-grow-1">Lọc</button>
        <?php if ($q !== '' || $catFilter > 0 || $availFilter !== 'all'): ?>
          <a href="quanlysach.php" class="btn btn-outline-secondary" title="Xóa bộ lọc"><i class="bi bi-x-lg"></i></a>
        <?php endif; ?>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>Bìa</th>
            <th>Mã / ISBN</th>
            <th>Tên sách</th>
            <th>Thể loại</th>
            <th>NXB</th>
            <th>Tác giả</th>
            <th>Năm / Tái bản</th>
            <th>Vị trí</th>
            <th>Số lượng</th>
            <?php if ($isLib): ?><th class="text-end">Thao tác</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($books)): ?>
            <tr><td colspan="<?= $isLib ? 10 : 9 ?>" class="text-center text-muted py-4">Không có sách nào phù hợp.</td></tr>
          <?php else: ?>
            <?php foreach ($books as $b): ?>
              <?php
              $avail = max(0, (int) $b['quantity'] - (int) $b['borrowed_count']);
              ?>
              <tr class="<?= $editMode && (int) $form['id'] === (int) $b['id'] ? 'table-info' : '' ?>">
                <td><img class="book-thumb" src="<?= e(cover_url($b['cover_image'])) ?>" alt=""></td>
                <td>
                  <div><code><?= e($b['code']) ?></code></div>
                  <?php if ($b['isbn']): ?><div class="text-muted" style="font-size: 11px;"><?= e($b['isbn']) ?></div><?php endif; ?>
                </td>
                <td class="fw-medium"><?= e($b['title']) ?></td>
                <td><?= e($b['category_name']) ?></td>
                <td><?= e($b['publisher_name'] ?: '-') ?></td>
                <td><?= e($b['author_name'] ?: '-') ?></td>
                <td><?= (int) $b['publish_year'] ?> <span class="text-muted">(TB <?= (int) $b['edition'] ?>)</span></td>
                <td>
                  <?= $b['shelf_code'] ? 'Kệ ' . e($b['shelf_code']) . ' - Tầng ' . (int) $b['shelf_floor'] : '<span class="text-muted">Chưa xếp kệ</span>' ?>
                </td>
                <td>
                  <?php if ($avail > 0): ?>
                    <span class="badge bg-teal-soft">Còn <?= $avail ?> / <?= (int) $b['quantity'] ?></span>
                  <?php else: ?>
                    <span class="badge text-bg-secondary">Hết (0 / <?= (int) $b['quantity'] ?>)</span>
                  <?php endif; ?>
                </td>
                <?php if ($isLib): ?>
                  <td class="text-end text-nowrap">
                    <a href="quanlysach.php?edit=<?= (int) $b['id'] ?>" class="btn btn-sm btn-outline-primary" title="Sửa">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            data-bs-toggle="modal" data-bs-target="#delBookModal"
                            data-id="<?= (int) $b['id'] ?>" data-title="<?= e($b['title']) ?>" title="Xóa">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if ($isLib): ?>
  <div class="modal fade" id="delBookModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="post" action="quanlysach.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="book_id" id="delBookId" value="">
          <div class="modal-header">
            <h5 class="modal-title">Xác nhận xóa sách</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
          </div>
          <div class="modal-body">
            Bạn có chắc chắn muốn xóa cuốn sách <strong id="delBookTitle"></strong>?
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" class="btn btn-danger">Xóa sách</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
  (function () {
    const shelfMap = <?= json_encode($shelfLabelByCat, JSON_UNESCAPED_UNICODE) ?>;
    const catSelect = document.getElementById('bTl');
    const shelfInput = document.getElementById('bVt');
    const imgInput = document.getElementById('bImg');
    const fileInput = document.getElementById('bFile');
    const preview = document.getElementById('bCover');

    if (catSelect && shelfInput) {
      catSelect.addEventListener('change', function () {
        shelfInput.value = shelfMap[this.value] || 'Chưa xếp kệ';
      });
    }
    if (imgInput && preview) {
      imgInput.addEventListener('input', function () {
        const val = this.value.trim();
        preview.src = val ? 'asset/bia/' + encodeURIComponent(val) : '<?= DEFAULT_COVER ?>';
      });
      preview.addEventListener('error', function () {
        this.src = '<?= DEFAULT_COVER ?>';
      });
    }
    if (fileInput && preview) {
      fileInput.addEventListener('change', function () {
        const f = this.files[0];
        if (!f) return;
        const reader = new FileReader();
        reader.onload = function (e) { preview.src = e.target.result; };
        reader.readAsDataURL(f);
      });
    }

    const delModal = document.getElementById('delBookModal');
    if (delModal) {
      delModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        document.getElementById('delBookId').value = btn.getAttribute('data-id');
        document.getElementById('delBookTitle').textContent = btn.getAttribute('data-title');
      });
    }
  })();
  </script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

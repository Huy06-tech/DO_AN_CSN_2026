<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_login();
$pdo = get_pdo();
$isLib = is_librarian($user);

$today = date('Y-m-d');
$defaultDue = date('Y-m-d', strtotime('+14 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isLib) {
        set_flash('Chỉ thủ thư mới có quyền thao tác mượn trả sách.', 'danger');
        redirect('muonsach.php');
    }
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'return') {
        $detailId = (int) ($_POST['detail_id'] ?? 0);
        $stmt = $pdo->prepare(
            'SELECT ld.id, ld.due_date, ld.return_date, b.title, DATEDIFF(CURDATE(), ld.due_date) AS late_days
             FROM loan_details ld
             INNER JOIN books b ON b.id = ld.book_id
             WHERE ld.id = ? LIMIT 1'
        );
        $stmt->execute([$detailId]);
        $detail = $stmt->fetch();

        if (!$detail) {
            set_flash('Không tìm thấy chi tiết lượt mượn.', 'danger');
        } elseif ($detail['return_date'] !== null) {
            set_flash('Sách này đã được trả trước đó.', 'warning');
        } else {
            $lateDays = max(0, (int) $detail['late_days']);
            $fine = $lateDays * FINE_PER_DAY;
            $upd = $pdo->prepare('UPDATE loan_details SET return_date = CURDATE(), fine_amount = ? WHERE id = ?');
            $upd->execute([$fine, $detailId]);

            $msg = 'Đã ghi nhận trả sách "' . $detail['title'] . '".';
            if ($fine > 0) {
                $msg .= ' Quá hạn ' . $lateDays . ' ngày, tiền phạt: ' . fmt_money($fine) . '.';
            }
            set_flash($msg);
        }
        redirect('muonsach.php');
    }

    if ($action === 'borrow') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $bookIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['book_ids'] ?? [])))));
        $borrowDate = trim((string) ($_POST['borrow_date'] ?? ''));
        $dueDate = trim((string) ($_POST['due_date'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));

        $err = '';
        if ($studentId <= 0) {
            $err = 'Vui lòng chọn sinh viên.';
        } elseif (empty($bookIds)) {
            $err = 'Vui lòng chọn ít nhất một cuốn sách còn trên kệ.';
        } elseif ($borrowDate === '' || $dueDate === '') {
            $err = 'Vui lòng chọn ngày mượn và hạn trả.';
        } elseif ($dueDate < $borrowDate) {
            $err = 'Hạn trả phải sau hoặc bằng ngày mượn.';
        }

        if ($err === '') {
            $stuStmt = $pdo->prepare(
                "SELECT u.id, u.full_name, u.status
                 FROM users u
                 INNER JOIN roles r ON r.id = u.role_id
                 WHERE u.id = ? AND r.code = 'sinhvien' LIMIT 1"
            );
            $stuStmt->execute([$studentId]);
            $student = $stuStmt->fetch();
            if (!$student) {
                $err = 'Tài khoản sinh viên không hợp lệ.';
            } elseif ($student['status'] !== 'active') {
                $err = 'Tài khoản sinh viên này đang bị khóa, không thể cho mượn.';
            }
        }

        if ($err !== '') {
            set_flash($err, 'danger');
            redirect('muonsach.php');
        }

        try {
            $pdo->beginTransaction();

            $placeholders = implode(',', array_fill(0, count($bookIds), '?'));
            $chkSql = "SELECT b.id, b.title, b.quantity,
                              (SELECT COUNT(*) FROM loan_details ld WHERE ld.book_id = b.id AND ld.return_date IS NULL) AS borrowed_count
                       FROM books b
                       WHERE b.id IN ($placeholders)";
            $chkStmt = $pdo->prepare($chkSql);
            $chkStmt->execute($bookIds);
            foreach ($chkStmt->fetchAll() as $bk) {
                if ((int) $bk['borrowed_count'] >= (int) $bk['quantity']) {
                    throw new RuntimeException('Sách "' . $bk['title'] . '" đã hết bản trên kệ.');
                }
            }

            $loanCode = 'PM' . date('YmdHis') . random_int(10, 99);
            $insLoan = $pdo->prepare(
                'INSERT INTO loans (loan_code, student_id, librarian_id, borrow_date, note)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $insLoan->execute([$loanCode, $studentId, $user['id'], $borrowDate, $note !== '' ? $note : null]);
            $loanId = (int) $pdo->lastInsertId();

            $insDetail = $pdo->prepare(
                'INSERT INTO loan_details (loan_id, book_id, due_date, return_date, fine_amount)
                 VALUES (?, ?, ?, NULL, 0)'
            );
            foreach ($bookIds as $bId) {
                $insDetail->execute([$loanId, $bId, $dueDate]);
            }

            $pdo->commit();
            set_flash('Đã lập phiếu mượn ' . $loanCode . ' cho ' . $student['full_name'] . ' (' . count($bookIds) . ' cuốn).');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash($ex->getMessage(), 'danger');
        }
        redirect('muonsach.php');
    }
}

$statusFilter = (string) ($_GET['status'] ?? 'all');
$q = trim((string) ($_GET['q'] ?? ''));

$where = [];
$params = [];

if (!$isLib) {
    $where[] = 'l.student_id = ?';
    $params[] = $user['id'];
}
if ($statusFilter === 'borrowing') {
    $where[] = 'ld.return_date IS NULL';
} elseif ($statusFilter === 'late') {
    $where[] = 'ld.return_date IS NULL AND ld.due_date < CURDATE()';
} elseif ($statusFilter === 'returned') {
    $where[] = 'ld.return_date IS NOT NULL';
}
if ($q !== '') {
    $where[] = '(l.loan_code LIKE ? OR stu.username LIKE ? OR stu.full_name LIKE ? OR b.code LIKE ? OR b.title LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

$sql = 'SELECT ld.id AS detail_id, ld.due_date, ld.return_date, ld.fine_amount,
               DATEDIFF(CURDATE(), ld.due_date) AS late_days,
               l.loan_code, l.borrow_date, l.note,
               stu.username AS student_code, stu.full_name AS student_name, stu.class_name,
               lib.full_name AS librarian_name,
               b.code AS book_code, b.title AS book_title
        FROM loan_details ld
        INNER JOIN loans l ON l.id = ld.loan_id
        INNER JOIN users stu ON stu.id = l.student_id
        LEFT JOIN users lib ON lib.id = l.librarian_id
        INNER JOIN books b ON b.id = ld.book_id';

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ld.return_date IS NOT NULL ASC, ld.due_date ASC, ld.id DESC';

$stmtLoans = $pdo->prepare($sql);
$stmtLoans->execute($params);
$loanRows = $stmtLoans->fetchAll();

$activeStudents = [];
$availableBooks = [];
if ($isLib) {
    $activeStudents = $pdo->query(
        "SELECT u.id, u.username, u.full_name, u.class_name
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         WHERE r.code = 'sinhvien' AND u.status = 'active'
         ORDER BY u.username ASC"
    )->fetchAll();

    $availableBooks = $pdo->query(
        'SELECT b.id, b.code, b.title, b.quantity, c.name AS category_name,
                (b.quantity - COALESCE((SELECT COUNT(*) FROM loan_details ld WHERE ld.book_id = b.id AND ld.return_date IS NULL), 0)) AS available_qty
         FROM books b
         INNER JOIN categories c ON c.id = b.category_id
         HAVING available_qty > 0
         ORDER BY b.code ASC'
    )->fetchAll();
}

$pageTitle = $isLib ? 'Cho mượn sách' : 'Sách tôi mượn';
$activePage = 'loans';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h2 class="h4 mb-0 fw-semibold">
    <i class="bi bi-arrow-left-right me-2 text-teal"></i><?= $isLib ? 'Cho mượn & trả sách' : 'Sách tôi mượn' ?>
  </h2>
  <span class="text-muted small">Phí quá hạn: <strong><?= fmt_money(FINE_PER_DAY) ?>/ngày</strong></span>
</div>

<?php if ($isLib): ?>
  <div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-2">
      <span class="fw-semibold small text-teal"><i class="bi bi-plus-circle me-1"></i>Lập phiếu mượn mới</span>
    </div>
    <div class="card-body">
      <form method="post" action="muonsach.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="borrow">

        <div class="row g-3">
          <div class="col-md-5">
            <label for="lSv" class="form-label small text-muted mb-1">Sinh viên mượn sách <span class="text-danger">*</span></label>
            <select class="form-select" id="lSv" name="student_id" required>
              <option value="">-- Chọn sinh viên --</option>
              <?php foreach ($activeStudents as $sv): ?>
                <option value="<?= (int) $sv['id'] ?>">
                  <?= e($sv['username']) ?> - <?= e($sv['full_name']) ?><?= $sv['class_name'] ? ' (' . e($sv['class_name']) . ')' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6 col-md-3">
            <label for="lMuon" class="form-label small text-muted mb-1">Ngày mượn <span class="text-danger">*</span></label>
            <input type="date" class="form-control" id="lMuon" name="borrow_date" value="<?= e($today) ?>" required>
          </div>
          <div class="col-6 col-md-4">
            <label for="lHan" class="form-label small text-muted mb-1">Hạn trả (mặc định 14 ngày) <span class="text-danger">*</span></label>
            <input type="date" class="form-control" id="lHan" name="due_date" value="<?= e($defaultDue) ?>" required>
          </div>

          <div class="col-md-8">
            <label class="form-label small text-muted mb-1">
              Chọn sách (chỉ hiện sách còn trên kệ, có thể chọn nhiều cuốn) <span class="text-danger">*</span>
            </label>
            <div class="book-picker" id="bookPicker">
              <div class="book-picker-toolbar">
                <div class="input-group">
                  <span class="input-group-text bg-white"><i class="bi bi-search text-muted" aria-hidden="true"></i></span>
                  <input type="search" class="form-control" id="bookPickerSearch" placeholder="Tìm mã sách, tên sách hoặc thể loại..." autocomplete="off">
                </div>
                <div class="book-picker-controls">
                  <span class="book-picker-count" id="bookSelectionCount" aria-live="polite">0 sách đã chọn · <?= count($availableBooks) ?> còn trên kệ</span>
                  <button type="button" class="btn btn-sm btn-outline-primary" id="selectVisibleBooks">
                    <i class="bi bi-check2-all me-1" aria-hidden="true"></i>Chọn kết quả
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-secondary" id="clearBookSelection">
                    <i class="bi bi-x-lg me-1" aria-hidden="true"></i>Bỏ chọn
                  </button>
                </div>
              </div>
              <div class="book-picker-list" id="bookPickerList">
              <?php if (empty($availableBooks)): ?>
                <div class="book-picker-empty">Hiện không còn sách nào trên kệ.</div>
              <?php else: ?>
                <?php foreach ($availableBooks as $ab): ?>
                  <label class="book-option" for="bk<?= (int) $ab['id'] ?>" data-search="<?= e($ab['code'] . ' ' . $ab['title'] . ' ' . $ab['category_name']) ?>">
                    <input class="form-check-input" type="checkbox" name="book_ids[]" value="<?= (int) $ab['id'] ?>" id="bk<?= (int) $ab['id'] ?>">
                    <span class="book-option-main">
                      <span class="book-option-heading"><code><?= e($ab['code']) ?></code><strong><?= e($ab['title']) ?></strong></span>
                      <span class="book-option-meta"><span class="book-option-category"><?= e($ab['category_name']) ?></span><span class="book-option-stock"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>Còn <?= (int) $ab['available_qty'] ?> cuốn</span></span>
                    </span>
                  </label>
                <?php endforeach; ?>
                <div class="book-picker-empty" id="bookPickerEmpty" hidden>Không tìm thấy sách phù hợp.</div>
              <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="col-md-4">
            <label for="lNote" class="form-label small text-muted mb-1">Ghi chú phiếu mượn</label>
            <textarea class="form-control" id="lNote" name="note" rows="4" placeholder="Ghi chú thêm (nếu có)..."></textarea>
          </div>
        </div>

        <div class="mt-3 pt-2 border-top">
          <button type="submit" class="btn btn-primary" <?= empty($availableBooks) || empty($activeStudents) ? 'disabled' : '' ?>>
            <i class="bi bi-check2-circle me-1"></i>Lập phiếu cho mượn
          </button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <ul class="nav nav-pills nav-fill small gap-1">
        <?php
        $tabs = [
            'all'       => 'Tất cả',
            'borrowing' => 'Đang mượn',
            'late'      => 'Quá hạn',
            'returned'  => 'Đã trả',
        ];
        foreach ($tabs as $key => $label):
            $url = 'muonsach.php?status=' . $key . ($q !== '' ? '&q=' . urlencode($q) : '');
        ?>
          <li class="nav-item">
            <a class="nav-link py-1 px-3 <?= $statusFilter === $key ? 'active bg-primary' : 'text-dark bg-light' ?>" href="<?= e($url) ?>">
              <?= e($label) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>

      <form method="get" action="muonsach.php" class="d-flex gap-2">
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
        <input type="text" class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Tìm mã phiếu, SV, sách...">
        <button type="submit" class="btn btn-sm btn-outline-primary">Tìm</button>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>Mã phiếu</th>
            <th>Sinh viên</th>
            <th>Sách</th>
            <th>Ngày mượn</th>
            <th>Hạn trả</th>
            <th>Tình trạng</th>
            <th>Tiền phạt</th>
            <?php if ($isLib): ?><th class="text-end">Thao tác</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($loanRows)): ?>
            <tr>
              <td colspan="<?= $isLib ? 8 : 7 ?>" class="text-center text-muted py-4">
                <?= $isLib ? 'Không có lượt mượn nào phù hợp.' : 'Bạn chưa có lượt mượn nào.' ?>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($loanRows as $row): ?>
              <?php
              $returned = $row['return_date'] !== null;
              $lateDays = (int) $row['late_days'];
              $estFine = (!$returned && $lateDays > 0) ? ($lateDays * FINE_PER_DAY) : (int) $row['fine_amount'];
              ?>
              <tr>
                <td><code><?= e($row['loan_code']) ?></code></td>
                <td>
                  <div class="fw-medium"><?= e($row['student_name']) ?></div>
                  <div class="text-muted"><?= e($row['student_code']) ?><?= $row['class_name'] ? ' · ' . e($row['class_name']) : '' ?></div>
                </td>
                <td>
                  <span class="badge text-bg-light border me-1"><?= e($row['book_code']) ?></span>
                  <?= e($row['book_title']) ?>
                </td>
                <td><?= e(fmt_date($row['borrow_date'])) ?></td>
                <td><?= e(fmt_date($row['due_date'])) ?></td>
                <td>
                  <?php if ($returned): ?>
                    <span class="badge text-bg-secondary">Đã trả <?= e(fmt_date($row['return_date'])) ?></span>
                  <?php elseif ($lateDays > 0): ?>
                    <span class="badge text-bg-warning">Quá hạn <?= $lateDays ?> ngày</span>
                  <?php else: ?>
                    <span class="badge bg-teal-soft">Đang mượn</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($estFine > 0): ?>
                    <span class="<?= $returned ? 'text-muted' : 'text-danger fw-semibold' ?>"><?= fmt_money($estFine) ?></span>
                  <?php else: ?>
                    <span class="text-muted">0 đ</span>
                  <?php endif; ?>
                </td>
                <?php if ($isLib): ?>
                  <td class="text-end">
                    <?php if (!$returned): ?>
                      <button type="button" class="btn btn-sm btn-outline-primary"
                              data-bs-toggle="modal" data-bs-target="#returnModal"
                              data-id="<?= (int) $row['detail_id'] ?>"
                              data-book="<?= e($row['book_title']) ?>"
                              data-student="<?= e($row['student_name']) ?>"
                              data-fine="<?= $estFine > 0 ? fmt_money($estFine) : '' ?>">
                        <i class="bi bi-box-arrow-in-down me-1"></i>Trả sách
                      </button>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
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
  <div class="modal fade" id="returnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="post" action="muonsach.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="return">
          <input type="hidden" name="detail_id" id="retDetailId" value="">
          <div class="modal-header">
            <h5 class="modal-title">Xác nhận trả sách</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
          </div>
          <div class="modal-body">
            <p class="mb-2">Xác nhận sinh viên <strong id="retStudent"></strong> trả sách <strong id="retBook"></strong>?</p>
            <div id="retFineAlert" class="alert alert-warning small py-2 d-none mb-0">
              Sách này đã quá hạn. Tiền phạt dự kiến: <strong id="retFineAmount"></strong>.
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" class="btn btn-primary">Xác nhận đã trả</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
  (function () {
    const borrowInput = document.getElementById('lMuon');
    const dueInput = document.getElementById('lHan');
    if (borrowInput && dueInput) {
      borrowInput.addEventListener('change', function () {
        if (!this.value) return;
        const p = this.value.split('-').map(Number);
        const d = new Date(p[0], p[1] - 1, p[2] + 14);
        const pad = n => String(n).padStart(2, '0');
        dueInput.value = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
      });
    }

    const bookPicker = document.getElementById('bookPicker');
    if (bookPicker) {
      const searchInput = document.getElementById('bookPickerSearch');
      const selectionCount = document.getElementById('bookSelectionCount');
      const emptyState = document.getElementById('bookPickerEmpty');
      const bookOptions = Array.from(bookPicker.querySelectorAll('.book-option'));
      const updateBookPicker = function () {
        const query = searchInput.value.trim().toLocaleLowerCase();
        let visibleCount = 0;
        let selectedCount = 0;

        bookOptions.forEach(function (option) {
          const matches = option.dataset.search.toLocaleLowerCase().includes(query);
          option.hidden = !matches;
          if (matches) visibleCount++;
          if (option.querySelector('input[type="checkbox"]').checked) selectedCount++;
        });

        selectionCount.textContent = selectedCount + ' sách đã chọn · ' + visibleCount + ' đang hiển thị';
        if (emptyState) emptyState.hidden = visibleCount > 0;
      };

      searchInput.addEventListener('input', updateBookPicker);
      bookPicker.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
        checkbox.addEventListener('change', updateBookPicker);
      });
      document.getElementById('selectVisibleBooks').addEventListener('click', function () {
        bookOptions.forEach(function (option) {
          if (!option.hidden) option.querySelector('input[type="checkbox"]').checked = true;
        });
        updateBookPicker();
      });
      document.getElementById('clearBookSelection').addEventListener('click', function () {
        bookPicker.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
          checkbox.checked = false;
        });
        updateBookPicker();
      });
      updateBookPicker();
    }

    const retModal = document.getElementById('returnModal');
    if (retModal) {
      retModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        document.getElementById('retDetailId').value = btn.getAttribute('data-id');
        document.getElementById('retBook').textContent = btn.getAttribute('data-book');
        document.getElementById('retStudent').textContent = btn.getAttribute('data-student');
        const fine = btn.getAttribute('data-fine');
        const alertBox = document.getElementById('retFineAlert');
        if (fine) {
          document.getElementById('retFineAmount').textContent = fine;
          alertBox.classList.remove('d-none');
        } else {
          alertBox.classList.add('d-none');
        }
      });
    }
  })();
  </script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

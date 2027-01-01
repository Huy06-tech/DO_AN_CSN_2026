<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_login();
$pdo = get_pdo();
$isLib = is_librarian($user);

$categories = get_categories($pdo);
$locations = get_locations($pdo);

$form = [
    'id'          => 0,
    'category_id' => $categories ? (int) $categories[0]['id'] : 0,
    'location_id' => $locations ? (int) $locations[0]['id'] : 0,
    'code'        => '',
    'capacity'    => '150',
];
$editMode = false;

if ($isLib && isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmt = $pdo->prepare(
        'SELECT s.*, cs.category_id
         FROM shelves s
         LEFT JOIN category_shelves cs ON cs.shelf_id = s.id
         WHERE s.id = ? LIMIT 1'
    );
    $stmt->execute([$editId]);
    $row = $stmt->fetch();
    if ($row) {
        $editMode = true;
        $form = [
            'id'          => (int) $row['id'],
            'category_id' => (int) ($row['category_id'] ?? 0),
            'location_id' => (int) $row['location_id'],
            'code'        => $row['code'],
            'capacity'    => (string) $row['capacity'],
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isLib) {
        set_flash('Chỉ thủ thư mới có quyền chỉnh sửa kệ sách và vị trí.', 'danger');
        redirect('kesach.php');
    }
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_location') {
        $locCode = trim((string) ($_POST['loc_code'] ?? ''));
        $locFloor = (int) ($_POST['loc_floor'] ?? 1);
        $locArea = trim((string) ($_POST['loc_area'] ?? ''));
        $locDesc = trim((string) ($_POST['loc_desc'] ?? ''));

        if ($locCode === '' || $locArea === '' || $locFloor < 1) {
            set_flash('Vui lòng nhập đầy đủ mã vị trí, tầng (>= 1) và tên khu vực.', 'danger');
        } else {
            $dup = $pdo->prepare('SELECT id FROM locations WHERE LOWER(code) = LOWER(?) LIMIT 1');
            $dup->execute([$locCode]);
            if ($dup->fetch()) {
                set_flash('Mã vị trí "' . $locCode . '" đã tồn tại.', 'danger');
            } else {
                $ins = $pdo->prepare('INSERT INTO locations (code, floor, area_name, description) VALUES (?, ?, ?, ?)');
                $ins->execute([$locCode, $locFloor, $locArea, $locDesc ?: null]);
                set_flash('Đã thêm vị trí "' . $locArea . '".');
            }
        }
        redirect('kesach.php');
    }

    if ($action === 'delete') {
        $delId = (int) ($_POST['shelf_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, code FROM shelves WHERE id = ? LIMIT 1');
        $stmt->execute([$delId]);
        $shelf = $stmt->fetch();
        if (!$shelf) {
            set_flash('Không tìm thấy kệ sách.', 'danger');
        } else {
            $pdo->prepare('DELETE FROM shelves WHERE id = ?')->execute([$delId]);
            set_flash('Đã xóa kệ "' . $shelf['code'] . '".');
        }
        redirect('kesach.php');
    }

    if ($action === 'save') {
        $shelfId = (int) ($_POST['shelf_id'] ?? 0);
        $isUpdate = $shelfId > 0;
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $locationId = (int) ($_POST['location_id'] ?? 0);
        $code = trim((string) ($_POST['code'] ?? ''));
        $capacity = (int) ($_POST['capacity'] ?? 0);

        $form = [
            'id'          => $shelfId,
            'category_id' => $categoryId,
            'location_id' => $locationId,
            'code'        => $code,
            'capacity'    => (string) ($_POST['capacity'] ?? ''),
        ];
        $editMode = $isUpdate;

        $err = '';
        if ($code === '') {
            $err = 'Vui lòng nhập mã kệ.';
        } elseif ($locationId <= 0) {
            $err = 'Vui lòng chọn vị trí tầng / khu vực.';
        } elseif ($categoryId <= 0) {
            $err = 'Vui lòng chọn thể loại.';
        } elseif ($capacity < 1) {
            $err = 'Sức chứa phải là số nguyên từ 1 trở lên.';
        }

        if ($err === '') {
            $dupCode = $pdo->prepare('SELECT id FROM shelves WHERE LOWER(code) = LOWER(?) AND id <> ? LIMIT 1');
            $dupCode->execute([$code, $shelfId]);
            if ($dupCode->fetch()) {
                $err = 'Mã kệ "' . $code . '" đã tồn tại.';
            }
        }

        if ($err === '') {
            $dupCat = $pdo->prepare('SELECT shelf_id FROM category_shelves WHERE category_id = ? AND shelf_id <> ? LIMIT 1');
            $dupCat->execute([$categoryId, $shelfId]);
            if ($dupCat->fetch()) {
                $err = 'Thể loại này đã được phân vào một kệ khác. Hãy chọn sửa kệ hiện có.';
            }
        }

        if ($err !== '') {
            set_flash($err, 'danger');
        } else {
            try {
                $pdo->beginTransaction();
                if ($isUpdate) {
                    $upd = $pdo->prepare('UPDATE shelves SET code = ?, location_id = ?, capacity = ? WHERE id = ?');
                    $upd->execute([$code, $locationId, $capacity, $shelfId]);
                    $pdo->prepare('DELETE FROM category_shelves WHERE shelf_id = ?')->execute([$shelfId]);
                    $pdo->prepare('INSERT INTO category_shelves (category_id, shelf_id) VALUES (?, ?)')->execute([$categoryId, $shelfId]);
                    set_flash('Đã cập nhật kệ "' . $code . '".');
                } else {
                    $ins = $pdo->prepare('INSERT INTO shelves (code, location_id, capacity) VALUES (?, ?, ?)');
                    $ins->execute([$code, $locationId, $capacity]);
                    $newShelfId = (int) $pdo->lastInsertId();
                    $pdo->prepare('INSERT INTO category_shelves (category_id, shelf_id) VALUES (?, ?)')->execute([$categoryId, $newShelfId]);
                    set_flash('Đã thêm kệ "' . $code . '".');
                }
                $pdo->commit();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                set_flash('Lỗi lưu dữ liệu kệ sách: ' . $ex->getMessage(), 'danger');
            }
            redirect('kesach.php');
        }
    }
}

$shelves = $pdo->query(
    'SELECT s.id, s.code, s.capacity, loc.floor, loc.area_name, loc.code AS location_code,
            c.name AS category_name,
            COUNT(DISTINCT b.id) AS title_count,
            COALESCE(SUM(b.quantity), 0) AS total_copies
     FROM shelves s
     INNER JOIN locations loc ON loc.id = s.location_id
     LEFT JOIN category_shelves cs ON cs.shelf_id = s.id
     LEFT JOIN categories c ON c.id = cs.category_id
     LEFT JOIN books b ON b.category_id = cs.category_id
     GROUP BY s.id, s.code, s.capacity, loc.floor, loc.area_name, loc.code, c.name
     ORDER BY s.code ASC'
)->fetchAll();

$pageTitle = 'Vị trí kệ sách';
$activePage = 'shelves';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h2 class="h4 mb-0 fw-semibold"><i class="bi bi-bookshelf me-2 text-teal"></i>Vị trí &amp; Kệ sách</h2>
  <div class="d-flex align-items-center gap-2">
    <span class="text-muted small">Tổng cộng: <strong><?= count($shelves) ?></strong> kệ</span>
    <?php if ($isLib): ?>
      <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addLocationModal">
        <i class="bi bi-geo-alt me-1"></i>Thêm vị trí (Tầng/Khu)
      </button>
    <?php endif; ?>
  </div>
</div>

<?php if ($isLib): ?>
  <div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
      <span class="fw-semibold small text-teal">
        <i class="bi <?= $editMode ? 'bi-pencil-square' : 'bi-plus-circle' ?> me-1"></i>
        <?= $editMode ? 'Đang sửa kệ: ' . e($form['code']) : 'Thêm kệ sách & phân bổ thể loại' ?>
      </span>
      <?php if ($editMode): ?>
        <a href="kesach.php" class="btn btn-sm btn-outline-secondary">Hủy sửa</a>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <form method="post" action="kesach.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="shelf_id" value="<?= (int) $form['id'] ?>">

        <div class="row g-3">
          <div class="col-md-3">
            <label for="sTl" class="form-label small text-muted mb-1">Thể loại phân vào kệ</label>
            <select class="form-select" id="sTl" name="category_id">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (int) $form['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                  <?= e($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label for="sLoc" class="form-label small text-muted mb-1">Vị trí đặt kệ (Tầng / Khu)</label>
            <select class="form-select" id="sLoc" name="location_id">
              <?php foreach ($locations as $loc): ?>
                <option value="<?= (int) $loc['id'] ?>" <?= (int) $form['location_id'] === (int) $loc['id'] ? 'selected' : '' ?>>
                  Tầng <?= (int) $loc['floor'] ?> - <?= e($loc['area_name']) ?> (<?= e($loc['code']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6 col-md-2">
            <label for="sMa" class="form-label small text-muted mb-1">Mã kệ <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="sMa" name="code" value="<?= e($form['code']) ?>" placeholder="VD: D1" required>
          </div>
          <div class="col-6 col-md-3">
            <label for="sCap" class="form-label small text-muted mb-1">Sức chứa (cuốn) <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="sCap" name="capacity" min="1" value="<?= e($form['capacity']) ?>" required>
          </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top">
          <button type="submit" class="btn btn-primary">
            <i class="bi <?= $editMode ? 'bi-save' : 'bi-plus-lg' ?> me-1"></i>
            <?= $editMode ? 'Lưu thay đổi' : 'Thêm kệ' ?>
          </button>
          <a href="kesach.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Làm mới
          </a>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>Mã kệ</th>
            <th>Thể loại</th>
            <th>Vị trí đặt kệ</th>
            <th>Đầu sách</th>
            <th style="min-width: 220px;">Tổng bản sách / Sức chứa</th>
            <?php if ($isLib): ?><th class="text-end">Thao tác</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($shelves)): ?>
            <tr><td colspan="<?= $isLib ? 6 : 5 ?>" class="text-center text-muted py-4">Chưa có kệ nào.</td></tr>
          <?php else: ?>
            <?php foreach ($shelves as $s): ?>
              <?php $pct = $s['capacity'] > 0 ? min(100, (int) round($s['total_copies'] * 100 / $s['capacity'])) : 0; ?>
              <tr class="<?= $editMode && (int) $form['id'] === (int) $s['id'] ? 'table-info' : '' ?>">
                <td><span class="badge bg-teal-soft fs-6"><?= e($s['code']) ?></span></td>
                <td class="fw-medium"><?= e($s['category_name'] ?: 'Chưa gán thể loại') ?></td>
                <td>
                  <div>Tầng <?= (int) $s['floor'] ?> · <?= e($s['area_name']) ?></div>
                  <div class="text-muted" style="font-size: 11px;">Mã vị trí: <?= e($s['location_code']) ?></div>
                </td>
                <td><?= (int) $s['title_count'] ?> đầu sách</td>
                <td>
                  <div class="d-flex justify-content-between mb-1">
                    <span><?= (int) $s['total_copies'] ?> / <?= (int) $s['capacity'] ?> cuốn</span>
                    <span class="text-muted"><?= $pct ?>%</span>
                  </div>
                  <div class="progress progress-teal" style="height: 7px;">
                    <div class="progress-bar" role="progressbar" style="width: <?= $pct ?>%"></div>
                  </div>
                </td>
                <?php if ($isLib): ?>
                  <td class="text-end text-nowrap">
                    <a href="kesach.php?edit=<?= (int) $s['id'] ?>" class="btn btn-sm btn-outline-primary" title="Sửa">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            data-bs-toggle="modal" data-bs-target="#delShelfModal"
                            data-id="<?= (int) $s['id'] ?>" data-code="<?= e($s['code']) ?>" title="Xóa">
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
  <div class="modal fade" id="addLocationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="post" action="kesach.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_location">
          <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-geo-alt me-1 text-teal"></i>Thêm vị trí lưu trữ mới</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-6">
                <label for="locCode" class="form-label small text-muted mb-1">Mã vị trí <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="locCode" name="loc_code" placeholder="VD: T2-VH" required>
              </div>
              <div class="col-6">
                <label for="locFloor" class="form-label small text-muted mb-1">Tầng <span class="text-danger">*</span></label>
                <input type="number" class="form-control" id="locFloor" name="loc_floor" min="1" value="1" required>
              </div>
              <div class="col-12">
                <label for="locArea" class="form-label small text-muted mb-1">Tên khu vực <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="locArea" name="loc_area" placeholder="VD: Khu D - Văn học" required>
              </div>
              <div class="col-12">
                <label for="locDesc" class="form-label small text-muted mb-1">Mô tả chi tiết</label>
                <input type="text" class="form-control" id="locDesc" name="loc_desc" placeholder="Ghi chú vị trí...">
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" class="btn btn-primary">Lưu vị trí</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="delShelfModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="post" action="kesach.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="shelf_id" id="delShelfId" value="">
          <div class="modal-header">
            <h5 class="modal-title">Xác nhận xóa kệ sách</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
          </div>
          <div class="modal-body">
            Bạn có chắc chắn muốn xóa kệ <strong id="delShelfCode"></strong>?
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" class="btn btn-danger">Xóa kệ</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
  document.getElementById('delShelfModal')?.addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    document.getElementById('delShelfId').value = btn.getAttribute('data-id');
    document.getElementById('delShelfCode').textContent = btn.getAttribute('data-code');
  });
  </script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

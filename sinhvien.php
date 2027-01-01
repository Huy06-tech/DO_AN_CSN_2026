<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_role('thuthu');
$pdo = get_pdo();

$departments = get_departments($pdo);
$studentRoleId = (int) $pdo->query("SELECT id FROM roles WHERE code = 'sinhvien' LIMIT 1")->fetchColumn();

$form = [
    'id'            => 0,
    'username'      => '',
    'full_name'     => '',
    'department_id' => 0,
    'class_name'    => '',
    'email'         => '',
    'phone'         => '',
    'status'        => 'active',
];
$editMode = false;

if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND role_id = ? LIMIT 1');
    $stmt->execute([$editId, $studentRoleId]);
    $row = $stmt->fetch();
    if ($row) {
        $editMode = true;
        $form = [
            'id'            => (int) $row['id'],
            'username'      => $row['username'],
            'full_name'     => $row['full_name'],
            'department_id' => (int) ($row['department_id'] ?? 0),
            'class_name'    => (string) ($row['class_name'] ?? ''),
            'email'         => (string) ($row['email'] ?? ''),
            'phone'         => (string) ($row['phone'] ?? ''),
            'status'        => $row['status'],
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_status') {
        $stuId = (int) ($_POST['student_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, username, full_name, status FROM users WHERE id = ? AND role_id = ? LIMIT 1');
        $stmt->execute([$stuId, $studentRoleId]);
        $stu = $stmt->fetch();
        if (!$stu) {
            set_flash('Không tìm thấy tài khoản sinh viên.', 'danger');
        } else {
            $newStatus = $stu['status'] === 'active' ? 'locked' : 'active';
            $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, $stuId]);
            $label = $newStatus === 'active' ? 'đã mở khóa' : 'đã khóa';
            set_flash('Tài khoản ' . $stu['username'] . ' (' . $stu['full_name'] . ') ' . $label . '.');
        }
        redirect('sinhvien.php');
    }

    if ($action === 'reset_password') {
        $stuId = (int) ($_POST['student_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, username, full_name FROM users WHERE id = ? AND role_id = ? LIMIT 1');
        $stmt->execute([$stuId, $studentRoleId]);
        $stu = $stmt->fetch();
        if (!$stu) {
            set_flash('Không tìm thấy tài khoản sinh viên.', 'danger');
        } else {
            $hash = password_hash('123456', PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $stuId]);
            set_flash('Đã đặt lại mật khẩu của ' . $stu['username'] . ' về mặc định: 123456.');
        }
        redirect('sinhvien.php');
    }

    if ($action === 'delete') {
        $stuId = (int) ($_POST['student_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, username, full_name FROM users WHERE id = ? AND role_id = ? LIMIT 1');
        $stmt->execute([$stuId, $studentRoleId]);
        $stu = $stmt->fetch();
        if (!$stu) {
            set_flash('Không tìm thấy tài khoản sinh viên.', 'danger');
            redirect('sinhvien.php');
        }

        $loanChk = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE student_id = ?');
        $loanChk->execute([$stuId]);
        if ((int) $loanChk->fetchColumn() > 0) {
            set_flash('Sinh viên ' . $stu['username'] . ' đã có phiếu mượn trong hệ thống nên không thể xóa. Hãy dùng nút Khóa tài khoản.', 'warning');
            redirect('sinhvien.php');
        }

        $pdo->prepare('DELETE FROM users WHERE id = ? AND role_id = ?')->execute([$stuId, $studentRoleId]);
        set_flash('Đã xóa tài khoản sinh viên ' . $stu['username'] . '.');
        redirect('sinhvien.php');
    }

    if ($action === 'save') {
        $stuId = (int) ($_POST['student_id'] ?? 0);
        $isUpdate = $stuId > 0;

        $username = trim((string) ($_POST['username'] ?? ''));
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $deptId = (int) ($_POST['department_id'] ?? 0);
        $className = trim((string) ($_POST['class_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'active');
        $password = (string) ($_POST['password'] ?? '');

        if (!in_array($status, ['active', 'locked'], true)) {
            $status = 'active';
        }

        $form = [
            'id'            => $stuId,
            'username'      => $username,
            'full_name'     => $fullName,
            'department_id' => $deptId,
            'class_name'    => $className,
            'email'         => $email,
            'phone'         => $phone,
            'status'        => $status,
        ];
        $editMode = $isUpdate;

        $err = '';
        if (!$isUpdate && $username === '') {
            $err = 'Vui lòng nhập mã sinh viên.';
        } elseif ($fullName === '') {
            $err = 'Vui lòng nhập họ tên sinh viên.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = 'Email không đúng định dạng.';
        } elseif ($password !== '' && strlen($password) < 6) {
            $err = 'Mật khẩu phải có ít nhất 6 ký tự.';
        }

        if ($err === '' && !$isUpdate) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1');
            $dup->execute([$username]);
            if ($dup->fetch()) {
                $err = 'Mã sinh viên "' . $username . '" đã tồn tại.';
            }
        }

        if ($err !== '') {
            set_flash($err, 'danger');
        } else {
            $deptParam = $deptId > 0 ? $deptId : null;
            if ($isUpdate) {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $upd = $pdo->prepare(
                        'UPDATE users
                         SET full_name = ?, department_id = ?, class_name = ?, email = ?, phone = ?, status = ?, password_hash = ?
                         WHERE id = ? AND role_id = ?'
                    );
                    $upd->execute([$fullName, $deptParam, $className ?: null, $email ?: null, $phone ?: null, $status, $hash, $stuId, $studentRoleId]);
                } else {
                    $upd = $pdo->prepare(
                        'UPDATE users
                         SET full_name = ?, department_id = ?, class_name = ?, email = ?, phone = ?, status = ?
                         WHERE id = ? AND role_id = ?'
                    );
                    $upd->execute([$fullName, $deptParam, $className ?: null, $email ?: null, $phone ?: null, $status, $stuId, $studentRoleId]);
                }
                set_flash('Đã cập nhật thông tin sinh viên "' . $fullName . '".');
            } else {
                $rawPass = $password !== '' ? $password : '123456';
                $hash = password_hash($rawPass, PASSWORD_DEFAULT);
                $ins = $pdo->prepare(
                    'INSERT INTO users (role_id, department_id, username, password_hash, full_name, class_name, email, phone, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([$studentRoleId, $deptParam, $username, $hash, $fullName, $className ?: null, $email ?: null, $phone ?: null, $status]);
                set_flash('Đã tạo tài khoản sinh viên ' . $username . ' (Mật khẩu: ' . $rawPass . ').');
            }
            redirect('sinhvien.php');
        }
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? 'all');

$where = ['u.role_id = ?'];
$params = [$studentRoleId];

if ($q !== '') {
    $where[] = '(u.username LIKE ? OR u.full_name LIKE ? OR u.class_name LIKE ? OR u.email LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($statusFilter, ['active', 'locked'], true)) {
    $where[] = 'u.status = ?';
    $params[] = $statusFilter;
}

$sql = 'SELECT u.*, d.name AS department_name,
               SUM(CASE WHEN ld.id IS NOT NULL AND ld.return_date IS NULL THEN 1 ELSE 0 END) AS borrowing_count,
               SUM(CASE WHEN ld.id IS NOT NULL AND ld.return_date IS NULL AND ld.due_date < CURDATE() THEN 1 ELSE 0 END) AS late_count
        FROM users u
        LEFT JOIN departments d ON d.id = u.department_id
        LEFT JOIN loans l ON l.student_id = u.id
        LEFT JOIN loan_details ld ON ld.loan_id = l.id
        WHERE ' . implode(' AND ', $where) . '
        GROUP BY u.id, u.role_id, u.department_id, u.username, u.password_hash, u.full_name, u.class_name, u.email, u.phone, u.status, u.created_at, d.name
        ORDER BY u.username ASC';

$stmtStudents = $pdo->prepare($sql);
$stmtStudents->execute($params);
$students = $stmtStudents->fetchAll();

$totalCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role_id = $studentRoleId")->fetchColumn();
$activeCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role_id = $studentRoleId AND status = 'active'")->fetchColumn();
$lockedCount = $totalCount - $activeCount;

$pageTitle = 'Quản lý tài khoản sinh viên';
$activePage = 'students';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h2 class="h4 mb-0 fw-semibold"><i class="bi bi-people me-2 text-teal"></i>Quản lý tài khoản sinh viên</h2>
  <div class="d-flex gap-2 small">
    <span class="badge bg-teal-soft py-2 px-3">Tổng: <?= $totalCount ?></span>
    <span class="badge text-bg-success py-2 px-3">Hoạt động: <?= $activeCount ?></span>
    <span class="badge text-bg-secondary py-2 px-3">Đã khóa: <?= $lockedCount ?></span>
  </div>
</div>

<div class="card shadow-sm mb-4">
  <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
    <span class="fw-semibold small text-teal">
      <i class="bi <?= $editMode ? 'bi-pencil-square' : 'bi-person-plus' ?> me-1"></i>
      <?= $editMode ? 'Đang sửa tài khoản: ' . e($form['username']) : 'Thêm tài khoản sinh viên mới' ?>
    </span>
    <?php if ($editMode): ?>
      <a href="sinhvien.php" class="btn btn-sm btn-outline-secondary">Hủy sửa</a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <form method="post" action="sinhvien.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="student_id" value="<?= (int) $form['id'] ?>">

      <div class="row g-3">
        <div class="col-sm-6 col-md-3">
          <label for="svMa" class="form-label small text-muted mb-1">Mã sinh viên <span class="text-danger">*</span></label>
          <input type="text" class="form-control <?= $editMode ? 'bg-light' : '' ?>" id="svMa" name="username"
                 value="<?= e($form['username']) ?>" <?= $editMode ? 'readonly' : 'required' ?> placeholder="VD: SV2026020">
        </div>
        <div class="col-sm-6 col-md-4">
          <label for="svTen" class="form-label small text-muted mb-1">Họ và tên <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="svTen" name="full_name" value="<?= e($form['full_name']) ?>" required>
        </div>
        <div class="col-sm-6 col-md-3">
          <label for="svKhoa" class="form-label small text-muted mb-1">Khoa</label>
          <select class="form-select" id="svKhoa" name="department_id">
            <option value="0">-- Chưa chọn khoa --</option>
            <?php foreach ($departments as $dept): ?>
              <option value="<?= (int) $dept['id'] ?>" <?= (int) $form['department_id'] === (int) $dept['id'] ? 'selected' : '' ?>>
                <?= e($dept['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-6 col-md-2">
          <label for="svLop" class="form-label small text-muted mb-1">Lớp</label>
          <input type="text" class="form-control" id="svLop" name="class_name" value="<?= e($form['class_name']) ?>" placeholder="VD: CNTT K20">
        </div>

        <div class="col-sm-6 col-md-3">
          <label for="svEmail" class="form-label small text-muted mb-1">Email</label>
          <input type="email" class="form-control" id="svEmail" name="email" value="<?= e($form['email']) ?>" placeholder="sv@daihoc.edu.vn">
        </div>
        <div class="col-sm-6 col-md-3">
          <label for="svPhone" class="form-label small text-muted mb-1">Số điện thoại</label>
          <input type="text" class="form-control" id="svPhone" name="phone" value="<?= e($form['phone']) ?>">
        </div>
        <div class="col-sm-6 col-md-3">
          <label for="svPw" class="form-label small text-muted mb-1">
            <?= $editMode ? 'Mật khẩu mới (để trống nếu giữ nguyên)' : 'Mật khẩu (mặc định 123456)' ?>
          </label>
          <input type="password" class="form-control" id="svPw" name="password" minlength="6" placeholder="<?= $editMode ? '••••••' : 'Mặc định: 123456' ?>">
        </div>
        <div class="col-sm-6 col-md-3">
          <label for="svSt" class="form-label small text-muted mb-1">Trạng thái</label>
          <select class="form-select" id="svSt" name="status">
            <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Hoạt động</option>
            <option value="locked" <?= $form['status'] === 'locked' ? 'selected' : '' ?>>Đã khóa</option>
          </select>
        </div>
      </div>

      <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top">
        <button type="submit" class="btn btn-primary">
          <i class="bi <?= $editMode ? 'bi-save' : 'bi-person-plus' ?> me-1"></i>
          <?= $editMode ? 'Lưu thay đổi' : 'Tạo tài khoản' ?>
        </button>
        <a href="sinhvien.php" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-counterclockwise me-1"></i>Làm mới
        </a>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="get" action="sinhvien.php" class="row g-2 align-items-end mb-3">
      <div class="col-md-6">
        <label for="svFind" class="form-label small text-muted mb-1">Tìm theo mã SV, họ tên, lớp hoặc email</label>
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
          <input type="text" class="form-control" id="svFind" name="q" value="<?= e($q) ?>" placeholder="Nhập từ khóa...">
        </div>
      </div>
      <div class="col-sm-6 col-md-3">
        <label for="svFilterSt" class="form-label small text-muted mb-1">Trạng thái</label>
        <select class="form-select" id="svFilterSt" name="status">
          <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Tất cả</option>
          <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Hoạt động</option>
          <option value="locked" <?= $statusFilter === 'locked' ? 'selected' : '' ?>>Đã khóa</option>
        </select>
      </div>
      <div class="col-sm-6 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-grow-1">Lọc</button>
        <?php if ($q !== '' || $statusFilter !== 'all'): ?>
          <a href="sinhvien.php" class="btn btn-outline-secondary" title="Xóa bộ lọc"><i class="bi bi-x-lg"></i></a>
        <?php endif; ?>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>Mã SV</th>
            <th>Họ tên</th>
            <th>Khoa / Lớp</th>
            <th>Liên hệ</th>
            <th>Đang mượn</th>
            <th>Trạng thái</th>
            <th class="text-end">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($students)): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Không tìm thấy tài khoản sinh viên nào.</td></tr>
          <?php else: ?>
            <?php foreach ($students as $sv): ?>
              <tr class="<?= $editMode && (int) $form['id'] === (int) $sv['id'] ? 'table-info' : '' ?>">
                <td><code><?= e($sv['username']) ?></code></td>
                <td class="fw-medium"><?= e($sv['full_name']) ?></td>
                <td>
                  <div><?= e($sv['department_name'] ?: '-') ?></div>
                  <?php if ($sv['class_name']): ?>
                    <div class="text-muted"><?= e($sv['class_name']) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($sv['email']): ?><div><i class="bi bi-envelope me-1 text-muted"></i><?= e($sv['email']) ?></div><?php endif; ?>
                  <?php if ($sv['phone']): ?><div><i class="bi bi-telephone me-1 text-muted"></i><?= e($sv['phone']) ?></div><?php endif; ?>
                  <?php if (!$sv['email'] && !$sv['phone']): ?><span class="text-muted">-</span><?php endif; ?>
                </td>
                <td>
                  <?php if ((int) $sv['borrowing_count'] > 0): ?>
                    <span class="badge bg-teal-soft"><?= (int) $sv['borrowing_count'] ?> cuốn</span>
                    <?php if ((int) $sv['late_count'] > 0): ?>
                      <span class="badge text-bg-warning ms-1">Quá hạn <?= (int) $sv['late_count'] ?></span>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="text-muted">0</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($sv['status'] === 'active'): ?>
                    <span class="badge text-bg-success">Hoạt động</span>
                  <?php else: ?>
                    <span class="badge text-bg-secondary">Đã khóa</span>
                  <?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                  <a href="sinhvien.php?edit=<?= (int) $sv['id'] ?>" class="btn btn-sm btn-outline-primary" title="Sửa thông tin">
                    <i class="bi bi-pencil"></i>
                  </a>

                  <form method="post" action="sinhvien.php" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="student_id" value="<?= (int) $sv['id'] ?>">
                    <button type="submit" class="btn btn-sm <?= $sv['status'] === 'active' ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                            title="<?= $sv['status'] === 'active' ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>">
                      <i class="bi <?= $sv['status'] === 'active' ? 'bi-lock' : 'bi-unlock' ?>"></i>
                    </button>
                  </form>

                  <form method="post" action="sinhvien.php" class="d-inline" onsubmit="return confirm('Đặt lại mật khẩu của <?= e($sv['username']) ?> về 123456?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="student_id" value="<?= (int) $sv['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Đặt lại mật khẩu về 123456">
                      <i class="bi bi-key"></i>
                    </button>
                  </form>

                  <button type="button" class="btn btn-sm btn-outline-danger"
                          data-bs-toggle="modal" data-bs-target="#delStudentModal"
                          data-id="<?= (int) $sv['id'] ?>"
                          data-name="<?= e($sv['username'] . ' - ' . $sv['full_name']) ?>"
                          title="Xóa tài khoản">
                    <i class="bi bi-trash"></i>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="delStudentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="sinhvien.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="student_id" id="delStuId" value="">
        <div class="modal-header">
          <h5 class="modal-title">Xác nhận xóa tài khoản sinh viên</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
        </div>
        <div class="modal-body">
          Bạn có chắc chắn muốn xóa tài khoản <strong id="delStuName"></strong>?
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
          <button type="submit" class="btn btn-danger">Xóa tài khoản</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('delStudentModal')?.addEventListener('show.bs.modal', function (event) {
  const btn = event.relatedTarget;
  document.getElementById('delStuId').value = btn.getAttribute('data-id');
  document.getElementById('delStuName').textContent = btn.getAttribute('data-name');
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

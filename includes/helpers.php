<?php
declare(strict_types=1);

const BOOK_CATEGORIES = [
    'Công nghệ thông tin',
    'Kinh tế',
    'Ngoại ngữ',
    'Thương mại điện tử',
];

const DEFAULT_COVER = 'asset/bia/macdinh.svg';

const ROLE_NAMES = [
    'thuthu'   => 'Thủ thư',
    'sinhvien' => 'Sinh viên',
];

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function fmt_date(?string $iso): string
{
    if (!$iso) {
        return '';
    }
    $parts = explode('-', substr($iso, 0, 10));
    if (count($parts) !== 3) {
        return $iso;
    }
    return $parts[2] . '/' . $parts[1] . '/' . $parts[0];
}

function cover_url(?string $img): string
{
    $name = trim((string) $img);
    if ($name === '') {
        return DEFAULT_COVER;
    }
    $safe = basename($name);
    $diskPath = dirname(__DIR__) . '/asset/bia/' . $safe;
    if (is_file($diskPath)) {
        return 'asset/bia/' . rawurlencode($safe);
    }
    return DEFAULT_COVER;
}

function get_shelf_map(PDO $pdo): array
{
    $rows = $pdo->query('SELECT * FROM shelves ORDER BY code ASC')->fetchAll();
    $map = [];
    foreach ($rows as $row) {
        $map[$row['category']] = $row;
    }
    return $map;
}

function shelf_label(array $shelfMap, string $category): string
{
    if (!isset($shelfMap[$category])) {
        return 'Chưa xếp kệ';
    }
    $s = $shelfMap[$category];
    return 'Kệ ' . $s['code'] . ' - Tầng ' . $s['floor'];
}

function set_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = [
        'message' => $message,
        'type'    => $type,
    ];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!$token || !$sessionToken || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        set_flash('Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.', 'danger');
        redirect($_SERVER['PHP_SELF'] ?? 'index.php');
    }
}

function handle_cover_upload(string $fieldName, ?string &$error): ?string
{
    $error = null;
    if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$fieldName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Tải ảnh bìa lên thất bại.';
        return null;
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        $error = 'Ảnh bìa tối đa 2 MB.';
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    if (!in_array($ext, $allowed, true)) {
        $error = 'Chỉ hỗ trợ ảnh JPG, PNG, GIF, WEBP hoặc SVG.';
        return null;
    }

    $uploadDir = dirname(__DIR__) . '/asset/bia';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        $error = 'Không thể tạo thư mục lưu ảnh bìa.';
        return null;
    }

    $newName = 'bia_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $dest = $uploadDir . '/' . $newName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $error = 'Không thể lưu file ảnh bìa vào máy chủ.';
        return null;
    }

    return $newName;
}

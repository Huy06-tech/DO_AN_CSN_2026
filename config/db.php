<?php
declare(strict_types=1);

/**
 * Cấu hình kết nối MySQL bằng PDO.
 * Chỉnh lại DB_HOST, DB_PORT, DB_USER, DB_PASS phù hợp với XAMPP / MAMP / Laragon của bạn.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'thuvien');
define('DB_USER', 'root');
define('DB_PASS', '');

function get_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">'
           . '<meta name="viewport" content="width=device-width, initial-scale=1">'
           . '<title>Lỗi kết nối cơ sở dữ liệu</title>'
           . '<link rel="stylesheet" href="asset/bootstrap/css/bootstrap.min.css">'
           . '</head><body class="bg-light d-flex align-items-center min-vh-100">'
           . '<div class="container" style="max-width:600px">'
           . '<div class="card border-danger shadow-sm"><div class="card-body p-4">'
           . '<h5 class="text-danger mb-2">Không thể kết nối MySQL</h5>'
           . '<p class="mb-2">Vui lòng kiểm tra lại cấu hình trong <code>config/db.php</code>, đảm bảo dịch vụ MySQL đang chạy và đã import file <code>database.sql</code>.</p>'
           . '<div class="small text-muted border-top pt-2">Chi tiết: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>'
           . '</div></div></div></body></html>';
        exit;
    }

    return $pdo;
}

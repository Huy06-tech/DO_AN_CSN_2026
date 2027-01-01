<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/helpers.php';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_librarian(array $user): bool
{
    return ($user['role'] ?? '') === 'thuthu';
}

function login_user(array $userRow): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'        => (int) $userRow['id'],
        'username'  => $userRow['username'],
        'full_name' => $userRow['full_name'],
        'role'      => $userRow['role_code'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function require_login(): array
{
    $sessionUser = current_user();
    if (!$sessionUser) {
        redirect('index.php');
    }

    $pdo = get_pdo();
    $sql = 'SELECT u.id, u.username, u.full_name, u.status, r.code AS role_code
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.id = ?
            LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$sessionUser['id']]);
    $dbUser = $stmt->fetch();

    if (!$dbUser || $dbUser['status'] !== 'active') {
        logout_user();
        session_start();
        set_flash('Tài khoản của bạn đã bị khóa hoặc không còn tồn tại.', 'danger');
        redirect('index.php');
    }

    $_SESSION['user'] = [
        'id'        => (int) $dbUser['id'],
        'username'  => $dbUser['username'],
        'full_name' => $dbUser['full_name'],
        'role'      => $dbUser['role_code'],
    ];

    return $_SESSION['user'];
}

function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        set_flash('Bạn không có quyền truy cập chức năng này.', 'danger');
        redirect('trangchu.php');
    }
    return $user;
}

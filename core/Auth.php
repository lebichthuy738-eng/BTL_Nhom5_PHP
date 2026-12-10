<?php
/** Xác thực và phân quyền (admin / cashier). */
class Auth
{
    public static function user(): ?array {
        return $_SESSION['user'] ?? null;
    }
    public static function check(): bool {
        return isset($_SESSION['user']);
    }
    public static function isAdmin(): bool {
        return (self::user()['role'] ?? '') === 'admin';
    }
    public static function id(): ?int {
        return self::user()['id'] ?? null;
    }

    public static function login(array $u): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $u['id'], 'name' => $u['name'], 'username' => $u['username'], 'role' => $u['role'],
            'avatar_path' => $u['avatar_path'] ?? null
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) redirect('auth/login');
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            http_response_code(403);
            Controller::renderStatic('layout/403');
            exit;
        }
    }
}

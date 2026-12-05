<?php
declare(strict_types=1);
final class Session {
    public static function isSecure(): bool {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') return true;
        if ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443') return true;
        if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') return true;
        return false;
    }
    public static function cookieOptions(int $expires = 0): array {
        return ['expires' => $expires, 'path' => '/', 'secure' => self::isSecure(), 'httponly' => true, 'samesite' => 'Lax'];
    }
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @ini_set('session.use_strict_mode', '1');
            @ini_set('session.use_only_cookies', '1');
            @ini_set('session.cookie_httponly', '1');
            // session_set_cookie_params() memakai key 'lifetime', bukan 'expires'.
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => self::isSecure(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }
    public static function flash(string $k, $v = null) {
        if ($v !== null) { $_SESSION['_f'][$k] = $v; return; }
        $v = $_SESSION['_f'][$k] ?? null;
        unset($_SESSION['_f'][$k]);
        return $v;
    }
}

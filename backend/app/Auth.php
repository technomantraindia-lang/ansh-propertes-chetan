<?php

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/Database.php';

class Auth
{
    private const IDLE_TIMEOUT_SECONDS = 1800; // 30 minutes
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 300; // 5 minutes

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name('ansh_admin_session');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
            session_start();
        }
    }

    public static function sendNoCacheHeaders(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Cache-Control: post-check=0, pre-check=0', false);
        header('Pragma: no-cache');
        header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
    }

    public static function check(): bool
    {
        self::startSession();

        if (empty($_SESSION['admin_user_id']) || empty($_SESSION['admin_auth_token'])) {
            return false;
        }

        // Enforce idle session timeout
        $lastActive = (int) ($_SESSION['admin_last_active'] ?? 0);
        if ($lastActive > 0 && (time() - $lastActive) > self::IDLE_TIMEOUT_SECONDS) {
            self::logout();
            return false;
        }

        // Verify user still exists in database
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $_SESSION['admin_user_id']]);
        $user = $stmt->fetch();
        if (!$user) {
            self::logout();
            return false;
        }

        $_SESSION['admin_last_active'] = time();
        return true;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return [
            'id' => (int) $_SESSION['admin_user_id'],
            'name' => (string) ($_SESSION['admin_user_name'] ?? 'Admin'),
            'email' => (string) ($_SESSION['admin_user_email'] ?? ''),
        ];
    }

    public static function getLockoutRemaining(): int
    {
        self::startSession();
        $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);
        if ($lockedUntil > time()) {
            return $lockedUntil - time();
        }
        return 0;
    }

    public static function attempt(string $email, string $password): array
    {
        self::startSession();

        $remaining = self::getLockoutRemaining();
        if ($remaining > 0) {
            return ['ok' => false, 'error' => 'Too many failed attempts. Please wait ' . $remaining . ' seconds before trying again.'];
        }

        $cleanEmail = trim(strtolower($email));
        if ($cleanEmail === '' || $password === '') {
            return ['ok' => false, 'error' => 'Email and password are required.'];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $cleanEmail]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
            $_SESSION['login_attempts'] = $attempts;
            if ($attempts >= self::MAX_LOGIN_ATTEMPTS) {
                $_SESSION['login_locked_until'] = time() + self::LOCKOUT_SECONDS;
                $_SESSION['login_attempts'] = 0;
                return ['ok' => false, 'error' => 'Too many failed attempts. Account login temporarily locked for 5 minutes.'];
            }
            $left = self::MAX_LOGIN_ATTEMPTS - $attempts;
            return ['ok' => false, 'error' => 'Invalid email or password. (' . $left . ' attempts remaining)'];
        }

        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
        session_regenerate_id(true);
        $_SESSION['admin_user_id'] = (int) $user['id'];
        $_SESSION['admin_user_name'] = (string) $user['name'];
        $_SESSION['admin_user_email'] = (string) $user['email'];
        $_SESSION['admin_auth_token'] = bin2hex(random_bytes(16));
        $_SESSION['admin_last_active'] = time();

        return ['ok' => true];
    }

    public static function changePassword(int $userId, string $currentPassword, string $newPassword): array
    {
        if (strlen($newPassword) < 6) {
            return ['ok' => false, 'error' => 'New password must be at least 6 characters long.'];
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $hash = $stmt->fetchColumn();
        if (!$hash || !password_verify($currentPassword, (string) $hash)) {
            return ['ok' => false, 'error' => 'Current password is incorrect.'];
        }
        $upd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $upd->execute([
            ':hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            ':id' => $userId,
        ]);
        return ['ok' => true];
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        session_unset();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
        }
        session_destroy();
    }

    public static function requireAuth(): void
    {
        self::sendNoCacheHeaders();
        if (!self::check()) {
            header('Location: login.php?auth=required');
            exit;
        }
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::startSession();
        return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

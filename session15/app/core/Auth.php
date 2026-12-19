<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\UserModel;

/**
 * Session-based authentication with an optional "remember me" cookie.
 *
 * - login() regenerates the session id (prevents session fixation) and pins the session to the browser.
 * - Remember me: cookie "remember_me" = "<user id>:<random token>"; only SHA-256(token) is stored in users.remember_token.
 *   The token stays valid for 30 days (not rotated on use, so several tabs restoring at once cannot log the
 *   user out); it is replaced on every new login and cleared on logout / password change.
 * - attempt() checks credentials behind a rate limit: 5 failed logins per IP within 15 minutes lock that IP for 15 minutes.
 */
final class Auth
{
    public const COOKIE = 'remember_me';
    public const REMEMBER_SECONDS = 86400 * 30;   // 30 days
    public const IDLE_SECONDS = 1800;             // session expires after 30 minutes without requests

    /** password_hash() of a random string; used only to keep timing equal for unknown users. */
    private const DUMMY_HASH = '$2y$10$NgRP/JEBi/0YEgO7Io8x8O0EIITcRpU.me80x9CO8sbvMBqLNUcqW';

    private static ?array $user = null;

    /** Runs on every request (public/index.php): expire idle/hijacked sessions, then try the remember-me cookie. */
    public static function boot(): void
    {
        if (isset($_SESSION['user_id'])) {
            $idle = time() - ($_SESSION['last_activity'] ?? 0) > self::IDLE_SECONDS;
            $otherBrowser = !hash_equals($_SESSION['fingerprint'] ?? '', self::fingerprint());
            if ($idle || $otherBrowser) {
                self::endSession();   // the remember-me cookie (if any) may log the user back in below
            }
        }
        if (!self::check()) {
            self::validateRememberMe();
        }
        if (self::check()) {
            $_SESSION['last_activity'] = time();
        }
    }

    /** Lockout message shown after too many failed logins. */
    public static function lockoutMessage(int $minutes): string
    {
        return "Too many login attempts. Please try again in $minutes minute" . ($minutes === 1 ? '' : 's') . '.';
    }

    /**
     * Checks a login (username or email) + password, rate-limited per client IP.
     * @return array{0: ?array, 1: ?string} [the user on success, otherwise null + an error message]
     */
    public static function attempt(string $login, string $password): array
    {
        $limiter = self::limiter();
        $key = 'login|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!$limiter->attempt($key)) {   // counts this attempt first (atomically); refused while locked
            return [null, self::lockoutMessage($limiter->minutesLeft($key))];
        }
        $user = $login !== '' ? (new UserModel())->findByLogin($login) : null;
        // Verify against a dummy hash when the user does not exist, so both cases take the same time.
        if (!password_verify($password, $user['password'] ?? self::DUMMY_HASH) || $user === null) {
            $locked = $limiter->lockedFor($key) > 0;
            return [null, $locked ? self::lockoutMessage($limiter->minutesLeft($key)) : 'Invalid username/email or password.'];
        }
        $limiter->clear($key);   // success resets the counter
        return [$user, null];
    }

    public static function limiter(int $maxAttempts = 5): RateLimiter
    {
        return new RateLimiter(BASE_PATH . '/storage/ratelimit', $maxAttempts, 900);
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);   // new id after login: a stolen/fixed pre-login id becomes useless
        $_SESSION['user_id']       = (int) $user['id'];
        $_SESSION['username']      = $user['username'];
        $_SESSION['fingerprint']   = self::fingerprint();
        $_SESSION['last_activity'] = time();
        self::$user = $user;
    }

    /** Logs out: clears the DB token and the cookie, destroys the session, starts a clean one (for the flash). */
    public static function logout(): void
    {
        if (self::check()) {
            (new UserModel())->setRememberToken((int) $_SESSION['user_id'], null);
        }
        self::forgetCookie();
        $_SESSION = [];
        self::$user = null;
        session_destroy();
        session_start();               // fresh empty session so the "logged out" flash can be shown
        session_regenerate_id(true);   // ...under a brand-new id
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /** The logged-in user's row, or null. */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return self::$user ??= (new UserModel())->findById((int) $_SESSION['user_id']);
    }

    /** Issues a new remember-me token for this user (cookie + hashed copy in the DB). */
    public static function rememberMe(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        (new UserModel())->setRememberToken($userId, hash('sha256', $token));
        self::setCookie("$userId:$token", time() + self::REMEMBER_SECONDS);
    }

    /** Logs in from a valid remember-me cookie (no session yet). Returns true on success. */
    public static function validateRememberMe(): bool
    {
        $cookie = $_COOKIE[self::COOKIE] ?? null;
        if (!is_string($cookie) || !preg_match('/^(\d+):([0-9a-f]{64})$/', $cookie, $m)) {
            if ($cookie !== null) {
                self::forgetCookie();
            }
            return false;
        }
        $user = (new UserModel())->findById((int) $m[1]);
        if ($user === null || $user['remember_token'] === null || !hash_equals($user['remember_token'], hash('sha256', $m[2]))) {
            self::forgetCookie();
            return false;
        }
        self::login($user);
        return true;
    }

    public static function forgetCookie(): void
    {
        self::setCookie('', time() - 3600);
        unset($_COOKIE[self::COOKIE]);
    }

    private static function setCookie(string $value, int $expires): void
    {
        setcookie(self::COOKIE, $value, [
            'expires'  => $expires,
            'path'     => '/',
            'domain'   => '',
            'secure'   => self::isHttps(),   // true in production (HTTPS); false on http://localhost
            'httponly' => true,              // JavaScript cannot read it
            'samesite' => 'Lax',
        ]);
    }

    private static function endSession(): void
    {
        $csrf = $_SESSION['csrf_token'] ?? null;   // same browser: open pages keep a valid token (AJAX then gets 401, not 403)
        $_SESSION = $csrf === null ? [] : ['csrf_token' => $csrf];
        self::$user = null;
        session_regenerate_id(true);   // throw away the old id together with its data
    }

    private static function fingerprint(): string
    {
        return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }
}

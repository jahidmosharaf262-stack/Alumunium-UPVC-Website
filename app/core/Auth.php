<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Database as DB;

final class Auth
{
    private const MAX_USER = 5;   // wrong passwords for one user from one place
    private const MAX_ALL = 50;   // wrong passwords for one user from all unknown places together
    private const MAX_IP = 20;    // wrong passwords from one address
    private const WINDOW = 15;    // minutes
    private static ?array $user = null;

    /** The signed-in user, or null. Ends the session after 30 idle minutes. */
    public static function user(): ?array
    {
        if (self::$user) {
            return self::$user;
        }
        $id = Session::get('uid');
        if (!$id) {
            return null;
        }
        if (time() - (int) Session::get('seen', 0) > Session::IDLE) {
            Session::destroy();
            Session::start();
            Session::flash('error', 'You were logged out because the page was not used for 30 minutes. Please log in again.');
            return null;
        }
        $u = DB::one('SELECT * FROM users WHERE id=? AND active=1', [(int) $id]);
        if (!$u || (int) $u['session_version'] !== (int) Session::get('sv')) {
            Session::destroy();
            Session::start();
            return null;
        }
        Session::set('seen', time());
        return self::$user = $u;
    }

    /** Like user(), but never creates a session for an ordinary visitor. */
    public static function peek(): ?array
    {
        return Session::exists() ? self::user() : null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    /**
     * Returns null on success or the message to show. Wrong tries are counted for the place they come from, so a
     * stranger cannot lock out the real user. A browser that logged in before has its own count.
     */
    public static function attempt(string $login, string $password): ?string
    {
        $login = mb_strtolower(trim($login));
        $since = date('Y-m-d H:i:s', time() - self::WINDOW * 60);
        DB::run('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        $u = DB::one('SELECT * FROM users WHERE (username=? OR email=?) AND active=1', [$login, $login]);
        $name = mb_substr($u['username'] ?? $login, 0, 190); // username and email share one count
        $device = $u ? self::device($u) : null;
        $place = $device ?? ip_hash();
        $count = static fn(string $where, array $p): int => (int) DB::val("SELECT COUNT(*) FROM login_attempts WHERE $where AND created_at>?", [...$p, $since]);
        if ($count('username=? AND ip_hash=?', [$name, $place]) >= self::MAX_USER
            || (!$device && ($count('ip_hash=?', [$place]) >= self::MAX_IP || $count('username=?', [$name]) >= self::MAX_ALL))) {
            return 'Too many wrong attempts. Please wait 15 minutes and try again, or use "Forgot password".';
        }
        // Always check a hash, so the answer takes the same time for unknown names.
        $hash = $u['password_hash'] ?? '$2y$10$GQ5oryXgzduSDjQysXpk0e9M5j75HDKTD1pqEUCl5TCW7rkDT/y.O';
        if (!password_verify($password, $hash) || !$u) {
            DB::insert('login_attempts', ['username' => $name, 'ip_hash' => $place, 'created_at' => now()]);
            return 'The username or password is not correct.';
        }
        DB::run('DELETE FROM login_attempts WHERE username=? AND ip_hash=?', [$name, $place]);
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            DB::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], (int) $u['id']);
        }
        DB::update('users', ['last_login_at' => now()], (int) $u['id']);
        self::login($u);
        activity('Logged in');
        return null;
    }

    public static function login(array $u): void
    {
        Session::start();
        session_regenerate_id(true);
        unset($_SESSION['csrf']);
        $_SESSION['uid'] = (int) $u['id'];
        $_SESSION['sv'] = (int) $u['session_version'];
        $_SESSION['seen'] = time();
        self::$user = $u;
        self::remember($u);
    }

    /** Marks this browser as one the user has used. It does not log anybody in, and a new password ends it. */
    public static function remember(array $u): void
    {
        $id = bin2hex(random_bytes(16));
        setcookie('dauw_device_' . $u['id'], $id . '.' . self::sign($u, $id), ['expires' => time() + 365 * 86400, 'path' => '/admin', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    }

    /** The key under which wrong tries from a known browser are counted, or null when the browser is not known. */
    private static function device(array $u): ?string
    {
        $c = $_COOKIE['dauw_device_' . $u['id']] ?? '';
        [$id, $sign] = array_pad(explode('.', is_string($c) ? $c : '', 2), 2, '');
        return $id !== '' && hash_equals(self::sign($u, $id), $sign) ? hash('sha256', 'device' . $id) : null;
    }

    private static function sign(array $u, string $id): string
    {
        return hash_hmac('sha256', "device|{$u['id']}|{$u['session_version']}|$id", (string) Config::get('key'));
    }

    /** Saves a new password and signs out every other device. */
    public static function setPassword(int $id, string $password): void
    {
        DB::run('UPDATE users SET password_hash=?, session_version=session_version+1 WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
        DB::run('DELETE FROM password_resets WHERE user_id=?', [$id]);
        self::$user = null;
    }

    public static function passwordProblem(string $p, string $again): ?string
    {
        return match (true) {
            mb_strlen($p) < 12 => 'The password must have at least 12 characters.',
            strlen($p) > 72 => 'The password is too long. Use 72 characters or fewer.',
            count(array_unique(str_split($p))) < 5 => 'Please choose a less simple password.',
            $p !== $again => 'The two passwords are not the same.',
            default => null,
        };
    }
}

<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Database as DB;

final class Auth
{
    private const MAX_USER = 5;   // wrong passwords for one name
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

    /** Returns null on success or the message to show. */
    public static function attempt(string $login, string $password): ?string
    {
        $login = mb_strtolower(trim($login));
        $since = date('Y-m-d H:i:s', time() - self::WINDOW * 60);
        DB::run('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        $byUser = (int) DB::val('SELECT COUNT(*) FROM login_attempts WHERE username=? AND created_at>?', [mb_substr($login, 0, 190), $since]);
        $byIp = (int) DB::val('SELECT COUNT(*) FROM login_attempts WHERE ip_hash=? AND created_at>?', [ip_hash(), $since]);
        if ($byUser >= self::MAX_USER || $byIp >= self::MAX_IP) {
            return 'Too many wrong attempts. Please wait 15 minutes and try again, or use "Forgot password".';
        }
        $u = DB::one('SELECT * FROM users WHERE (username=? OR email=?) AND active=1', [$login, $login]);
        // Always check a hash, so the answer takes the same time for unknown names.
        $hash = $u['password_hash'] ?? '$2y$10$GQ5oryXgzduSDjQysXpk0e9M5j75HDKTD1pqEUCl5TCW7rkDT/y.O';
        if (!password_verify($password, $hash) || !$u) {
            DB::insert('login_attempts', ['username' => mb_substr($login, 0, 190), 'ip_hash' => ip_hash(), 'created_at' => now()]);
            return 'The username or password is not correct.';
        }
        DB::run('DELETE FROM login_attempts WHERE username IN (?,?)', [$u['username'], $u['email']]);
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

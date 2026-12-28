<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\Admin\{AccountController, ArabicController, HomeController, LeadController, MediaController, ResourceController, SettingsController, SystemController};
use App\Core\Database as DB;
use App\Core\{Auth, Csrf, HttpError, Migrator, Session, View};
use App\Models\Media;

/** Front door of the admin panel: checks the login, the role and the form token, then hands over. */
final class AdminController
{
    /** Menu: address => [label, icon, admin only] */
    public const MENU = [
        '' => ['Dashboard', 'home', false], 'enquiries' => ['Enquiries', 'chat', false], 'appointments' => ['Appointments', 'calendar', false],
        'home' => ['Home page', 'doc', false], 'slides' => ['Hero slides', 'slides', false], 'pages' => ['Pages', 'doc', false], 'services' => ['Services', 'tools', false],
        'gallery' => ['Gallery', 'image', false], 'testimonials' => ['Testimonials', 'star', false], 'menus' => ['Menus', 'menu', false], 'arabic' => ['Arabic text', 'globe', false], 'media' => ['Media library', 'catalogue', false],
        'seo' => ['SEO', 'search', true], 'appearance' => ['Appearance', 'palette', true], 'settings' => ['Settings', 'gear', true], 'users' => ['Users', 'users', true], 'backup' => ['Backup', 'backup', true],
        'trash' => ['Trash', 'trash', false], 'account' => ['My account', 'user', false],
    ];

    public function handle(string $path, string $method): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: same-origin');
        [$section, $action, $id] = array_pad(array_slice(explode('/', trim($path, '/')), 0, 3), 3, '');
        $post = $method === 'POST';

        // PHP throws away everything that was sent when a file is over the limit of the server.
        $big = $post && !$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 1048576;
        if ($big || ($post && !Csrf::valid())) {
            $msg = $big ? 'This file is too large. The limit is ' . Media::limitText() . '. Please use a smaller photo.' : 'The page was open for too long, so nothing was saved. Please try again.';
            if (self::wantsJson()) {
                self::json(['error' => $msg], $big ? 413 : 419);
            }
            Session::flash('error', $msg);
            $back = (string) parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH);
            redirect(preg_match('~^/admin(/|$)~', $back) ? $back : '/admin');
        }
        $account = new AccountController();
        if (in_array($section, ['login', 'forgot', 'reset'], true)) {
            $account->guest($section, $action, $post);
            return;
        }
        $user = Auth::user();
        if (!$user) {
            if (self::wantsJson()) {
                self::json(['error' => 'Please log in again.'], 401);
            }
            redirect('/admin/login');
        }
        if ($section === 'logout' && $post) {
            activity('Logged out');
            Session::destroy();
            Session::start();
            Session::flash('ok', 'You are logged out.');
            redirect('/admin/login');
        }
        if ($user['role'] === 'admin' && Migrator::pending()) {
            Migrator::run();
            Session::flash('ok', 'The database was updated to the new version.');
        }
        $resources = require APP_ROOT . '/config/resources.php';
        $adminOnly = (self::MENU[$section][2] ?? false) || !empty($resources[$section]['admin']);
        if ($adminOnly && $user['role'] !== 'admin') {
            throw new HttpError('Your account cannot open this page. Please ask an Admin user.', 403);
        }

        $num = (int) $id;
        match (true) {
            $section === '' => $this->dashboard(),
            in_array($section, ['enquiries', 'appointments'], true) => (new LeadController($section))->handle($action, $num, $post),
            $section === 'arabic' => (new ArabicController($resources))->handle($action, $id, $post),
            $section === 'home' => (new HomeController())->handle($action, $id, $post),
            in_array($section, ['media', 'gallery'], true) => (new MediaController())->handle($section, $action, $num, $post),
            in_array($section, ['seo', 'appearance', 'settings'], true) => (new SettingsController())->handle($section, $action, $id, $post),
            in_array($section, ['users', 'backup', 'trash'], true) => (new SystemController())->handle($section, $action, $id, $post),
            $section === 'account' => $account->account($post),
            isset($resources[$section]) => (new ResourceController($section, $resources[$section]))->handle($action, $num, $post),
            default => throw new HttpError('This admin page does not exist.', 404),
        };
    }

    private function dashboard(): void
    {
        SystemController::purge();
        $n = static fn(string $sql, array $p = []) => (int) DB::val($sql, $p);
        self::page('dashboard', 'Dashboard', [
            'new' => $n("SELECT COUNT(*) FROM enquiries WHERE status='New' AND deleted_at IS NULL"),
            'month' => $n('SELECT COUNT(*) FROM enquiries WHERE deleted_at IS NULL AND created_at>=?', [date('Y-m-01')]),
            'total' => $n('SELECT COUNT(*) FROM enquiries WHERE deleted_at IS NULL'),
            'pending' => $n("SELECT COUNT(*) FROM appointments WHERE status='Pending' AND deleted_at IS NULL"),
            'enquiries' => DB::all('SELECT * FROM enquiries WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 6'),
            'appointments' => DB::all("SELECT * FROM appointments WHERE deleted_at IS NULL AND preferred_date>=? AND status IN ('Pending','Confirmed') ORDER BY preferred_date, preferred_time LIMIT 6", [date('Y-m-d')]),
            'activity' => DB::all('SELECT a.*, u.name FROM activity a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 10'),
            'photos' => $n('SELECT COUNT(*) FROM gallery_items WHERE deleted_at IS NULL'),
        ]);
    }

    public static function page(string $view, string $title, array $data = []): void
    {
        $body = View::make('admin/' . $view, $data + ['title' => $title]);
        echo View::make('admin/layout', ['body' => $body, 'title' => $title, 'user' => Auth::user()]);
    }

    public static function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    public static function json(array $data, int $status = 200): void
    {
        // A warning that PHP printed before the website started would break the answer.
        while (ob_get_level() > 0 && ob_end_clean()) {
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function saved(string $message, string $to): void
    {
        Session::flash('ok', $message);
        redirect($to);
    }
}

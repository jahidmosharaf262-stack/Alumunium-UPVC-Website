<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\Admin\{AccountController, ArabicController, HomeController, LeadController, MediaController, PicturesController, QuotationController, ResourceController, SettingsController, SystemController, TrackingController};
use App\Core\Database as DB;
use App\Core\{AdminText, Auth, Csrf, HttpError, Migrator, Session, View};
use App\Models\{Media, VisitStats, Visits};

/** Front door of the admin panel: checks the login, the role and the form token, then hands over. */
final class AdminController
{
    /** The groups of the menu that open and close: heading => [icon, colour] */
    public const GROUPS = ['Customers' => ['users', 'orange'], 'Website' => ['globe', 'indigo'], 'Pictures' => ['image', 'purple'], 'Marketing' => ['chart', 'rose'], 'System' => ['gear', 'teal'], 'You' => ['user', 'blue']];

    /** Menu: heading => address => [label, icon, admin only, colour] */
    public const MENU = [
        '' => ['' => ['Dashboard', 'home', false, 'blue']],
        'Customers' => ['enquiries' => ['Enquiries', 'chat', false, 'orange'], 'appointments' => ['Appointments', 'calendar', false, 'green'], 'quotations' => ['Quotations', 'bill', false, 'blue']],
        'Website' => ['home' => ['Home page', 'layout', false, 'indigo'], 'slides' => ['Hero slides', 'slides', false, 'purple'], 'pages' => ['Pages', 'doc', false, 'teal'], 'services' => ['Services', 'tools', false, 'amber'],
            'testimonials' => ['Testimonials', 'star', false, 'pink'], 'menus' => ['Menus', 'menu', false, 'sky'], 'arabic' => ['Arabic text', 'globe', false, 'green']],
        'Pictures' => ['pictures' => ['Logo & pictures', 'camera', false, 'pink'], 'gallery' => ['Gallery', 'image', false, 'purple'], 'media' => ['Media library', 'catalogue', false, 'blue']],
        'Marketing' => ['tracking' => ['Tags & tracking', 'chart', true, 'rose'], 'seo' => ['SEO', 'search', true, 'teal']],
        'System' => ['appearance' => ['Colours & fonts', 'palette', true, 'orange'], 'settings' => ['Settings', 'gear', true, 'indigo'], 'users' => ['Users', 'users', true, 'sky'], 'backup' => ['Backup', 'backup', true, 'green'], 'trash' => ['Trash', 'trash', false, 'rose']],
        'You' => ['account' => ['My account', 'user', false, 'blue'], 'password' => ['Change password', 'lock', false, 'amber']],
    ];

    public function handle(string $path, string $method): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: same-origin');
        [$section, $action, $id] = array_pad(array_slice(explode('/', trim($path, '/')), 0, 3), 3, '');
        $post = $method === 'POST';

        AdminText::start();
        if ($section === 'language' && in_array($action, ['en', 'ar'], true)) {
            AdminText::choose($action);
            $back = (string) parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH);
            redirect(preg_match('~^/admin(/|$)~', $back) && !str_starts_with($back, '/admin/language') ? $back : '/admin');
        }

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
        $seen = $section === 'visitors' ? Session::get('seen') : null;
        $user = Auth::user();
        if (!$user) {
            if (self::wantsJson()) {
                self::json(['error' => 'Please log in again.'], 401);
            }
            redirect('/admin/login');
        }
        if ($section === 'visitors') {
            // The Dashboard asks by itself, so this does not count as using the admin panel. The 30 idle minutes go on.
            Session::set('seen', $seen);
            $example = ($_GET['map'] ?? '') === 'example';
            self::json(array_map([AdminText::class, 'page'], $action === 'list'
                ? ['list' => View::make('admin/visit-list', ['rows' => $example ? VisitStats::newestExample() : VisitStats::newest()])]
                : ['html' => View::make('admin/live', ['places' => Visits::today(), 'example' => false]), 'stats' => View::make('admin/visit-stats', ['s' => VisitStats::all(), 'example' => false])]));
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
        $adminOnly = (array_merge(...array_values(self::MENU))[$section][2] ?? false) || !empty($resources[$section]['admin']);
        if ($adminOnly && $user['role'] !== 'admin') {
            throw new HttpError('Your account cannot open this page. Please ask an Admin user.', 403);
        }

        $num = (int) $id;
        match (true) {
            $section === '' => $this->dashboard(),
            in_array($section, ['enquiries', 'appointments'], true) => (new LeadController($section))->handle($action, $num, $post),
            $section === 'quotations' => (new QuotationController())->handle($action, $num, $post),
            $section === 'arabic' => (new ArabicController($resources))->handle($action, $id, $post),
            $section === 'home' => (new HomeController())->handle($action, $id, $post),
            in_array($section, ['media', 'gallery'], true) => (new MediaController())->handle($section, $action, $num, $post),
            in_array($section, ['seo', 'appearance', 'settings'], true) => (new SettingsController())->handle($section, $action, $id, $post),
            in_array($section, ['users', 'backup', 'trash'], true) => (new SystemController())->handle($section, $action, $id, $post),
            $section === 'account' => $account->account($post),
            $section === 'password' => $account->password($post),
            $section === 'pictures' => (new PicturesController())->handle($action, $post),
            $section === 'tracking' => (new TrackingController())->handle($action, $post),
            isset($resources[$section]) => (new ResourceController($section, $resources[$section]))->handle($action, $num, $post),
            default => throw new HttpError('This admin page does not exist.', 404),
        };
    }

    private function dashboard(): void
    {
        SystemController::purge();
        $example = ($_GET['map'] ?? '') === 'example';
        $n = static fn(string $sql, array $p = []) => (int) DB::val($sql, $p);
        self::page('dashboard', 'Dashboard', [
            'new' => $n("SELECT COUNT(*) FROM enquiries WHERE status='New' AND deleted_at IS NULL"),
            'month' => $n('SELECT COUNT(*) FROM enquiries WHERE deleted_at IS NULL AND created_at>=?', [date('Y-m-01')]),
            'total' => $n('SELECT COUNT(*) FROM enquiries WHERE deleted_at IS NULL'),
            'pending' => $n("SELECT COUNT(*) FROM appointments WHERE status='Pending' AND deleted_at IS NULL"),
            'enquiries' => DB::all('SELECT * FROM enquiries WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 6'),
            'appointments' => DB::all("SELECT * FROM appointments WHERE deleted_at IS NULL AND (preferred_date>=? OR preferred_date IS NULL) AND status IN ('Pending','Confirmed') ORDER BY preferred_date IS NULL, preferred_date, preferred_time, id DESC LIMIT 10", [date('Y-m-d')]),
            'activity' => DB::all('SELECT a.*, u.name FROM activity a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 10'),
            'days' => self::days(),
            'example' => $example,
            'stats' => $example ? VisitStats::example() : VisitStats::all(),
            'places' => $example ? Visits::example() : Visits::today(),
            'photos' => $n('SELECT COUNT(*) FROM gallery_items WHERE deleted_at IS NULL'),
        ]);
    }

    /** Enquiries and appointments of the last 14 days. @return array<string,int> */
    private static function days(): array
    {
        $from = date('Y-m-d', strtotime('-13 days'));
        $n = array_column(DB::all('SELECT DATE(created_at) AS d, COUNT(*) AS n FROM (SELECT created_at FROM enquiries WHERE deleted_at IS NULL AND created_at>=? UNION ALL SELECT created_at FROM appointments WHERE deleted_at IS NULL AND created_at>=?) x GROUP BY d', [$from, $from]), 'n', 'd');
        $out = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $out[$d] = (int) ($n[$d] ?? 0);
        }
        return $out;
    }

    public static function page(string $view, string $title, array $data = []): void
    {
        $body = View::make('admin/' . $view, $data + ['title' => $title]);
        $new = ['enquiries' => (int) DB::val("SELECT COUNT(*) FROM enquiries WHERE status='New' AND deleted_at IS NULL"), 'appointments' => (int) DB::val("SELECT COUNT(*) FROM appointments WHERE status='Pending' AND deleted_at IS NULL")];
        echo AdminText::page(View::make('admin/layout', ['body' => $body, 'title' => $title, 'user' => Auth::user(), 'new' => $new]));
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
        if (isset($data['error'])) {
            $data['error'] = AdminText::t((string) $data['error']);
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

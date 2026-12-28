<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\{Config, Migrator};

/** Creates the tables and loads the starting content. Used once, by /install. */
final class Installer
{

    public static function checks(): array
    {
        // A real test file: is_writable() is not reliable on every server.
        $w = static function (string $d): bool {
            $f = $d . '/write-test-' . bin2hex(random_bytes(4)) . '.tmp';
            $ok = is_dir($d) && @file_put_contents($f, 'ok') === 2;
            @unlink($f);
            return $ok;
        };
        return [
            'PHP version 8.0 or newer (8.2 or newer is best)' => PHP_VERSION_ID >= 80000,
            'Database support (pdo_mysql)' => extension_loaded('pdo_mysql'),
            'Picture support with WebP (gd)' => function_exists('imagewebp'),
            'Text support (mbstring, dom)' => extension_loaded('mbstring') && extension_loaded('dom'),
            'Security support (openssl, fileinfo)' => extension_loaded('openssl') && extension_loaded('fileinfo'),
            'The "app/storage" folder can be written to' => $w(STORAGE) && $w(STORAGE . '/logs'),
            'The "uploads" folder can be written to' => $w(PUBLIC_ROOT . '/uploads'),
        ];
    }

    public static function run(array $db, array $admin): void
    {
        @set_time_limit(0);
        try {
            DB::connect($db);
        } catch (\PDOException $e) {
            throw new UserError('We could not open the database. Please check the database name, user and password. (Code ' . (int) $e->getCode() . ')');
        }
        if (DB::all('SHOW TABLES')) {
            throw new UserError('This database is not empty. Please create a new, empty database for the website, so nothing is overwritten.');
        }
        try {
            Migrator::run();
            self::content();
            DB::insert('users', [
                'name' => $admin['name'], 'email' => mb_strtolower($admin['email']), 'username' => mb_strtolower($admin['username']),
                'password_hash' => password_hash($admin['password'], PASSWORD_DEFAULT), 'role' => 'admin', 'created_at' => now(),
            ]);
            Config::write(['db' => $db, 'key' => bin2hex(random_bytes(32))]);
            if (file_put_contents(STORAGE . '/installed.lock', 'Installed ' . now()) === false) {
                throw new \RuntimeException('Cannot write the lock file.');
            }
        } catch (\Throwable $e) {
            // The database was empty when we started, so everything in it is ours to remove.
            DB::pdo()->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach (DB::run('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN) as $t) {
                DB::pdo()->exec("DROP TABLE `$t`");
            }
            @unlink(Config::file());
            throw $e;
        }
    }

    private static function content(): void
    {
        $site = require APP_ROOT . '/seeds/site.php';
        $services = require APP_ROOT . '/seeds/services.php';
        Settings::setMany(require APP_ROOT . '/config/defaults.php');
        $plan = require APP_ROOT . '/seeds/photos.php';
        $photos = self::photos($site['gallery_categories'], $plan['captions']);
        $named = $photos['named'] ?? [];
        $now = now();
        $list = static fn(array $v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Services
        $groups = [];
        $ids = [];
        $turn = [];
        foreach ($services as $i => $s) {
            $groups[$s['group']] ??= DB::insert('service_groups', ['name' => $s['group'], 'sort' => count($groups) + 1]);
            $pool = $photos[$s['images']] ?? [];
            $n = $turn[$s['images']] = ($turn[$s['images']] ?? -1) + 1;
            if ($named) {
                // The plan says exactly which photos belong to this service. No plan for it means no photo yet.
                $pool = array_values(array_filter(array_map(static fn($f) => $named[$f] ?? null, $plan['services'][$s['slug']] ?? [])));
                $n = 0;
            }
            $ids[$s['slug']] = DB::insert('services', [
                'group_id' => $groups[$s['group']], 'slug' => $s['slug'], 'title' => $s['title'], 'menu_label' => $s['menu_label'], 'heading' => $s['heading'],
                'card_text' => $s['card_text'], 'drawing' => $s['drawing'], 'image_id' => $pool ? $pool[$n % count($pool)] : null, 'intro' => $s['intro'],
                'works' => $list($s['works']), 'benefits' => $list($s['benefits']), 'gallery' => $list(array_slice($pool, 0, 12)), 'faq' => $list($s['faq']), 'related' => '[]',
                'status' => 'published', 'sort' => $i + 1, 'seo_title' => $s['seo_title'], 'seo_description' => $s['seo_description'], 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        foreach ($services as $s) {
            DB::update('services', ['related' => $list(array_map(static fn($x) => $ids[$x], $s['related']))], $ids[$s['slug']]);
        }

        // Pages, home sections, slides and menus
        foreach ($site['pages'] as $i => $p) {
            DB::insert('pages', $p + ['intro' => '', 'content' => ''] + ['status' => 'published', 'is_system' => 1, 'sort' => $i, 'created_at' => $now, 'updated_at' => $now]);
        }
        $i = 0;
        foreach ($site['home'] as $key => $data) {
            if ($key === 'services') {
                $data['ids'] = array_map(static fn($x) => $ids[$x], $data['ids']);
            }
            if ($key === 'intro' && isset($named[$plan['intro']])) {
                $data['image_id'] = (string) $named[$plan['intro']];
            }
            DB::insert('home_sections', ['skey' => $key, 'sort' => ++$i, 'data' => $list($data)]);
        }
        foreach ($site['slides'] as $i => $s) {
            $photo = isset($s['photo']) ? ($photos['named'][$s['photo']] ?? null) : ($photos['hero'][$i] ?? null);
            unset($s['photo']);
            $banner = $photo && str_contains((string) DB::val('SELECT original_name FROM media WHERE id=?', [$photo]), 'banner');
            DB::insert('slides', $s + ['image_id' => $photo, 'banner' => (int) $banner, 'button1_text' => 'Get Free Quotation', 'button1_url' => '/get-a-quote', 'button2_text' => 'WhatsApp Us', 'button2_url' => 'whatsapp', 'sort' => $i + 1]);
        }
        foreach ($site['menus'] as $place => $items) {
            foreach ($items as $i => $m) {
                DB::insert('menu_items', ['location' => $place, 'label' => $m[0], 'url' => $m[1], 'kind' => $m[2] ?? 'link', 'sort' => $i + 1]);
            }
        }
        foreach (['logo' => 'logo_id', 'favicon' => 'favicon_id'] as $folder => $key) {
            if ($photos[$folder] ?? []) {
                Settings::set($key, (string) $photos[$folder][0]);
            }
        }
        self::illustrations();
        self::workPhotos();
        self::samples();
    }

    /** Puts the pictures from images/illustrations where a page or service has no picture. A chosen picture always stays. */
    public static function illustrations(): void
    {
        foreach ((require APP_ROOT . '/seeds/photos.php')['illustrations'] as $file => [$table, $slug, $alt]) {
            $id = DB::val("SELECT id FROM $table WHERE slug=? AND image_id IS NULL", [$slug]);
            // On the server the pictures are inside app, in the project folder they are next to it.
            $path = array_values(array_filter([APP_ROOT . "/seeds/images/illustrations/$file", dirname(APP_ROOT) . "/images/illustrations/$file"], 'is_file'))[0] ?? null;
            if ($id && $path) {
                try {
                    DB::update($table, ['image_id' => Media::store($path, $file, $alt)], (int) $id);
                } catch (UserError $e) {
                    error_log('Picture skipped: ' . $e->getMessage());
                }
            }
        }
    }

    /** Adds the sample pictures after the photos of each service. One that was loaded before is left alone, also when it was deleted in admin. */
    public static function samples(): void
    {
        foreach ((require APP_ROOT . '/seeds/photos.php')['samples'] as $slug => $files) {
            foreach ($files as $file => $alt) {
                $s = DB::one('SELECT id, gallery FROM services WHERE slug=?', [$slug]);
                $path = array_values(array_filter([APP_ROOT . "/seeds/images/samples/$file", dirname(APP_ROOT) . "/images/samples/$file"], 'is_file'))[0] ?? null;
                if (!$s || !$path || DB::val('SELECT id FROM media WHERE original_name=? LIMIT 1', [$file])) {
                    continue;
                }
                try {
                    $id = Media::store($path, $file, $alt);
                    DB::update('services', ['gallery' => json_encode([...array_map('intval', json_list($s['gallery'])), $id])], (int) $s['id']);
                } catch (UserError $e) {
                    error_log('Picture skipped: ' . $e->getMessage());
                }
            }
        }
    }

    /** Puts work photos in the first slide, behind the page headings and in "Our Work". What was chosen in admin always stays. */
    public static function workPhotos(): void
    {
        $plan = require APP_ROOT . '/seeds/photos.php';
        $ids = static fn(array $files) => array_values(array_filter(array_map(static fn($f) => (int) DB::val('SELECT id FROM media WHERE original_name=? AND deleted_at IS NULL ORDER BY id LIMIT 1', [$f]), $files)));
        // Only the banner the website came with is replaced. It stays in the media library.
        $old = DB::val("SELECT s.id FROM slides s JOIN media m ON m.id=s.image_id WHERE s.banner=1 AND s.photos IS NULL AND m.original_name='1-cover-banner.png' ORDER BY s.sort, s.id LIMIT 1");
        $photos = $ids($plan['first_slide']);
        if ($old && count($photos) === count($plan['first_slide'])) {
            DB::update('slides', ['photos' => json_encode($photos), 'banner' => 0], (int) $old);
        }
        foreach ($plan['banners'] as $table => $list) {
            foreach ($list as $slug => $file) {
                if ($id = $ids([$file])[0] ?? null) {
                    DB::run("UPDATE $table SET banner_id=? WHERE slug=? AND banner_id IS NULL", [$id, $slug]);
                }
            }
        }
        $work = DB::one("SELECT id, data FROM home_sections WHERE skey='work'");
        if (!$work && ($after = DB::val("SELECT sort FROM home_sections WHERE skey='steps'"))) {
            DB::run('UPDATE home_sections SET sort=sort+1 WHERE sort>?', [$after]);
            $data = (require APP_ROOT . '/seeds/site.php')['home']['work'];
            $work = ['id' => DB::insert('home_sections', ['skey' => 'work', 'sort' => $after + 1, 'data' => (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]), 'data' => json_encode($data)];
        }
        if ($work && !(json_list($work['data'])['photos'] ?? [])) {
            DB::update('home_sections', ['data' => (string) json_encode(['photos' => $ids($plan['work'])] + json_list($work['data']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)], (int) $work['id']);
        }
    }

    /** Loads the owner's photos into the media library and gallery. In the upload zip they are in app/seeds/images, in the project folder in images. */
    private static function photos(array $categories, array $captions): array
    {
        $out = [];
        $names = [];
        $from = is_dir(APP_ROOT . '/seeds/images/logo') ? APP_ROOT . '/seeds/images' : dirname(APP_ROOT) . '/images';
        $load = static function (string $folder, string $alt) use (&$out, &$names, $captions, $from): array {
            $files = glob("$from/$folder/*") ?: [];
            natcasesort($files);
            foreach ($files as $f) {
                if (preg_match('/\.(jpe?g|png|webp)$/i', $f)) {
                    try {
                        $known = $captions[basename($f)] ?? null;
                        $id = Media::store($f, basename($f), $known[1] ?? $alt);
                        $out[$folder][] = $id;
                        $names[$id] = $known;
                        if ($known) {
                            $out['named'][basename($f)] = $id;
                        }
                    } catch (UserError $e) {
                        error_log('Starting photo skipped: ' . $e->getMessage());
                    }
                }
            }
            return $out[$folder] ?? [];
        };
        $load('logo', Settings::get('business_name'));
        $load('favicon', '');
        $load('hero', 'Aluminium, UPVC and glass work in Qatar');
        foreach ($categories as $i => [$name, $drawing, $folder, $alt]) {
            $cat = DB::insert('gallery_categories', ['name' => $name, 'drawing' => $drawing, 'sort' => $i + 1]);
            foreach ($load($folder, "$alt in Qatar") as $n => $id) {
                DB::insert('gallery_items', ['media_id' => $id, 'category_id' => $cat, 'caption' => $names[$id][0] ?? $name, 'alt' => $names[$id][1] ?? "$alt in Qatar, photo " . ($n + 1), 'sort' => $n + 1, 'created_at' => now()]);
            }
        }
        return $out;
    }
}

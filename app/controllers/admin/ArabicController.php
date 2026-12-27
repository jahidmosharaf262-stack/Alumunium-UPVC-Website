<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\AdminController as A;
use App\Core\Database as DB;
use App\Core\{Html, HttpError, Lang};
use App\Models\{Home, Settings};

/** Arabic text: every English text of the website with its Arabic text next to it. */
final class ArabicController
{
    private const SEO = ['seo_title' => ['text', 'Title in Google'], 'seo_description' => ['textarea', 'Description in Google']];

    public function __construct(private array $resources)
    {
    }

    public function handle(string $action, string $key, bool $post): void
    {
        $parts = $this->parts();
        if ($action === '' && !$post) {
            $rows = [];
            foreach ($parts as $k => $p) {
                $texts = array_map(static fn($x) => Lang::find($x['en']), $p['texts']);
                $rows[$k] = $p + ['missing' => count(array_filter($texts, static fn($x) => $x['ar'] === '')), 'check' => count(array_filter($texts, static fn($x) => $x['check']))];
            }
            A::page('arabic', 'Arabic text', ['rows' => $rows]);
            return;
        }
        $p = $parts[$key] ?? throw new HttpError('This part does not exist any more.', 404);
        if ($action === 'edit' && !$post) {
            A::page('arabic-edit', 'Arabic text: ' . $p['name'], ['p' => $p, 'key' => $key]);
            return;
        }
        if ($action === 'save' && $post) {
            $sent = is_array($_POST['ar'] ?? null) ? $_POST['ar'] : [];
            foreach ($p['texts'] as $id => $x) {
                if (is_string($sent[$id] ?? null)) {
                    $ar = mb_substr(trim(str_replace("\r\n", "\n", $sent[$id])), 0, 200000);
                    Lang::save($x['en'], $x['type'] === 'html' ? Html::clean($ar) : ($x['type'] === 'text' ? str_replace("\n", ' ', $ar) : $ar));
                }
            }
            activity('Changed Arabic text: ' . $p['name']);
            A::saved('Saved. The Arabic website is up to date.', '/admin/arabic/edit/' . $key);
        }
        throw new HttpError('This admin page does not exist.', 404);
    }

    /** @return array<string,array{name:string,view:string,texts:array}> */
    private function parts(): array
    {
        $out = [];
        $put = static function (string $key, string $name, string $view, array $texts) use (&$out): void {
            foreach ($texts as [$type, $label, $en]) {
                if (trim($en) !== '' && preg_match('/\p{L}/u', $en)) {
                    $out[$key] ??= ['name' => $name, 'view' => $view, 'texts' => []];
                    $out[$key]['texts'][Lang::key($en)] ??= ['type' => $type, 'label' => $label, 'en' => $en];
                }
            }
        };
        foreach (Home::all() as $k => $s) {
            $put('home', 'Home page', '/ar', self::texts(Home::SECTIONS[$k]['fields'] ?? [], $s['data'], Home::SECTIONS[$k]['name'] ?? ''));
        }
        foreach (DB::all('SELECT * FROM slides WHERE deleted_at IS NULL ORDER BY sort, id') as $r) {
            $put('slides', 'Hero slides', '/ar', self::texts($this->resources['slides']['fields'], $r));
        }
        foreach (['pages' => 'Page: ', 'services' => 'Service: '] as $t => $before) {
            foreach (DB::all("SELECT * FROM $t WHERE deleted_at IS NULL ORDER BY sort, id") as $r) {
                $put("$t-{$r['id']}", $before . $r['title'], rtrim('/ar/' . $r['slug'], '/'), self::texts($this->resources[$t]['fields'] + self::SEO, $r));
            }
        }
        foreach (DB::all('SELECT * FROM menu_items ORDER BY location, sort') as $r) {
            $put('menus', 'Menus and groups', '/ar', self::texts($this->resources['menus']['fields'], $r));
        }
        foreach (DB::all('SELECT * FROM service_groups ORDER BY sort') as $r) {
            $put('menus', 'Menus and groups', '/ar', self::texts($this->resources['groups']['fields'], $r));
        }
        foreach (DB::all('SELECT * FROM gallery_categories ORDER BY sort') as $r) {
            $put('gallery', 'Gallery', '/ar/gallery', self::texts($this->resources['categories']['fields'], $r));
        }
        foreach (DB::all('SELECT * FROM gallery_items WHERE deleted_at IS NULL ORDER BY category_id, sort') as $r) {
            $put('gallery', 'Gallery', '/ar/gallery', self::texts($this->resources['photos']['fields'], $r));
        }
        foreach (DB::all('SELECT alt FROM media WHERE deleted_at IS NULL') as $r) {
            $put('gallery', 'Gallery', '/ar/gallery', [['text', 'Description of the photo', $r['alt']]]);
        }
        foreach (DB::all('SELECT * FROM testimonials WHERE deleted_at IS NULL ORDER BY sort') as $r) {
            $put('testimonials', 'Testimonials', '/ar', self::texts($this->resources['testimonials']['fields'], $r));
        }
        $all = array_merge(...array_values(SettingsController::SETTINGS));
        foreach (Lang::SETTINGS as $k) {
            $put('settings', 'Name, address and other details', '/ar', [[$all[$k][0], $all[$k][1], Settings::get($k)]]);
        }
        foreach ((require APP_ROOT . '/seeds/arabic.php')['words'] as $en => $ar) {
            $put('words', 'Buttons, forms and messages', '/ar', [['text', '', $en]]);
        }
        return $out;
    }

    /** The texts of one row, found with the boxes that admin has for it. */
    private static function texts(array $fields, array $row, string $before = ''): array
    {
        $out = [];
        foreach ($fields as $n => $f) {
            $label = ($before !== '' ? $before . ': ' : '') . $f[1];
            $v = $row[$n] ?? '';
            if (in_array($f[0], ['text', 'textarea', 'html'], true)) {
                $out[] = [$f[0], $label, (string) $v];
            } elseif (in_array($f[0], ['list', 'repeat'], true)) {
                foreach (is_array($v) ? $v : json_list((string) $v) as $x) {
                    array_push($out, ...($f[0] === 'list' ? [['text', $label, (string) $x]] : self::texts($f[2], (array) $x, $label)));
                }
            }
        }
        return $out;
    }
}

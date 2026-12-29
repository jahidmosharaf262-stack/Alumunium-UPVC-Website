<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\AdminController as A;
use App\Core\Database as DB;
use App\Core\{Auth, HttpError};
use App\Models\{Home, Media, Settings};

/** Logo & pictures: every place on the website that shows a picture, on one page. */
final class PicturesController
{
    public function handle(string $action, bool $post): void
    {
        $groups = self::groups();
        if ($action === 'save' && $post) {
            $sent = is_array($_POST['img'] ?? null) ? $_POST['img'] : [];
            $n = 0;
            foreach ($groups as $g) {
                foreach ($g['slots'] ?? [] as $key => $s) {
                    if (!is_string($sent[$key] ?? null)) {
                        continue;
                    }
                    $id = (int) $sent[$key];
                    $id = $id && Media::get($id) ? $id : null;
                    if ($id !== ($s['id'] && Media::get($s['id']) ? $s['id'] : null)) {
                        self::put($key, $id);
                        $n++;
                    }
                }
            }
            if ($n) {
                activity('Changed ' . ($n === 1 ? 'a picture' : "$n pictures") . ' in Logo & pictures');
            }
            A::saved($n ? ($n === 1 ? 'The picture is' : "$n pictures are") . ' changed on the website.' : 'Nothing was changed.', '/admin/pictures');
        }
        if ($action !== '' || $post) {
            throw new HttpError('This admin page does not exist.', 404);
        }
        A::page('pictures', 'Logo & pictures', ['groups' => $groups]);
    }

    /** The keys come from groups(), never from the visitor, so the table and column names are safe. */
    private static function put(string $key, ?int $id): void
    {
        [$t, $row, $col] = explode('.', $key);
        if ($t === 'settings') {
            Settings::set($col, (string) $id);
        } elseif ($t === 'home') {
            $s = Home::all()[$row];
            DB::update('home_sections', ['data' => (string) json_encode(['image_id' => $id] + $s['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)], (int) $s['id']);
        } else {
            DB::update($t, [$col => $id] + ($t === 'slides' ? [] : ['updated_at' => now()]), (int) $row);
        }
    }

    /** slots: one picture each, changed right here. sets: several pictures in an order, changed on their own page. */
    private static function groups(): array
    {
        $g = [];
        if (Auth::isAdmin()) {
            $g[] = ['name' => 'Logo and icons', 'icon' => 'star', 'tone' => 'orange', 'slots' => [
                'settings.0.logo_id' => ['label' => 'Logo', 'note' => 'Header and footer. A PNG with a clear background works best. Without a logo, the business name is shown.', 'id' => (int) Settings::get('logo_id'), 'fit' => true],
                'settings.0.favicon_id' => ['label' => 'Browser icon (favicon)', 'note' => 'The small picture in the browser tab. Square works best.', 'id' => (int) Settings::get('favicon_id'), 'fit' => true, 'own' => '/assets/img/favicon.png'],
                'settings.0.share_image_id' => ['label' => 'Share picture', 'note' => 'Shown when a link is sent on WhatsApp or Facebook and the page has no picture of its own.', 'id' => (int) Settings::get('share_image_id'), 'own' => '/assets/img/share.png'],
            ]];
        }
        $slots = $sets = [];
        foreach (DB::all('SELECT id, heading, image_id, photos FROM slides WHERE deleted_at IS NULL ORDER BY sort, id') as $i => $s) {
            $label = 'Slide ' . ($i + 1) . ': ' . $s['heading'];
            if ($ids = json_list($s['photos'])) {
                $sets[] = ['label' => $label, 'ids' => $ids, 'url' => '/admin/slides/edit/' . (int) $s['id']];
            } else {
                $slots["slides.{$s['id']}.image_id"] = ['label' => $label, 'note' => 'A wide photo works best, 1920 pixels or wider.', 'id' => (int) $s['image_id']];
            }
        }
        $home = Home::all();
        $slots['home.intro.image_id'] = ['label' => 'Introduction', 'note' => 'Next to the welcome text.', 'id' => (int) ($home['intro']['data']['image_id'] ?? 0)];
        $sets[] = ['label' => 'Our Work', 'ids' => $home['work']['data']['photos'] ?? [], 'url' => '/admin/home/edit/work'];
        $g[] = ['name' => 'Home page', 'icon' => 'home', 'tone' => 'blue', 'slots' => $slots, 'sets' => $sets];

        $slots = [];
        foreach (DB::all("SELECT id, title, template, image_id, banner_id FROM pages WHERE deleted_at IS NULL AND template<>'home' ORDER BY sort, id") as $p) {
            $slots["pages.{$p['id']}.banner_id"] = ['label' => $p['title'] . ': heading', 'note' => 'Shown darkened behind the page heading.', 'id' => (int) $p['banner_id']];
            if (in_array($p['template'], ['about', 'page'], true)) {
                $slots["pages.{$p['id']}.image_id"] = ['label' => $p['title'] . ': photo', 'note' => 'Next to the text.', 'id' => (int) $p['image_id']];
            }
        }
        $g[] = ['name' => 'Pages', 'icon' => 'doc', 'tone' => 'teal', 'slots' => $slots];

        $slots = $sets = [];
        foreach (DB::all('SELECT id, title, image_id, banner_id, gallery FROM services WHERE deleted_at IS NULL ORDER BY sort, id') as $s) {
            $slots["services.{$s['id']}.image_id"] = ['label' => $s['title'] . ': main photo', 'note' => 'On the service card and the service page.', 'id' => (int) $s['image_id']];
            $slots["services.{$s['id']}.banner_id"] = ['label' => $s['title'] . ': heading', 'note' => 'Shown darkened behind the page heading.', 'id' => (int) $s['banner_id']];
            $sets[] = ['label' => $s['title'] . ': more photos', 'ids' => json_list($s['gallery']), 'url' => '/admin/services/edit/' . (int) $s['id']];
        }
        $g[] = ['name' => 'Services', 'icon' => 'tools', 'tone' => 'purple', 'slots' => $slots, 'sets' => $sets];

        $ids = array_column(DB::all('SELECT media_id FROM gallery_items WHERE deleted_at IS NULL ORDER BY sort, id'), 'media_id');
        $g[] = ['name' => 'Gallery', 'icon' => 'image', 'tone' => 'pink', 'sets' => [['label' => 'Gallery page', 'ids' => $ids, 'url' => '/admin/gallery']]];
        return $g;
    }
}

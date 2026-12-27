<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\AdminController as A;
use App\Core\Database as DB;
use App\Core\{Colour, Config, Fields, Fonts, HttpError, Lang, Session};
use App\Models\{Mailer, Settings};

/** Settings, Appearance and SEO. Admin users only. */
final class SettingsController
{
    public const SETTINGS = [
        'Business' => [
            'business_name' => ['text', 'Business name', ['req' => true, 'max' => 120]],
            'phone' => ['text', 'Phone number shown on the website', ['req' => true, 'max' => 40, 'hint' => 'With the country code, for example +974 7052 0350.']],
            'whatsapp' => ['text', 'WhatsApp number', ['req' => true, 'max' => 40, 'hint' => 'With the country code, for example 97470520350.']],
            'whatsapp_catalogue' => ['text', 'WhatsApp catalogue link', ['max' => 255]],
            'email' => ['text', 'Email shown on the website', ['req' => true, 'max' => 190]],
            'address' => ['text', 'Address', ['max' => 190]],
            'hours' => ['text', 'Working hours', ['max' => 120]],
            'service_area' => ['text', 'Service area', ['max' => 120]],
            'strip_text' => ['text', 'Text in the blue strip at the top of every page', ['max' => 90, 'hint' => 'One short line. Leave empty to hide the strip.']],
            'emergency_text' => ['text', 'Emergency line text', ['max' => 80, 'hint' => 'Shown in the footer, in front of your phone number.']],
            'footer_text' => ['textarea', 'Short text in the footer', ['max' => 400]],
        ],
        'Social links and map' => [
            'facebook' => ['text', 'Facebook link', ['max' => 255]],
            'instagram' => ['text', 'Instagram link', ['max' => 255]],
            'map_url' => ['textarea', 'Google Map', ['max' => 2000, 'hint' => 'In Google Maps choose Share, then "Embed a map", and paste the code here. Leave empty to hide the map.']],
        ],
        'Email notifications' => [
            'notify_email' => ['text', 'Send new enquiries to', ['req' => true, 'max' => 190]],
            'mail_from' => ['text', 'Send from', ['max' => 190, 'hint' => 'An email address on your own domain, for example info@qatarmetalglass.com.']],
            'smtp_host' => ['text', 'SMTP host', ['max' => 190, 'hint' => 'For Hostinger email: smtp.hostinger.com. Leave empty to use the simple mail of the server.']],
            'smtp_port' => ['text', 'SMTP port', ['max' => 5]],
            'smtp_security' => ['select', 'SMTP security', ['options' => ['ssl' => 'SSL (port 465)', 'tls' => 'TLS (port 587)', 'none' => 'None']]],
            'smtp_user' => ['text', 'SMTP username', ['max' => 190]],
            'smtp_pass' => ['password', 'SMTP password', ['max' => 190]],
        ],
        'Website' => [
            'site_url' => ['text', 'Website address', ['req' => true, 'max' => 190]],
            'gallery_filter' => ['checkbox', 'Show buttons above the gallery photos to choose one type of work (Kitchens, Partitions and so on).'],
            'maintenance' => ['checkbox', 'Maintenance mode: visitors see a "back soon" page. You can still see the website while you are logged in.'],
        ],
    ];

    private const SEO = [
        'seo_title' => ['text', 'Title in Google', ['max' => 190, 'count' => 60, 'hint' => 'Best under 60 letters.']],
        'seo_description' => ['textarea', 'Description in Google', ['max' => 320, 'count' => 155, 'hint' => 'Best under 155 letters.']],
        'seo_image_id' => ['image', 'Picture when the page is shared'],
        'noindex' => ['checkbox', 'Hide this page from Google (noindex)'],
    ];

    public function handle(string $section, string $action, string $id, bool $post): void
    {
        match ($section) {
            'settings' => $this->settings($action, $post),
            'appearance' => $this->appearance($action, $post),
            default => $this->seo($action, $id, $post),
        };
    }

    private function settings(string $action, bool $post): void
    {
        if ($action === 'test' && $post) {
            $ok = Mailer::send(Settings::get('notify_email'), 'Test email from your website', "This is a test.\n\nIf you can read it, email from your website works.", $error);
            Session::flash($ok ? 'ok' : 'error', $ok ? 'The test email was sent to ' . Settings::get('notify_email') . '. Please check your inbox and spam folder.' : (string) $error);
            redirect('/admin/settings');
        }
        $all = array_merge(...array_values(self::SETTINGS));
        $v = [];
        $err = [];
        foreach (array_keys($all) as $k) {
            $v[$k] = Settings::get($k);
        }
        if ($post) {
            [$v, $err] = Fields::read($all, $_POST);
            foreach (['email', 'notify_email', 'mail_from'] as $k) {
                if ($v[$k] !== '' && !filter_var($v[$k], FILTER_VALIDATE_EMAIL)) {
                    $err[$k] = 'Please enter a correct email address.';
                }
            }
            foreach (['phone', 'whatsapp'] as $k) {
                $n = strlen(phone_digits($v[$k]));
                if ($n < 8 || $n > 15) {
                    $err[$k] = 'Please enter the full number with the country code.';
                }
            }
            foreach (['facebook', 'instagram', 'whatsapp_catalogue', 'site_url'] as $k) {
                if ($v[$k] !== '' && !(preg_match('~^https?://~i', $v[$k]) && filter_var($v[$k], FILTER_VALIDATE_URL))) {
                    $err[$k] = 'Please enter a full link that starts with https://';
                }
            }
            $v['site_url'] = rtrim($v['site_url'], '/');
            if (preg_match('/src="([^"]+)"/', $v['map_url'], $m)) {
                $v['map_url'] = html_entity_decode($m[1]);
            }
            if ($v['map_url'] !== '' && !preg_match('~^https://(www|maps)\.google\.com/maps~', $v['map_url'])) {
                $err['map_url'] = 'This is not a Google Maps embed code. Please copy it again.';
            }
            if ($v['smtp_port'] !== '' && !preg_match('/^\d{2,5}$/', $v['smtp_port'])) {
                $err['smtp_port'] = 'The port is a number, normally 465 or 587.';
            }
            if (!$err) {
                $save = $v;
                $pass = is_string($_POST['smtp_pass'] ?? null) ? $_POST['smtp_pass'] : '';
                unset($save['smtp_pass']);
                if ($pass !== '') {
                    $save['smtp_pass'] = Config::encrypt($pass);
                } elseif (isset($_POST['smtp_pass_clear'])) {
                    $save['smtp_pass'] = '';
                }
                $shown = array_flip(Lang::SETTINGS);
                Lang::carry(array_map([Settings::class, 'get'], array_combine(Lang::SETTINGS, Lang::SETTINGS)), array_intersect_key($save, $shown));
                Settings::setMany($save);
                activity('Changed settings');
                A::saved('Settings saved. The website is up to date.', '/admin/settings');
            }
            http_response_code(422);
        }
        $v['smtp_pass'] = '';
        A::page('settings', 'Settings', ['groups' => self::SETTINGS, 'v' => $v, 'errors' => $err, 'hasPass' => Settings::get('smtp_pass') !== '']);
    }

    private function appearance(string $action, bool $post): void
    {
        $defaults = require APP_ROOT . '/config/defaults.php';
        if ($action === 'restore' && $post) {
            foreach (array_keys(Colour::NAMES) as $n) {
                Settings::set("color_$n", $defaults["color_$n"]);
            }
            activity('Restored the original colours');
            A::saved('The original colours are back.', '/admin/appearance');
        }
        $fields = ['logo_id' => ['image', 'Logo', ['hint' => 'A PNG with a clear background works best on the white header. Without a logo, the business name is shown.']], 'favicon_id' => ['image', 'Browser icon (favicon)', ['hint' => 'A square picture or an ICO file.']], 'font_set' => ['select', 'Fonts of the website', ['options' => Fonts::options(), 'hint' => 'Save, then open the website to see the new fonts.']]];
        $err = [];
        $v = ['logo_id' => Settings::get('logo_id'), 'favicon_id' => Settings::get('favicon_id'), 'font_set' => Settings::get('font_set')];
        $c = Colour::palette();
        if ($post) {
            [$v] = Fields::read($fields, $_POST);
            foreach (array_keys($c) as $n) {
                $c[$n] = strtoupper(trim((string) ($_POST['color'][$n] ?? '')));
                if (!Colour::valid($c[$n])) {
                    $err[$n] = 'Please use a colour code such as #16235F.';
                }
            }
            if (!$err) {
                foreach ($c as $n => $x) {
                    Settings::set("color_$n", $x);
                }
                Settings::setMany($v);
                activity('Changed appearance');
                A::saved('Saved. The website is up to date.', '/admin/appearance');
            }
            http_response_code(422);
        }
        A::page('appearance', 'Appearance', ['fields' => $fields, 'v' => $v, 'c' => $c, 'errors' => $err]);
    }

    private function seo(string $action, string $id, bool $post): void
    {
        $track = [
            'ga_id' => ['text', 'Google Analytics ID', ['max' => 30, 'hint' => 'Starts with G-']],
            'gtm_id' => ['text', 'Google Tag Manager ID', ['max' => 30, 'hint' => 'Starts with GTM-']],
            'gsc_code' => ['text', 'Google Search Console code', ['max' => 400, 'hint' => 'Paste the code or the whole meta tag.']],
            'pixel_id' => ['text', 'Meta Pixel ID', ['max' => 30, 'hint' => 'Numbers only']],
            'share_image_id' => ['image', 'Picture for sharing when a page has no picture of its own'],
        ];
        $rows = DB::all("SELECT 'pages' AS t, id, title, slug, seo_title, seo_description, noindex, status FROM pages WHERE deleted_at IS NULL UNION ALL SELECT 'services', id, title, slug, seo_title, seo_description, noindex, status FROM services WHERE deleted_at IS NULL");
        $v = [];
        foreach (array_keys($track) as $k) {
            $v[$k] = Settings::get($k);
        }
        $err = [];
        if ($action === 'codes' && $post) {
            [$v, $err] = Fields::read($track, $_POST);
            if (preg_match('/content="([^"]+)"/', $v['gsc_code'], $m)) {
                $v['gsc_code'] = $m[1];
            }
            foreach (['ga_id' => '/^G-[A-Z0-9]{4,20}$/', 'gtm_id' => '/^GTM-[A-Z0-9]{4,20}$/', 'gsc_code' => '/^[\w\-=]{10,120}$/', 'pixel_id' => '/^\d{8,20}$/'] as $k => $re) {
                if ($v[$k] !== '' && !preg_match($re, $v[$k])) {
                    $err[$k] = 'This code does not look right. Please copy it again.';
                }
            }
            if (!$err) {
                Settings::setMany($v);
                activity('Changed SEO codes');
                A::saved('Saved.', '/admin/seo');
            }
            http_response_code(422);
        } elseif (in_array($action, ['pages', 'services', 'save-pages', 'save-services'], true)) {
            $t = str_replace('save-', '', $action);
            $row = DB::one("SELECT * FROM $t WHERE id=? AND deleted_at IS NULL", [(int) $id]) ?? throw new HttpError('This page does not exist any more.', 404);
            $e = [];
            if ($post) {
                [$new, $e] = Fields::read(self::SEO, $_POST);
                if (!$e) {
                    DB::update($t, $new + ['updated_at' => now()], (int) $id);
                    Lang::carry(array_intersect_key($row, $new), $new);
                    activity('Changed SEO: ' . $row['title']);
                    A::saved('Saved.', '/admin/seo');
                }
                $row = $new + $row;
            }
            A::page('edit', 'SEO: ' . $row['title'], ['r' => ['fields' => self::SEO, 'one' => 'SEO', 'parent' => ['/admin/seo', 'SEO']], 'key' => 'seo', 'v' => $row, 'id' => $id, 'errors' => $e, 'back' => '/admin/seo', 'action' => "/admin/seo/save-$t/$id"]);
            return;
        } elseif ($action !== '') {
            throw new HttpError('This admin page does not exist.', 404);
        }
        A::page('seo', 'SEO', ['rows' => $rows, 'fields' => $track, 'v' => $v, 'errors' => $err]);
    }
}

<?php
declare(strict_types=1);

use App\Core\{Auth, Config, Database, Lang, View};
use App\Models\{Media, Settings};

/** Escapes text for HTML. */
function e(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function setting(string $key): string
{
    $v = Settings::get($key);
    return $key === 'phone' || in_array($key, Lang::SETTINGS, true) ? Lang::t($v) : $v;
}

/** A text of the website in the language of the visitor. {name} is replaced by the value of "name". */
function t(string $s, array $values = []): string
{
    $s = Lang::t($s);
    return $values ? strtr($s, array_combine(array_map(static fn($k) => '{' . $k . '}', array_keys($values)), array_map('strval', $values))) : $s;
}

function component(string $name, array $data = []): void
{
    echo View::make('components/' . $name, $data);
}

function redirect(string $to, int $code = 302): void
{
    header('Location: ' . $to, true, $code);
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    exit;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function nonce(): string
{
    static $n = null;
    return $n ??= bin2hex(random_bytes(12));
}

/** The visitor's address is only stored as a keyed hash, for rate limits. */
function ip_hash(): string
{
    return hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), (string) Config::get('key'));
}

/** A link that is safe to print: own pages, web, phone and email only. */
function safe_url(string $url): string
{
    $url = trim((string) preg_replace('/[\x00-\x20]+/', '', $url));
    if ($url === '' || preg_match('~^(https?://|mailto:|tel:|#)~i', $url)) {
        return $url;
    }
    if (preg_match('~^/(?![/\\\\])~', $url)) {
        return $url;
    }
    return preg_match('~^[a-z0-9][a-z0-9/_\-]*(#[\w\-]+)?$~i', $url) ? '/' . $url : '';
}

function slugify(string $s): string
{
    $s = strtolower(str_replace('&', ' and ', $s));
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}

function json_list(?string $json): array
{
    $v = json_decode((string) $json, true);
    return is_array($v) ? $v : [];
}

function asset(string $path): string
{
    $file = PUBLIC_ROOT . '/assets/' . $path;
    return '/assets/' . $path . '?v=' . (is_file($file) ? substr(md5(filemtime($file) . filesize($file)), 0, 8) : APP_VERSION);
}

function abs_url(string $path): string
{
    return rtrim(setting('site_url'), '/') . ($path === '/' ? '/' : $path);
}

function phone_digits(string $s): string
{
    return (string) preg_replace('/\D/', '', $s);
}

function tel_link(): string
{
    return 'tel:+' . phone_digits(setting('phone'));
}

function wa_link(string $service = '', ?string $text = null): string
{
    $text ??= $service !== '' ? t('Hello, I need a quotation for {service}.', ['service' => $service]) : t('Hello, I need a quotation.');
    // Servers refuse an address that is too long, and one Arabic letter takes six signs. The whole message is saved in admin.
    if (strlen(rawurlencode($text)) > 3000) {
        for ($n = $i = 0, $c = mb_str_split($text); $n < 2980; $i++) {
            $n += strlen(rawurlencode($c[$i]));
        }
        $text = implode('', array_slice($c, 0, $i - 1)) . "\u{2026}";
    }
    return 'https://wa.me/' . phone_digits(setting('whatsapp')) . '?text=' . rawurlencode($text);
}

/** Turns a number typed by a visitor into one WhatsApp understands. Eight digits means a Qatar number. */
function visitor_phone(string $s): string
{
    $d = ltrim(phone_digits($s), '0');
    return strlen($d) === 8 ? '974' . $d : $d;
}

function text_br(string $s): string
{
    return nl2br(e($s), false);
}

function nice_date(?string $d, bool $time = false): string
{
    return $d ? date($time ? 'j M Y, g:i a' : 'j M Y', (int) strtotime($d)) : '';
}

function activity(string $what): void
{
    Database::insert('activity', ['user_id' => Auth::user()['id'] ?? null, 'action' => mb_substr($what, 0, 250), 'created_at' => now()]);
}

function icon(string $name, int $size = 24): string
{
    static $icons = null;
    $icons ??= require APP_ROOT . '/config/icons.php';
    [$body, $solid] = [$icons[$name] ?? $icons['check'], in_array($name, ['whatsapp', 'facebook', 'play', 'pause'], true)];
    return '<svg class="icon' . (in_array($name, ['left', 'right', 'arrow'], true) ? ' turn' : '') . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true" '
        . ($solid ? 'fill="currentColor"' : 'fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"') . '>' . $body . '</svg>';
}

/** A photo from the media library, or a neutral drawing with the service name when there is no photo yet. */
function picture(?int $mediaId, string $label, string $drawing = 'window', string $sizes = '(max-width: 700px) 100vw, 400px', bool $eager = false, ?string $alt = null): string
{
    $m = $mediaId ? Media::get($mediaId) : null;
    if ($m) {
        $set = [];
        foreach (Media::sizes($m) as $w => $url) {
            $set[] = $url . ' ' . $w . 'w';
        }
        return '<img src="' . e(Media::url($m)) . '" srcset="' . e(implode(', ', $set)) . '" sizes="' . e($sizes) . '" width="' . (int) $m['width'] . '" height="' . (int) $m['height'] . '" alt="'
            . e(t($alt ?: ($m['alt'] ?: $label))) . '"' . ($eager ? ' fetchpriority="high"' : ' loading="lazy" decoding="async"') . '>';
    }
    return '<span class="drawing" role="img" aria-label="' . e(t('{label} (drawing, photo to follow)', ['label' => $label])) . '">' . drawing($drawing) . ($label !== '' ? '<span class="drawing-label" aria-hidden="true">' . e($label) . '</span>' : '') . '</span>';
}

function drawing(string $name): string
{
    $file = APP_ROOT . '/views/drawings/' . preg_replace('/[^a-z0-9\-]/', '', $name) . '.svg';
    return (string) file_get_contents(is_file($file) ? $file : APP_ROOT . '/views/drawings/window.svg');
}

/** Address of the picture shown when a page is shared. */
function share_image(int $id): string
{
    $m = $id ? Media::get($id) : null;
    $m ??= ($d = (int) setting('share_image_id')) ? Media::get($d) : null;
    return abs_url($m ? Media::url($m) : '/assets/img/share.png');
}

/** Values and errors to show again after a form was not accepted. */
function form_state(string $form): array
{
    static $s = null;
    $s ??= App\Core\Session::pull('form_state', []);
    return ($s['form'] ?? '') === $form ? $s : ['errors' => [], 'old' => []];
}

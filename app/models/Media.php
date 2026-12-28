<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

/** Every picture: checked, turned the right way up, re-made as WebP in three sizes, and given a random name. */
final class Media
{
    public const MAX_BYTES = 15 * 1024 * 1024;
    private const WIDTHS = [480, 960, 1920];
    private static array $cache = [];

    public static function dir(): string
    {
        return PUBLIC_ROOT . '/uploads';
    }

    public static function get(int $id): ?array
    {
        if (!array_key_exists($id, self::$cache)) {
            self::$cache[$id] = DB::one('SELECT * FROM media WHERE id=? AND deleted_at IS NULL', [$id]);
        }
        return self::$cache[$id];
    }

    public static function url(array $m): string
    {
        return '/uploads/' . $m['file'];
    }

    /** @return array<int,string> width => address, smallest first */
    public static function sizes(array $m): array
    {
        $out = [];
        foreach (self::WIDTHS as $w) {
            if ($w < $m['width'] && str_ends_with($m['file'], '.webp')) {
                $f = substr($m['file'], 0, -5) . "-$w.webp";
                if (is_file(self::dir() . '/' . $f)) {
                    $out[$w] = '/uploads/' . $f;
                }
            }
        }
        $out[(int) $m['width']] = self::url($m);
        return $out;
    }

    public static function thumb(array $m): string
    {
        return array_values(self::sizes($m))[0];
    }

    /** @param array{tmp_name:string,name:string,error:int,size:int} $f */
    public static function upload(array $f, string $alt = ''): int
    {
        self::checkUpload($f);
        return self::store($f['tmp_name'], $f['name'], $alt);
    }

    private static function checkUpload(array $f): void
    {
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > self::MAX_BYTES) {
            throw new UserError('"' . $f['name'] . '" is too large. The limit is ' . self::limitText() . '.');
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            throw new UserError('"' . $f['name'] . '" could not be uploaded. Please try again.');
        }
    }

    public static function limitText(): string
    {
        return (int) floor(self::limit() / 1048576) . ' MB';
    }

    /** The largest file in bytes that both this website and the server accept. */
    public static function limit(): int
    {
        $ini = static function (string $k): int {
            $v = trim((string) ini_get($k));
            return (int) $v * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr($v, -1))] ?? 1);
        };
        return min(self::MAX_BYTES, $ini('upload_max_filesize'), $ini('post_max_size') ?: PHP_INT_MAX);
    }

    /** Checks the real content of a file (not its name) and saves clean copies. */
    public static function store(string $path, string $name, string $alt = '', ?array $replace = null): int
    {
        $made = self::process($path, $name);
        $row = $made + ['original_name' => mb_substr(basename($name), 0, 190)];
        if ($replace) {
            self::removeFiles($replace);
            DB::update('media', $row, (int) $replace['id']);
            unset(self::$cache[$replace['id']]);
            return (int) $replace['id'];
        }
        return DB::insert('media', $row + ['alt' => mb_substr($alt, 0, 255), 'created_at' => now()]);
    }

    public static function replace(array $m, array $f): void
    {
        self::checkUpload($f);
        self::store($f['tmp_name'], $f['name'], '', $m);
    }

    private static function process(string $path, string $name): array
    {
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (in_array($mime, ['image/vnd.microsoft.icon', 'image/x-icon'], true)) {
            return self::processIco($path, $name);
        }
        $info = @getimagesize($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !$info) {
            throw new UserError('"' . $name . '" is not a picture we can use. Please choose a JPG, PNG, WebP or ICO file.');
        }
        [$w, $h] = $info;
        if ($w * $h > 60000000) {
            throw new UserError('"' . $name . '" has too many pixels. Please make it smaller (under 60 megapixels) and try again.');
        }
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            default => @imagecreatefromwebp($path),
        };
        if (!$img) {
            throw new UserError('"' . $name . '" seems to be damaged. Please try another copy.');
        }
        imagepalettetotruecolor($img);
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $o = (int) ((@exif_read_data($path) ?: [])['Orientation'] ?? 1);
            $turn = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
            if ($turn) {
                $img = imagerotate($img, $turn, 0);
            }
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $base = date('Y-m') . '-' . bin2hex(random_bytes(10));
        $max = min($w, $w > 2.5 * $h ? 2688 : 1920); // very wide banners keep more detail
        foreach (self::WIDTHS as $size) {
            if ($size < $max) {
                self::save($img, $w, $h, $size, "$base-$size.webp");
            }
        }
        $outH = self::save($img, $w, $h, $max, "$base.webp");
        imagedestroy($img);
        return ['file' => "$base.webp", 'width' => $max, 'height' => $outH, 'bytes' => (int) filesize(self::dir() . "/$base.webp")];
    }

    private static function save(\GdImage $img, int $w, int $h, int $to, string $file): int
    {
        $th = max(1, (int) round($h * $to / $w));
        $out = imagecreatetruecolor($to, $th);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopyresampled($out, $img, 0, 0, 0, 0, $to, $th, $w, $h);
        if (!@imagewebp($out, self::dir() . '/' . $file, 80)) {
            throw new UserError('The picture could not be saved. Please check that the "uploads" folder can be written to.');
        }
        imagedestroy($out);
        return $th;
    }

    /** Rebuilds an icon from its declared images only, so nothing else can hide inside the file. */
    private static function processIco(string $path, string $name): array
    {
        $bad = new UserError('"' . $name . '" is not a valid icon file.');
        $d = (string) file_get_contents($path, false, null, 0, 1048576);
        if (strlen($d) < 22 || substr($d, 0, 4) !== "\0\0\1\0") {
            throw $bad;
        }
        $n = unpack('v', substr($d, 4, 2))[1];
        if ($n < 1 || $n > 20 || strlen($d) < 6 + 16 * $n) {
            throw $bad;
        }
        $dir = '';
        $body = '';
        $best = 0;
        for ($i = 0; $i < $n; $i++) {
            $entry = substr($d, 6 + 16 * $i, 16);
            $x = unpack('Vlen/Voff', substr($entry, 8));
            $blob = substr($d, $x['off'], $x['len']);
            if ($x['len'] < 40 || strlen($blob) !== $x['len']) {
                throw $bad;
            }
            if (str_starts_with($blob, "\x89PNG")) {
                $im = @imagecreatefromstring($blob);
                if (!$im) {
                    throw $bad;
                }
                imagesavealpha($im, true);
                ob_start();
                imagepng($im);
                $blob = (string) ob_get_clean();
            } elseif (unpack('V', $blob)[1] !== 40) {
                throw $bad;
            }
            $dir .= substr($entry, 0, 8) . pack('VV', strlen($blob), 6 + 16 * $n + strlen($body));
            $body .= $blob;
            $best = max($best, ord($entry[0]) ?: 256);
        }
        $file = date('Y-m') . '-' . bin2hex(random_bytes(10)) . '.ico';
        file_put_contents(self::dir() . '/' . $file, "\0\0\1\0" . pack('v', $n) . $dir . $body);
        return ['file' => $file, 'width' => $best, 'height' => $best, 'bytes' => (int) filesize(self::dir() . '/' . $file)];
    }

    public static function removeFiles(array $m): void
    {
        $stem = pathinfo($m['file'], PATHINFO_FILENAME);
        @unlink(self::dir() . '/' . $m['file']);
        foreach (self::WIDTHS as $w) {
            @unlink(self::dir() . "/$stem-$w.webp");
        }
    }

    /** Where a picture is used, in plain words. */
    public static function usage(int $id): array
    {
        $out = [];
        foreach ([['services', 'title', 'Service'], ['pages', 'title', 'Page'], ['slides', 'heading', 'Hero slide']] as [$t, $c, $label]) {
            $seo = $t === 'slides' ? '' : ' OR banner_id=' . $id . ' OR seo_image_id=' . $id;
            foreach (DB::all("SELECT $c AS n FROM $t WHERE deleted_at IS NULL AND (image_id=?$seo)", [$id]) as $r) {
                $out[] = "$label: {$r['n']}";
            }
        }
        foreach (DB::all('SELECT title, gallery FROM services WHERE deleted_at IS NULL') as $r) {
            if (in_array($id, array_map('intval', json_list($r['gallery'])), true)) {
                $out[] = "Photos of service: {$r['title']}";
            }
        }
        foreach (DB::all('SELECT heading, photos FROM slides WHERE deleted_at IS NULL') as $r) {
            if (in_array($id, array_map('intval', json_list($r['photos'])), true)) {
                $out[] = "Hero slide: {$r['heading']}";
            }
        }
        if ($n = (int) DB::val('SELECT COUNT(*) FROM gallery_items WHERE deleted_at IS NULL AND media_id=?', [$id])) {
            $out[] = $n > 1 ? "Gallery ($n times)" : 'Gallery';
        }
        foreach (DB::all('SELECT skey, data FROM home_sections') as $r) {
            $d = json_list($r['data']);
            if ((int) ($d['image_id'] ?? 0) === $id || in_array($id, array_map('intval', $d['photos'] ?? []), true)) {
                $out[] = 'Home page section: ' . Home::SECTIONS[$r['skey']]['name'];
            }
        }
        foreach (['logo_id' => 'Logo', 'favicon_id' => 'Browser icon (favicon)', 'share_image_id' => 'Share picture'] as $k => $label) {
            if ((int) Settings::get($k) === $id) {
                $out[] = $label;
            }
        }
        return array_values(array_unique($out));
    }
}

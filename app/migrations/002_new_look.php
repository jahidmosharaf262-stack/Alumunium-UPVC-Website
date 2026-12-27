<?php
declare(strict_types=1);

// Moves an older installation to the new look. Only text and colours that nobody changed are replaced.
use App\Core\Database as DB;

return [static function (): void {
    $new = require APP_ROOT . '/config/defaults.php';
    $old = ['color_primary' => '#0B3C5D', 'color_secondary' => '#1D7FBF', 'color_accent' => '#F28C28', 'color_bg-soft' => '#F3F7FA', 'color_text' => '#1F2933', 'color_muted' => '#5B6770', 'color_border' => '#DCE4EA', 'font_set' => 'roboto'];
    foreach ($old as $k => $v) {
        DB::run('UPDATE settings SET svalue=? WHERE skey=? AND svalue=?', [$new[$k], $k, $v]);
    }
    $home = (require APP_ROOT . '/seeds/site.php')['home'];
    foreach (DB::all("SELECT id, skey, data FROM home_sections WHERE skey IN ('highlights','steps','contact')") as $r) {
        $d = json_decode((string) $r['data'], true) ?: [];
        foreach ($d['items'] ?? [] as $i => $x) {
            foreach ($home[$r['skey']]['items'] ?? [] as $y) {
                if (($x['title'] ?? '') === $y['title']) {
                    $d['items'][$i] = $x + $y;
                }
            }
        }
        if ($r['skey'] === 'contact' && !isset($d['form_text'])) {
            $d['form_heading'] = $home['contact']['form_heading'];
            $d['form_text'] = $home['contact']['form_text'];
        }
        DB::run('UPDATE home_sections SET data=? WHERE id=?', [json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $r['id']]);
    }
    // Header menu: the appointment link becomes the button, as in the new design.
    $m = DB::all("SELECT id, url, kind FROM menu_items WHERE location='header' ORDER BY sort, id");
    if (array_column($m, 'url') === ['/', '/about', '', '/gallery', '/contact-us', '/book-an-appointment', '/get-a-quote'] && $m[6]['kind'] === 'button') {
        foreach ([0, 1, 2, 6, 3, 4, 5] as $n => $i) {
            DB::run('UPDATE menu_items SET sort=?, kind=? WHERE id=?', [$n + 1, $i === 5 ? 'button' : ($i === 6 ? 'link' : $m[$i]['kind']), $m[$i]['id']]);
        }
    }
}];

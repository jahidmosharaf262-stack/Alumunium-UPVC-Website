<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Settings;

/** The font choices in Admin > Appearance. All of them come from Google Fonts. */
final class Fonts
{
    // name, headings, text, address at Google, text size, heading weight, width against Arial and Roboto (headings, text), size of the name in the header
    private const SETS = [
        'montserrat' => ['1. Montserrat and Open Sans (wide and strong)', 'Montserrat', 'Open Sans', 'Montserrat:wght@400..700&family=Open+Sans:wght@400..700', 90, 600, [[110, 122], [105, 114]], '.78'],
        'poppins' => ['2. Poppins (round and modern)', 'Poppins', 'Poppins', 'Poppins:wght@400;600;700', 89, 600, [[110, 121], [112, 122]], '.75'],
        'lato' => ['3. Lato (soft and simple)', 'Lato', 'Lato', 'Lato:wght@400;700', 97, 700, [[92, 103], [98, 106]], '.89'],
        'merriweather' => ['4. Merriweather and Source Sans (classic)', 'Merriweather', 'Source Sans 3', 'Merriweather:wght@400;700&family=Source+Sans+3:wght@400..700', 98, 700, [[104, 116], [94, 102]], '.82'],
        'abel' => ['Abel (narrow and light)', 'Abel', 'Abel', 'Abel', 100, 400, [[86, 94], [86, 94]], '1'],
    ];

    // Arabic letters are not in the fonts above, so the Arabic pages have their own font.
    private const ARABIC = ['', 'Cairo', 'Cairo', 'Cairo:wght@400..700', 95, 700, [[100, 100], [100, 100]], '.8'];

    /** @return array<string,string> */
    public static function options(): array
    {
        return array_map(static fn(array $s): string => $s[0], self::SETS);
    }

    private static function set(?string $key = null): array
    {
        return Lang::ar() || AdminText::ar() ? self::ARABIC : self::SETS[$key ?? Settings::get('font_set')] ?? self::SETS['montserrat'];
    }

    public static function url(?string $key = null): string
    {
        return 'https://fonts.googleapis.com/css2?family=' . self::set($key)[3] . '&display=swap';
    }

    public static function css(?string $key = null): string
    {
        [, $head, $body, , $size, $weight, $widths, $logo] = self::set($key);
        // Until the font has loaded, a common font at the same width keeps the page from moving.
        $wait = '';
        foreach (['H', 'B'] as $i => $n) {
            foreach (['Roboto', 'Arial'] as $j => $f) {
                $wait .= "@font-face{font-family:Wait$n$f;src:local(\"$f\");size-adjust:{$widths[$i][1 - $j]}%}";
            }
        }
        return ":root{--font-head:\"$head\",WaitHRoboto,WaitHArial;--font-body:\"$body\",WaitBRoboto,WaitBArial;--font-size:$size%;--head-weight:$weight;--logo:$logo}$wait";
    }
}

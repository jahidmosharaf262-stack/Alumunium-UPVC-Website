<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Lang;

/** Quotations: the units, the rates of the business and how a price is worked out. admin.js works out the same prices while typing; what is saved always comes from here. */
final class Quote
{
    public const STATUS = ['Draft', 'Sent', 'Accepted', 'Rejected'];

    /** Unit of the sizes => metres */
    public const SIZES = ['cm' => 0.01, 'mm' => 0.001, 'm' => 1.0, 'in' => 0.0254, 'ft' => 0.3048];
    public const SIZE_NAMES = ['cm' => 'Centimetre (cm)', 'mm' => 'Millimetre (mm)', 'm' => 'Metre (m)', 'in' => 'Inch (in)', 'ft' => 'Foot (ft)'];

    /** How a price is counted => [name, dimensions that are needed, metres in one unit, short English, short Arabic] */
    public const UNITS = [
        'm2' => ['Square metre', 2, 1.0, 'm²', 'م²'],
        'ft2' => ['Square foot', 2, 0.3048, 'sq ft', 'قدم²'],
        'm' => ['Metre (length)', 1, 1.0, 'm', 'م'],
        'ft' => ['Foot (length)', 1, 0.3048, 'ft', 'قدم'],
        'piece' => ['Piece', 0, 1.0, 'pcs', 'قطعة'],
        'set' => ['Set', 0, 1.0, 'set', 'طقم'],
        'job' => ['Whole job', 0, 1.0, 'job', 'عمل كامل'],
    ];
    public const SIZE_AR = ['cm' => 'سم', 'mm' => 'مم', 'm' => 'م', 'in' => 'بوصة', 'ft' => 'قدم'];

    /** Reads a number the way people type it: 1,250.50 or 12,5 or with Arabic digits. Null when it is not a number. */
    public static function num(mixed $s): ?float
    {
        $s = strtr(is_string($s) ? $s : '', array_combine(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '٫', '٬'], ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.', ',']));
        $s = (string) preg_replace('/\s+/u', '', $s);
        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $s)) {
            $s = str_replace(',', '', $s);
        }
        $s = str_replace(',', '.', $s);
        return preg_match('/^(\d{1,9}(\.\d*)?|\.\d+)$/', $s) ? (float) $s : null;
    }

    /** A number without useless zeros, for the boxes and the sizes. */
    public static function plain(float $n, int $decimals = 3): string
    {
        $s = number_format($n, $decimals, '.', '');
        return str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
    }

    public static function money(mixed $n, string $currency = ''): string
    {
        return trim($currency . ' ' . number_format((float) $n, 2));
    }

    /** Area, length or number of pieces of one line, with three decimals. */
    public static function measure(array $i, string $size): float
    {
        [, $dims, $one] = self::UNITS[$i['unit']];
        $f = self::SIZES[$size] / $one;
        return round(($dims > 0 ? $i['w'] * $f : 1) * ($dims > 1 ? $i['h'] * $f : 1) * $i['qty'], 3);
    }

    /** @return array{items:array,subtotal:float,off:float,tax:float,total:float} */
    public static function sum(array $q): array
    {
        [$q['discount'], $q['tax_percent']] = [round((float) $q['discount'], 2), round((float) $q['tax_percent'], 2)];
        $sub = 0.0;
        foreach ($q['items'] as $k => $i) {
            $m = self::measure($i, $q['size_unit']);
            $q['items'][$k] += ['measure' => $m, 'amount' => round($m * $i['rate'], 2)];
            $sub += $q['items'][$k]['amount'];
        }
        $sub = round($sub, 2);
        $off = match ($q['discount_type']) {
            'amount' => min($sub, $q['discount']),
            'percent' => round($sub * min(100, $q['discount']) / 100, 2),
            default => 0.0,
        };
        $tax = round(($sub - $off) * $q['tax_percent'] / 100, 2);
        return ['items' => $q['items'], 'subtotal' => $sub, 'off' => $off, 'tax' => $tax, 'total' => round($sub - $off + $tax, 2)];
    }

    /** A saved row with its lines as a list. */
    public static function open(array $row): array
    {
        return ['items' => json_list($row['items'])] + $row;
    }

    /** The rates that the owner has filled in. @return array<int,array{name:string,name_ar:string,unit:string,rate:string}> */
    public static function rates(): array
    {
        return json_list(Settings::get('quote_rates'));
    }

    /** Suggestions for the description box: the rates first, then the services of the website, which have no rate. */
    public static function catalogue(): array
    {
        $out = [];
        foreach (self::rates() as $r) {
            $out[] = ['en' => $r['name'] ?: $r['name_ar'], 'ar' => $r['name_ar'] ?: $r['name'], 'unit' => $r['unit'], 'rate' => $r['rate']];
        }
        $have = array_column($out, 'en');
        foreach (DB::all("SELECT title FROM services WHERE status='published' AND deleted_at IS NULL ORDER BY sort, id") as $s) {
            if (!in_array($s['title'], $have, true)) {
                $out[] = ['en' => $s['title'], 'ar' => Lang::find($s['title'])['ar'] ?: $s['title'], 'unit' => '', 'rate' => ''];
            }
        }
        return $out;
    }

    /** Saves a new quotation under the next free number of this year. */
    public static function add(array $q): int
    {
        $start = Settings::get('quote_prefix') . date('Y') . '-';
        $last = array_map(static fn($r) => (int) substr($r['number'], strlen($start)), DB::all('SELECT number FROM quotations WHERE LEFT(number, ?)=?', [mb_strlen($start), $start]));
        [$year, $used] = array_pad(explode(':', Settings::get('quote_last')), 2, '0');
        $n = max(0, $year === date('Y') ? (int) $used : 0, ...$last);
        for ($try = 0; ; $try++) {
            $n++;
            try {
                $id = DB::insert('quotations', ['number' => $start . str_pad((string) $n, 4, '0', STR_PAD_LEFT), 'token' => bin2hex(random_bytes(16)), 'created_at' => now(), 'updated_at' => now()] + $q);
                Settings::set('quote_last', date('Y') . ':' . $n); // a number is never used twice, also after it was deleted
                return $id;
            } catch (\PDOException $e) {
                if ($e->getCode() !== '23000' || $try > 20) {
                    throw $e;
                }
            }
        }
    }

    /** The address for the customer. Nobody can guess it. */
    public static function link(array $q): string
    {
        return abs_url('/quote/' . $q['token']);
    }

    /** On a test computer the customer cannot open the link. */
    public static function online(): bool
    {
        return !preg_match('/^(localhost|127\.|\[?::1|192\.168\.|10\.)|\.(test|local|localhost)(:|$)/i', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    }

    /** The WhatsApp message to the customer. */
    public static function message(array $q): string
    {
        $v = ['{name}' => $q['name'], '{number}' => $q['number'], '{business}' => self::own('business_name', $q['lang']), '{total}' => self::money($q['total'], $q['currency'])];
        $s = strtr($q['lang'] === 'ar' ? "مرحباً {name}،\nعرض السعر رقم {number} من {business}.\nالإجمالي: {total}" : "Hello {name},\nThis is quotation {number} from {business}.\nTotal: {total}", $v);
        return $s . (self::online() ? "\n" . self::link($q) : '');
    }

    /** A detail of the business in the language of the quotation. */
    public static function own(string $key, string $lang): string
    {
        $en = Settings::get($key);
        return $lang === 'ar' ? (Lang::find($en)['ar'] ?: $en) : $en;
    }
}

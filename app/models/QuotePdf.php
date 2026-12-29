<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Colour;

/** Draws a quotation as a PDF on A4 paper. The free library TCPDF in app/lib joins the Arabic letters and writes them from right to left. */
final class QuotePdf
{
    private const AR = [
        'Quotation' => 'عرض سعر', 'Number' => 'الرقم', 'Date' => 'التاريخ', 'Valid until' => 'صالح حتى', 'For' => 'إلى', 'Description' => 'الوصف', 'Width' => 'العرض', 'Height' => 'الارتفاع', 'Qty' => 'العدد',
        'Total size' => 'الكمية', 'Rate' => 'السعر', 'Amount' => 'المبلغ', 'Subtotal' => 'المجموع', 'Discount' => 'الخصم', 'Total' => 'الإجمالي', 'Terms' => 'الشروط', 'Page' => 'صفحة',
    ];

    private \TCPDF $pdf;
    private bool $ar;

    private function __construct(private array $q)
    {
        $this->ar = $q['lang'] === 'ar';
    }

    /** @return string the finished file */
    public static function make(array $q): string
    {
        if (!class_exists(\TCPDF::class, false)) {
            define('K_TCPDF_EXTERNAL_CONFIG', true);
            define('K_PATH_MAIN', APP_ROOT . '/lib/tcpdf/');
            define('K_PATH_FONTS', K_PATH_MAIN . 'fonts/');
            define('K_PATH_CACHE', STORAGE . '/logs/');
            define('K_TCPDF_THROW_EXCEPTION_ERROR', true);
        }
        // The library is older than this website and gives small notices, which must not stop the page.
        set_error_handler(static fn(): bool => true);
        try {
            require_once APP_ROOT . '/lib/tcpdf/tcpdf.php';
            return (new self($q))->draw();
        } finally {
            restore_error_handler();
        }
    }

    public static function send(array $q, bool $download): void
    {
        $file = self::make($q);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, private');
        header('Content-Length: ' . strlen($file));
        header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . self::name($q) . '"');
        echo $file;
        exit;
    }

    public static function name(array $q): string
    {
        return 'Quotation-' . trim((string) preg_replace('/[^A-Za-z0-9\-]+/', '-', $q['number']), '-') . '.pdf';
    }

    private function t(string $s): string
    {
        return $this->ar ? self::AR[$s] : $s;
    }

    /** Text without invisible or unknown signs. */
    private static function clean(string $s): string
    {
        return trim((string) preg_replace('/[^\P{C}\n]/u', '', str_replace("\r", '', $s)));
    }

    private function colour(string $key): array
    {
        return array_map('hexdec', str_split(ltrim(Settings::get("color_$key"), '#'), 2));
    }

    private function font(float $size, bool $bold = false, string $colour = 'text'): void
    {
        $this->pdf->SetFont('dejavusans', $bold ? 'B' : '', $size);
        $this->pdf->SetTextColor(...($colour === 'white' ? [255, 255, 255] : $this->colour($colour)));
    }

    /** One box of text. $side is start, end or C. Numbers and Latin text keep their own direction in an Arabic quotation. */
    private function box(float $x, float $y, float $w, string $text, string $side = 'start', float $line = 5, bool $ltr = false): float
    {
        $p = $this->pdf;
        $a = $side === 'C' ? 'C' : (($side === 'start') !== $this->ar ? 'L' : 'R');
        // x always counts from the left side of the paper here, so an Arabic page is turned around by hand.
        $p->SetXY($this->ar ? 210 - $x - $w : $x, $y, true);
        $p->setTempRTL(!$ltr && $this->ar ? 'R' : 'L');
        $p->MultiCell($w, $line, self::clean($text), 0, $a, false, 1, null, null, true, 0, false, true, 0, 'T');
        $p->setTempRTL(false);
        return $p->GetY();
    }

    private function fill(float $x, float $y, float $w, float $h, array $rgb): void
    {
        $this->pdf->Rect($x, $y, $w, $h, 'F', [], $rgb);
    }

    private function logo(): string
    {
        $m = ($i = (int) Settings::get('logo_id')) ? Media::get($i) : null;
        $file = $m ? PUBLIC_ROOT . parse_url(Media::url($m), PHP_URL_PATH) : '';
        $img = $file !== '' && is_file($file) ? @imagecreatefromstring((string) file_get_contents($file)) : false;
        if (!$img) {
            return '';
        }
        [$w, $h] = [imagesx($img), imagesy($img)];
        $k = min(1, 420 / max($w, $h));
        $out = imagecreatetruecolor($nw = max(1, (int) ($w * $k)), $nh = max(1, (int) ($h * $k)));
        imagefill($out, 0, 0, (int) imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagejpeg($out, null, 90);
        return (string) ob_get_clean();
    }

    private function draw(): string
    {
        $q = $this->q;
        $s = Quote::sum($q);
        $p = $this->pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $p->setPrintHeader(false);
        $p->setPrintFooter(false);
        $p->SetMargins(15, 12, 15);
        $p->SetAutoPageBreak(false);
        $p->SetCellPadding(0);
        $p->setFontSubsetting(true);
        $p->setCellHeightRatio(1.35);
        $p->SetTitle($this->t('Quotation') . ' ' . $q['number']);
        $p->SetAuthor(Quote::own('business_name', $q['lang']));
        $p->SetCreator('');
        $p->AddPage();

        // Name and address of the business
        $p->Rect(0, 0, 210, 4, 'F', [], $this->colour('primary'));
        $logo = $this->logo();
        $x = 15.0;
        if ($logo !== '') {
            [$lw, $lh] = getimagesizefromstring($logo);
            $h = min(24, 34 * $lh / $lw);
            $w = $h * $lw / $lh;
            $p->Image('@' . $logo, $this->ar ? 195 - $w : 15, 11, $w, $h);
            $x += $w + 5;
        }
        $this->font(15, true, 'primary');
        $y = $this->box($x, 11, 120 - $x, Quote::own('business_name', $q['lang']), 'start', 7);
        $this->font(8.5, false, 'muted');
        if (($a = Quote::own('address', $q['lang'])) !== '') {
            $y = $this->box($x, $y + .5, 120 - $x, $a);
        }
        foreach ([Settings::get('phone'), Settings::get('email')] as $line) {
            if ($line !== '') {
                $y = $this->box($x, $y, 120 - $x, $line, 'start', 4.4, true);
            }
        }
        $left = $y;
        $this->font(19, true, 'accent');
        $y = $this->box(120, 10, 75, $this->t('Quotation'), 'end', 9) + 1;
        foreach (['Number' => $q['number'], 'Date' => self::date($q['issued']), 'Valid until' => $q['valid_until'] ? self::date($q['valid_until']) : ''] as $k => $v) {
            if ($v !== '') {
                $this->font(8.5, false, 'muted');
                $this->box(120, $y, 38, $this->t($k), 'end');
                $this->font(8.5, true);
                $y = $this->box(160, $y, 35, $v, 'end', 5, true);
            }
        }
        $y = max($left, $y, 35) + 5;

        // Customer
        $lines = array_filter([[$q['location'], false], [$q['phone'], true]], static fn($l) => $l[0] !== '');
        $this->font(11, true);
        $h = 11 + $p->getStringHeight(170, self::clean($q['name'])) + 5.2 * count($lines) + ($q['location'] !== '' ? 5 * ($p->getNumLines(self::clean($q['location']), 170) - 1) : 0);
        $this->fill(15, $y, 180, $h, $this->colour('bg-soft'));
        $this->fill($this->ar ? 193.8 : 15, $y, 1.2, $h, $this->colour('accent'));
        $this->font(8, false, 'muted');
        $cy = $this->box(20, $y + 3, 170, $this->t('For'));
        $this->font(11, true);
        $cy = $this->box(20, $cy, 170, $q['name']);
        $this->font(9);
        foreach ($lines as [$l, $ltr]) {
            $cy = $this->box(20, $cy, 170, $l, 'start', 5, $ltr);
        }
        $y = max($y + $h, $cy + 3) + 6;

        // Lines. The columns for the size are only there when a line has a size.
        $dims = max([0, ...array_map(static fn($i) => Quote::UNITS[$i['unit']][1], $s['items'])]);
        $unit = $this->ar ? Quote::SIZE_AR[$q['size_unit']] : $q['size_unit'];
        $cols = ['no' => ['#', 8], 'name' => [$this->t('Description'), 0]];
        if ($dims > 0) {
            $cols['w'] = [$this->t('Width') . "\n($unit)", 17];
        }
        if ($dims > 1) {
            $cols['h'] = [$this->t('Height') . "\n($unit)", 17];
        }
        $cols['qty'] = [$this->t('Qty'), 14];
        if ($dims > 0) {
            $cols['measure'] = [$this->t('Total size'), 24];
        }
        $cols += ['rate' => [$this->t('Rate') . ($q['currency'] !== '' ? "\n({$q['currency']})" : ''), 25], 'amount' => [$this->t('Amount') . ($q['currency'] !== '' ? "\n({$q['currency']})" : ''), 28]];
        $cols['name'][1] = 180 - array_sum(array_column($cols, 1));
        $head = function (float $y) use ($cols): float {
            $this->fill(15, $y, 180, 11, $this->colour('primary'));
            $this->font(8, true, Colour::on(Settings::get('color_primary')) === '#FFFFFF' ? 'white' : 'text');
            $x = 15.0;
            foreach ($cols as $k => [$label, $w]) {
                $this->box($x + 1.5, $y + (str_contains($label, "\n") ? 1.6 : 3.4), $w - 3, $label, $k === 'name' ? 'start' : (in_array($k, ['no', 'w', 'h', 'qty'], true) ? 'C' : 'end'), 3.8);
                $x += $w;
            }
            return $y + 11;
        };
        $y = $head($y);
        foreach ($s['items'] as $n => $i) {
            [, $d, , $en, $ar] = Quote::UNITS[$i['unit']];
            $short = $this->ar ? $ar : $en;
            $this->font(9, true);
            $nw = $cols['name'][1] - 3;
            $h = $p->getStringHeight($nw, self::clean($i['name'])) + 1;
            $this->font(8);
            $h = max(9.6, 5 + $h + ($i['note'] !== '' ? $p->getStringHeight($nw, self::clean($i['note'])) + 1 : 0));
            if ($y + $h > 272) {
                $p->AddPage();
                $y = $head(15);
            }
            if ($n % 2) {
                $this->fill(15, $y, 180, $h, $this->colour('bg-soft'));
            }
            $x = 15.0;
            foreach ($cols as $k => [, $w]) {
                $this->font($k === 'name' ? 9 : 8.5, in_array($k, ['name', 'amount'], true));
                if ($k === 'name') {
                    $yy = $this->box($x + 1.5, $y + 2.4, $w - 3, $i['name']);
                    if ($i['note'] !== '') {
                        $this->font(8, false, 'muted');
                        $this->box($x + 1.5, $yy, $w - 3, $i['note'], 'start', 4);
                    }
                } elseif ($k === 'measure') {
                    $v = Quote::plain($s['items'][$n]['measure']);
                    $this->box($x + 1.5, $y + 2.6, $w - 3, "$v $short", 'end', 5, !$this->ar);
                } else {
                    $v = match ($k) {
                        'no' => (string) ($n + 1), 'w' => $d > 0 ? Quote::plain($i['w']) : '', 'h' => $d > 1 ? Quote::plain($i['h']) : '', 'qty' => Quote::plain($i['qty']),
                        'rate' => Quote::money($i['rate']), default => Quote::money($s['items'][$n]['amount']),
                    };
                    $this->box($x + ($w < 20 ? .5 : 1.5), $y + 2.6, $w - ($w < 20 ? 1 : 3), $v, in_array($k, ['no', 'w', 'h', 'qty'], true) ? 'C' : 'end', 5, true);
                    if ($k === 'rate') {
                        $this->font(6.5, false, 'muted');
                        $this->box($x + 1.5, $y + 6.4, $w - 3, "/ $short", 'end', 3, !$this->ar);
                    }
                }
                $x += $w;
            }
            $y += $h;
            $p->Line(15, $y, 195, $y, ['width' => .15, 'color' => $this->colour('border')]);
        }

        // Sums
        $rows = [];
        if ($s['off'] > 0 || $s['tax'] > 0) {
            $rows[] = [$this->t('Subtotal'), $s['subtotal'], ''];
        }
        if ($s['off'] > 0) {
            $rows[] = [$this->t('Discount') . ($q['discount_type'] === 'percent' ? ' ' . Quote::plain((float) $q['discount'], 2) . '%' : ''), $s['off'], '- '];
        }
        if ($s['tax'] > 0) {
            $rows[] = [$q['tax_label'] . ' ' . Quote::plain((float) $q['tax_percent'], 2) . '%', $s['tax'], ''];
        }
        if ($y + 5 + count($rows) * 6.5 + 12 > 278) {
            $p->AddPage();
            $y = 12;
        }
        $y += 4;
        foreach ($rows as [$label, $v, $sign]) {
            $this->font(9, false, 'muted');
            $this->box(105, $y, 45, $label);
            $this->font(9);
            $this->box(150, $y, 43.5, $sign . Quote::money($v), 'end', 5, true);
            $y += 6.5;
        }
        $this->fill($this->ar ? 15 : 101, $y, 94, 11, $this->colour('primary'));
        $white = Colour::on(Settings::get('color_primary')) === '#FFFFFF' ? 'white' : 'text';
        $this->font(11, true, $white);
        $this->box(105, $y + 2.6, 28, $this->t('Total'));
        // Currency and amount are two boxes, because the currency can be Arabic.
        $sum = Quote::money($s['total']);
        $w = $p->GetStringWidth($sum) + 1;
        $this->box(193.5 - $w, $y + 2.6, $w, $sum, 'end', 5, true);
        $this->font(9, true, $white);
        $this->box(130, $y + 3.1, 62 - $w, $q['currency'], 'end');
        $y += 17;

        if ($q['terms'] !== '') {
            $this->font(8.5);
            $list = explode("\n", self::clean($q['terms']));
            if ($y + 14 > 278) {
                $p->AddPage();
                $y = 15;
            }
            $this->font(10, true, 'primary');
            $y = $this->box(15, $y, 180, $this->t('Terms')) + 1;
            foreach ($list as $l) {
                $this->font(8.5);
                $h = $l === '' ? 3 : $p->getStringHeight(180, $l);
                if ($y + $h > 280) {
                    $p->AddPage();
                    $y = 15;
                    $this->font(8.5);
                }
                $y = $l === '' ? $y + 3 : $this->box(15, $y, 180, $l) + .6;
            }
        }

        // The bottom line of every page
        $all = $p->getNumPages();
        for ($n = 1; $n <= $all; $n++) {
            $p->setPage($n);
            $p->Line(15, 285, 195, 285, ['width' => .15, 'color' => $this->colour('border')]);
            $this->font(7.5, false, 'muted');
            $this->box(15, 286.5, 100, $q['number'], 'start', 4, true);
            $this->box(125, 286.5, 60, $this->t('Page'), 'end', 4);
            $this->box(185, 286.5, 10, "$n / $all", 'end', 4, true);
        }
        return $p->Output('', 'S');
    }

    private static function date(string $d): string
    {
        return date('d/m/Y', (int) strtotime($d));
    }
}

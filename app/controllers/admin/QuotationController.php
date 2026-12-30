<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\AdminController as A;
use App\Core\Database as DB;
use App\Core\{Auth, HttpError, Session};
use App\Models\{Quote, QuotePdf, Settings};

/** Quotations: the list, the form, the PDF, and the rates of the business. */
final class QuotationController
{
    private const PER_PAGE = 25;

    public function handle(string $action, int $id, bool $post): void
    {
        match (true) {
            $action === '' && !$post => $this->index(),
            in_array($action, ['new', 'edit'], true) && !$post => $this->form($action === 'edit' ? $id : 0),
            $action === 'save' && $post => $this->save($id),
            $action === 'view' && !$post => $this->view($id),
            $action === 'pdf' && !$post => QuotePdf::send($this->row($id), isset($_GET['download'])),
            $action === 'status' && $post => $this->status($id),
            $action === 'delete' && $post => $this->delete($id),
            $action === 'rates' => $this->rates($post),
            default => throw new HttpError('This admin page does not exist.', 404),
        };
    }

    private function row(int $id): array
    {
        $r = DB::one('SELECT * FROM quotations WHERE id=? AND deleted_at IS NULL', [$id]);
        return $r ? Quote::open($r) : throw new HttpError('This quotation does not exist any more. It may be in the trash.', 404);
    }

    private function index(): void
    {
        $get = static fn(string $k) => trim(is_string($_GET[$k] ?? null) ? $_GET[$k] : '');
        $f = ['q' => $get('q'), 'status' => $get('status')];
        $w = ['deleted_at IS NULL'];
        $p = [];
        if ($f['q'] !== '') {
            $w[] = '(number LIKE ? OR name LIKE ? OR phone LIKE ? OR location LIKE ?)';
            $p = array_fill(0, 4, '%' . addcslashes($f['q'], '%_\\') . '%');
        }
        if (in_array($f['status'], Quote::STATUS, true)) {
            $w[] = 'status=?';
            $p[] = $f['status'];
        }
        $w = implode(' AND ', $w);
        $total = (int) DB::val("SELECT COUNT(*) FROM quotations WHERE $w", $p);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
        $rows = DB::all("SELECT * FROM quotations WHERE $w ORDER BY id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . ($page - 1) * self::PER_PAGE, $p);
        A::page('quotations', 'Quotations', compact('rows', 'total', 'pages', 'page', 'f') + ['noRates' => !Quote::rates()]);
    }

    private function form(int $id): void
    {
        if ($id) {
            $q = $this->row($id);
        } elseif ($copy = (int) ($_GET['copy'] ?? 0)) {
            $q = ['issued' => date('Y-m-d'), 'valid_until' => $this->validUntil()] + $this->row($copy);
        } else {
            $q = ['lang' => 'en', 'name' => '', 'phone' => '', 'location' => '', 'issued' => date('Y-m-d'), 'valid_until' => $this->validUntil(), 'size_unit' => Settings::get('quote_size'), 'currency' => Settings::get('quote_currency'),
                'discount_type' => 'none', 'discount' => 0, 'tax_label' => Settings::get('quote_tax_label'), 'tax_percent' => Quote::num(Settings::get('quote_tax')) ?? 0, 'terms' => Settings::get('quote_terms'),
                'items' => [['name' => '', 'note' => '', 'w' => '', 'h' => '', 'qty' => '1', 'unit' => Settings::get('quote_unit'), 'rate' => '']]];
            $from = isset($_GET['appointment']) ? 'appointment' : 'enquiry';
            $lead = ($e = (int) ($_GET[$from] ?? 0)) ? DB::one('SELECT * FROM ' . ($from === 'appointment' ? 'appointments' : 'enquiries') . ' WHERE id=? AND deleted_at IS NULL', [$e]) : null;
            if ($lead) {
                $q = ['name' => $lead['name'], 'phone' => $lead['phone'], 'location' => $lead['location']] + $q;
                $q['items'][0]['name'] = $lead['service_name'];
            }
        }
        $this->show($q, $id);
    }

    private function show(array $q, int $id, array $errors = []): void
    {
        A::page('quotation-edit', $id ? 'Edit quotation ' . $q['number'] : 'New quotation', ['q' => $q, 'id' => $id, 'errors' => $errors, 'catalogue' => Quote::catalogue()]);
    }

    private function validUntil(): ?string
    {
        $days = (int) Settings::get('quote_days');
        return $days > 0 ? date('Y-m-d', strtotime("+$days days")) : null;
    }

    private function save(int $id): void
    {
        $old = $id ? $this->row($id) : [];
        $s = static fn(string $k, int $max) => mb_substr(trim(str_replace("\r\n", "\n", is_string($_POST[$k] ?? null) ? $_POST[$k] : '')), 0, $max);
        $day = static function (string $v): ?string {
            $d = \DateTime::createFromFormat('!Y-m-d', $v);
            return $d && $d->format('Y-m-d') === $v ? $v : null;
        };
        $err = [];
        $q = ['lang' => $s('lang', 2) === 'ar' ? 'ar' : 'en', 'name' => $s('name', 120), 'phone' => $s('phone', 40), 'location' => str_replace("\n", ' ', $s('location', 190)), 'issued' => $day($s('issued', 10)), 'valid_until' => $day($s('valid_until', 10)),
            'size_unit' => isset(Quote::SIZES[$s('size_unit', 4)]) ? $s('size_unit', 4) : 'cm', 'currency' => $s('currency', 12), 'terms' => $s('terms', 6000), 'tax_label' => $s('tax_label', 40),
            'discount_type' => in_array($s('discount_type', 10), ['amount', 'percent'], true) ? $s('discount_type', 10) : 'none'];
        if ($q['name'] === '') {
            $err['name'] = 'Please enter the name of the customer.';
        }
        if ($q['phone'] !== '' && (strlen(phone_digits($q['phone'])) < 7 || strlen(phone_digits($q['phone'])) > 15)) {
            $err['phone'] = 'Please enter a correct contact number, for example 7052 0350.';
        }
        if (!$q['issued']) {
            $err['issued'] = 'Please choose a date.';
        } elseif ($q['valid_until'] && $q['valid_until'] < $q['issued']) {
            $err['valid_until'] = 'This day is before the date of the quotation.';
        }
        foreach (['discount' => $q['discount_type'] === 'none', 'tax_percent' => $s('tax_percent', 20) === ''] as $k => $empty) {
            $n = $empty ? 0.0 : Quote::num($s($k, 20));
            if ($n === null || (($k === 'tax_percent' || $q['discount_type'] === 'percent') && $n > 100)) {
                $err[$k] = 'Please enter a correct number.';
            }
            $q[$k] = $n === null ? $s($k, 20) : round($n, 2); // two decimals, as they are saved
        }
        if ($q['tax_percent'] > 0 && $q['tax_label'] === '') {
            $err['tax_label'] = 'Please write what this tax is called.';
        }

        // Lines
        $q['items'] = [];
        foreach (array_slice(is_array($_POST['items'] ?? null) ? $_POST['items'] : [], 0, 100) as $r) {
            $x = static fn(string $k, int $max) => is_array($r) && is_string($r[$k] ?? null) ? mb_substr(trim(str_replace("\r\n", "\n", $r[$k])), 0, $max) : '';
            $i = ['name' => str_replace("\n", ' ', $x('name', 190)), 'note' => $x('note', 600), 'unit' => isset(Quote::UNITS[$x('unit', 8)]) ? $x('unit', 8) : 'm2'];
            [$w, $h, $qty, $rate] = [$x('w', 20), $x('h', 20), $x('qty', 20), $x('rate', 20)];
            if ($i['name'] . $i['note'] . $w . $h . $rate === '') {
                continue; // an empty line
            }
            $no = count($q['items']) + 1;
            $dims = Quote::UNITS[$i['unit']][1];
            $bad = [];
            foreach (['w' => [$w, $dims > 0], 'h' => [$h, $dims > 1], 'qty' => [$qty, true], 'rate' => [$rate, true]] as $k => [$v, $need]) {
                $n = $need ? Quote::num($v) : 0.0;
                if ($n === null || ($need && $k !== 'rate' && $n <= 0) || $n > 99999999) {
                    $bad[] = $k;
                }
                $i[$k] = $n === null ? $v : ($k === 'rate' ? round($n, 2) : $n);
            }
            if ($i['name'] === '') {
                $bad[] = 'name';
            }
            if ($bad) {
                $names = ['name' => 'description', 'w' => 'width', 'h' => 'height', 'qty' => 'number of pieces', 'rate' => 'rate'];
                foreach (array_intersect(array_keys($names), $bad) as $k) {
                    $err['items'][] = "Line $no: please fill in the {$names[$k]}.";
                }
                $i['bad'] = $bad;
            }
            $q['items'][] = $i;
        }
        if (!$q['items']) {
            $err['items'][] = 'Please fill in at least one line.';
            $q['items'][] = ['name' => '', 'note' => '', 'w' => '', 'h' => '', 'qty' => '1', 'unit' => Settings::get('quote_unit'), 'rate' => ''];
        }
        if (!$err) {
            $sum = Quote::sum($q);
            if ($sum['subtotal'] > 999999999999) {
                $err['items'][] = 'This total is too large. Please check the sizes and rates.';
            } elseif ($q['discount_type'] === 'amount' && $q['discount'] > $sum['subtotal']) {
                $err['discount'] = 'The discount is higher than the price.';
            }
        }
        if ($err) {
            http_response_code(422);
            $this->show($q + $old, $id, $err);
            return;
        }
        $q = ['items' => (string) json_encode($q['items'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'subtotal' => $sum['subtotal'], 'total' => $sum['total']] + $q;
        if ($id) {
            DB::update('quotations', $q + ['updated_at' => now()], $id);
        } else {
            $id = Quote::add($q);
        }
        activity(($old ? 'Changed quotation: ' : 'Made quotation: ') . $this->row($id)['number']);
        A::saved('The quotation is saved.', "/admin/quotations/view/$id");
    }

    private function view(int $id): void
    {
        $q = $this->row($id);
        A::page('quotation', 'Quotation ' . $q['number'], ['q' => $q, 'id' => $id, 's' => Quote::sum($q)]);
    }

    private function status(int $id): void
    {
        $q = $this->row($id);
        $s = $_POST['status'] ?? '';
        if (!in_array($s, Quote::STATUS, true)) {
            throw new HttpError('This status does not exist.', 400);
        }
        DB::update('quotations', ['status' => $s], $id);
        activity("Set {$q['number']} to $s");
        A::saved("Status changed to $s.", "/admin/quotations/view/$id");
    }

    private function delete(int $id): void
    {
        $q = $this->row($id);
        DB::update('quotations', ['deleted_at' => now()], $id);
        activity('Deleted quotation: ' . $q['number']);
        A::saved('Moved to the trash. You can restore it for 30 days.', '/admin/quotations');
    }

    /** Rates and settings for new quotations. A quotation that is already made does not change. */
    private function rates(bool $post): void
    {
        if (!Auth::isAdmin()) {
            throw new HttpError('Your account cannot open this page. Please ask an Admin user.', 403);
        }
        $keys = ['quote_prefix' => 20, 'quote_currency' => 12, 'quote_size' => 4, 'quote_unit' => 8, 'quote_days' => 3, 'quote_tax_label' => 40, 'quote_tax' => 8, 'quote_terms' => 6000];
        $v = [];
        foreach (array_keys($keys) as $k) {
            $v[$k] = Settings::get($k);
        }
        $rates = Quote::rates();
        $err = [];
        if ($post) {
            foreach ($keys as $k => $max) {
                $v[$k] = mb_substr(trim(str_replace("\r\n", "\n", is_string($_POST[$k] ?? null) ? $_POST[$k] : '')), 0, $max);
            }
            $v['quote_size'] = isset(Quote::SIZES[$v['quote_size']]) ? $v['quote_size'] : 'cm';
            $v['quote_unit'] = isset(Quote::UNITS[$v['quote_unit']]) ? $v['quote_unit'] : 'm2';
            if (!preg_match('/^[A-Za-z0-9\-\/]*$/', $v['quote_prefix'])) {
                $err['quote_prefix'] = 'Use English letters, numbers and - only.';
            }
            if ($v['quote_days'] !== '' && !preg_match('/^\d{1,3}$/', $v['quote_days'])) {
                $err['quote_days'] = 'Please enter a correct number.';
            }
            if ($v['quote_tax'] !== '' && ((Quote::num($v['quote_tax']) ?? 101) > 100)) {
                $err['quote_tax'] = 'Please enter a correct number.';
            }
            $rates = [];
            foreach (array_slice(is_array($_POST['rates'] ?? null) ? $_POST['rates'] : [], 0, 300) as $r) {
                $x = static fn(string $k, int $max) => is_array($r) && is_string($r[$k] ?? null) ? mb_substr(trim($r[$k]), 0, $max) : '';
                $row = ['name' => $x('name', 190), 'name_ar' => $x('name_ar', 190), 'unit' => isset(Quote::UNITS[$x('unit', 8)]) ? $x('unit', 8) : 'm2', 'rate' => $x('rate', 20)];
                if ($row['name'] . $row['name_ar'] . $row['rate'] === '') {
                    continue;
                }
                $n = $row['rate'] === '' ? null : Quote::num($row['rate']);
                if (($row['rate'] !== '' && $n === null) || $row['name'] . $row['name_ar'] === '') {
                    $row['bad'] = true;
                    $err['rates'] = 'Every rate needs a name, and a price that is a number. The price can stay empty.';
                }
                $row['rate'] = $n === null ? $row['rate'] : Quote::plain($n, 2);
                $rates[] = $row;
            }
            if (!$err) {
                Settings::setMany($v + ['quote_rates' => (string) json_encode($rates, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                activity('Changed the rates for quotations');
                A::saved('Saved. New quotations use these rates.', '/admin/quotations/rates');
            }
            http_response_code(422);
        }
        A::page('quotation-rates', 'Rates and units', ['v' => $v, 'rates' => $rates, 'errors' => $err]);
    }
}

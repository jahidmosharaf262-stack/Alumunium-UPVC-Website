<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database as DB;
use App\Core\{Csrf, HttpError, Lang, Session};
use App\Models\{Mailer, Services, Tracking, Visits};

/** Receives the three public forms. The request is saved first; email comes after and may fail safely. */
final class FormController
{
    private const LIMIT = 6;      // forms
    private const MINUTES = 15;

    public function handle(string $path): void
    {
        match ($path) {
            '/enquiry' => $this->receive(false),
            '/appointment' => $this->receive(true),
            '/track' => $this->click(),
            '/visit' => $this->visit(),
            default => throw new HttpError('', 404),
        };
    }

    /** A click on WhatsApp, call or email. The browser reports it, and the server passes it on to Meta. */
    private function click(): void
    {
        $key = $_POST['event'] ?? '';
        $id = $_POST['id'] ?? '';
        if (self::own() && Tracking::on('capi') && in_array($key, ['whatsapp', 'call', 'email'], true) && is_string($id) && preg_match('/^[a-f0-9]{24}$/', $id)) {
            DB::run("DELETE FROM rate_limits WHERE bucket='track' AND created_at<?", [date('Y-m-d H:i:s', time() - 3600)]);
            if ((int) DB::val("SELECT COUNT(*) FROM rate_limits WHERE bucket='track' AND ip_hash=?", [ip_hash()]) < 30) {
                DB::insert('rate_limits', ['bucket' => 'track', 'ip_hash' => ip_hash(), 'created_at' => now()]);
                Tracking::server($key, $id, Tracking::pageUrl(is_string($_POST['page'] ?? null) ? $_POST['page'] : '/'), ['content_name' => $key]);
            }
        }
        http_response_code(204);
    }

    /** An open page of the website tells that somebody is there, for the map on the Dashboard. */
    private function visit(): void
    {
        $in = static fn(string $k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        if (self::own()) {
            try {
                Visits::ping(['id' => $in('id'), 'zone' => $in('zone'), 'from' => $in('from'), 'page' => $in('page'), 'open' => $in('open') === '1', 'touch' => $in('touch') === '1']);
            } catch (\PDOException) {
                // After an update the tables are only there once an Admin user has opened the admin panel.
            }
        }
        http_response_code(204);
    }

    /** Was this sent by a page of this website? */
    private static function own(): bool
    {
        $from = (string) parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
        return $from !== '' && $from === (string) parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    }

    /** Phones with an Arabic keyboard can type the digits as ٠١٢٣ or ۰۱۲۳. */
    private static function digits(string $s): string
    {
        return strtr($s, array_combine(preg_split('//u', '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY), str_split('01234567890123456789')));
    }

    private function receive(bool $appointment): void
    {
        $in = static fn(string $k, int $max) => mb_substr(trim((string) preg_replace('/[^\P{C}\n]+/u', '', str_replace("\r", '', is_string($_POST[$k] ?? null) ? $_POST[$k] : ''))), 0, $max);
        $form = $appointment ? 'appointment' : ($in('form', 10) === 'short' ? 'short' : 'enquiry');
        $from = $in('from', 200);
        $from = preg_match('~^/(?![/\\\\])[\w\-/]*$~', $from) ? $from : '/';
        $v = ['name' => $in('name', 120), 'phone' => self::digits($in('phone', 40)), 'location' => $in('location', 190), 'service' => $in('service', 10),
            'message' => $in('message', 3000), 'date' => $in('date', 10), 'time' => $in('time', 20)];
        $errors = [];

        // A person never sees this box. Programs fill it in, so we quietly do nothing.
        if ($in('website', 50) !== '') {
            redirect(Lang::path('/thank-you'));
        }
        if (!Csrf::valid()) {
            $errors['form'] = t('The page was open for a long time. Your details are still here. Please press the button once more.');
        }
        if (mb_strlen($v['name']) < 2) {
            $errors['name'] = t('Please enter your name.');
        }
        $digits = strlen(phone_digits($v['phone']));
        if ($digits < 7 || $digits > 15 || preg_match('/[^\d\s+().\-]/', $v['phone'])) {
            $errors['phone'] = t('Please enter a correct contact number, for example 7052 0350.');
        }
        $service = $v['service'] !== '' ? Services::liveById((int) $v['service']) : null;
        if ($appointment) {
            if ($v['location'] === '') {
                $errors['location'] = t('Please enter the location of the work.');
            }
            if (!$service) {
                $errors['service'] = t('Please choose a service.');
            }
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v['date']);
            if (!$d || $d->format('Y-m-d') !== $v['date']) {
                $errors['date'] = t('Please choose a date.');
            } elseif ($v['date'] < date('Y-m-d')) {
                $errors['date'] = t('This date has passed. Please choose today or a later day.');
            } elseif ($d > new \DateTimeImmutable('+1 year')) {
                $errors['date'] = t('Please choose a date within the next 12 months.');
            }
            if ($v['time'] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v['time'])) {
                $errors['time'] = t('Please choose a correct time.');
            } elseif ($v['time'] !== '' && $v['date'] === date('Y-m-d') && $v['time'] <= date('H:i')) {
                $errors['time'] = t('This time has passed. Please choose a later time.');
            }
        }
        if (!$errors) {
            $since = date('Y-m-d H:i:s', time() - self::MINUTES * 60);
            DB::run('DELETE FROM rate_limits WHERE created_at<?', [date('Y-m-d H:i:s', time() - 86400)]);
            if ((int) DB::val("SELECT COUNT(*) FROM rate_limits WHERE bucket='form' AND ip_hash=? AND created_at>?", [ip_hash(), $since]) >= self::LIMIT) {
                $errors['form'] = t('You have sent several requests already. Please wait 15 minutes, or call us or use WhatsApp now.');
            }
        }
        if ($errors) {
            Session::set('form_state', ['form' => $form, 'errors' => $errors, 'old' => $v]);
            redirect($from . '#form-' . $form);
        }

        DB::insert('rate_limits', ['bucket' => 'form', 'ip_hash' => ip_hash(), 'created_at' => now()]);
        $name = $service['name_en'] ?? '';
        $row = ['name' => $v['name'], 'phone' => $v['phone'], 'location' => $v['location'], 'service_id' => $service['id'] ?? null, 'service_name' => $name,
            'message' => $v['message'], 'source_url' => $from, 'created_at' => now()];
        $table = $appointment ? 'appointments' : 'enquiries';
        $id = DB::insert($table, $row + ($appointment ? ['preferred_date' => $v['date'], 'preferred_time' => $v['time']] : ['form' => $form]));

        $lines = array_filter([
            'Name' => $v['name'], 'Contact number' => $v['phone'], 'Location' => $v['location'], ($appointment ? 'Service' : 'Work type') => $name,
            'Preferred date' => $appointment ? date('l j F Y', (int) strtotime($v['date'])) : '', 'Preferred time' => $appointment && $v['time'] !== '' ? date('g:i a', (int) strtotime($v['time'])) : '',
            'Message' => $v['message'], 'Website language' => Lang::ar() ? 'Arabic' : '',
        ], static fn($x) => $x !== '');
        $text = implode("\n", array_map(static fn($k, $x) => "$k: $x", array_keys($lines), $lines));
        // The visitor sends this one, so it is in the language of the visitor.
        unset($lines['Website language']);
        $lines = array_replace($lines, $service ? [($appointment ? 'Service' : 'Work type') => $service['title']] : [], Lang::ar() && $appointment ? ['Preferred date' => $v['date']] + ($v['time'] !== '' ? ['Preferred time' => $v['time']] : []) : []);
        $wa = '*' . t($appointment ? 'Appointment request' : 'Quotation request') . "*\n" . implode("\n", array_map(static fn($k, $x) => '*' . t($k) . ":* $x", array_keys($lines), $lines));
        Session::set('thanks', ['type' => $form, 'name' => $v['name'], 'whatsapp' => $wa]);

        $event = [$appointment ? 'appointment' : 'enquiry', array_filter(['service' => $name, 'form_type' => $form]), bin2hex(random_bytes(12))];
        Session::set('track', $event);

        $subject = ($appointment ? 'New appointment request' : 'New enquiry') . ' from ' . $v['name'] . ($name !== '' ? " - $name" : '');
        $body = "$subject\n\n$text\n\nSent from: " . abs_url($from) . "\nTime: " . date('j M Y, g:i a') . "\n\nOpen it in admin: " . abs_url('/admin/' . ($appointment ? 'appointments' : 'enquiries') . '/view/' . $id);
        session_write_close();
        if (Mailer::send(setting('notify_email'), $subject, $body)) {
            DB::update($table, ['email_sent' => 1], $id);
        }
        Tracking::server($event[0], $event[2], abs_url($from), ['content_name' => $name]);
        redirect(Lang::path('/thank-you'));
    }
}

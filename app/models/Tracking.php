<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\{Config, Lang};

/** The tracking tools of the website: which ones are on, which events they get, and Meta's Conversions API. */
final class Tracking
{
    private const GRAPH = 'https://graph.facebook.com/v26.0/';

    /** Tool => setting that must be filled in before it can work */
    public const TOOLS = ['ga' => 'ga_id', 'gtm' => 'gtm_id', 'pixel' => 'pixel_id', 'capi' => 'capi_token', 'tiktok' => 'tiktok_id', 'clarity' => 'clarity_id'];

    /** Event => [label, explanation, name in GA4, Tag Manager and Clarity, name at Meta, also sent by the server, name at TikTok] */
    public const EVENTS = [
        'page' => ['Page view', 'Every time a page is opened', 'page_view', 'PageView', false, 'Pageview'],
        'service' => ['Service page viewed', 'A visitor opens the page of one service', 'view_service', 'ViewContent', false, 'ViewContent'],
        'gallery' => ['Work photo opened', 'A visitor opens a large photo of your finished work', 'view_project', 'ViewContent', false, 'ViewContent'],
        'enquiry' => ['Enquiry form sent', 'The most important one: a new customer request', 'generate_lead', 'Lead', true, 'SubmitForm'],
        'appointment' => ['Appointment booked', 'The appointment form was sent', 'book_appointment', 'Schedule', true, 'Schedule'],
        'whatsapp' => ['WhatsApp button clicked', 'Any WhatsApp button or link', 'whatsapp_click', 'Contact', true, 'Contact'],
        'call' => ['Call button clicked', 'Any phone number or call button', 'call_click', 'Contact', true, 'Contact'],
        'email' => ['Email address clicked', 'The email link in the header, footer or contact page', 'email_click', 'Contact', true, 'Contact'],
        'search' => ['Search used', 'A visitor looks for something on the website', 'search', 'Search', false, 'Search'],
    ];

    public static function ready(string $tool): bool
    {
        return Settings::get(self::TOOLS[$tool]) !== '' && ($tool !== 'capi' || Settings::get('pixel_id') !== '');
    }

    public static function on(string $tool): bool
    {
        return self::ready($tool) && Settings::get("track_$tool") === '1';
    }

    public static function event(string $key): bool
    {
        return isset(self::EVENTS[$key]) && Settings::get("event_$key") === '1';
    }

    /** The names in the data layer => what they hold. Shown in the admin panel, for the person who sets up Tag Manager. */
    public const LAYER = [
        'page_type' => 'Kind of page: home, about, gallery, contact, quote, appointment, service, page, search, thank_you or not_found',
        'page_language' => 'Language of the page: en or ar',
        'service' => 'English name of the service, on service pages and in form events',
        'project' => 'English caption of the work photo, in view_project',
        'form_type' => 'Which form was sent: short, enquiry or appointment',
        'search_term' => 'What the visitor searched for',
        'event_id' => 'A number for each form or click. Use it as the event ID of a Meta tag, so that the Conversions API is not counted twice',
    ];

    /** What the data layer says about a page before anything happens on it. Never anything about the visitor. */
    public static function layer(array $meta): array
    {
        return array_filter(['page_type' => $meta['type'], 'page_language' => Lang::ar() ? 'ar' : 'en', 'service' => $meta['service_en'] ?? '']);
    }

    /** What the browser needs to know. Never the token. */
    public static function browser(array $now): array
    {
        $events = [];
        foreach (self::EVENTS as $k => $e) {
            if (self::event($k)) {
                $events[$k] = [$e[2], $e[3], $e[5]];
            }
        }
        return ['ga' => self::on('ga'), 'gtm' => self::on('gtm'), 'pixel' => self::on('pixel'), 'tiktok' => self::on('tiktok'), 'clarity' => self::on('clarity'), 'server' => self::on('capi'), 'events' => $events, 'now' => $now];
    }

    /** Tells Meta about an event straight from the server. The same id goes with the browser event, so Meta counts it once. */
    public static function server(string $key, string $id, string $url, array $data = []): void
    {
        if (self::on('capi') && self::event($key) && self::EVENTS[$key][4]) {
            [$ok, $text] = self::send(self::EVENTS[$key][3], $id, $url, $data);
            Settings::set('capi_last', ($ok ? 'ok' : 'error') . '|' . now() . '|' . $text);
        }
    }

    /** @return array{0:bool,1:string} did it arrive, and a plain explanation */
    public static function send(string $name, string $id, string $url, array $data = [], string $testCode = ''): array
    {
        $token = Config::decrypt(Settings::get('capi_token'));
        if ($token === '' || !function_exists('curl_init')) {
            return [false, $token === '' ? 'The access token is missing.' : 'This server cannot make connections (curl is off).'];
        }
        $cookie = static fn(string $n) => preg_match('/^fb\.\d\.\d+\.[\w\-.]{1,400}$/', $v = (string) ($_COOKIE[$n] ?? '')) ? $v : null;
        $event = ['event_name' => $name, 'event_time' => time(), 'event_id' => $id, 'action_source' => 'website', 'event_source_url' => $url,
            'user_data' => array_filter(['client_ip_address' => $_SERVER['REMOTE_ADDR'] ?? '', 'client_user_agent' => mb_scrub(mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500)), 'fbp' => $cookie('_fbp'), 'fbc' => $cookie('_fbc')])];
        if ($data = array_filter($data)) {
            $event['custom_data'] = $data;
        }
        $body = ['data' => [$event]] + ($testCode !== '' ? ['test_event_code' => $testCode] : []);
        $c = curl_init((Config::get('graph_url') ?: self::GRAPH) . Settings::get('pixel_id') . '/events');
        // The visitor waits for this, so it gives up quickly. The token travels in the header, where no log keeps it.
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $token],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => $testCode !== '' ? 10 : 3]);
        $raw = curl_exec($c);
        $code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
        curl_close($c);
        if ($raw === false) {
            return [false, 'Meta could not be reached.'];
        }
        $r = json_list((string) $raw);
        if ($code === 200 && ($r['events_received'] ?? 0) > 0) {
            return [true, 'Meta received the event.'];
        }
        $msg = is_string($r['error']['error_user_msg'] ?? null) ? $r['error']['error_user_msg'] : (string) ($r['error']['message'] ?? 'No clear answer (code ' . $code . ').');
        return [false, 'Meta said: ' . mb_substr(str_replace($token, '***', $msg), 0, 250)];
    }

    /** The address of the page a click came from, on this website only. */
    public static function pageUrl(string $path): string
    {
        return abs_url(preg_match('~^/(?![/\\\\])[\w\-/]{0,200}$~', $path) ? $path : '/');
    }
}

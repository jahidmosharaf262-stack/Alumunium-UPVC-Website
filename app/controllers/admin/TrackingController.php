<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\AdminController as A;
use App\Core\{Config, Fields, HttpError, Session};
use App\Models\{Settings, Tracking};

/** Tags & tracking: all codes, their switches and the events, on one page. Admin users only. */
final class TrackingController
{
    /** Tool => [name, what it is for, icon, colour, where to find the ID, boxes] */
    public const CARDS = [
        'pixel' => ['Meta Pixel', 'Shows Facebook and Instagram ads who visits your website and who becomes a customer.', 'pixel', 'blue', 'Meta Events Manager > Data sources > your pixel > Settings > Dataset ID.', [
            'pixel_id' => ['text', 'Meta Pixel ID', ['max' => 30, 'hint' => 'Numbers only, for example 123456789012345.']]]],
        'capi' => ['Conversions API (CAPI)', 'Your server tells Meta about new enquiries, appointments and clicks, also when the browser blocks the pixel. Nothing is counted twice.', 'server', 'indigo', 'Meta Events Manager > your pixel > Settings > Conversions API > Generate access token. It uses the Pixel ID above.', [
            'capi_token' => ['password', 'Access token', ['max' => 500, 'hint' => 'Saved in coded form and never shown again. Do not send it to anyone.']]]],
        'tiktok' => ['TikTok Pixel', 'Shows TikTok ads who visits your website and who becomes a customer.', 'play', 'pink', 'TikTok Ads Manager > Tools > Events > your web pixel. The Pixel ID is under its name.', [
            'tiktok_id' => ['text', 'TikTok Pixel ID', ['max' => 30, 'hint' => 'About 20 capital letters and numbers.']]]],
        'gtm' => ['Google Tag Manager', 'One container for all other tags, so you can add them without changing the website.', 'tag', 'teal', 'tagmanager.google.com > your container. The ID is at the top right.', [
            'gtm_id' => ['text', 'Container ID', ['max' => 30, 'hint' => 'Starts with GTM-']]]],
        'ga' => ['Google Analytics 4', 'How many people visit, where they come from and what they do.', 'chart', 'orange', 'analytics.google.com > Admin > Data streams > your website > Measurement ID.', [
            'ga_id' => ['text', 'Measurement ID', ['max' => 30, 'hint' => 'Starts with G-. Leave this empty if Google Analytics already runs inside your Tag Manager, or visits count twice.']]]],
        'clarity' => ['Microsoft Clarity', 'Free recordings and heatmaps: see where visitors click and where they stop.', 'eye', 'purple', 'clarity.microsoft.com > your project > Settings > Overview > Project ID.', [
            'clarity_id' => ['text', 'Project ID', ['max' => 20, 'hint' => 'Small letters and numbers, for example abcd1234ef.']]]],
    ];

    private const CHECK = ['ga_id' => '/^G-[A-Z0-9]{4,20}$/', 'gtm_id' => '/^GTM-[A-Z0-9]{4,20}$/', 'gsc_code' => '/^[\w\-=]{10,120}$/', 'pixel_id' => '/^\d{8,20}$/', 'tiktok_id' => '/^[A-Z0-9]{16,30}$/', 'clarity_id' => '/^[a-z0-9]{6,20}$/'];

    public function handle(string $action, bool $post): void
    {
        if ($action === 'test' && $post) {
            $this->test();
        }
        if (!in_array($action, ['', 'save'], true) || ($action === 'save') !== $post) {
            throw new HttpError('This admin page does not exist.', 404);
        }
        $fields = array_merge(...array_column(self::CARDS, 5)) + ['gsc_code' => ['text', 'Google Search Console code', ['max' => 400, 'hint' => 'Paste the code or the whole meta tag. It only proves to Google that the website is yours, and counts nothing.']]];
        $switches = [...array_map(static fn($t) => "track_$t", array_keys(Tracking::TOOLS)), ...array_map(static fn($e) => "event_$e", array_keys(Tracking::EVENTS))];
        $v = $err = [];
        foreach ([...array_keys($fields), ...$switches] as $k) {
            $v[$k] = Settings::get($k);
        }
        $saved = $v['capi_token'] !== '';
        if ($post) {
            [$new, $err] = Fields::read($fields, $_POST);
            if (preg_match('/content="([^"]+)"/', $new['gsc_code'], $m)) {
                $new['gsc_code'] = $m[1];
            }
            $new['ga_id'] = strtoupper($new['ga_id']);
            $new['gtm_id'] = strtoupper($new['gtm_id']);
            $new['tiktok_id'] = strtoupper($new['tiktok_id']);
            $new['clarity_id'] = strtolower($new['clarity_id']);
            foreach (self::CHECK as $k => $re) {
                if ($new[$k] !== '' && !preg_match($re, $new[$k])) {
                    $err[$k] ??= 'This code does not look right. Please copy it again.';
                }
            }
            if ($new['capi_token'] !== '' && !preg_match('/^[A-Za-z0-9_\-|]{40,500}$/', $new['capi_token'])) {
                $err['capi_token'] = 'This does not look like an access token. Please copy the whole token again.';
            }
            foreach ($switches as $k) {
                $new[$k] = ($_POST[$k] ?? '') === '1' ? '1' : '0';
            }
            $clear = isset($_POST['capi_token_clear']);
            if ($new['pixel_id'] === '' && ($new['capi_token'] !== '' || ($saved && !$clear))) {
                $err['pixel_id'] ??= 'The Conversions API needs the Pixel ID too.';
            }
            if (!$err) {
                if ($new['capi_token'] !== '') {
                    $new['capi_token'] = Config::encrypt($new['capi_token']);
                } elseif (!$clear) {
                    unset($new['capi_token']);
                }
                if (isset($new['capi_token'])) {
                    $new['capi_last'] = '';
                }
                Settings::setMany($new);
                activity('Changed tags and tracking');
                A::saved('Saved. The website uses the new tracking settings now.', '/admin/tracking');
            }
            http_response_code(422);
            $v = $new + $v;
        }
        $v['capi_token'] = '';
        A::page('tracking', 'Tags & tracking', ['v' => $v, 'errors' => $err, 'gsc' => $fields['gsc_code'], 'saved' => $saved, 'last' => array_pad(explode('|', Settings::get('capi_last'), 3), 3, '')]);
    }

    private function test(): void
    {
        $code = trim(is_string($_POST['code'] ?? null) ? $_POST['code'] : '');
        if (!Tracking::ready('capi')) {
            Session::flash('error', 'Please save your Pixel ID and access token first.');
        } elseif (!preg_match('/^[A-Za-z0-9]{4,30}$/', $code)) {
            Session::flash('error', 'Please copy the test code from Events Manager > Test events. It looks like TEST12345.');
        } else {
            [$ok, $text] = Tracking::send('Lead', bin2hex(random_bytes(12)), abs_url('/'), ['content_name' => 'Test from the admin panel'], $code);
            Session::flash($ok ? 'ok' : 'error', $ok ? 'It works. Meta received the test event. You see it in Events Manager > Test events.' : $text);
        }
        redirect('/admin/tracking');
    }
}

<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Lang;

/** The sections of the home page and the boxes admin shows for each one. */
final class Home
{
    private const ICONS = ['ruler' => 'Ruler', 'building' => 'Building', 'home' => 'House', 'tools' => 'Tools', 'clock' => 'Clock', 'palette' => 'Colours', 'saw' => 'Carpentry', 'pin' => 'Map pin', 'check' => 'Tick', 'chat' => 'Message', 'doc' => 'Document', 'phone' => 'Phone', 'calendar' => 'Calendar', 'users' => 'Team'];

    public const SECTIONS = [
        'hero' => ['name' => 'Hero slider', 'fields' => [], 'note' => 'The slides are changed in "Hero slides". There is nothing else to change here.'],
        'highlights' => ['name' => 'Highlights (fold-out boxes)', 'fields' => [
            'items' => ['repeat', 'Highlights', ['title' => ['text', 'Title'], 'text' => ['textarea', 'Text']]],
        ], 'note' => 'These boxes are always shown inside the Introduction.'],
        'intro' => ['name' => 'Introduction', 'fields' => [
            'heading' => ['text', 'Heading'],
            'html' => ['html', 'Text'],
            'image_id' => ['image', 'Photo'],
            'button_text' => ['text', 'Button text'],
            'button_url' => ['url', 'Button link'],
        ]],
        'services' => ['name' => 'Service cards', 'fields' => [
            'heading' => ['text', 'Heading'],
            'text' => ['textarea', 'Text'],
            'ids' => ['services', 'Services to show (tick them, then set the order)'],
        ]],
        'steps' => ['name' => 'How It Works', 'fields' => [
            'heading' => ['text', 'Heading'],
            'items' => ['repeat', 'Steps', ['icon' => ['icon', 'Icon', self::ICONS], 'title' => ['text', 'Step'], 'text' => ['textarea', 'Text']]],
        ], 'note' => 'These steps are also shown on every service page.'],
        'work' => ['name' => 'Our Work (photos)', 'fields' => [
            'heading' => ['text', 'Heading'],
            'text' => ['textarea', 'Text'],
            'photos' => ['images', 'Photos (six look best: two upright and four wide)'],
            'button_text' => ['text', 'Button text'],
            'button_url' => ['url', 'Button link'],
        ], 'note' => 'The names under the photos come from "Gallery".'],
        'why' => ['name' => 'Why Choose Us', 'fields' => [
            'heading' => ['text', 'Heading'],
            'items' => ['repeat', 'Facts', ['icon' => ['icon', 'Icon', self::ICONS], 'title' => ['text', 'Fact'], 'text' => ['text', 'Small text']]],
        ], 'note' => 'These facts are also shown on the About page.'],
        'testimonials' => ['name' => 'Testimonials', 'fields' => [
            'heading' => ['text', 'Heading'],
        ], 'note' => 'This section appears on the website only when at least one review is published in "Testimonials".'],
        'cta' => ['name' => 'Call-to-action banner', 'fields' => [
            'heading' => ['text', 'Heading'],
            'text' => ['textarea', 'Text'],
        ], 'note' => 'This banner is also shown on the other pages.'],
        'contact' => ['name' => 'Contact block and appointment form', 'fields' => [
            'heading' => ['text', 'Heading'],
            'text' => ['textarea', 'Text'],
            'form_heading' => ['text', 'Form heading'],
            'form_text' => ['text', 'Text under the form heading'],
        ]],
    ];

    private static ?array $rows = null;

    public static function all(): array
    {
        if (self::$rows === null) {
            self::$rows = [];
            foreach (DB::all('SELECT * FROM home_sections ORDER BY sort, id') as $r) {
                $r['data'] = Lang::row(json_list($r['data']));
                self::$rows[$r['skey']] = $r;
            }
        }
        return self::$rows;
    }

    public static function data(string $key): array
    {
        return self::all()[$key]['data'] ?? [];
    }

    /** Used by Preview: shows unsaved text without storing it. */
    public static function override(string $key, array $data): void
    {
        self::all();
        self::$rows[$key]['data'] = $data;
        self::$rows[$key]['visible'] = 1;
    }
}

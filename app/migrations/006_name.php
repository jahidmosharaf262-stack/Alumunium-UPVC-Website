<?php
declare(strict_types=1);

// The business name on the website is now Qatar Metal Glass, as on the logo.
use App\Core\Database as DB;

return [static function (): void {
    $columns = [
        'settings' => ['svalue'], 'home_sections' => ['data'], 'slides' => ['heading', 'text'], 'media' => ['alt'], 'gallery_items' => ['caption', 'alt'],
        'pages' => ['title', 'heading', 'intro', 'content', 'seo_title', 'seo_description'],
        'services' => ['title', 'heading', 'card_text', 'intro', 'works', 'benefits', 'faq', 'seo_title', 'seo_description'],
    ];
    foreach ($columns as $table => $list) {
        foreach ($list as $c) {
            DB::run("UPDATE $table SET $c=REPLACE($c, 'Doha Aluminium UPVC Work', 'Qatar Metal Glass') WHERE $c LIKE '%Doha Aluminium UPVC Work%'");
        }
    }
}];

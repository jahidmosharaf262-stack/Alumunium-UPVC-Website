<?php
// Describes every list in admin: which boxes it has and what the list shows.
// Field: name => [type, label, options]
use App\Core\Database as DB;

$drawings = require __DIR__ . '/drawings.php';
$status = ['published' => 'Published (visitors can see it)', 'draft' => 'Draft (hidden)'];
$choose = static fn(string $table, string $empty) => static fn() => ['' => $empty] + array_column(DB::all("SELECT id, name FROM $table ORDER BY sort, id"), 'name', 'id');

return [
    'services' => [
        'name' => 'Services', 'one' => 'service', 'title' => 'title', 'order' => 'sort', 'trash' => true, 'sortable' => true, 'preview' => true, 'slug' => true,
        'help' => 'A published service appears by itself in the menu, the service list, the form and the sitemap.',
        'links' => ['/admin/groups' => 'Menu groups'],
        'columns' => ['title' => 'Service', 'slug' => 'Address', 'status' => 'Status'],
        'fields' => [
            'title' => ['text', 'Service name', ['req' => true, 'max' => 150]],
            'slug' => ['slug', 'Web address', ['hint' => 'Leave empty to make it from the name. If you change it, the old address is redirected automatically.']],
            'status' => ['select', 'Status', ['options' => $status]],
            'group_id' => ['select', 'Menu group', ['options' => $choose('service_groups', 'No group'), 'null' => true]],
            'menu_label' => ['text', 'Short name for the menu', ['max' => 80, 'hint' => 'Leave empty to use the service name.']],
            'heading' => ['text', 'Main heading on the page', ['max' => 190]],
            'card_text' => ['textarea', 'One line for the service card', ['max' => 255]],
            'image_id' => ['image', 'Main photo'],
            'banner_id' => ['image', 'Photo behind the page heading', ['hint' => 'Shown darkened behind the heading. Without a photo the heading has a plain colour.']],
            'drawing' => ['select', 'Drawing shown when there is no photo', ['options' => $drawings]],
            'intro' => ['html', 'Introduction'],
            'works' => ['list', 'What we do', ['add' => 'Add a line']],
            'benefits' => ['repeat', 'Benefits', ['title' => ['text', 'Benefit'], 'text' => ['textarea', 'Explanation']]],
            'gallery' => ['images', 'Photos of this service (the samples come last, replace them with your own photos when you have them)'],
            'faq' => ['repeat', 'Questions and answers', ['q' => ['text', 'Question'], 'a' => ['textarea', 'Answer']]],
            'related' => ['services', 'Related services (tick three)'],
        ],
    ],
    'slides' => [
        'name' => 'Hero slides', 'one' => 'slide', 'title' => 'heading', 'order' => 'sort', 'trash' => true, 'sortable' => true, 'preview' => true,
        'help' => 'The first slide is the main heading of the home page.',
        'columns' => ['heading' => 'Heading', 'status' => 'Status'],
        'fields' => [
            'heading' => ['text', 'Heading', ['req' => true, 'max' => 190]],
            'text' => ['textarea', 'Text', ['max' => 500]],
            'image_id' => ['image', 'Photo', ['hint' => 'A wide photo works best, 1920 pixels or wider.']],
            'photos' => ['images', 'Or: two or three upright photos side by side, used instead of the photo above'],
            'banner' => ['checkbox', 'This photo is a finished banner with its own text. Show all of it and put the heading below.', ['off' => true]],
            'drawing' => ['select', 'Drawing shown when there is no photo', ['options' => ['hero-glass' => 'Glass wall and skyline', 'hero-kitchen' => 'Kitchen (wide)'] + $drawings]],
            'button1_text' => ['text', 'First button text', ['max' => 60]],
            'button1_url' => ['url', 'First button link'],
            'button2_text' => ['text', 'Second button text', ['max' => 60]],
            'button2_url' => ['url', 'Second button link'],
            'status' => ['select', 'Status', ['options' => $status]],
        ],
    ],
    'pages' => [
        'name' => 'Pages', 'one' => 'page', 'title' => 'title', 'order' => 'sort', 'trash' => true, 'preview' => true, 'slug' => true,
        'where' => "template<>'home'", 'help' => 'The home page is edited in "Home page". Phone numbers and other details are in "Settings". To put a new page in the menu, use "Menus".',
        'columns' => ['title' => 'Page', 'slug' => 'Address', 'status' => 'Status'],
        'fields' => [
            'title' => ['text', 'Page name', ['req' => true, 'max' => 150]],
            'slug' => ['slug', 'Web address', ['hint' => 'Leave empty to make it from the name. If you change it, the old address is redirected automatically.']],
            'status' => ['select', 'Status', ['options' => $status]],
            'heading' => ['text', 'Main heading on the page', ['max' => 190]],
            'intro' => ['textarea', 'Short text under the heading', ['max' => 400]],
            'image_id' => ['image', 'Photo'],
            'banner_id' => ['image', 'Photo behind the page heading', ['hint' => 'Shown darkened behind the heading. Without a photo the heading has a plain colour.']],
            'content' => ['html', 'Text'],
        ],
    ],
    'testimonials' => [
        'name' => 'Testimonials', 'one' => 'review', 'title' => 'name', 'order' => 'sort', 'trash' => true, 'sortable' => true, 'preview' => true, 'created' => true,
        'help' => 'Add only real reviews from your customers. The section appears on the home page when one review is published.',
        'columns' => ['name' => 'Customer', 'status' => 'Status'],
        'fields' => [
            'name' => ['text', 'Customer name', ['req' => true, 'max' => 120]],
            'detail' => ['text', 'Area or type of work', ['max' => 150]],
            'review' => ['textarea', 'Review', ['req' => true, 'max' => 2000]],
            'status' => ['select', 'Status', ['options' => array_reverse($status)]],
        ],
    ],
    'groups' => [
        'table' => 'service_groups', 'name' => 'Menu groups', 'one' => 'group', 'title' => 'name', 'order' => 'sort', 'sortable' => true, 'parent' => ['/admin/services', 'Services'],
        'help' => 'The headings inside the Services dropdown. Services in a deleted group stay on the website under "Other services".',
        'columns' => ['name' => 'Group'],
        'fields' => ['name' => ['text', 'Group name', ['req' => true, 'max' => 120]]],
    ],
    'categories' => [
        'table' => 'gallery_categories', 'name' => 'Gallery categories', 'one' => 'category', 'title' => 'name', 'order' => 'sort', 'sortable' => true, 'parent' => ['/admin/gallery', 'Gallery'],
        'help' => 'These are the filter buttons on the gallery page.',
        'columns' => ['name' => 'Category'],
        'fields' => ['name' => ['text', 'Category name', ['req' => true, 'max' => 80]], 'drawing' => ['select', 'Drawing shown when there are no photos', ['options' => $drawings]]],
    ],
    'photos' => [
        'table' => 'gallery_items', 'name' => 'Gallery', 'one' => 'photo', 'title' => 'caption', 'order' => 'sort', 'trash' => true, 'sortable' => true, 'parent' => ['/admin/gallery', 'Gallery'], 'nolist' => '/admin/gallery', 'nonew' => true,
        'columns' => ['caption' => 'Caption'],
        'fields' => [
            'media_id' => ['image', 'Photo', ['req' => true]],
            'category_id' => ['select', 'Category', ['options' => $choose('gallery_categories', 'No category'), 'null' => true]],
            'caption' => ['text', 'Caption', ['max' => 190]],
            'alt' => ['text', 'Description of the photo', ['max' => 255, 'hint' => 'For Google and for people who cannot see the photo. Example: White aluminium kitchen with glass doors.']],
        ],
    ],
    'menus' => [
        'table' => 'menu_items', 'name' => 'Menus', 'one' => 'menu link', 'title' => 'label', 'order' => 'location, sort', 'sortable' => true, 'group' => 'location', 'groups' => App\Models\Menus::PLACES,
        'help' => 'The services in the dropdown come from "Services". Change their order there, and the headings in "Menu groups".',
        'links' => ['/admin/groups' => 'Menu groups'],
        'columns' => ['label' => 'Text', 'url' => 'Link', 'visible' => 'Shown'],
        'fields' => [
            'label' => ['text', 'Text', ['req' => true, 'max' => 80]],
            'url' => ['url', 'Link'],
            'location' => ['select', 'Place', ['options' => App\Models\Menus::PLACES]],
            'kind' => ['select', 'Type', ['options' => ['link' => 'Normal link', 'button' => 'Button', 'services' => 'Services dropdown']]],
            'visible' => ['checkbox', 'Show this link'],
        ],
    ],
    'redirects' => [
        'name' => 'URL redirects', 'one' => 'redirect', 'title' => 'from_path', 'order' => 'id DESC', 'admin' => true, 'parent' => ['/admin/seo', 'SEO'], 'created' => true,
        'help' => 'Visitors who open the old address are sent to the new one. Redirects are also made automatically when you change an address.',
        'columns' => ['from_path' => 'Old address', 'to_path' => 'New address'],
        'fields' => [
            'from_path' => ['path', 'Old address', ['req' => true, 'hint' => 'Example: /old-page']],
            'to_path' => ['url', 'New address', ['req' => true, 'hint' => 'Example: /contact-us, or whatsapp or call']],
        ],
    ],
];

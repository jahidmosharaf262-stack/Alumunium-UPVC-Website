<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\{AdminController as A, PublicController};
use App\Core\Database as DB;
use App\Core\{Fields, HttpError, Lang};
use App\Models\{Home, Pages};

final class HomeController
{
    public function handle(string $action, string $key, bool $post): void
    {
        if ($action === '' && !$post) {
            A::page('home', 'Home page', ['sections' => Home::all()]);
            return;
        }
        if ($action === 'order' && $post) {
            foreach (array_values((array) ($_POST['ids'] ?? [])) as $i => $id) {
                DB::update('home_sections', ['sort' => $i + 1], (int) $id);
            }
            A::json(['ok' => true]);
        }
        $s = Home::all()[$key] ?? throw new HttpError('This section does not exist.', 404);
        $def = Home::SECTIONS[$key];
        if ($action === 'toggle' && $post) {
            DB::update('home_sections', ['visible' => $s['visible'] ? 0 : 1], (int) $s['id']);
            activity(($s['visible'] ? 'Hid' : 'Showed') . ' home page section: ' . $def['name']);
            A::saved('"' . $def['name'] . '" is now ' . ($s['visible'] ? 'hidden.' : 'shown.'), '/admin/home');
        }
        if ($action === 'edit' && !$post) {
            $this->form($key, $def, $s['data'], []);
            return;
        }
        if ($post && in_array($action, ['save', 'preview'], true)) {
            [$v, $err] = Fields::read($def['fields'], $_POST);
            if ($action === 'preview') {
                $GLOBALS['preview'] = [];
                Home::override($key, $v);
                echo PublicController::renderPage((array) Pages::byTemplate('home'), true);
                return;
            }
            if ($err) {
                http_response_code(422);
                $this->form($key, $def, $v, $err);
                return;
            }
            DB::update('home_sections', ['data' => (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)], (int) $s['id']);
            Lang::carry($s['data'], $v);
            activity('Changed home page section: ' . $def['name']);
            A::saved('Saved. The website is up to date.', '/admin/home/edit/' . $key);
        }
        throw new HttpError('This admin page does not exist.', 404);
    }

    private function form(string $key, array $def, array $v, array $errors): void
    {
        A::page('edit', $def['name'], ['r' => ['fields' => $def['fields'], 'one' => 'section', 'help' => $def['note'] ?? '', 'preview' => true, 'parent' => ['/admin/home', 'Home page']],
            'key' => 'home', 'v' => $v, 'id' => $key, 'errors' => $errors, 'back' => '/admin/home']);
    }
}

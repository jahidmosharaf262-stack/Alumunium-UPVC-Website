<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\{AdminController as A, PublicController};
use App\Core\Database as DB;
use App\Core\{Fields, HttpError, Lang, Session};
use App\Models\{Pages};

/** List, add, edit, order, preview and delete for everything described in config/resources.php. */
final class ResourceController
{
    private string $table;

    public function __construct(private string $key, private array $r)
    {
        $this->table = $r['table'] ?? $key;
    }

    public function handle(string $action, int $id, bool $post): void
    {
        match (true) {
            $action === '' && !$post => $this->index(),
            $action === 'new' && !$post && empty($this->r['nonew']) => $this->form($this->blank(), 0),
            $action === 'edit' && !$post => $this->form(Fields::fromRow($this->r['fields'], $this->row($id)), $id),
            $action === 'save' && $post => $this->save($id),
            $action === 'preview' && $post && !empty($this->r['preview']) => $this->preview($id),
            $action === 'delete' && $post => $this->delete($id),
            $action === 'order' && $post && !empty($this->r['sortable']) => $this->order(),
            default => throw new HttpError('This admin page does not exist.', 404),
        };
    }

    private function back(): string
    {
        return $this->r['nolist'] ?? '/admin/' . $this->key;
    }

    private function row(int $id): array
    {
        $r = DB::find($this->table, $id);
        if (!$r || !empty($r['deleted_at']) || ($r['template'] ?? '') === 'home') {
            throw new HttpError('This item does not exist any more. It may be in the trash.', 404);
        }
        return $r;
    }

    private function blank(): array
    {
        $b = [];
        foreach ($this->r['fields'] as $n => $f) {
            $b[$n] = match ($f[0]) {
                'list', 'repeat', 'images', 'services' => [],
                'checkbox' => empty($f[2]['off']) ? 1 : 0,
                'select' => array_key_first(is_callable($f[2]['options']) ? $f[2]['options']() : $f[2]['options']),
                default => '',
            };
        }
        $g = $this->r['group'] ?? '';
        if ($g && isset($this->r['groups'][$_GET['in'] ?? ''])) {
            $b[$g] = $_GET['in'];
        }
        return $b;
    }

    private function index(): void
    {
        if (isset($this->r['nolist'])) {
            redirect($this->r['nolist']);
        }
        $where = array_filter([!empty($this->r['trash']) ? 'deleted_at IS NULL' : '', $this->r['where'] ?? '']);
        $order = $this->key === 'services' ? 'sort, id' : $this->r['order'];
        $rows = DB::all("SELECT * FROM `$this->table`" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY $order");
        A::page('list', $this->r['name'], ['r' => $this->r, 'key' => $this->key, 'rows' => $rows]);
    }

    private function form(array $v, int $id, array $errors = []): void
    {
        $r = $this->r;
        if (!empty($v['is_system']) && $this->key === 'pages') {
            unset($r['fields']['status']);
            if (in_array($v['template'], ['gallery', 'contact', 'quote', 'appointment'], true)) {
                unset($r['fields']['image_id']);
            }
        }
        A::page('edit', ($id ? 'Edit ' : 'Add a ') . $r['one'], ['r' => $r, 'key' => $this->key, 'v' => $v, 'id' => $id, 'errors' => $errors, 'back' => $this->back()]);
    }

    /** @return array{0:array,1:array} */
    private function read(int $id, array $old): array
    {
        [$v, $err] = Fields::read($this->r['fields'], $_POST);
        if ($old['is_system'] ?? 0) {
            $v['status'] = 'published';
        }
        if (!empty($this->r['slug'])) {
            $v['slug'] = $v['slug'] !== '' ? $v['slug'] : slugify($v['title']);
            if ($v['slug'] === '' && !isset($err['title'])) {
                $err['slug'] = 'Please enter a web address with English letters or numbers.';
            } elseif ($v['slug'] !== '' && Pages::slugTaken($v['slug'], $this->table, $id)) {
                $err['slug'] = 'This address is already used by another page. Please choose a different one.';
            }
        }
        if ($this->key === 'redirects' && !$err) {
            $first = mb_strtolower(explode('/', $v['from_path'])[1]);
            if ($first === 'ar') {
                $err['from_path'] = 'Please leave out /ar. One redirect works for English and Arabic.';
            } elseif (in_array($first, Pages::RESERVED, true)) {
                $err['from_path'] = 'This address belongs to the website itself, so it cannot be redirected.';
            } elseif (self::place($v['from_path']) === self::place($v['to_path'])) {
                $err['to_path'] = 'The two addresses are the same.';
            } elseif (self::circle($v['from_path'], $v['to_path'], $id)) {
                $err['to_path'] = 'The new address is itself sent back to the old address, so the page would never open. Please choose a different one.';
            } elseif (DB::val('SELECT id FROM redirects WHERE from_path=? AND id<>?', [$v['from_path'], $id])) {
                $err['from_path'] = 'There is already a redirect for this address.';
            } elseif (Pages::bySlug(ltrim($v['from_path'], '/')) || \App\Models\Services::bySlug(ltrim($v['from_path'], '/'))) {
                $err['from_path'] = 'A page with this address exists, so it cannot be redirected.';
            }
        }
        if ($this->key === 'menus' && $v['kind'] !== 'services' && $v['url'] === '') {
            $err['url'] = 'Please enter a link, for example /about.';
        }
        return [$v, $err];
    }

    /** An address of this website in one way of writing: without domain, /ar, ?, # and a slash at the end. Empty for other websites. */
    private static function place(string $url): string
    {
        if (in_array(strtolower($url), ['whatsapp', 'call'], true)) {
            return '';
        }
        $p = parse_url($url);
        $own = static fn(string $host) => preg_replace('/^www\./', '', strtolower($host));
        if (!$p || (isset($p['scheme']) && !isset($p['host'])) || (isset($p['host']) && $own($p['host']) !== $own((string) parse_url(setting('site_url'), PHP_URL_HOST)))) {
            return '';
        }
        return '/' . trim((string) preg_replace('~^/ar(?=/|$)~', '', mb_strtolower(rtrim($p['path'] ?? '/', '/'))), '/');
    }

    /** True when the redirects that already exist lead from the new address back to the old one. */
    private static function circle(string $from, string $to, int $id): bool
    {
        $next = [];
        foreach (DB::all('SELECT from_path, to_path FROM redirects WHERE id<>?', [$id]) as $r) {
            $next[self::place($r['from_path'])] = self::place($r['to_path']);
        }
        $next[self::place($from)] = self::place($to);
        $seen = [];
        for ($at = self::place($from); $at !== '' && isset($next[$at]); $at = $next[$at]) {
            if (isset($seen[$at])) {
                return true;
            }
            $seen[$at] = true;
        }
        return false;
    }

    private function save(int $id): void
    {
        $old = $id ? $this->row($id) : [];
        [$v, $err] = $this->read($id, $old);
        if ($err) {
            http_response_code(422);
            $this->form($v + $old, $id, $err);
            return;
        }
        $row = Fields::toRow($v);
        $has = array_flip(array_column(DB::all("SHOW COLUMNS FROM `$this->table`"), 'Field'));
        if (isset($has['updated_at'])) {
            $row['updated_at'] = now();
        }
        if ($id) {
            DB::update($this->table, $row, $id);
            Lang::carry(array_intersect_key($old, $v), $v);
            if (isset($v['slug'], $old['slug']) && $v['slug'] !== $old['slug']) {
                Pages::moved($old['slug'], $v['slug']);
            }
        } else {
            if (isset($has['created_at'])) {
                $row['created_at'] = now();
            }
            if (isset($has['sort'])) {
                $row['sort'] = DB::nextSort($this->table);
            }
            $id = DB::insert($this->table, $row);
            if (isset($v['slug'])) {
                DB::run('DELETE FROM redirects WHERE from_path=?', ['/' . $v['slug']]);
            }
        }
        activity(($old ? 'Changed ' : 'Added ') . $this->r['one'] . ': ' . $v[$this->r['title']]);
        A::saved('Saved. The website is up to date.', isset($this->r['nolist']) || count($this->r['fields']) < 4 ? $this->back() : '/admin/' . $this->key . '/edit/' . $id);
    }

    private function preview(int $id): void
    {
        $old = $id ? $this->row($id) : [];
        [$v] = $this->read($id, $old);
        $row = Fields::toRow($v) + $old + ['id' => 0, 'seo_title' => '', 'seo_description' => '', 'seo_image_id' => null, 'noindex' => 1, 'template' => 'page', 'heading' => '', 'intro' => ''];
        $GLOBALS['preview'] = [];
        if ($this->key === 'services') {
            echo PublicController::renderService($row, true);
            return;
        }
        if ($this->key === 'pages') {
            echo PublicController::renderPage($row, true);
            return;
        }
        if ($this->key === 'slides') {
            $GLOBALS['preview']['hero'] = ['slides' => [$row]];
        } else {
            $GLOBALS['preview']['testimonials'] = ['rows' => [$row]];
        }
        echo PublicController::renderPage((array) Pages::byTemplate('home'), true);
    }

    private function delete(int $id): void
    {
        $row = $this->row($id);
        if (!empty($row['is_system'])) {
            throw new HttpError('This page is part of the website and cannot be deleted.', 403);
        }
        if (!empty($this->r['trash'])) {
            DB::update($this->table, ['deleted_at' => now()], $id);
            $msg = 'Moved to the trash. You can restore it for 30 days.';
        } else {
            DB::delete($this->table, $id);
            if ($this->key === 'groups') {
                DB::run('UPDATE services SET group_id=NULL WHERE group_id=?', [$id]);
            } elseif ($this->key === 'categories') {
                DB::run('UPDATE gallery_items SET category_id=NULL WHERE category_id=?', [$id]);
            }
            $msg = 'Deleted.';
        }
        activity('Deleted ' . $this->r['one'] . ': ' . $row[$this->r['title']]);
        A::saved($msg, $this->back());
    }

    private function order(): void
    {
        foreach (array_values((array) ($_POST['ids'] ?? [])) as $i => $id) {
            DB::update($this->table, ['sort' => $i + 1], (int) $id);
        }
        A::json(['ok' => true]);
    }
}

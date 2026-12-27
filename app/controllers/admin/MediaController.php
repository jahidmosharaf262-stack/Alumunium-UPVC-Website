<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\AdminController as A;
use App\Core\Database as DB;
use App\Core\{HttpError, Session};
use App\Models\{Media, UserError};

/** Media library and the gallery upload page. */
final class MediaController
{
    private const PER_PAGE = 48;

    public function handle(string $section, string $action, int $id, bool $post): void
    {
        if ($section === 'gallery') {
            match (true) {
                $action === '' && !$post => $this->gallery(),
                $action === 'upload' && $post => $this->upload(true),
                default => throw new HttpError('This admin page does not exist.', 404),
            };
            return;
        }
        match (true) {
            $action === '' && !$post => $this->index(),
            $action === 'list' && !$post => $this->jsonList(),
            $action === 'edit' && !$post => A::page('media-edit', 'Picture', ['m' => $m = $this->row($id), 'usage' => Media::usage($id)]),
            $action === 'upload' && $post => $this->upload(false),
            $action === 'save' && $post => $this->save($id),
            $action === 'replace' && $post => $this->replace($id),
            $action === 'delete' && $post => $this->delete($id),
            default => throw new HttpError('This admin page does not exist.', 404),
        };
    }

    private function row(int $id): array
    {
        return Media::get($id) ?? throw new HttpError('This picture does not exist any more. It may be in the trash.', 404);
    }

    private function search(): array
    {
        $q = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $w = 'deleted_at IS NULL AND (original_name LIKE ? OR alt LIKE ?)';
        $total = (int) DB::val("SELECT COUNT(*) FROM media WHERE $w", [$like, $like]);
        $rows = DB::all("SELECT * FROM media WHERE $w ORDER BY id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . ($page - 1) * self::PER_PAGE, [$like, $like]);
        return ['q' => $q, 'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE)), 'total' => $total, 'rows' => $rows];
    }

    private function index(): void
    {
        A::page('media', 'Media library', $this->search());
    }

    private function jsonList(): void
    {
        $s = $this->search();
        A::json(['pages' => $s['pages'], 'page' => $s['page'], 'items' => array_map([$this, 'item'], $s['rows'])]);
    }

    private function item(array $m): array
    {
        return ['id' => (int) $m['id'], 'thumb' => Media::thumb($m), 'name' => $m['alt'] ?: $m['original_name']];
    }

    private function gallery(): void
    {
        $cats = DB::all('SELECT c.*, (SELECT COUNT(*) FROM gallery_items g WHERE g.category_id=c.id AND g.deleted_at IS NULL) AS n FROM gallery_categories c ORDER BY sort, id');
        $cat = (int) ($_GET['category'] ?? 0);
        $items = DB::all('SELECT g.*, c.name AS category FROM gallery_items g LEFT JOIN gallery_categories c ON c.id=g.category_id WHERE g.deleted_at IS NULL' . ($cat ? ' AND g.category_id=?' : '') . ' ORDER BY g.sort, g.id', $cat ? [$cat] : []);
        A::page('gallery', 'Gallery', compact('cats', 'cat', 'items'));
    }

    /** One picture per request. The page sends many pictures one after another. */
    private function upload(bool $gallery): void
    {
        $f = $_FILES['file'] ?? null;
        if (!$f || is_array($f['name'])) {
            A::json(['error' => 'Please choose a picture.'], 422);
        }
        try {
            $cat = $gallery ? DB::find('gallery_categories', (int) ($_POST['category'] ?? 0)) : null;
            $id = Media::upload($f, $cat ? $cat['name'] . ' work in Qatar' : '');
        } catch (UserError $e) {
            A::json(['error' => $e->getMessage()], 422);
        }
        $m = (array) Media::get($id);
        if ($gallery) {
            DB::insert('gallery_items', ['media_id' => $id, 'category_id' => $cat['id'] ?? null, 'caption' => $cat['name'] ?? '', 'alt' => '', 'sort' => DB::nextSort('gallery_items'), 'created_at' => now()]);
        }
        activity(($gallery ? 'Added gallery photo: ' : 'Uploaded picture: ') . $m['original_name']);
        A::json($this->item($m));
    }

    private function save(int $id): void
    {
        $this->row($id);
        DB::update('media', ['alt' => mb_substr(trim((string) ($_POST['alt'] ?? '')), 0, 255)], $id);
        A::saved('Saved.', "/admin/media/edit/$id");
    }

    private function replace(int $id): void
    {
        $m = $this->row($id);
        try {
            Media::replace($m, $_FILES['file'] ?? ['name' => 'The file', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0, 'tmp_name' => '']);
            activity('Replaced picture: ' . $m['original_name']);
            Session::flash('ok', 'The picture was replaced everywhere it is used.');
        } catch (UserError $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect("/admin/media/edit/$id");
    }

    private function delete(int $id): void
    {
        $m = $this->row($id);
        DB::update('media', ['deleted_at' => now()], $id);
        activity('Deleted picture: ' . $m['original_name']);
        A::saved('Moved to the trash. You can restore it for 30 days.', '/admin/media');
    }
}

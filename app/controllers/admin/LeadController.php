<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\AdminController as A;
use App\Core\Database as DB;
use App\Core\{Auth, HttpError};

/** Enquiries and appointments. */
final class LeadController
{
    public const STATUS = ['enquiries' => ['New', 'Contacted', 'Quoted', 'Won', 'Lost'], 'appointments' => ['Pending', 'Confirmed', 'Completed', 'Cancelled']];
    private const PER_PAGE = 25;

    public function __construct(private string $t)
    {
    }

    public function handle(string $action, int $id, bool $post): void
    {
        match (true) {
            $action === '' && !$post => $this->index(),
            $action === 'export' && !$post => $this->export(),
            $action === 'view' && !$post => $this->view($id),
            $action === 'status' && $post => $this->status($id),
            $action === 'note' && $post => $this->note($id),
            $action === 'delete' && $post => $this->delete($id),
            default => throw new HttpError('This admin page does not exist.', 404),
        };
    }

    /** @return array{0:string,1:array,2:array} */
    private function filter(): array
    {
        $get = static fn(string $k) => trim(is_string($_GET[$k] ?? null) ? $_GET[$k] : '');
        $f = ['q' => $get('q'), 'status' => $get('status'), 'service' => $get('service'), 'received' => $get('received') === 'month' ? 'month' : '', 'from' => $get('from'), 'to' => $get('to')];
        $w = ['deleted_at IS NULL'];
        $p = [];
        if ($f['q'] !== '') {
            $w[] = '(name LIKE ? OR phone LIKE ? OR location LIKE ? OR message LIKE ? OR service_name LIKE ?)';
            $p = array_fill(0, 5, '%' . addcslashes($f['q'], '%_\\') . '%');
        }
        if (in_array($f['status'], self::STATUS[$this->t], true)) {
            $w[] = 'status=?';
            $p[] = $f['status'];
        }
        if ($f['service'] !== '') {
            $w[] = 'service_name=?';
            $p[] = $f['service'];
        }
        if ($f['received'] !== '') {
            $w[] = 'created_at>=?';
            $p[] = date('Y-m-01');
        }
        $col = $this->t === 'appointments' ? 'COALESCE(preferred_date, DATE(created_at))' : 'DATE(created_at)';
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            if (preg_match('/^\d{4}-\d\d-\d\d$/', $f[$k])) {
                $w[] = "$col $op ?";
                $p[] = $f[$k];
            }
        }
        return [implode(' AND ', $w), $p, $f];
    }

    private function index(): void
    {
        [$w, $p, $f] = $this->filter();
        $total = (int) DB::val("SELECT COUNT(*) FROM `$this->t` WHERE $w", $p);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
        $rows = DB::all("SELECT * FROM `$this->t` WHERE $w ORDER BY id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . ($page - 1) * self::PER_PAGE, $p);
        $services = array_column(DB::all("SELECT DISTINCT service_name FROM `$this->t` WHERE service_name<>'' AND deleted_at IS NULL ORDER BY service_name"), 'service_name');
        A::page('leads', ucfirst($this->t), ['t' => $this->t, 'statuses' => self::STATUS[$this->t]] + compact('rows', 'total', 'pages', 'page', 'f', 'services'));
    }

    private function row(int $id): array
    {
        return DB::one("SELECT * FROM `$this->t` WHERE id=? AND deleted_at IS NULL", [$id]) ?? throw new HttpError('This request does not exist any more. It may be in the trash.', 404);
    }

    private function view(int $id): void
    {
        $r = $this->row($id);
        A::page('lead', ($this->t === 'enquiries' ? 'Enquiry from ' : 'Appointment for ') . $r['name'], ['t' => $this->t, 'l' => $r, 'statuses' => self::STATUS[$this->t],
            'notes' => DB::all('SELECT * FROM notes WHERE kind=? AND ref_id=? ORDER BY id DESC', [$this->t, $id])]);
    }

    private function status(int $id): void
    {
        $r = $this->row($id);
        $s = $_POST['status'] ?? '';
        if (!in_array($s, self::STATUS[$this->t], true)) {
            throw new HttpError('This status does not exist.', 400);
        }
        DB::update($this->t, ['status' => $s], $id);
        activity("Set {$r['name']} to $s");
        A::saved("Status changed to $s.", "/admin/$this->t/view/$id");
    }

    private function note(int $id): void
    {
        $this->row($id);
        $n = trim((string) ($_POST['note'] ?? ''));
        if ($n !== '') {
            DB::insert('notes', ['kind' => $this->t, 'ref_id' => $id, 'user_name' => Auth::user()['name'], 'note' => mb_substr($n, 0, 3000), 'created_at' => now()]);
        }
        A::saved($n === '' ? 'The note was empty, so nothing was saved.' : 'Note saved.', "/admin/$this->t/view/$id");
    }

    private function delete(int $id): void
    {
        $r = $this->row($id);
        DB::update($this->t, ['deleted_at' => now()], $id);
        activity('Deleted request from ' . $r['name']);
        A::saved('Moved to the trash. You can restore it for 30 days.', "/admin/$this->t");
    }

    private function export(): void
    {
        [$w, $p] = $this->filter();
        $cols = $this->t === 'enquiries'
            ? ['created_at' => 'Received', 'status' => 'Status', 'name' => 'Name', 'phone' => 'Contact number', 'location' => 'Location', 'service_name' => 'Work type', 'message' => 'Message', 'source_url' => 'Page']
            : ['preferred_date' => 'Date', 'preferred_time' => 'Time', 'status' => 'Status', 'name' => 'Name', 'phone' => 'Contact number', 'location' => 'Location', 'service_name' => 'Service', 'message' => 'Message', 'created_at' => 'Received'];
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $this->t . '-' . date('Y-m-d') . '.csv"');
        $o = fopen('php://output', 'w');
        fwrite($o, "\xEF\xBB\xBF");
        fputcsv($o, $cols);
        // A leading apostrophe stops Excel from running text such as "=..." as a formula.
        $safe = static fn($x) => preg_match('/^[=+\-@\t]/', (string) $x) ? "'" . $x : $x;
        foreach (DB::run("SELECT * FROM `$this->t` WHERE $w ORDER BY id DESC", $p) as $r) {
            fputcsv($o, array_map(static fn($c) => $safe($r[$c]), array_keys($cols)));
        }
        fclose($o);
        activity("Exported $this->t");
    }
}

<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\AdminController as A;
use App\Core\Database as DB;
use App\Core\{Auth, HttpError, Session};
use App\Models\{Media, Pages};

/** Users, Backup and Trash. */
final class SystemController
{
    private const TRASH = ['services' => ['Service', 'title'], 'pages' => ['Page', 'title'], 'slides' => ['Hero slide', 'heading'], 'gallery_items' => ['Gallery photo', 'caption'], 'testimonials' => ['Review', 'name'],
        'media' => ['Picture', 'original_name'], 'enquiries' => ['Enquiry', 'name'], 'appointments' => ['Appointment', 'name']];

    public function handle(string $section, string $action, string $id, bool $post): void
    {
        match ($section) {
            'users' => $this->users($action, (int) $id, $post),
            'backup' => $this->backup($action, $post),
            default => $this->trash($action, $id, $post),
        };
    }

    private function users(string $action, int $id, bool $post): void
    {
        if ($action === '' && !$post) {
            A::page('users', 'Users', ['rows' => DB::all('SELECT * FROM users ORDER BY name')]);
            return;
        }
        $u = $id ? (DB::find('users', $id) ?? throw new HttpError('This user does not exist.', 404)) : ['name' => '', 'email' => '', 'username' => '', 'role' => 'editor', 'active' => 1];
        $me = $id === (int) Auth::user()['id'];
        $lastAdmin = $id && $u['role'] === 'admin' && $u['active'] && (int) DB::val("SELECT COUNT(*) FROM users WHERE role='admin' AND active=1") < 2;
        if ($action === 'delete' && $post) {
            if ($me || $lastAdmin) {
                Session::flash('error', $me ? 'You cannot delete your own account.' : 'This is the last Admin user, so it cannot be deleted.');
                redirect('/admin/users');
            }
            DB::delete('users', $id);
            activity('Deleted user: ' . $u['name']);
            A::saved('The user was deleted.', '/admin/users');
        }
        $err = [];
        if ($action === 'save' && $post) {
            $v = ['name' => mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120), 'email' => mb_strtolower(trim((string) ($_POST['email'] ?? ''))), 'username' => mb_strtolower(trim((string) ($_POST['username'] ?? ''))),
                'role' => ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'editor', 'active' => isset($_POST['active']) ? 1 : 0];
            if ($me || $lastAdmin) {
                [$v['role'], $v['active']] = [$u['role'], 1];
            }
            $err = self::checkUser($v, $id);
            $p = (string) ($_POST['password'] ?? '');
            if ((!$id || $p !== '') && $x = Auth::passwordProblem($p, (string) ($_POST['password2'] ?? ''))) {
                $err['password'] = $x;
            }
            if (!$err) {
                if ($id) {
                    DB::update('users', $v, $id);
                    if ($p !== '') {
                        Auth::setPassword($id, $p);
                        if ($me) {
                            Auth::login((array) DB::find('users', $id));
                        }
                    }
                } else {
                    DB::insert('users', $v + ['password_hash' => password_hash($p, PASSWORD_DEFAULT), 'created_at' => now()]);
                }
                activity(($id ? 'Changed user: ' : 'Added user: ') . $v['name']);
                A::saved('The user was saved.', '/admin/users');
            }
            http_response_code(422);
            $u = $v + $u;
        } elseif (!in_array($action, ['new', 'edit'], true) || $post) {
            throw new HttpError('This admin page does not exist.', 404);
        }
        A::page('user', $id ? 'Edit user' : 'Add a user', ['u' => $u, 'id' => $id, 'errors' => $err, 'locked' => $me || $lastAdmin]);
    }

    public static function checkUser(array $v, int $id): array
    {
        $err = [];
        if ($v['name'] === '') {
            $err['name'] = 'Please enter a name.';
        }
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            $err['email'] = 'Please enter a correct email address.';
        } elseif (DB::val('SELECT id FROM users WHERE email=? AND id<>?', [$v['email'], $id])) {
            $err['email'] = 'Another user already has this email.';
        }
        if (isset($v['username'])) {
            if (!preg_match('/^[a-z0-9._\-]{3,60}$/', $v['username'])) {
                $err['username'] = 'Use 3 or more letters or numbers, without spaces.';
            } elseif (DB::val('SELECT id FROM users WHERE username=? AND id<>?', [$v['username'], $id])) {
                $err['username'] = 'Another user already has this username.';
            }
        }
        return $err;
    }

    private function backup(string $action, bool $post): void
    {
        if ($action === '' && !$post) {
            A::page('backup', 'Backup', ['bytes' => array_sum(array_map('filesize', glob(Media::dir() . '/*.*') ?: []))]);
            return;
        }
        if (!$post || !in_array($action, ['database', 'images'], true)) {
            throw new HttpError('This admin page does not exist.', 404);
        }
        @set_time_limit(0);
        activity('Downloaded a backup: ' . $action);
        $name = 'backup-' . $action . '-' . date('Y-m-d-Hi');
        $tmp = STORAGE . '/backups/' . bin2hex(random_bytes(12)) . '.tmp';
        register_shutdown_function(static fn() => @unlink($tmp));
        if ($action === 'database') {
            $h = fopen($tmp, 'wb');
            fwrite($h, "-- Database backup, " . now() . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
            foreach (DB::run('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN) as $t) {
                fwrite($h, "\nDROP TABLE IF EXISTS `$t`;\n" . DB::run("SHOW CREATE TABLE `$t`")->fetch(\PDO::FETCH_NUM)[1] . ";\n");
                if (in_array($t, ['login_attempts', 'rate_limits', 'password_resets'], true)) {
                    continue;
                }
                foreach (DB::run("SELECT * FROM `$t`") as $r) {
                    fwrite($h, "INSERT INTO `$t` VALUES (" . implode(',', array_map(static fn($x) => $x === null ? 'NULL' : DB::pdo()->quote((string) $x), $r)) . ");\n");
                }
            }
            fwrite($h, "\nSET FOREIGN_KEY_CHECKS=1;\n");
            fclose($h);
            [$type, $name] = ['application/sql', "$name.sql"];
        } else {
            $zip = new \ZipArchive();
            $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            $zip->addFromString('READ-ME.txt', "Pictures of the website. Put them back in public_html/uploads.\n");
            foreach (glob(Media::dir() . '/*.{webp,ico}', GLOB_BRACE) ?: [] as $f) {
                $zip->addFile($f, 'uploads/' . basename($f));
            }
            $zip->close();
            [$type, $name] = ['application/zip', "$name.zip"];
        }
        header("Content-Type: $type");
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($tmp));
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        readfile($tmp);
        exit;
    }

    private function trash(string $action, string $id, bool $post): void
    {
        self::purge();
        if ($action === '' && !$post) {
            $rows = [];
            foreach (self::TRASH as $t => [$label, $col]) {
                foreach (DB::all("SELECT id, `$col` AS name, deleted_at FROM `$t` WHERE deleted_at IS NOT NULL") as $r) {
                    $rows[] = $r + ['table' => $t, 'label' => $label];
                }
            }
            usort($rows, static fn($a, $b) => strcmp($b['deleted_at'], $a['deleted_at']));
            A::page('trash', 'Trash', ['rows' => $rows]);
            return;
        }
        [$t, $n] = array_pad(explode('-', $id, 2), 2, '0');
        $row = isset(self::TRASH[$t]) ? DB::one("SELECT * FROM `$t` WHERE id=? AND deleted_at IS NOT NULL", [(int) $n]) : null;
        if (!$post || !$row) {
            throw new HttpError('This item is not in the trash any more.', 404);
        }
        $name = $row[self::TRASH[$t][1]];
        if ($action === 'restore') {
            $new = ['deleted_at' => null];
            if (isset($row['slug'])) {
                for ($s = $row['slug'], $i = 2; Pages::slugTaken($s, $t, (int) $n); $i++) {
                    $s = $row['slug'] . '-' . $i;
                }
                $new['slug'] = $s;
            }
            DB::update($t, $new, (int) $n);
            activity('Restored: ' . $name);
            A::saved('Restored.', '/admin/trash');
        }
        if ($action === 'delete') {
            if (!Auth::isAdmin()) {
                throw new HttpError('Only an Admin user can delete forever.', 403);
            }
            self::remove($t, $row);
            activity('Deleted forever: ' . $name);
            A::saved('Deleted forever.', '/admin/trash');
        }
        throw new HttpError('This admin page does not exist.', 404);
    }

    private static function remove(string $t, array $row): void
    {
        if ($t === 'media') {
            Media::removeFiles($row);
            DB::run('DELETE FROM gallery_items WHERE media_id=?', [$row['id']]);
        }
        if (in_array($t, ['enquiries', 'appointments'], true)) {
            DB::run('DELETE FROM notes WHERE kind=? AND ref_id=?', [$t, $row['id']]);
        }
        DB::delete($t, (int) $row['id']);
    }

    /** Empties what has been in the trash for more than 30 days. */
    public static function purge(): void
    {
        $limit = date('Y-m-d H:i:s', time() - 30 * 86400);
        foreach (array_keys(self::TRASH) as $t) {
            foreach (DB::all("SELECT * FROM `$t` WHERE deleted_at IS NOT NULL AND deleted_at<?", [$limit]) as $row) {
                self::remove($t, $row);
            }
        }
        DB::run('DELETE FROM activity WHERE created_at<?', [date('Y-m-d H:i:s', time() - 365 * 86400)]);
    }
}

<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Csrf, View};
use App\Models\{Installer, UserError};

final class InstallController
{
    public function handle(string $method): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        $checks = Installer::checks();
        $old = ['db_host' => 'localhost'];
        $errors = [];
        if ($method === 'POST') {
            foreach (['db_host', 'db_name', 'db_user', 'name', 'email', 'username'] as $k) {
                $old[$k] = trim((string) ($_POST[$k] ?? ''));
            }
            $errors = $this->validate($old, (string) ($_POST['password'] ?? ''), (string) ($_POST['password2'] ?? ''));
            if (!Csrf::valid()) {
                $errors['form'] = 'The page was open for too long. Please press Install again.';
            }
            if (in_array(false, $checks, true)) {
                $errors['form'] = 'Please fix the red items in the list first.';
            }
            if (!$errors) {
                try {
                    [$host, $port] = array_pad(explode(':', $old['db_host']), 2, '3306');
                    Installer::run(
                        ['host' => $host, 'port' => (int) $port, 'name' => $old['db_name'], 'user' => $old['db_user'], 'pass' => (string) ($_POST['db_pass'] ?? '')],
                        ['name' => $old['name'], 'email' => $old['email'], 'username' => $old['username'], 'password' => (string) $_POST['password']]
                    );
                    echo View::make('install/done');
                    return;
                } catch (UserError $e) {
                    $errors['form'] = $e->getMessage();
                } catch (\Throwable $e) {
                    error_log('Install failed: ' . get_class($e) . ' ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
                    $errors['form'] = 'The installation did not finish, and nothing was saved. Please try again. If it happens again, check that the database is empty and the folders can be written to.';
                }
            }
            http_response_code(422);
        }
        echo View::make('install/form', compact('checks', 'old', 'errors'));
    }

    private function validate(array $v, string $p1, string $p2): array
    {
        $e = [];
        foreach (['db_host' => 'the database host', 'db_name' => 'the database name', 'db_user' => 'the database user', 'name' => 'your name'] as $k => $label) {
            if ($v[$k] === '') {
                $e[$k] = "Please enter $label.";
            }
        }
        if (!preg_match('/^[\w.\-]+(:\d+)?$/', $v['db_host'])) {
            $e['db_host'] = 'Please enter the database host, normally "localhost".';
        }
        if ($v['db_name'] !== '' && !preg_match('/^[\w\-]+$/', $v['db_name'])) {
            $e['db_name'] = 'A database name has only letters, numbers, - and _.';
        }
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            $e['email'] = 'Please enter a correct email address.';
        }
        if (!preg_match('/^[a-z0-9._\-]{3,60}$/i', $v['username'])) {
            $e['username'] = 'Use 3 or more letters or numbers, without spaces.';
        }
        if ($p = Auth::passwordProblem($p1, $p2)) {
            $e['password'] = $p;
        }
        return $e;
    }
}

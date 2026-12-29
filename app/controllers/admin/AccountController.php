<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\AdminController as A;
use App\Core\Database as DB;
use App\Core\{Auth, Session, View};
use App\Models\Mailer;

/** Login, forgotten password, "My account" and "Change password". */
final class AccountController
{
    public function guest(string $section, string $token, bool $post): void
    {
        if ($section !== 'reset' && Auth::user()) {
            redirect('/admin');
        }
        $data = ['error' => '', 'login' => ''];
        if ($section === 'login' && $post) {
            $data['login'] = trim((string) ($_POST['login'] ?? ''));
            $error = Auth::attempt($data['login'], (string) ($_POST['password'] ?? ''));
            if ($error === null) {
                redirect('/admin');
            }
            $data['error'] = $error;
            http_response_code(422);
        }
        if ($section === 'forgot' && $post && !Mailer::ready()) {
            Session::flash('error', 'No link was sent, because email is not set up on this website yet. Please ask another Admin user to give you a new password under Users.');
            redirect('/admin/forgot');
        }
        if ($section === 'forgot' && $post) {
            $this->sendReset(mb_strtolower(trim((string) ($_POST['email'] ?? ''))));
            Session::flash('ok', 'If this email belongs to a user, we have sent a link. It works once, for 60 minutes. Please also check the spam folder. If nothing arrives, ask another Admin user to give you a new password.');
            redirect('/admin/login');
        }
        if ($section === 'reset') {
            header('Referrer-Policy: no-referrer');
            $r = DB::one('SELECT r.*, u.name FROM password_resets r JOIN users u ON u.id=r.user_id AND u.active=1 WHERE r.token_hash=? AND r.expires_at>?', [hash('sha256', $token), now()]);
            if (!$r) {
                Session::flash('error', 'This link has expired or was already used. Please ask for a new one.');
                redirect('/admin/forgot');
            }
            if ($post) {
                $p = (string) ($_POST['password'] ?? '');
                $data['error'] = (string) Auth::passwordProblem($p, (string) ($_POST['password2'] ?? ''));
                if ($data['error'] === '') {
                    Auth::setPassword((int) $r['user_id'], $p);
                    Auth::remember((array) DB::find('users', (int) $r['user_id'])); // wrong tries by others do not matter for the owner of the email
                    Session::flash('ok', 'Your new password is saved. Please log in.');
                    redirect('/admin/login');
                }
            }
            $data['token'] = $token;
        }
        echo \App\Core\AdminText::page(View::make('admin/guest', $data + ['section' => $section]));
    }

    private function sendReset(string $email): void
    {
        $since = date('Y-m-d H:i:s', time() - 900);
        if ((int) DB::val("SELECT COUNT(*) FROM rate_limits WHERE bucket='reset' AND ip_hash=? AND created_at>?", [ip_hash(), $since]) >= 5) {
            return;
        }
        DB::insert('rate_limits', ['bucket' => 'reset', 'ip_hash' => ip_hash(), 'created_at' => now()]);
        $u = DB::one('SELECT * FROM users WHERE email=? AND active=1', [$email]);
        if (!$u) {
            return;
        }
        $token = bin2hex(random_bytes(32));
        DB::run('DELETE FROM password_resets WHERE user_id=?', [$u['id']]);
        DB::insert('password_resets', ['user_id' => $u['id'], 'token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', time() + 3600)]);
        Mailer::send($u['email'], 'Choose a new password', "Hello {$u['name']},\n\nOpen this link to choose a new password for your website:\n" . abs_url('/admin/reset/' . $token) . "\n\nThe link works once, for 60 minutes. If you did not ask for it, you can ignore this email.");
    }

    public function account(bool $post): void
    {
        $u = (array) Auth::user();
        $err = [];
        if ($post) {
            $v = ['name' => mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120), 'email' => mb_strtolower(trim((string) ($_POST['email'] ?? '')))];
            $err = SystemController::checkUser($v, (int) $u['id']);
            if ($v['email'] !== $u['email'] && !password_verify((string) ($_POST['current'] ?? ''), $u['password_hash'])) {
                $err['current'] = 'Please enter your current password to change the email.';
            }
            if (!$err) {
                DB::update('users', $v, (int) $u['id']);
                activity('Changed own account');
                A::saved('Saved.', '/admin/account');
            }
            http_response_code(422);
            $u = $v + $u;
        }
        A::page('account', 'My account', ['u' => $u, 'errors' => $err]);
    }

    public function password(bool $post): void
    {
        $u = (array) Auth::user();
        $err = [];
        if ($post) {
            $p = (string) ($_POST['password'] ?? '');
            if (!password_verify((string) ($_POST['current'] ?? ''), $u['password_hash'])) {
                $err['current'] = 'This is not your current password.';
            }
            if ($x = Auth::passwordProblem($p, (string) ($_POST['password2'] ?? ''))) {
                $err['password'] = $x;
            }
            if (!$err) {
                Auth::setPassword((int) $u['id'], $p);
                Auth::login((array) DB::find('users', (int) $u['id']));
                activity('Changed own password');
                A::saved('Your new password is saved. Other devices were logged out.', '/admin/password');
            }
            http_response_code(422);
        }
        A::page('password', 'Change password', ['u' => $u, 'errors' => $err]);
    }
}

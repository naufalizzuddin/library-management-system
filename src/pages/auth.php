<?php
declare(strict_types=1);

function page_home(array $params): Response
{
    $user = current_user();
    return redirect($user ? home_for($user) : '/masuk');
}

function page_health(array $params): Response
{
    try {
        q('SELECT 1 FROM users LIMIT 1');
        $body = ['status' => 'ok'];
        $status = 200;
    } catch (Throwable) {
        $body = ['status' => 'unavailable'];
        $status = 503;
    }
    return new Response(json_encode($body), $status, ['Content-Type' => 'application/json']);
}

function page_login(array $params): Response
{
    if ($user = current_user()) {
        return redirect(home_for($user));
    }
    $error = null;
    $username = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = mb_strtolower(input('username'));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        [$user, $error] = attempt_login($username, $password);
        if ($user) {
            login_user($user);
            flash('success', 'Selamat datang, ' . $user['name'] . '.');
            return redirect(home_for($user));
        }
    }
    $demo = config('demo_mode') && config('demo_password')
        ? ['password' => config('demo_password'), 'accounts' => [['petugas', 'Petugas'], ['siswa', 'Siswa']]]
        : null;
    return view('auth/login', [
        'pageTitle' => 'Masuk',
        'error'     => $error,
        'username'  => $username,
        'demo'      => $demo,
    ], 'auth', $error ? 422 : 200);
}

function page_register(array $params): Response
{
    if ($user = current_user()) {
        return redirect(home_for($user));
    }
    $errors = [];
    $old = ['name' => '', 'class_name' => '', 'username' => '', 'email' => ''];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $old = [
            'name'       => input('name'),
            'class_name' => input('class_name'),
            'username'   => mb_strtolower(input('username')),
            'email'      => mb_strtolower(input('email')),
        ];
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
        validate_account($old, $errors);
        validate_password($password, $confirm, $errors);
        if (!$errors) {
            q("INSERT INTO users (role, name, username, email, class_name, password_hash, status)
               VALUES ('siswa', ?, ?, ?, ?, ?, 'menunggu')",
                [$old['name'], $old['username'], $old['email'], $old['class_name'] ?: null,
                 password_hash($password, PASSWORD_DEFAULT)]);
            log_activity('daftar', $old['name'] . ' mendaftar sebagai anggota', (int) db()->lastInsertId());
            flash('success', 'Pendaftaran terkirim. Kamu bisa masuk setelah petugas menyetujui akunmu.');
            return redirect('/masuk');
        }
    }
    return view('auth/register', ['pageTitle' => 'Daftar anggota', 'errors' => $errors, 'old' => $old],
        'auth', $errors ? 422 : 200);
}

function page_logout(array $params): Response
{
    logout_user();
    flash('info', 'Kamu sudah keluar.');
    return redirect('/masuk');
}

function page_account(array $params): Response
{
    $user = current_user();
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $currentPassword = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
        $hash = (string) q_value('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        if (!password_verify($currentPassword, $hash)) {
            $errors['current'] = 'Kata sandi saat ini salah.';
        }
        validate_password($password, $confirm, $errors);
        if (!$errors) {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            regenerate_session();
            flash('success', 'Kata sandi berhasil diganti.');
            return redirect('/akun');
        }
    }
    $stats = q_one("SELECT COUNT(*) AS total, COALESCE(SUM(fine), 0) AS fines FROM loans
                    WHERE user_id = ? AND status = 'kembali'", [$user['id']]);
    return view('account', ['pageTitle' => 'Akun saya', 'errors' => $errors, 'stats' => $stats],
        'app', $errors ? 422 : 200);
}

function page_cover(array $params): Response
{
    $file = cover_path($params['name']);
    if (!is_file($file)) {
        throw new HttpError(404);
    }
    return new Response('', 200, [
        'Content-Type'  => str_ends_with($file, '.webp') ? 'image/webp' : 'image/jpeg',
        // Nama file acak dan tidak pernah ditimpa, jadi aman disimpan lama di cache peramban.
        'Cache-Control' => 'private, max-age=31536000, immutable',
    ], $file);
}

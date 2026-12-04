<?php
declare(strict_types=1);

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_MINUTES = 15;

/**
 * Pengguna yang sedang login, dibaca ulang dari database setiap request.
 * Akun yang dinonaktifkan petugas langsung kehilangan akses meski session-nya masih ada.
 */
function current_user(): ?array
{
    if (!array_key_exists('__user', $GLOBALS)) {
        $GLOBALS['__user'] = null;
        $id = $_SESSION['uid'] ?? null;
        if (is_int($id)) {
            $user = q_one('SELECT id, role, name, username, email, class_name, status FROM users WHERE id = ?', [$id]);
            if ($user && $user['status'] === 'aktif') {
                $GLOBALS['__user'] = $user;
            } else {
                unset($_SESSION['uid']);
            }
        }
    }
    return $GLOBALS['__user'];
}

function forget_current_user(): void
{
    unset($GLOBALS['__user']);
}

function login_user(array $user): void
{
    regenerate_session();
    $_SESSION['uid'] = (int) $user['id'];
    forget_current_user();
    q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
}

function logout_user(): void
{
    unset($_SESSION['uid']);
    regenerate_session();
    forget_current_user();
}

function home_for(array $user): string
{
    return $user['role'] === 'petugas' ? '/dashboard' : '/katalog';
}

/** Lempar 403 jika peran pengguna tidak sesuai. Dipanggil oleh router. */
function require_role(?string $role): ?Response
{
    if ($role === null) {
        return null;
    }
    $user = current_user();
    if (!$user) {
        flash('info', 'Silakan masuk terlebih dahulu.');
        return redirect('/masuk');
    }
    if ($role !== 'any' && $user['role'] !== $role) {
        throw new HttpError(403);
    }
    return null;
}

/* ---------- Penguncian login ---------- */

function login_locked(string $username): bool
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_LOCK_MINUTES * 60);
    $count = (int) q_value('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND attempted_at >= ?',
        [mb_strtolower($username), $since]);
    return $count >= LOGIN_MAX_ATTEMPTS;
}

function record_failed_login(string $username): void
{
    q('INSERT INTO login_attempts (username, ip, attempted_at) VALUES (?, ?, NOW())',
        [mb_substr(mb_strtolower($username), 0, 50), client_ip()]);
    // Bersihkan catatan lama sesekali agar tabel tidak terus membesar.
    if (random_int(1, 50) === 1) {
        q('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }
}

function clear_failed_logins(string $username): void
{
    q('DELETE FROM login_attempts WHERE username = ?', [mb_strtolower($username)]);
}

/**
 * Memeriksa username/sandi. Mengembalikan [user|null, pesan galat|null].
 * Pesan dibuat sama untuk "akun tidak ada" dan "sandi salah".
 */
function attempt_login(string $username, string $password): array
{
    if ($username === '' || $password === '') {
        return [null, 'Isi username dan kata sandi.'];
    }
    if (login_locked($username)) {
        return [null, 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . LOGIN_LOCK_MINUTES . ' menit.'];
    }
    $user = q_one('SELECT * FROM users WHERE username = ?', [$username]);
    // Tetap jalankan password_verify walau akun tidak ada supaya waktu respons serupa.
    $hash = $user['password_hash'] ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
    if (!password_verify($password, $hash) || !$user) {
        record_failed_login($username);
        return [null, 'Username atau kata sandi salah.'];
    }
    if ($user['status'] === 'menunggu') {
        return [null, 'Akunmu belum disetujui petugas perpustakaan.'];
    }
    if ($user['status'] === 'nonaktif') {
        return [null, 'Akun ini sedang dinonaktifkan. Hubungi petugas perpustakaan.'];
    }
    clear_failed_logins($username);
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    return [$user, null];
}

/* ---------- Validasi akun ---------- */

function validate_password(string $password, string $confirm, array &$errors, string $field = 'password'): void
{
    if (mb_strlen($password) < 8) {
        $errors[$field] = 'Kata sandi minimal 8 karakter.';
    } elseif (mb_strlen($password) > 72) {
        $errors[$field] = 'Kata sandi maksimal 72 karakter.';
    } elseif ($password !== $confirm) {
        $errors[$field . '_confirm'] = 'Konfirmasi kata sandi tidak sama.';
    }
}

function validate_account(array $data, array &$errors): void
{
    if (mb_strlen($data['name']) < 3 || mb_strlen($data['name']) > 100) {
        $errors['name'] = 'Nama 3–100 karakter.';
    }
    if (!preg_match('/^[a-z0-9_.]{3,30}$/', $data['username'])) {
        $errors['username'] = 'Username 3–30 karakter: huruf kecil, angka, titik, atau garis bawah.';
    } elseif (q_value('SELECT 1 FROM users WHERE username = ?', [$data['username']])) {
        $errors['username'] = 'Username sudah dipakai.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 120) {
        $errors['email'] = 'Alamat email tidak valid.';
    } elseif (q_value('SELECT 1 FROM users WHERE email = ?', [$data['email']])) {
        $errors['email'] = 'Email sudah terdaftar.';
    }
    if (mb_strlen($data['class_name'] ?? '') > 20) {
        $errors['class_name'] = 'Kelas maksimal 20 karakter.';
    }
}

function log_activity(string $action, string $detail, ?int $userId = null): void
{
    $userId ??= current_user()['id'] ?? null;
    q('INSERT INTO activities (user_id, action, detail) VALUES (?, ?, ?)', [$userId, $action, mb_substr($detail, 0, 255)]);
}

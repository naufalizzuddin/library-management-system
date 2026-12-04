<?php
declare(strict_types=1);

/*
 * Membuat akun petugas. Nilai yang tidak diberikan lewat opsi akan ditanyakan.
 *   php bin/create-admin.php
 *   php bin/create-admin.php --username=ratna --name="Ratna Sari" --email=ratna@sekolah.sch.id
 * Kata sandi selalu ditanyakan (tidak bisa lewat opsi) agar tidak tersimpan di riwayat shell.
 */

require __DIR__ . '/../src/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

function ask(string $label, bool $secret = false): string
{
    fwrite(STDOUT, $label . ': ');
    $tty = $secret && DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);
    if ($tty) {
        shell_exec('stty -echo');
    }
    $value = trim((string) fgets(STDIN));
    if ($tty) {
        shell_exec('stty echo');
        fwrite(STDOUT, "\n");
    }
    return $value;
}

$opts = getopt('', ['username:', 'name:', 'email:']);
$data = [
    'username'   => mb_strtolower($opts['username'] ?? ask('Username')),
    'name'       => $opts['name'] ?? ask('Nama lengkap'),
    'email'      => mb_strtolower($opts['email'] ?? ask('Email')),
    'class_name' => '',
];
$errors = [];
validate_account($data, $errors);
if (!$errors) {
    $password = ask('Kata sandi (min. 8 karakter)', true);
    $confirm = ask('Ulangi kata sandi', true);
    validate_password($password, $confirm, $errors);
}
if ($errors) {
    foreach ($errors as $message) {
        fwrite(STDERR, "- $message\n");
    }
    exit(1);
}

q("INSERT INTO users (role, name, username, email, password_hash, status) VALUES ('petugas', ?, ?, ?, ?, 'aktif')",
    [$data['name'], $data['username'], $data['email'], password_hash($password, PASSWORD_DEFAULT)]);
echo "Akun petugas \"{$data['username']}\" dibuat.\n";

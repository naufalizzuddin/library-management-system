<?php
declare(strict_types=1);

/*
 * Menyiapkan database: membuat tabel (jika belum ada) dan kategori bawaan.
 * Dijalankan otomatis oleh docker/entrypoint.sh setiap container start.
 *   php bin/setup.php
 */

require __DIR__ . '/../src/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

// Tunggu database siap (maks. ~60 detik), berguna saat dijalankan di luar Compose.
for ($attempt = 1; ; $attempt++) {
    try {
        db();
        break;
    } catch (PDOException $e) {
        if ($attempt >= 30) {
            fwrite(STDERR, "Database tidak bisa dihubungi: {$e->getMessage()}\n");
            exit(1);
        }
        sleep(2);
    }
}

$sql = (string) file_get_contents(APP_ROOT . '/db/schema.sql');
$sql = preg_replace('/^\s*--.*$/m', '', $sql);
foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
    db()->exec($statement);
}

$categories = ['Fiksi', 'Sastra Indonesia', 'Sains', 'Sejarah', 'Teknologi', 'Pengembangan Diri', 'Biografi',
    'Pelajaran', 'Referensi', 'Komik'];
$stmt = db()->prepare('INSERT IGNORE INTO categories (name) VALUES (?)');
foreach ($categories as $name) {
    $stmt->execute([$name]);
}

$dir = config('cover_dir');
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}

echo "Database siap.\n";

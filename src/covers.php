<?php
declare(strict_types=1);

/*
 * Sampul buku. File unggahan tidak pernah disimpan apa adanya: gambar dibaca
 * ulang dengan GD, diperkecil, lalu ditulis sebagai WebP baru dengan nama acak
 * di luar folder publik. Dengan begitu file berbahaya (mis. .php yang menyamar
 * jadi gambar) tidak mungkin ikut tersimpan atau dieksekusi.
 */

const COVER_WIDTH = 360;
const COVER_HEIGHT = 540;
const COVER_NAME_PATTERN = '/^[a-f0-9]{32}\.(webp|jpg)$/';

function cover_path(string $name): string
{
    return rtrim(config('cover_dir'), '/') . '/' . $name;
}

/**
 * Memproses $_FILES['cover']. Mengembalikan [nama file|null, pesan galat|null].
 * null tanpa galat berarti tidak ada file yang dipilih.
 */
function store_cover(?array $file): array
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    $maxBytes = config('max_cover_mb') * 1024 * 1024;
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
        || ($file['size'] ?? 0) > $maxBytes) {
        return [null, 'Ukuran sampul maksimal ' . config('max_cover_mb') . ' MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_file($file['tmp_name'])) {
        return [null, 'Gagal mengunggah sampul. Coba lagi.'];
    }
    // Di luar test, pastikan file benar-benar berasal dari unggahan HTTP.
    if (PHP_SAPI !== 'cli' && !is_uploaded_file($file['tmp_name'])) {
        return [null, 'Gagal mengunggah sampul. Coba lagi.'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return [null, 'Sampul harus berupa gambar JPG, PNG, atau WebP.'];
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || $info[0] < 50 || $info[1] < 50 || $info[0] * $info[1] > 40_000_000) {
        return [null, 'Gambar sampul tidak terbaca atau ukurannya tidak wajar.'];
    }
    $source = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
    if (!$source) {
        return [null, 'Gambar sampul tidak terbaca.'];
    }

    // Potong tengah ke rasio 2:3 lalu perkecil.
    [$w, $h] = [imagesx($source), imagesy($source)];
    $targetRatio = COVER_WIDTH / COVER_HEIGHT;
    if ($w / $h > $targetRatio) {
        $cropW = (int) round($h * $targetRatio);
        [$sx, $sy, $sw, $sh] = [intdiv($w - $cropW, 2), 0, $cropW, $h];
    } else {
        $cropH = (int) round($w / $targetRatio);
        [$sx, $sy, $sw, $sh] = [0, intdiv($h - $cropH, 2), $w, $cropH];
    }
    $outW = min(COVER_WIDTH, $sw);
    $outH = (int) round($outW / $targetRatio);
    $canvas = imagecreatetruecolor($outW, $outH);
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
    imagecopyresampled($canvas, $source, 0, 0, $sx, $sy, $outW, $outH, $sw, $sh);
    imagedestroy($source);

    $dir = config('cover_dir');
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        imagedestroy($canvas);
        return [null, 'Folder sampul tidak bisa ditulis.'];
    }
    $webp = function_exists('imagewebp');
    $name = bin2hex(random_bytes(16)) . ($webp ? '.webp' : '.jpg');
    $ok = $webp ? imagewebp($canvas, cover_path($name), 80) : imagejpeg($canvas, cover_path($name), 82);
    imagedestroy($canvas);
    return $ok ? [$name, null] : [null, 'Gagal menyimpan sampul.'];
}

function delete_cover(?string $name): void
{
    if ($name && preg_match(COVER_NAME_PATTERN, $name) && is_file(cover_path($name))) {
        unlink(cover_path($name));
    }
}

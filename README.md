# Perpusku

[![CI](https://github.com/naufalizzuddin/library-management-system/actions/workflows/ci.yml/badge.svg)](https://github.com/naufalizzuddin/library-management-system/actions/workflows/ci.yml)
![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MariaDB 10.11](https://img.shields.io/badge/MariaDB-10.11-003545?logo=mariadb&logoColor=white)

Aplikasi web perpustakaan sekolah. Petugas mengelola koleksi, anggota, dan sirkulasi
(pinjam, kembali, denda). Siswa mencari buku di katalog, mengajukan pinjaman, dan
memantau tanggal kembali dari mana saja.

Dibuat dengan PHP 8.2 tanpa framework. Semua query memakai prepared statement, stok
diubah secara atomik, dan tampilannya memakai CSS/JS buatan sendiri bertema
"Kartu Katalog": garis tinta tebal, punggung buku di rak, dan slip tanggal kembali.

![Dashboard](docs/screenshots/02-dashboard.png)

## Daftar isi

- [Tampilan](#tampilan)
- [Cara kerja](#cara-kerja)
- [Spesifikasi](#spesifikasi)
- [Menjalankan aplikasi](#menjalankan-aplikasi)
- [Perintah yang sering dipakai](#perintah-yang-sering-dipakai)
- [Struktur folder](#struktur-folder)
- [Pengujian](#pengujian)
- [Catatan teknis](#catatan-teknis)

## Tampilan

Screenshot di bawah memakai data contoh dari `bin/seed-demo.php` (lihat
[Mencoba dengan data contoh](#mencoba-dengan-data-contoh)).

**Halaman masuk.** Satu halaman untuk petugas dan siswa. Jika mode demo aktif, tombol
akun demo muncul di bawah formulir.

![Halaman masuk](docs/screenshots/01-masuk.png)

**Dashboard petugas.** Jumlah koleksi, pinjaman aktif, keterlambatan, dan anggota. Grafik
peminjaman 12 bulan digambar sebagai punggung buku di rak (bulan tertinggi berwarna
oranye), disertai daftar buku terlambat dengan tombol **Ingatkan**, buku terpopuler, dan
aktivitas terbaru.

**Peminjaman.** Tab per status seperti laci katalog. Baris terlambat diberi garis merah
dan perkiraan dendanya langsung terlihat. Pengembalian dikonfirmasi lewat dialog yang
menyebutkan besar denda.

![Peminjaman terlambat](docs/screenshots/03-peminjaman.png)

**Katalog siswa.** Buku tanpa foto sampul mendapat sampul buatan dari judul dan penulis.
Tombol berubah sesuai keadaan: *Ajukan*, *Sudah diajukan*, *Stok habis*, atau
*Batas pinjam penuh*.

![Katalog](docs/screenshots/04-katalog.png)

**Pinjaman saya.** Setiap pinjaman tampil sebagai slip tanggal kembali dengan hitung
mundur, lalu berubah merah dan menampilkan denda jika terlambat.

![Pinjaman saya](docs/screenshots/05-pinjaman-saya.png)

**Mode gelap dan tampilan ponsel.** Tema mengikuti pengaturan perangkat dan bisa diganti
lewat tombol matahari/bulan. Di layar kecil, tabel berubah menjadi kartu.

![Mode gelap](docs/screenshots/06-dashboard-gelap.png)

<img src="docs/screenshots/07-ponsel.png" alt="Tampilan ponsel" width="320">

## Cara kerja

1. Siswa mendaftar di **/daftar**. Akunnya berstatus *menunggu* sampai disetujui petugas
   di menu **Anggota**.
2. Siswa membuka **Katalog**, lalu menekan **Ajukan**. Satu eksemplar langsung disisihkan
   supaya tidak diambil orang lain.
3. Petugas menyerahkan buku dari tab **Pengajuan** di menu **Peminjaman**. Jatuh tempo
   otomatis 7 hari (bisa diubah). Siswa yang datang langsung bisa dicatat lewat
   **Catat peminjaman**.
4. Saat buku kembali, petugas menekan **Kembalikan**. Denda dihitung per hari
   keterlambatan dan dicatat di riwayat.

| Status | Arti | Stok |
| --- | --- | --- |
| `diajukan` | siswa mengajukan dari katalog | sudah disisihkan |
| `dipinjam` | buku di tangan siswa (tampil *terlambat* jika lewat jatuh tempo) | keluar |
| `kembali` | sudah dikembalikan, denda tercatat | kembali tersedia |
| `ditolak` / `batal` | pengajuan tidak jadi | kembali tersedia |

## Spesifikasi

### Teknologi

| Bagian | Yang dipakai |
| --- | --- |
| Bahasa | PHP 8.2 (tanpa framework, tanpa Composer) |
| Database | MariaDB 10.11 lewat PDO |
| Gambar sampul | GD, disimpan ulang sebagai WebP 360×540 |
| Tampilan | template PHP, satu file CSS dan satu file JavaScript buatan sendiri |
| Huruf | Fraunces dan Plus Jakarta Sans, disajikan sendiri (lisensi SIL OFL) |
| Server | Apache + mod_php, OPcache |
| Deploy | Docker Compose |

### Hak akses

| Kemampuan | Petugas | Siswa |
| --- | :---: | :---: |
| Dashboard, log aktivitas | ✓ | |
| Tambah, ubah, hapus buku | ✓ | |
| Menyetujui dan menonaktifkan anggota | ✓ | |
| Mencatat pinjam/kembali, ekspor CSV | ✓ | |
| Mengirim pesan dan pengingat | ✓ | |
| Mencari katalog dan mengajukan pinjaman | | ✓ |
| Melihat pinjaman, slip jatuh tempo, dan denda sendiri | | ✓ |
| Kotak masuk | | ✓ |
| Ganti kata sandi | ✓ | ✓ |

### Aturan peminjaman

- Maksimal 3 buku aktif per siswa (pengajuan ikut dihitung).
- Siswa yang masih memegang buku terlambat tidak bisa meminjam lagi.
- Judul yang sama tidak bisa dipinjam dua kali bersamaan oleh siswa yang sama.
- Denda Rp1.000 per hari. Lama pinjam, denda, dan batas pinjam diatur lewat `.env`.
- Buku yang punya riwayat pinjam tidak bisa dihapus (riwayat tetap utuh).

### Halaman

| Alamat | Isi |
| --- | --- |
| `/masuk`, `/daftar` | masuk dan pendaftaran siswa |
| `/dashboard` | ringkasan, grafik rak 12 bulan, buku terlambat, buku populer |
| `/buku`, `/buku/<id>` | koleksi dan riwayat pinjam per buku |
| `/anggota` | persetujuan dan status anggota |
| `/peminjaman` | sirkulasi per status, ekspor CSV |
| `/pesan`, `/aktivitas` | pesan ke siswa dan log aktivitas |
| `/katalog`, `/pinjaman-saya`, `/kotak-masuk` | halaman siswa |
| `/healthz` | cek kesehatan (dipakai Docker) |

## Menjalankan aplikasi

Butuh Docker Desktop. Dari folder proyek:

```bash
docker compose up -d --build
```

Tabel database dibuat otomatis saat container start. Buat akun petugas pertama:

```bash
docker compose exec web php bin/create-admin.php
```

Buka http://localhost:8002 lalu masuk dengan akun tersebut.

### Mencoba dengan data contoh

Perintah ini membuat akun `petugas` dan `siswa`, 40 buku, 18 siswa, dan sekitar setahun
riwayat peminjaman. Tanggalnya relatif terhadap hari ini, jadi selalu ada pinjaman aktif,
terlambat, dan pengajuan yang menunggu.

```bash
docker compose exec web php bin/seed-demo.php --password demo12345
```

Perintah ini hanya jalan jika database masih kosong. `--reset` **menghapus semua data**
lalu mengisi ulang. Untuk demo publik, isi `PERPUSKU_DEMO_MODE=true` dan
`PERPUSKU_DEMO_PASSWORD` di `.env`. Data contoh dibuat saat container start dan tombol
akun demo muncul di halaman masuk.

### Pengaturan (.env)

Salin `.env.example` menjadi `.env`, lalu ubah yang perlu.

| Variabel | Fungsi | Bawaan |
| --- | --- | --- |
| `WEB_PORT` | port di komputer (hanya 127.0.0.1) | `8002` |
| `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | akun database, dipakai saat volume pertama dibuat | nilai lokal |
| `PERPUSKU_SEKOLAH` | nama yang tampil di aplikasi | `Perpustakaan Sekolah` |
| `PERPUSKU_LAMA_PINJAM` | lama pinjam (hari) | `7` |
| `PERPUSKU_DENDA_PER_HARI` | denda per hari (rupiah) | `1000` |
| `PERPUSKU_MAKS_PINJAM` | batas buku aktif per siswa | `3` |
| `PERPUSKU_MAKS_SAMPUL_MB` | batas ukuran sampul | `2` |
| `PERPUSKU_DEMO_MODE`, `PERPUSKU_DEMO_PASSWORD` | mode demo | `false`, kosong |
| `PERPUSKU_SECURE_COOKIES` | `true` jika memakai HTTPS | `false` |

### Memperbarui dari versi lama

Versi ini memakai skema baru (`users`, `books`, `loans`, ...). Cukup jalankan
`docker compose up -d --build`; tabel baru dibuat di samping tabel lama
(`librarian_registration`, `add_books`, ...) tanpa menyentuhnya. Data lama tidak
dipindahkan otomatis karena isinya hanya data contoh, dan volume `book_images` dari versi
lama tidak dipakai lagi. Untuk benar-benar mulai bersih, pakai `docker compose down -v`
(menghapus semua data).

## Perintah yang sering dipakai

| Keperluan | Perintah |
| --- | --- |
| Menyalakan | `docker compose up -d` |
| Mematikan | `docker compose stop` |
| Menerapkan perubahan kode | `docker compose up -d --build` |
| Melihat log | `docker compose logs --tail=100 web` |
| Membuat akun petugas | `docker compose exec web php bin/create-admin.php` |
| Mengisi data contoh | `docker compose exec web php bin/seed-demo.php --password <sandi>` |
| Menjalankan test | `docker compose exec web php tests/run.php` |

Database disimpan di volume `mysql_data` dan sampul di `cover_data`.
**`docker compose down -v` menghapus keduanya.**

## Struktur folder

```text
public/              satu-satunya folder yang bisa diakses browser
  index.php          front controller
  assets/            app.css, app.js, theme.js, font, logo
src/
  bootstrap.php      konfigurasi dari environment
  db.php             PDO, helper query, transaksi bertingkat (savepoint)
  http.php           response, CSRF, flash, paginasi, CSV
  auth.php           login, penguncian, validasi akun
  library.php        aturan pinjam/kembali/denda dan stok
  covers.php         pemrosesan sampul
  routes.php         daftar rute dan pemeriksaan peran
  pages/             handler setiap halaman
templates/           layout, partial, dan halaman (PHP)
db/schema.sql        skema database
bin/                 setup, seed-demo, create-admin
docker/              konfigurasi Apache, PHP, dan entrypoint
tests/run.php        test otomatis
```

## Pengujian

```bash
docker compose exec web php tests/run.php
```

Ada 41 test. Semuanya berjalan di dalam transaksi yang dibatalkan di akhir, jadi data
asli tidak berubah. Yang diuji antara lain: pembatasan akses per peran, CSRF, aksi lewat GET, percobaan SQL
injection dan XSS, penguncian login, akun yang dinonaktifkan saat masih login,
pendaftaran, upload file PHP yang menyamar sebagai gambar, aturan pinjam, denda,
pengembalian ganda, alur pengajuan, ekspor CSV, dan jumlah query dashboard.

Setiap push ke GitHub menjalankan lint PHP, test, seed data contoh, dan smoke test HTTP
lewat GitHub Actions.

## Catatan teknis

Versi pertama aplikasi ini adalah kode tutorial PHP klasik. Masalah yang diperbaiki:

- **Halaman aksi tanpa login.** `approve.php`, `delete_books.php`, dan `return.php` dulu
  bisa dibuka siapa pun. Sekarang semua rute melewati satu router yang memeriksa peran,
  dan aksi yang mengubah data hanya menerima POST dengan token CSRF.
- **SQL injection** di hampir semua halaman. Sekarang seluruh query memakai PDO prepared
  statement dengan `ATTR_EMULATE_PREPARES = false`.
- **Upload file berbahaya.** Dulu file disimpan dengan nama asli di folder yang dieksekusi
  Apache. Sekarang gambar dibaca ulang dengan GD, dipotong 2:3, ditulis sebagai WebP
  bernama acak di luar `public/`, dan disajikan lewat PHP hanya untuk pengguna yang login.
- **Kata sandi teks biasa.** Sekarang memakai `password_hash`, login dikunci 15 menit
  setelah 5 kali gagal, dan logout hanya lewat POST.
- **XSS.** Semua output melewati `e()` (`htmlspecialchars`). Header CSP melarang skrip
  inline dan skrip dari domain lain.
- **Stok bisa minus atau bertambah dua kali.** Stok diubah dengan
  `UPDATE ... WHERE available > 0` di dalam transaksi, dan perubahan status pinjaman
  mensyaratkan status lama. Membuka tautan "kembalikan" dua kali tidak lagi menambah stok.
- **Relasi lewat nama buku.** Sekarang memakai foreign key `book_id`/`user_id`, kolom angka
  bertipe `INT`, tanggal bertipe `DATE`, `UNIQUE` pada username/email/ISBN, dan
  `CHECK (available <= stock)`.

Performa:

- Semua daftar memakai paginasi dan index (`status, due_on`, `user_id, status`,
  `borrowed_on`, dan lainnya).
- Dashboard dihitung dengan query agregat, sehingga jumlah query-nya tetap berapa pun
  banyaknya data (ada test untuk ini).
- Template Gentelella (Bootstrap 3, jQuery 2, Font Awesome; folder `librarian/` dan
  `student/` masing-masing sekitar 3 MB berisi salinan aset yang sama) diganti satu file CSS
  (sekitar 9 KB setelah dikompres) dan satu file JS (sekitar 2 KB). Dua huruf variabel
  totalnya 64 KB. Aset diberi versi hash dan di-cache satu tahun, respons dikompres gzip,
  dan OPcache aktif.
- Sampul diperkecil saat unggah dan dimuat dengan `loading="lazy"`. Buku tanpa sampul
  mendapat sampul buatan dari CSS, tanpa file gambar.

Yang belum dikerjakan: reservasi antrean untuk buku yang sedang habis, notifikasi email,
dan pemindaian barcode ISBN.

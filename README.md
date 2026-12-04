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

## Tampilan

Screenshot di bawah memakai data contoh dari `bin/seed-demo.php` (lihat
[Mencoba dengan data contoh](#mencoba-dengan-data-contoh)).

Gambar diurutkan per peran: halaman umum, halaman petugas, lalu halaman siswa.

### Halaman umum

**Masuk.** Satu halaman untuk petugas dan siswa. Jika mode demo aktif, tombol akun demo
muncul di bawah formulir.

![Halaman masuk](docs/screenshots/01-masuk.png)

**Daftar.** Siswa membuat akun sendiri. Akun baru berstatus *menunggu* sampai disetujui
petugas, jadi orang luar tidak bisa langsung meminjam.

![Halaman daftar](docs/screenshots/08-daftar.png)

**Akun.** Petugas dan siswa bisa mengganti kata sandi. Kata sandi lama wajib diisi dan
kata sandi baru minimal 8 karakter.

![Halaman akun](docs/screenshots/16-akun.png)

### Petugas

**Dashboard.** Jumlah koleksi, pinjaman aktif, keterlambatan, dan anggota. Grafik
peminjaman 12 bulan digambar sebagai punggung buku di rak (bulan tertinggi berwarna
oranye), disertai daftar buku terlambat dengan tombol **Ingatkan**, buku terpopuler, dan
aktivitas terbaru.

![Dashboard petugas](docs/screenshots/02-dashboard.png)

**Koleksi buku.** Cari berdasarkan judul, penulis, penerbit, atau ISBN, lalu saring per
kategori dan urutkan. Kolom *Tersedia* menunjukkan stok yang bisa dipinjam dari total
eksemplar (merah jika habis). Tombol **Pinjamkan** langsung membuka slip peminjaman
untuk buku tersebut.

![Koleksi buku](docs/screenshots/09-koleksi.png)

**Detail buku.** Data buku, ketersediaan, dan riwayat peminjaman per buku lengkap dengan
statusnya, sehingga mudah melihat siapa yang terakhir meminjam.

![Detail buku](docs/screenshots/10-detail-buku.png)

**Tambah dan ubah buku.** Sampul bersifat opsional. Gambar yang diunggah dipotong 2:3
dan disimpan ulang sebagai WebP. Tanpa gambar, pratinjau di kanan menunjukkan sampul
buatan dari judul dan penulis.

![Tambah buku](docs/screenshots/11-tambah-buku.png)

**Anggota.** Tab *Semua*, *Menunggu*, *Aktif*, dan *Nonaktif*. Pendaftar baru disetujui
atau ditolak di sini, dan anggota yang bermasalah bisa dinonaktifkan. Jumlah pinjaman
aktif dan keterlambatan setiap siswa terlihat di tabel.

![Anggota](docs/screenshots/12-anggota.png)

**Peminjaman.** Tab per status seperti laci katalog. Baris terlambat diberi garis merah
dan perkiraan dendanya langsung terlihat. Pengembalian dikonfirmasi lewat dialog yang
menyebutkan besar denda.

![Peminjaman terlambat](docs/screenshots/03-peminjaman.png)

**Catat peminjaman.** Untuk siswa yang datang langsung ke perpustakaan. Jatuh tempo
otomatis 7 hari setelah tanggal pinjam dan aturan pinjam ditampilkan di samping slip.
Pengajuan dari katalog cukup disetujui di tab *Pengajuan*.

![Catat peminjaman](docs/screenshots/13-catat-peminjaman.png)

**Pesan.** Petugas mengirim pesan ke siswa tertentu. Daftar pesan terkirim menunjukkan
apakah pesan sudah dibaca. Pengingat jatuh tempo dari tombol **Ingatkan** ikut masuk ke
daftar ini.

![Pesan](docs/screenshots/14-pesan.png)

**Log aktivitas.** Setiap peminjaman, pengembalian, perubahan buku, dan persetujuan akun
dicatat bersama pelaku dan waktunya.

![Log aktivitas](docs/screenshots/15-aktivitas.png)

### Siswa

**Katalog.** Buku tanpa foto sampul mendapat sampul buatan dari judul dan penulis.
Tombol berubah sesuai keadaan: *Ajukan*, *Sudah diajukan*, *Stok habis*, atau
*Batas pinjam penuh*.

![Katalog](docs/screenshots/04-katalog.png)

**Pinjaman saya.** Setiap pinjaman tampil sebagai slip tanggal kembali dengan hitung
mundur, lalu berubah merah dan menampilkan denda jika terlambat.

![Pinjaman saya](docs/screenshots/05-pinjaman-saya.png)

**Kotak masuk.** Pesan dan pengingat dari petugas. Pesan yang belum dibaca diberi tanda
*Baru* dan latar oranye.

![Kotak masuk](docs/screenshots/17-kotak-masuk.png)

### Mode gelap dan tampilan ponsel

Tema mengikuti pengaturan perangkat dan bisa diganti lewat tombol matahari/bulan. Di
layar kecil, tabel berubah menjadi kartu.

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

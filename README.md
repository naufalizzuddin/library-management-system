# Library Management System

Kelola koleksi buku dan transaksi peminjaman melalui akun petugas.
Siswa bisa mencari buku, melihat pinjaman, dan membaca pesan dari perpustakaan.

![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MariaDB 10.11](https://img.shields.io/badge/MariaDB-10.11-003545?logo=mariadb&logoColor=white)
![Docker Compose](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)

## 📚 Dua akses, satu perpustakaan

| Petugas | Siswa |
| --- | --- |
| Tambah, lihat, dan hapus buku | Daftar akun dan cari koleksi |
| Setujui atau nonaktifkan akun siswa | Login setelah akun disetujui |
| Catat peminjaman dan pengembalian | Lihat buku yang sedang dipinjam |
| Lihat riwayat dan kirim pesan | Baca pesan petugas |

**Alur awal:** siswa mendaftar → petugas menyetujui → siswa dapat login.

## 🚀 Menjalankan

Siapkan Docker Desktop dengan Linux containers. XAMPP tidak diperlukan.
Dari folder proyek:

```powershell
docker compose up -d --build
docker compose ps
```

Database kosong otomatis diisi dari `db/lms.sql`; web menunggu database healthy.
Jika ingin mengganti password database, isi `.env` **sebelum startup pertama**
(lihat bagian konfigurasi di bawah).

| Akses | Alamat |
| --- | --- |
| Petugas | [localhost:8002/librarian/login.php](http://localhost:8002/librarian/login.php) |
| Siswa | [localhost:8002/student/login.php](http://localhost:8002/student/login.php) |
| Pendaftaran siswa | [localhost:8002/student/registration.php](http://localhost:8002/student/registration.php) |

**Akun petugas demo:** `admin` / `admin`. Gunakan untuk percobaan lokal.
Akses root diarahkan ke login petugas.

## 🔧 Panduan tambahan

<details>
<summary>Konfigurasi database dan port</summary>

Compose sudah menyediakan nilai development. Untuk menyesuaikannya:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

| Variabel | Kegunaan |
| --- | --- |
| `WEB_PORT` | Port browser; bawaan `8002`, terikat ke loopback |
| `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Database dan akun aplikasi |
| `DB_ROOT_PASSWORD` | Password root MariaDB |

Web memakai `php:8.2-apache-bookworm` dengan mysqli; database memakai `mariadb:10.11`.
Hostname database di Docker adalah `db`, dan port database tidak dipublikasikan.

Impor SQL hanya dilakukan saat volume database pertama dibuat. Mengubah `.env`
setelah itu tidak mengganti akun/password yang sudah tersimpan. Data dari XAMPP
lama juga perlu diekspor dan dipindahkan secara sengaja.

</details>

<details>
<summary>Stop, rebuild, dan backup</summary>

| Kebutuhan | Perintah |
| --- | --- |
| Menyalakan kembali | `docker compose up -d` |
| Menghentikan | `docker compose stop` |
| Menerapkan perubahan | `docker compose up -d --build` |
| Membaca log | `docker compose logs --tail=100 db web` |

Volume `mysql_data` menyimpan database; `book_images` menyimpan gambar buku.
Gambar bawaan disalin saat volume pertama dibuat. Cadangkan database bersama
unggahan gambar. **`docker compose down -v` menghapus kedua volume.**

</details>

<details>
<summary>Pemeriksaan aplikasi dan pengujian login</summary>

[Endpoint health](http://localhost:8002/health.php) memeriksa aplikasi dan koneksi
database. Untuk memeriksa sintaks serta login melalui HTTP:

```powershell
docker compose exec web php -l db_connection.php
docker compose cp tests/login_smoke.php web:/tmp/lms-login-smoke.php
docker compose exec -T web php /tmp/lms-login-smoke.php
```

Smoke test memakai akun petugas `admin`/`admin` dan siswa `naufal`/`test` dari data
contoh. Cakupannya: akses tanpa login, password salah, input bertanda kutip, cookie,
refresh halaman, dan logout. Test mengasumsikan akun contoh belum diubah.

Login memakai prepared statement, pembaruan session ID, dan redirect HTTP. Session
dimulai sebelum output halaman melalui `session.php`. Jika login bermasalah setelah
perubahan kode, rebuild image terlebih dahulu.

Jika database unhealthy, periksa log `db` dan proses impor SQL. Jika port 8002
terpakai, ubah `WEB_PORT`.

</details>

<details>
<summary>Peta kode</summary>

| Lokasi | Isi |
| --- | --- |
| `librarian/` | Buku, akun siswa, peminjaman, pengembalian, dan pesan |
| `student/` | Registrasi, pencarian, pinjaman, dan pesan siswa |
| `db/lms.sql` | Skema serta data awal |
| `db_connection.php` | Koneksi database melalui environment |
| `session.php` | Inisialisasi session bersama |
| `health.php` | Pemeriksaan aplikasi/database |
| `tests/` | Pengujian HTTP login |

</details>

Konfigurasi bawaan untuk penggunaan lokal. Kode PHP lama belum melalui audit
keamanan menyeluruh untuk akses publik.

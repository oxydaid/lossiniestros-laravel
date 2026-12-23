<div align="center">

<img src="public/images/emblem.webp" alt="Emblem The Brandall's 94th" width="120">

# THE BRANDALL'S 94TH · Faction Profile

**Website profil faksi untuk GTA SA-MP Roleplay (Vice Side)**, lengkap dengan panel admin.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white)
![Inertia](https://img.shields.io/badge/Inertia-3-9553E9)
![Tailwind](https://img.shields.io/badge/Tailwind-4-06B6D4?logo=tailwindcss&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-11-003545?logo=mariadb&logoColor=white)

</div>

---

## Daftar Isi

1. [Fitur](#-fitur)
2. [Teknologi](#-teknologi)
3. [Persyaratan](#-persyaratan)
4. [Instalasi](#-instalasi)
5. [Login Admin](#-login-admin)
6. [Data Awal, Backup & Restore](#-data-awal-backup--restore)
7. [Perintah Harian](#-perintah-harian)
8. [Deploy ke Hosting](#-deploy-ke-hosting)
9. [Testing](#-testing)
10. [Struktur Proyek](#-struktur-proyek)
11. [Masalah Umum](#-masalah-umum)

---

## ✨ Fitur

### Halaman publik

| Halaman            | Alamat             | Isi                                                        |
| ------------------ | ------------------ | ---------------------------------------------------------- |
| Beranda            | `/`                | Hero, identitas, kisah, high command, territory, rekrutmen |
| Anggota            | `/members`         | Daftar anggota dengan pencarian dan filter                 |
| Profil anggota     | `/members/{id}`    | Biografi, rekan satu divisi, preview link saat dibagikan   |
| Struktur           | `/structure`       | Divisi dan hierarki rank                                   |
| Aturan             | `/rules`           | Aturan faksi per kelompok                                  |
| Galeri             | `/gallery`         | Foto dengan filter kategori                                |
| SSRP               | `/ssrp`            | Arsip cerita roleplay bergambar beserta chatlog            |
| IC Story Generator | `/story-generator` | Biografi karakter IC ditulis AI , hasil Markdown           |

Pengunjung juga bisa **mendaftar online** lewat tombol _Join_.

### Panel admin (`/admin`)

- 📊 **Dashboard**: statistik anggota dan pelamar, anggota per divisi.
- 🎨 **Konten & tema**: teks, gambar, warna situs, aturan, dan territory.
- 👥 **Anggota, divisi, rank**.
- 📝 **Pelamar**: tinjau, ubah status, beri catatan.
- 🖼️ **Galeri & SSRP**.
- 🔎 **SEO & Open Graph**.
- 💾 **Backup & Restore** dalam satu file JSON.

### Di balik layar

- **Thumbnail WebP otomatis** (lebar 640px) untuk setiap upload.
- **Pembersihan file tak terpakai** setiap hari pukul 03:00.
- **Notifikasi Discord** untuk pelamar baru, dikirim setelah respons dan dicoba ulang bila gagal.
- **Anti-spam**: honeypot dan batas 3 lamaran per jam per IP; login admin juga dibatasi.
- **URL webhook hanya ada di server**, tidak pernah dikirim ke browser pengunjung.
- **SEO**: meta tag dirender di server, plus `sitemap.xml`.

---

## 🧰 Teknologi

| Lapisan  | Dipakai                                            |
| -------- | -------------------------------------------------- |
| Backend  | Laravel 13, PHP 8.4, Inertia 3, Wayfinder          |
| Frontend | Vue 3, TypeScript, Tailwind CSS 4, Reka UI, Lucide |
| Database | MariaDB                                            |
| Build    | Vite+ (`vp`)                                       |
| Kualitas | Pest, PHPStan (Larastan), Pint, vue-tsc            |

---

## 📋 Persyaratan

- **PHP 8.4** dengan ekstensi `pdo_mysql`, `mbstring`, `gd` (dengan dukungan WebP), `fileinfo`
- **Composer 2**
- **Node.js 22** atau lebih baru
- **MariaDB** (atau MySQL)

> Pengguna Windows: [Laragon](https://laragon.org) sudah menyediakan PHP, Composer, dan MariaDB.

---

## 🚀 Instalasi

### 1. Pasang dependensi

```bash
composer install
npm install
```

### 2. Siapkan konfigurasi

```bash
cp .env.example .env
php artisan key:generate
```

Lalu sesuaikan `.env`:

```env
APP_NAME="The Brandall's 94th"
APP_URL=http://localhost:8000

DB_DATABASE=los_siniestros
DB_USERNAME=root
DB_PASSWORD=
```

> `APP_URL` dipakai untuk link canonical dan gambar preview saat halaman dibagikan.

### 3. Buat database

```sql
CREATE DATABASE los_siniestros CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 4. Migrasi, data awal, dan link storage

```bash
php artisan migrate --seed
php artisan storage:link
```

### 5. Jalankan

```bash
composer run dev
```

Buka **http://localhost:8000**.

---

## 🔐 Login Admin

Buka `/login`.

| Username | Email                     | Password                                                                                    |
| -------- | ------------------------- | ------------------------------------------------------------------------------------------- |
| `admin`  | `admin@brandalls94.local` | isi `SEED_ADMIN_PASSWORD` di `.env`, atau dibuat acak dan ditampilkan sekali saat `db:seed` |

> [!WARNING]
> **Ganti password ini sebelum situs online.** Belum ada menu ganti password, jadi lewat terminal:
>
> ```bash
> php artisan tinker --execute 'App\Models\User::where("name", "admin")->first()->update(["password" => "PasswordBaruYangKuat"]);'
> ```

### Akun Member

Member login di halaman yang sama (`/admin/login`), lalu diarahkan ke `/profile`. Di sana mereka bisa mengganti nama IC, foto, bio, dan password. Rank, divisi, dan status tetap diatur admin.

| Peran   | Boleh                                               |
| ------- | --------------------------------------------------- |
| Admin   | Semua halaman admin                                 |
| Officer | Galeri, SSRP, pelamar rekrutmen, dan profil sendiri |
| Member  | Profil sendiri                                      |

Admin mengangkat officer lewat kolom **Akses** di halaman **Members**.

- Buat akun untuk semua member yang belum punya (password tampil **sekali**): `php artisan members:accounts`. `php artisan db:seed` juga menjalankannya.
- Buat atau reset akun satu member: tombol kunci di halaman admin **Members**.
- Akun ikut terhapus kalau member dihapus. Setelah full restore, akun dihapus kalau nama member pada ID tersebut berubah.

---

## 💾 Data Awal, Backup & Restore

### Data awal (seeder)

| Sumber                                                                               | Isi                            |
| ------------------------------------------------------------------------------------ | ------------------------------ |
| [`config/faction.php`](config/faction.php)                                           | Template teks dan tema bawaan  |
| [`database/seeders/OrganizationSeeder.php`](database/seeders/OrganizationSeeder.php) | 12 divisi, 10 rank, 11 anggota |
| `public/images/members/`                                                             | Foto anggota bawaan            |

Seeder **hanya mengisi yang masih kosong**, jadi aman dijalankan ulang.

### Backup lewat admin

Menu **Backup & Restore**: unduh seluruh data, atau unggah file untuk memulihkannya. Formatnya sama dengan versi Vercel.

### Restore lewat terminal

```bash
php artisan faction:restore path/ke/backup.json --media
```

| Opsi                                         | Fungsi                                                              |
| -------------------------------------------- | ------------------------------------------------------------------- |
| `--mode=full`                                | Ganti konten dan semua tabel (default)                              |
| `--mode=content-only`                        | Hanya konten situs                                                  |
| `--media`                                    | Salin gambar dari Vercel Blob ke server ini                         |
| `--default-text=brand,hero,footer,seo,story` | Pakai teks template untuk bagian tersebut, gambar tetap dari backup |
| `--force`                                    | Lewati konfirmasi                                                   |

> [!CAUTION]
> Restore **menimpa data yang ada**. Unduh backup terlebih dahulu. File backup berisi data pelamar dan URL webhook, jadi jangan dibagikan atau di-commit.

### Notifikasi Discord

Admin → **Konten** → isi _Webhook Discord Notifikasi Pelamar_. Kosongkan untuk mematikan.

---

## 🤖 IC Story Generator

1. Siapkan API key dari gateway AI yang OpenAI-compatible.
2. Isi `.env`, lalu jalankan `php artisan config:clear`:

```env
AI_API_KEY=key-anda
AI_MODEL=minimax/minimax-m4
# Opsional: gateway OpenAI-compatible lain (mis. 9router)
AI_API_URL=https://gateway.yupi.ai.id/v1
```

Tanpa key, halaman tetap terbuka tetapi tombol generate nonaktif. Batas pemakaian: **5 cerita per jam per pengunjung** dan **100 per hari** untuk seluruh situs. Untuk mereset hitungan: `php artisan cache:clear`.

> Pada paket gratis, Google dapat memakai isian untuk meningkatkan produknya. Jangan masukkan data pribadi asli.

---

## ⌨️ Perintah Harian

| Perintah                               | Fungsi                                        |
| -------------------------------------- | --------------------------------------------- |
| `composer run dev`                     | Server pengembangan                           |
| `npm run build`                        | Build aset produksi                           |
| `php artisan media:maintain --dry-run` | Lihat file yang akan dibersihkan              |
| `php artisan media:maintain`           | Bersihkan file dan buat thumbnail yang hilang |
| `php artisan schedule:list`            | Lihat jadwal otomatis                         |
| `php artisan cache:clear`              | Bersihkan cache konten                        |

---

## 🌐 Deploy ke Hosting

Cocok juga untuk **shared hosting**.

1. **Build aset** di komputer sendiri bila hosting tidak punya Node:
    ```bash
    npm run build
    ```
2. **Unggah proyek** termasuk `public/build`. Arahkan _document root_ ke folder `public/`.
3. **Atur `.env` produksi**:
    ```env
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://domain-anda.com
    ```
4. **Jalankan di server**:
    ```bash
    composer install --no-dev --optimize-autoloader
    php artisan key:generate        # hanya instalasi pertama
    php artisan migrate --force
    php artisan db:seed --force     # hanya instalasi pertama
    php artisan storage:link
    php artisan optimize
    ```
5. **Pasang cron** (setiap menit) untuk tugas terjadwal:
    ```cron
    * * * * * cd /path/ke/proyek && php artisan schedule:run >> /dev/null 2>&1
    ```
6. **Ganti password admin** (lihat [Login Admin](#-login-admin)).

> **Docker:** tersedia `Dockerfile` dan `docker-compose.yml`, tetapi belum diuji. Tahap build aset memakai image Node tanpa PHP, sementara plugin Wayfinder membutuhkan PHP, sehingga kemungkinan perlu disesuaikan.

---

## 🧪 Testing

Tes memakai database terpisah. Buat sekali saja:

```sql
CREATE DATABASE los_siniestros_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
npm run build          # tes membutuhkan manifest aset
php artisan test       # Pest
composer types:check   # PHPStan
npm run types:check    # TypeScript
npm run check          # lint & format frontend
```

> Matikan `composer run dev` saat menjalankan tes. Keberadaan `public/hot` membuat tes beranda gagal.

---

## 📁 Struktur Proyek

```text
app/
├── Console/Commands/   # media:maintain, faction:restore
├── Http/               # controller & validasi (publik dan Admin/)
├── Models/
├── Observers/
└── Services/           # konten, media, backup, SEO, notifikasi
config/faction.php      # template konten bawaan
database/               # migrasi, factory, seeder
resources/js/
├── components/         # komponen Vue
├── layouts/
├── pages/              # halaman Inertia (publik dan Admin/)
└── utils/
routes/web.php          # semua rute
tests/Feature/
```

---

## 🩹 Masalah Umum

| Gejala                                   | Solusi                                                  |
| ---------------------------------------- | ------------------------------------------------------- |
| Gambar upload tidak tampil (404)         | Hapus `public/storage`, lalu `php artisan storage:link` |
| `Unable to locate file in Vite manifest` | `npm run build` atau `composer run dev`                 |
| Konten lama masih muncul                 | `php artisan cache:clear`                               |
| Gagal konek database                     | Cek MariaDB sudah jalan dan isi `DB_*` di `.env`        |
| Tes beranda gagal mencari `ld+json`      | Matikan Vite dev server (hapus `public/hot`)            |

---

<div align="center">

_Dibuat untuk komunitas roleplay. Seluruh karakter dan organisasi bersifat fiksi dalam permainan._

</div>

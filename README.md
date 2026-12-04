# SILIH — Sistem Informasi Layanan Inventaris dan Hak Pakai

![](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![](https://img.shields.io/badge/React%2019-Inertia%20v2-61DAFB?style=flat-square&logo=react&logoColor=111827)
![](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)
[![](https://img.shields.io/badge/Lisensi-MIT-22c55e?style=flat-square)](LICENSE)

**SILIH** adalah aplikasi web manajemen inventaris dan layanan pinjam-pakai *multi-purpose* yang bisa digunakan untuk organisasi, institusi, perpustakaan, komunitas, ruang kreatif, maupun unit kerja internal. Nama **SILIH** terinspirasi dari bahasa Jawa yang artinya **pinjam**, sesuai tujuan aplikasi ini.

Aplikasi ini memang dirancang cukup sederhana agar berjalan andal di **shared hosting PHP 8.2+ & MySQL 8.0+** tanpa membutuhkan Redis, Supervisor, akses SSH, maupun runtime Node.js di server produksi.

---

## Daftar Isi
- [Fitur Utama](#fitur-utama)
- [Cuplikan Antarmuka](#cuplikan-antarmuka)
- [Tech Stack](#tech-stack)
- [Instalasi di Shared Hosting (cPanel/Tanpa SSH)](#instalasi-di-shared-hosting-cpaneltanpa-ssh)
- [Instalasi Lokal (Pengembangan)](#instalasi-lokal-pengembangan)
- [Konfigurasi Environment (.env)](#konfigurasi-environment-env)
- [Penjadwalan Shared Hosting (Cron Tunggal)](#penjadwalan-shared-hosting-cron-tunggal)
- [Pembaruan/Upgrade](#pembaruanupgrade)
- [Verifikasi Kualitas & Pengujian](#verifikasi-kualitas--pengujian)
- [Kontribusi](#kontribusi)
- [Lisensi](#lisensi)

---

## Fitur Utama

- **Inventaris Multi-Tipe & Lokasi:** Mendukung aset **Berseri** (*serialized unit*), **Stok Massal** (*bulk stock*), dan **Paket Kit** (*bundle*) lintas lokasi penyimpanan dengan skema atribut kustom per kategori.
- **Katalog Publik & Halaman QR:** Penelusuran publik beserta filter kategori/tipe/ketersediaan, panduan hak pakai (`/guidelines`), serta halaman tujuan pemindaian QR (`/item/{token}`) yang ramah perangkat seluler.
- **Check-Out & Check-In Lapangan via QR:** Pemindai kamera QR massal (`html5-qrcode`), verifikasi kelengkapan checklist, kompresi foto kondisi otomatis di browser, pencatatan deposit opsional, tanda tangan digital, serta dokumen serah terima **BAST PDF**.
- **Portal Anggota & Kalender Reservasi:** Pengajuan peminjaman terjadwal anti-bentrok berbasis penguncian transaksi database (`lockForUpdate`), daftar tunggu otomatis saat stok kosong, dan permohonan perpanjangan.
- **Kebijakan Pinjam & Pengingat Otomatis:** Mesin kebijakan global/per-kategori (batas item, durasi pinjam, kuota perpanjangan, sanksi penangguhan), pengingat harian via Email SMTP & Webhook JSON, serta pengingat WhatsApp 1-klik (`wa.me`) tanpa API berbayar.
- **Laporan, Audit Log & Pencadangan:** Laporan operasional bertab (**Utilisasi Aset**, **Tren Bulanan**, **Kondisi Unit**, **Keterlambatan**) dengan ekspor **CSV/PDF**, log audit kronologis yang tidak dapat diubah, serta ekspor cadangan ZIP murni PHP.
- **RBAC & Sakelar Modul Fitur:** Pemisahan akses untuk peran `super_admin`, `operator`, `auditor` (hanya baca), dan `member`, serta sakelar aktif/nonaktif untuk modul opsional melalui halaman Pengaturan.
- **Dukungan Bahasa & Instalasi Nol-SSH:** Mendukung Bahasa Indonesia (default) dan Bahasa Inggris, dilengkapi *Web Installer* (`/install`) dan SEO lengkap (*Open Graph*, *JSON-LD*, `/sitemap.xml`, `/robots.txt`).

---

## Cuplikan Antarmuka

Berikut beberapa tampilan utama aplikasi SILIH. Daftar lengkap seluruh 30 tangkapan layar untuk setiap peran pengguna dapat dilihat pada [SCREENSHOTS.md](SCREENSHOTS.md).

### Beranda Publik (`/`)
Menampilkan statistik koleksi aktif secara langsung, kartu pratinjau ketersediaan aset, serta daftar koleksi siap pinjam.

<kbd><img src="docs/screenshots/01-public-home.png" alt="" /></kbd>

### Katalog Aset Publik (`/catalog`)
Pencarian cepat, pil kategori horizontal, serta filter berdasarkan kategori, tipe aset, dan status ketersediaan.

<kbd><img src="docs/screenshots/02-public-catalog.png" alt="" /></kbd>

### Detail Aset & Halaman QR (`/item/{token}`)
Menampilkan spesifikasi atribut kustom, panduan penggunaan, kelengkapan standar, daftar unit fisik, dan tombol aksi sesuai peran.

<kbd><img src="docs/screenshots/03-public-item-detail.png" alt="" /></kbd>

### Dasbor Operasional (`/dashboard`)
Ringkasan peminjaman aktif, keterlambatan, reservasi menunggu persetujuan, pengingat jatuh tempo via WhatsApp, dan aktivitas terbaru.

<kbd><img src="docs/screenshots/10-operator-dashboard.png" alt="" /></kbd>

### Check-Out & Scan QR (`/admin/loans/checkout`)
Alur serah terima cepat menggunakan kamera QR, pemilihan peminjam, verifikasi checklist, foto kondisi, dan tanda tangan BAST.

<kbd><img src="docs/screenshots/12-operator-loans-checkout.png" alt="" /></kbd>

### Reservasi & Kalender Ketersediaan Anggota (`/member/reservations/create`)
Anggota dapat melihat rentang tanggal terpakai sebelum mengajukan jadwal peminjaman mandiri.

<kbd><img src="docs/screenshots/08-member-reservations-create.png" alt="" /></kbd>

---

## Tech Stack

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend** | PHP 8.2+, Laravel 12 |
| **Database** | MySQL 8.0+ (`InnoDB`, `utf8mb4_unicode_ci`) |
| **Frontend** | Inertia.js v2, React 19, TypeScript (strict), Tailwind CSS v4 |
| **RBAC & Audit** | `spatie/laravel-permission`, `spatie/laravel-activitylog` |
| **Ekspor & PDF** | `barryvdh/laravel-dompdf`, `spatie/simple-excel` |
| **Utilitas Lapangan** | `html5-qrcode`, `qrcode`, `signature_pad`, `lucide-react` |

---

## Instalasi di Shared Hosting (cPanel/Tanpa SSH)

Mode instalasi produksi SILIH tidak memerlukan Node.js maupun akses SSH di server shared hosting:

1. **Siapkan Berkas Produksi (secara lokal atau gunakan arsip rilis):**
   - Jika menyiapkan dari kode sumber di komputer lokal, pastikan dependensi PHP produksi dan aset Vite sudah terkompilasi:
     ```bash
     composer install --no-dev --optimize-autoloader
     npm install
     npm run build
     ```
   - Jika menggunakan paket rilis ZIP resmi, direktori `vendor/` dan hasil kompilasi `public/build/` biasanya sudah disertakan di dalam arsip.
2. **Buat Database MySQL:**
   - Dari cPanel (**MySQL Databases**), buat database kosong, pengguna database, serta kata sandinya, lalu berikan hak penuh (*All Privileges*) ke database tersebut.
3. **Unggah Berkas & Arahkan Document Root:**
   - Unggah seluruh proyek (termasuk `vendor/` dan `public/build/`, namun **jangan** sertakan `.env` lokal maupun `storage/app/installed.lock`) ke direktori di luar akses publik web, misalnya `/home/user/silih`.
   - Atur **Document Root** domain atau subdomain di cPanel agar menunjuk ke folder **`/home/user/silih/public`** sehingga `.env`, `storage/`, dan kode sumber tetap terlindungi.
4. **Pastikan Izin Tulis Direktori:**
   - Melalui **File Manager** cPanel, pastikan direktori berikut memiliki izin tulis (`775` atau `755` sesuai konfigurasi PHP server):
     - `storage/app/`
     - `storage/framework/`
     - `storage/logs/`
     - `bootstrap/cache/`
     - Direktori root aplikasi (atau berkas `.env` bila sudah dibuat manual), agar Web Installer dapat menulis konfigurasi `.env` dan `APP_KEY`.
5. **Jalankan Web Installer (`/install`):**
   - Kunjungi `https://domain-anda.org` di browser. Selama berkas `storage/app/installed.lock` belum ada, middleware `EnsureInstalled` akan otomatis mengarahkan seluruh kunjungan ke **`/install`**.
   - Ikuti 3 tahapan pada antarmuka Web Installer:
     1. **Pemeriksaan Persyaratan:** Memverifikasi PHP `>= 8.2.0`, ekstensi wajib (`pdo_mysql`, `mbstring`, `gd` atau `imagick`, `zip`, `json`, `fileinfo`), serta izin tulis folder.
     2. **Konfigurasi & Migrasi Database:** Menguji koneksi MySQL, membuat `APP_KEY` otomatis, menulis `.env` dari `.env.example`, menjalankan `migrate --force` serta `db:seed --force`, lalu menyimpan nama organisasi, zona waktu, dan bahasa awal.
     3. **Pembuatan Akun Super Admin & Penguncian:** Membuat pengguna `super_admin` pertama, masuk otomatis ke dasbor, lalu menulis `storage/app/installed.lock`.
   - Begitu `storage/app/installed.lock` tercipta, middleware `RedirectIfInstalled` secara permanen mengembalikan **`404 Not Found`** untuk semua rute `/install` dan `/install/*`.

> **Catatan Thumbnail Publik (Tanpa SSH):** Jika `public/storage` belum tertaut ke `storage/app/public` setelah pemasangan di cPanel, jalankan `php artisan storage:link` satu kali melalui cron cPanel atau buat *symlink* via skrip/file manager sesuai dukungan hosting.

---

## Instalasi Lokal (Pengembangan)

### Prasyarat
- **PHP >= 8.2** beserta ekstensi `pdo_mysql`, `mbstring`, `gd` (atau `imagick`), `zip`, `json`, `fileinfo`
- **Composer**
- **MySQL 8.0+**
- **Node.js >= 18 LTS** (disarankan **Node.js 20 LTS/22 LTS** untuk kompatibilitas Vite 6, React 19, dan Tailwind CSS v4) & **npm**

### Langkah Pemasangan
1. Klon repositori dan masuk ke folder proyek:
   ```bash
   git clone https://github.com/fadhilahkholiq/SILIH.git
   cd SILIH
   ```
2. Salin berkas konfigurasi environment dan pasang dependensi backend & frontend:
   ```bash
   cp .env.example .env
   composer install
   npm install
   ```
3. Sesuaikan koneksi database pada `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), lalu buat kunci aplikasi:
   ```bash
   php artisan key:generate
   ```
4. Jalankan migrasi, *seeder* awal, dan tautan penyimpanan publik (atau lewati langkah migrasi ini bila ingin menguji alur Web Installer di `/install`):
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
5. Jalankan lingkungan pengembangan aktif atau kompilasi produksi:
   - **Pengembangan aktif** (hot-reload Vite + server Laravel):
     ```bash
     # Cara cepat: menjalankan php artisan serve, queue:listen, pail, dan npm run dev sekaligus
     composer run dev
     ```
     Atau jalankan di dua terminal terpisah:
     ```bash
     php artisan serve
     npm run dev
     ```
   - **Kompilasi aset produksi lokal** (diperlukan bila menjalankan `php artisan serve` tanpa `npm run dev`):
     ```bash
     npm run build
     php artisan serve
     ```

### Akun Bawaan (Seeder)

Perintah `php artisan migrate --seed` menjalankan `DatabaseSeeder` (`RolePermissionSeeder`, `SettingSeeder`, dan `LendingPolicySeeder`) yang mengisi **4 peran RBAC standar**, pengaturan default, sakelar fitur, serta kebijakan peminjaman global.

**Demi keamanan, seeder tidak menyertakan akun pengguna atau kata sandi bawaan apa pun.**

| Peran (`UserRole`) | Cakupan Akses Utama |
| :--- | :--- |
| `super_admin` | Akses penuh sistem, sakelar fitur, kebijakan pinjam, pengguna, impor CSV, dan cadangan ZIP |
| `operator` | Pengelolaan aset, unit, kategori, lokasi, check-out/check-in QR, reservasi, dan pemeliharaan |
| `auditor` | Akses **hanya baca (*read-only*)** untuk pemantauan dasbor, laporan, dan log audit |
| `member` | Portal anggota mandiri untuk melihat pinjaman aktif, BAST pribadi, reservasi, dan daftar tunggu |

Untuk membuat akun awal pada instalasi lokal:
- **Melalui Web Installer (direkomendasikan):** Hapus `storage/app/installed.lock` (jika ada) dan buka `http://localhost:8000/install` untuk membuat `super_admin` melalui antarmuka web.
- **Melalui CLI (`tinker`):** Jika sudah menjalankan `php artisan migrate --seed`, Anda dapat membuat akun uji lokal cepat dan menambahkan akun lain lewat menu **Manajemen Pengguna** (`/admin/users`):
  ```bash
  php artisan tinker --execute='$u = App\Models\User::create(["name" => "Admin Lokal", "email" => "admin@example.org", "password" => "GantiPasswordKuat!", "is_active" => true]); $u->assignRole("super_admin");'
  ```

> **Peringatan Keamanan Produksi:** Selalu gunakan email organisasi yang valid dan kata sandi unik yang kuat saat membuat akun `super_admin` maupun operator. Jangan pernah memakai kata sandi contoh/uji coba pada lingkungan produksi.

---

## Konfigurasi Environment (`.env`)

Berikut variabel penting pada [`.env.example`](.env.example) beserta nilai bawaannya yang dirancang ramah shared hosting:

| Variabel | Nilai Default (`.env.example`) | Keterangan |
| :--- | :--- | :--- |
| `APP_NAME` | `SILIH` | Nama aplikasi yang ditampilkan sebagai fallback judul |
| `APP_ENV` | `local` | Gunakan `production` di server live |
| `APP_DEBUG` | `true` | **Wajib** ubah ke `false` di server produksi |
| `APP_URL` | `http://localhost` | URL kanonik lengkap aplikasi (mis. `https://inventaris.org`) |
| `APP_LOCALE` | `id` | Bahasa default antarmuka (`id` atau `en`) |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu sistem & jadwal pengingat cron |
| `SHARED_HOSTING_QUEUE_CRON` | `true` | Mengaktifkan pemrosesan antrean via cron per menit saat `QUEUE_CONNECTION=database` |
| `DB_CONNECTION` | `mysql` | Driver basis data (`mysql`) |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | Host dan port server MySQL 8.0+ |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | `silih` / `root` / *(kosong)* | Kredensial database MySQL aplikasi |
| `FILESYSTEM_DISK` | `local` | Menyimpan file sensitif (BAST PDF, foto kondisi, tanda tangan, backup) di disk privat |
| `QUEUE_CONNECTION` | `database` | Antrean berbasis tabel database tanpa Redis/Supervisor |
| `CACHE_STORE` & `SESSION_DRIVER` | `database` | Cache dan sesi berbasis database agar stabil di shared hosting |
| `MAIL_MAILER` | `log` | Ubah ke `smtp` di produksi agar pengingat jatuh tempo terkirim via email |
| `MAIL_HOST` / `MAIL_PORT` | `127.0.0.1` / `2525` | Host dan port server SMTP (mis. `587` atau `465`) |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | `null` / `null` | Kredensial otentikasi SMTP |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | `"hello@example.com"` / `"${APP_NAME}"` | Alamat dan nama pengirim notifikasi email otomatis |

---

## Penjadwalan Shared Hosting (Cron Tunggal)

Penjadwal (`routes/console.php`) menjalankan pengingat jatuh tempo (`SendDueReminders`), kedaluwarsa reservasi tak diambil (`ExpireUnclaimedReservations`), dan penangguhan otomatis (`CheckAutoSuspend`) pada pukul `07:00` sesuai zona waktu organisasi, sekaligus memproses antrean database setiap menit tanpa membutuhkan daemon Supervisor.

Tambahkan satu entri cron berikut di cPanel (**Cron Jobs**):

```cron
* * * * * php /path/ke/silih/artisan schedule:run >> /dev/null 2>&1
```

> **Catatan Versi PHP CLI di Shared Hosting:** Pada banyak server cPanel atau DirectAdmin, perintah `php` standar sering kali menunjuk ke versi PHP lama (misalnya PHP 7.4 atau 8.0). Jika terjadi galat versi PHP saat cron berjalan, ganti `php` dengan path biner **PHP 8.2+** yang sesuai di hosting Anda (contoh: `/usr/local/bin/ea-php82` atau `/usr/bin/php8.2`).

---

## Pembaruan/Upgrade

Saat memperbarui instalasi SILIH yang sudah berjalan, ikuti urutan aman berikut:

1. **Cadangkan Data Penting:**
   - Unduh arsip cadangan ZIP dari menu **Pengaturan** (Super Admin → `/admin/backups/download`) atau ekspor database MySQL secara langsung.
   - Pastikan Anda memiliki salinan berkas `.env` serta direktori `storage/app/` (termasuk `storage/app/installed.lock`, dokumen BAST privat, foto inspeksi, dan gambar katalog di `storage/app/public/`).
2. **Perbarui Berkas Aplikasi:**
   - Jika memakai Git: jalankan `git pull` pada branch rilis yang diinginkan dan pasang dependensi baru (`composer install --no-dev --optimize-autoloader`).
   - Jika tanpa SSH (cPanel): unggah dan timpa berkas kode aplikasi baru tanpa menghapus/menimpa `.env` maupun folder `storage/`.
3. **Jalankan Migrasi Database:**
   - Jalankan migrasi dengan flag produksi (aman untuk skema tambahan tanpa menghapus data yang ada):
     ```bash
     php artisan migrate --force
     ```
4. **Perbarui Aset Frontend:**
   - Kompilasi ulang aset frontend secara lokal dengan `npm run build`, atau unggah folder `public/build/` dari arsip rilis terbaru.
5. **Segarkan Cache Aplikasi:**
   ```bash
   php artisan optimize:clear
   ```
   *(Jika Anda mengaktifkan cache produksi Laravel, jalankan kembali `php artisan config:cache && php artisan route:cache && php artisan view:cache`.)*

---

## Verifikasi Kualitas & Pengujian

Jalankan seluruh pemeriksaan berikut untuk memastikan kesesuaian gaya kode, keamanan tipe, dan integritas logika transaksi:

```bash
# 1. Gaya kode PHP (Laravel Pint)
./vendor/bin/pint --test

# 2. Pengujian otomatis backend (PHPUnit)
php artisan test

# 3. Pemeriksaan tipe TypeScript ketat
npm run typecheck

# 4. Build aset produksi Vite
npm run build
```

---

## Kontribusi

Kontribusi dari pengelola komunitas maupun pengembang sangat diterima:

1. **Laporkan Bug atau Ajukan Fitur:** Buka **Issue** pada repositori GitHub (`https://github.com/fadhilahkholiq/SILIH/issues`) dengan menyertakan langkah reproduksi, versi PHP/MySQL, atau deskripsi kebutuhan operasional.
2. **Ajukan Pull Request:**
   - Lakukan *fork* repositori dan buat branch fitur/perbaikan baru dari branch utama.
   - Ikuti konvensi Laravel dan standar pengodean proyek (termasuk penggunaan `DB::transaction()` + `lockForUpdate()` untuk mutasi stok/reservasi dan terjemahan dwibahasa di `lang/id/` serta `lang/en/`).
   - Pastikan seluruh 4 perintah pada bagian [Verifikasi Kualitas & Pengujian](#verifikasi-kualitas--pengujian) (`pint --test`, `php artisan test`, `npm run typecheck`, dan `npm run build`) lulus seluruhnya sebelum mengirimkan Pull Request.

---

## Lisensi

Proyek ini dirilis dengan lisensi **MIT**. Lihat berkas [LICENSE](LICENSE) untuk teks lisensi selengkapnya.

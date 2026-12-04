# Galeri Tangkapan Layar SILIH

Dokumentasi visual seluruh fitur **SILIH** (*Sistem Informasi Layanan Inventaris dan Hak Pakai*) yang dikelompokkan berdasarkan peran pengguna (*RBAC*): **Publik (Tamu)**, **Anggota (`member`)**, **Operator (`operator`)**, **Auditor (`auditor`)**, dan **Super Admin (`super_admin`)**.

---

## Daftar Isi
- [1. Publik/Tamu](#1-publik--tamu)
- [2. Anggota (`member`)](#2-anggota-member)
- [3. Operator (`operator`)](#3-operator-operator)
- [4. Auditor (`auditor` — Hanya Baca)](#4-auditor-auditor--hanya-baca)
- [5. Super Admin (`super_admin`)](#5-super-admin-super_admin)

---

## 1. Publik/Tamu

Akses terbuka tanpa perlu masuk untuk menelusuri inventaris publik, memindai label QR barang, serta membaca ketentuan hak pakai komunitas.

### Beranda (`/`)
Halaman utama menampilkan ringkasan statistik inventaris aktif secara langsung, kartu pratinjau ketersediaan aset, cuplikan koleksi siap pinjam, serta penjelasan alur layanan SILIH.

<kbd><img src="docs/screenshots/01-public-home.png" alt="" /></kbd>

### Katalog Aset Publik (`/catalog`)
Daftar seluruh aset publik lengkap dengan bilah pencarian, filter kategori, tipe aset (*Berseri*, *Massal*, *Paket Kit*), filter stok tersedia, dan pil kategori cepat.

<kbd><img src="docs/screenshots/02-public-catalog.png" alt="" /></kbd>

### Detail Aset & Halaman QR Publik (`/item/{token}`)
Halaman tujuan saat kode QR pada aset atau unit fisik dipindai. Menampilkan foto terbingkai, atribut kustom, panduan penggunaan, kelengkapan standar, daftar unit fisik, serta tombol aksi sesuai peran pengguna.

<kbd><img src="docs/screenshots/03-public-item-detail.png" alt="" /></kbd>

### Panduan Hak Pakai (`/guidelines`)
Halaman panduan resmi yang merangkum ketentuan umum hak pakai, langkah peminjaman dan pengembalian, serta tata cara perpanjangan, daftar tunggu, dan pelaporan insiden.

<kbd><img src="docs/screenshots/04-public-guidelines.png" alt="" /></kbd>

### Halaman Masuk (`/login`)
Antarmuka layar terbagi (*split-screen*) untuk autentikasi seluruh peran pengguna dengan tombol tampil/sembunyikan kata sandi dan tautan kembali ke katalog publik.

<kbd><img src="docs/screenshots/05-auth-login.png" alt="" /></kbd>

---

## 2. Anggota (`member`)

Portal mandiri bagi anggota terdaftar untuk memantau pinjaman aktif, mengunduh BAST pribadi, mengajukan reservasi, dan mengikuti daftar tunggu.

### Dasbor Portal Anggota (`/member/dashboard`)
Menampilkan daftar pinjaman aktif beserta hitung mundur jatuh tempo, pengajuan perpanjangan pinjaman, unduhan dokumen BAST PDF, status reservasi, dan entri daftar tunggu milik anggota sendiri.

<kbd><img src="docs/screenshots/06-member-dashboard.png" alt="" /></kbd>

### Reservasi Saya (`/member/reservations`)
Riwayat dan status seluruh permohonan reservasi milik anggota (menunggu persetujuan, disetujui, ditolak, dibatalkan, atau telah dikonversi menjadi peminjaman).

<kbd><img src="docs/screenshots/07-member-reservations.png" alt="" /></kbd>

### Buat Reservasi Baru (`/member/reservations/create`)
Formulir pengajuan peminjaman terjadwal yang dilengkapi **Kalender Ketersediaan Aset** untuk mencegah bentrok jadwal dan kapasitas stok.

<kbd><img src="docs/screenshots/08-member-reservations-create.png" alt="" /></kbd>

### Daftar Tunggu Ketersediaan (`/member/waitlists`)
Halaman antrean bagi anggota untuk mendaftarkan diri pada aset yang sedang kosong agar otomatis diberi notifikasi ketika aset kembali tersedia.

<kbd><img src="docs/screenshots/09-member-waitlists.png" alt="" /></kbd>

---

## 3. Operator (`operator`)

Peran operasional lapangan yang mengelola transaksi check-out/check-in via QR, persetujuan reservasi, pemeliharaan aset, direktori peminjam, dan laporan operasional.

### Dasbor Operasional (`/dashboard`)
Ringkasan metrik harian (pinjaman aktif, keterlambatan, pemeliharaan berjalan, reservasi menunggu), daftar jatuh tempo dengan tombol pengingat WhatsApp 1-klik (`wa.me`), serta linimasa aktivitas terbaru.

<kbd><img src="docs/screenshots/10-operator-dashboard.png" alt="" /></kbd>

### Daftar Peminjaman (`/admin/loans`)
Pemantauan seluruh transaksi peminjaman aktif, sebagian kembali, selesai kembali, dan terlambat lengkap dengan filter status dan pencarian kode.

<kbd><img src="docs/screenshots/11-operator-loans.png" alt="" /></kbd>

### Check-Out & Scan QR (`/admin/loans/checkout`)
Alur serah terima mobile-first dengan pemindai kamera QR massal/unit, pemilihan peminjam, verifikasi checklist kelengkapan, pencatatan deposit opsional, unggah foto kondisi, dan tanda tangan digital BAST.

<kbd><img src="docs/screenshots/12-operator-loans-checkout.png" alt="" /></kbd>

### Detail Peminjaman & Check-In (`/admin/loans/{id}`)
Rincian transaksi peminjaman untuk memproses pengembalian penuh/sebagian, meninjau perpanjangan, mengunduh BAST PDF, melihat foto kondisi, serta mencatat kerusakan saat check-in.

<kbd><img src="docs/screenshots/13-operator-loans-show.png" alt="" /></kbd>

### Antrean Persetujuan Reservasi & Perpanjangan (`/admin/reservations`)
Antrean terpusat bagi operator untuk menyetujui atau menolak pengajuan reservasi dan permintaan perpanjangan anggota, serta mengonversi reservasi disetujui langsung ke check-out.

<kbd><img src="docs/screenshots/14-operator-reservations.png" alt="" /></kbd>

### Direktori Peminjam (`/admin/borrowers`)
Daftar identitas peminjam internal maupun eksternal beserta kuota pinjaman aktif, riwayat pinjam, dan status penangguhan (*suspended*).

<kbd><img src="docs/screenshots/15-operator-borrowers.png" alt="" /></kbd>

### Master Aset Inventaris (`/admin/assets`)
Katalog manajemen seluruh aset berseri, massal, dan paket kit beserta tombol cepat menuju cetak label QR dan tambah aset baru.

<kbd><img src="docs/screenshots/16-operator-assets.png" alt="" /></kbd>

### Detail Master Aset (`/admin/assets/{id}`)
Menampilkan rincian lengkap aset, manajemen unit fisik berseri, kode QR siap pindai, serta riwayat perpindahan lokasi aset.

<kbd><img src="docs/screenshots/17-operator-assets-show.png" alt="" /></kbd>

### Cetak Label QR (`/admin/assets/print-qr`)
Pembuat lembar stiker QR vektor berbasis browser (mendukung tata letak **Grid Stiker A4** dan **Label Termal 58mm**) siap cetak tanpa beban server.

<kbd><img src="docs/screenshots/18-operator-assets-print-qr.png" alt="" /></kbd>

### Kategori & Skema Atribut Kustom (`/admin/categories`)
Pengelolaan hierarki kategori inventaris, aturan persetujuan per kategori, dan perancang skema atribut kustom (*ISBN, penulis, nomor seri*, dan lainnya).

<kbd><img src="docs/screenshots/19-operator-categories.png" alt="" /></kbd>

### Lokasi Penyimpanan & Perpindahan (`/admin/locations`)
Pengelolaan hierarki gedung/rak penyimpanan serta pencatatan mutasi perpindahan fisik aset antar lokasi.

<kbd><img src="docs/screenshots/20-operator-locations.png" alt="" /></kbd>

### Pemeliharaan & Laporan Insiden (`/admin/maintenance`)
Pencatatan jadwal/proses perawatan unit maupun stok massal serta penanganan laporan insiden kerusakan atau kehilangan hingga penyelesaian (*repaired*, *replaced*, *written_off*).

<kbd><img src="docs/screenshots/21-operator-maintenance.png" alt="" /></kbd>

### Laporan Operasional (`/admin/reports`)
Tampilan bertab untuk analisis **Utilisasi Aset**, **Tren Bulanan**, **Kondisi Unit**, dan **Keterlambatan**, masing-masing dilengkapi ekspor langsung ke format **CSV** dan **PDF**.

<kbd><img src="docs/screenshots/22-operator-reports.png" alt="" /></kbd>

---

## 4. Auditor (`auditor` — Hanya Baca)

Peran pengawasan yang bersifat **hanya baca (*strictly read-only*)** di seluruh sistem tanpa kemampuan mengubah data atau memproses transaksi.

### Dasbor Auditor (`/dashboard`)
Menampilkan statistik dan aktivitas terbaru dalam mode baca saja tanpa tombol aksi mutasi maupun tombol Scan QR di bilah atas.

<kbd><img src="docs/screenshots/23-auditor-dashboard.png" alt="" /></kbd>

### Log Audit Aktivitas (`/admin/audit-logs`)
Jejak audit kronologis yang tidak dapat diubah (*immutable*) berisi kalimat aktivitas yang mudah dibaca manusia untuk seluruh perubahan data dan pelampauan kebijakan.

<kbd><img src="docs/screenshots/24-auditor-audit-logs.png" alt="" /></kbd>

### Pengaturan Sistem — Mode Hanya Baca (`/admin/settings`)
Auditor tetap dapat meninjau konfigurasi organisasi dan sakelar modul fitur yang aktif, dengan spanduk peringatan hanya-baca dan seluruh kolom input dinonaktifkan.

<kbd><img src="docs/screenshots/25-auditor-settings-readonly.png" alt="" /></kbd>

---

## 5. Super Admin (`super_admin`)

Memiliki akses penuh ke seluruh fitur operator ditambah pengelolaan khusus tingkat sistem: impor massal CSV, mesin kebijakan peminjaman, manajemen akun/peran, pengaturan fitur, dan pencadangan basis data.

### Tambah Aset Baru (`/admin/assets/create`)
Formulir pembuatan aset (berseri, massal, atau paket kit) dengan atribut dinamis per kategori, templat checklist serah terima, dan kompresi foto otomatis di sisi klien.

<kbd><img src="docs/screenshots/26-admin-assets-create.png" alt="" /></kbd>

### Impor Massal Aset via CSV (`/admin/assets/import`)
Unggah berkas CSV sesuai templat resmi untuk memasukkan banyak aset sekaligus secara atomik (*rollback* penuh jika ada baris tidak valid).

<kbd><img src="docs/screenshots/27-admin-assets-import.png" alt="" /></kbd>

### Kebijakan Peminjaman (`/admin/policies`)
Pengaturan aturan global maupun per kategori untuk batas maksimum item aktif, durasi pinjam maksimal, kuota perpanjangan, kewajiban BAST/deposit, dan sanksi keterlambatan.

<kbd><img src="docs/screenshots/28-admin-policies.png" alt="" /></kbd>

### Manajemen Pengguna & Peran (`/admin/users`)
Pembuatan akun pengguna, penetapan peran (`super_admin`, `operator`, `auditor`, `member`), serta aktivasi atau penonaktifan akses akun.

<kbd><img src="docs/screenshots/29-admin-users.png" alt="" /></kbd>

### Pengaturan Sistem & Sakelar Modul Fitur (`/admin/settings?tab=features`)
Konfigurasi sistem bertab (Profil Organisasi, Modul Fitur, Notifikasi & Pengingat, Format Penomoran) beserta tombol **Unduh Arsip Cadangan (ZIP)** khusus Super Admin.

<kbd><img src="docs/screenshots/30-admin-settings.png" alt="" /></kbd>

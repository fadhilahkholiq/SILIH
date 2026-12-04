<?php

return [
    'user_role' => [
        'super_admin' => 'Super Admin',
        'operator' => 'Operator',
        'auditor' => 'Auditor',
        'member' => 'Anggota',
    ],
    'asset_type' => [
        'serialized' => 'Berseri',
        'bulk' => 'Massal',
        'kit' => 'Paket Kit',
    ],
    'asset_status' => [
        'active' => 'Aktif',
        'archived' => 'Diarsipkan',
    ],
    'unit_condition' => [
        'good' => 'Baik',
        'fair' => 'Cukup',
        'needs_repair' => 'Perlu Perbaikan',
        'damaged' => 'Rusak',
        'lost' => 'Hilang',
    ],
    'unit_status' => [
        'available' => 'Tersedia',
        'loaned' => 'Dipinjam',
        'reserved' => 'Direservasi',
        'maintenance' => 'Pemeliharaan',
        'retired' => 'Pensiun',
    ],
    'custom_field_type' => [
        'text' => 'Teks',
        'number' => 'Angka',
        'date' => 'Tanggal',
        'boolean' => 'Ya/Tidak',
        'select' => 'Pilihan',
    ],
    'loan_status' => [
        'active' => 'Aktif',
        'partially_returned' => 'Sebagian Kembali',
        'returned' => 'Selesai Kembali',
        'overdue' => 'Terlambat',
        'cancelled' => 'Dibatalkan',
    ],
    'loan_item_status' => [
        'loaned' => 'Dipinjam',
        'partially_returned' => 'Sebagian Kembali',
        'returned' => 'Dikembalikan',
        'damaged' => 'Rusak',
        'lost' => 'Hilang',
    ],
    'deposit_type' => [
        'cash' => 'Uang Tunai',
        'identity_card' => 'Kartu Identitas',
        'other' => 'Lainnya',
    ],
    'deposit_status' => [
        'held' => 'Ditahan',
        'returned' => 'Dikembalikan',
        'forfeited' => 'Hangus',
    ],
    'reservation_status' => [
        'pending' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'converted' => 'Sudah Check-Out',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ],
    'waitlist_status' => [
        'waiting' => 'Menunggu',
        'notified' => 'Tersedia (Dinotifikasi)',
        'fulfilled' => 'Terpenuhi',
        'cancelled' => 'Dibatalkan',
    ],
    'renewal_request_status' => [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ],
    'maintenance_type' => [
        'corrective' => 'Korektif/Perbaikan',
        'preventive' => 'Preventif/Berkala',
        'inspection' => 'Inspeksi',
    ],
    'maintenance_status' => [
        'scheduled' => 'Terjadwal',
        'in_progress' => 'Sedang Dikerjakan',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ],
    'incident_severity' => [
        'minor_damage' => 'Kerusakan Ringan',
        'major_damage' => 'Kerusakan Berat',
        'lost' => 'Hilang',
    ],
    'incident_resolution' => [
        'open' => 'Terbuka',
        'repaired' => 'Diperbaiki',
        'replaced' => 'Diganti',
        'written_off' => 'Dihapusbukukan',
    ],
];

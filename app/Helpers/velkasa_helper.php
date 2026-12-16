<?php

/**
 * Metode pemisahan fungsi prosedural reusable (Autoload Helper PHP dengan guard function_exists) dari materi Teori P2 (Modularitas), Teori P4 (Manipulasi String/Angka), dan Praktikum P8 (CI4 Helpers), berfungsi menyediakan utilitas pemformatan Rupiah/tanggal Indonesia, tag '*wajib diisi', pengecekan hak akses RBAC UI, dan kelas warna indikator secara terpusat agar View bebas logika rumit.
 */

if (!function_exists('format_rupiah')) {
    /**
     * Metode casting numerik eksplisit (int/float/round) dan pemformatan ribuan number_format(..., 0, ',', '.') dengan operator ternary dari materi Teori P3 (Type Casting) dan Teori P4 (Manipulasi Angka), berfungsi mengubah nominal mentah database menjadi string mata uang Rupiah bertitik ribuan yang seragam.
     */
    function format_rupiah(int|float|string $nominal, bool $denganPrefix = true): string
    {
        $angka = (int) round((float) $nominal);
        $formatted = number_format(abs($angka), 0, ',', '.');
        $prefix = $denganPrefix ? 'Rp ' : '';

        return $angka < 0 ? '-' . $prefix . $formatted : $prefix . $formatted;
    }
}

if (!function_exists('format_tanggal_id')) {
    /**
     * Metode pemecahan string tanggal substr() dan explode('-', ...) disertai pemetaan array asosiatif bulan dan sprintf() dari materi Teori P3 (Array Asosiatif) dan Teori P4 (Manipulasi String), berfungsi mengubah tanggal ISO YYYY-MM-DD menjadi label ringkas bahasa Indonesia seperti '12 Nov' atau '12 Nov 2026'.
     */
    function format_tanggal_id(string $tanggal, bool $denganTahun = false): string
    {
        if ($tanggal === '') {
            return '-';
        }

        $bulanSingkat = [
            '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
            '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
            '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
        ];

        $parts = explode('-', substr($tanggal, 0, 10));
        if (count($parts) !== 3) {
            return $tanggal;
        }

        [$tahun, $bulan, $hari] = $parts;
        $namaBulan = $bulanSingkat[$bulan] ?? $bulan;

        return $denganTahun
            ? sprintf('%02d %s %s', (int) $hari, $namaBulan, $tahun)
            : sprintf('%02d %s', (int) $hari, $namaBulan);
    }
}

if (!function_exists('nama_bulan_id')) {
    /**
     * Metode manipulasi string explode('-', ...) dan penggabungan (concatenation) kamus array bulan lengkap dari materi Teori P3 dan Teori P4, berfungsi menerjemahkan filter bulan 'YYYY-MM' menjadi label lengkap seperti 'November 2026' pada header dan dropdown.
     */
    function nama_bulan_id(string $ym): string
    {
        $bulanLengkap = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
        ];

        $parts = explode('-', $ym);
        if (count($parts) !== 2) {
            return $ym;
        }

        [$tahun, $bulan] = $parts;
        return ($bulanLengkap[$bulan] ?? $bulan) . ' ' . $tahun;
    }
}

if (!function_exists('format_persen_id')) {
    /**
     * Metode pemformatan angka desimal satu angka di belakang koma (number_format dengan separator ',' dan logika &&) dari materi Teori P4 (Operator Logika & Angka), berfungsi menampilkan rasio pertumbuhan KPI atau serapan anggaran divisi bertanda '+' bila positif.
     */
    function format_persen_id(float $nilai, bool $denganTanda = true): string
    {
        $formatted = number_format($nilai, 1, ',', '.');
        if ($denganTanda && $nilai > 0) {
            return '+' . $formatted . '%';
        }

        return $formatted . '%';
    }
}

if (!function_exists('label_status_rekonsiliasi')) {
    /**
     * Metode ekspresi kondisional match PHP 8 dengan ucfirst() dan array asosiatif pengembalian metadata dari materi Teori P2-P4, berfungsi memetakan status rekonsiliasi ('cocok', 'selisih', 'tanpa_nota') menjadi teks label dan kelas badge warna konsisten di seluruh tabel.
     *
     * @return array{label: string, badgeClass: string, shortTag: string}
     */
    function label_status_rekonsiliasi(string $status): array
    {
        return match ($status) {
            'cocok' => [
                'label'      => 'Cocok',
                'badgeClass' => 'badge-status-cocok',
                'shortTag'   => 'Terverifikasi',
            ],
            'selisih' => [
                'label'      => 'Selisih',
                'badgeClass' => 'badge-status-selisih',
                'shortTag'   => 'Perlu Cocokkan',
            ],
            'tanpa_nota' => [
                'label'      => 'Nota Hilang',
                'badgeClass' => 'badge-status-nota',
                'shortTag'   => 'Butuh Nota',
            ],
            default => [
                'label'      => ucfirst($status),
                'badgeClass' => 'badge-status-netral',
                'shortTag'   => 'Diperiksa',
            ],
        };
    }
}

if (!function_exists('label_wajib_diisi')) {
    /**
     * Metode generasi komponen HTML terproteksi anti-XSS memakai esc($id, 'attr') dari materi Teori P10 (Keamanan XSS) dan Praktikum P10 (Helper esc CI4), berfungsi merender penanda '*wajib diisi' secara seragam pada setiap kolom input wajib termasuk kontrol dinamis berbasis ID.
     */
    function label_wajib_diisi(string $id = '', bool $hidden = false): string
    {
        $idAttr = $id !== '' ? ' id="' . esc($id, 'attr') . '"' : '';
        $classes = 'ko-req-tag' . ($hidden ? ' d-none' : '');

        return '<span' . $idAttr . ' class="' . $classes . '">*wajib diisi</span>';
    }
}

if (!function_exists('user_role')) {
    /**
     * Metode pembacaan state peran pengguna dari session server (session()->get('user_role')) dengan casting string eksplisit dari materi Teori P3 dan Teori P10 (Session RBAC), berfungsi menyediakan nama peran aktif ('admin', 'pembina', atau 'pengurus') untuk logika otorisasi View.
     */
    function user_role(): string
    {
        return (string) (session()->get('user_role') ?? '');
    }
}

if (!function_exists('can_edit_or_delete')) {
    /**
     * Metode pemeriksaan hak akses ketat in_array(..., true) terhadap peran ['admin', 'pembina'] dari materi Teori P3 (Perbandingan Ketat ===) dan Teori P10 (RBAC UI), berfungsi menyembunyikan tombol tambah/edit/hapus/cocokkan kategori, divisi, maupun transaksi dari tampilan Pengurus.
     */
    function can_edit_or_delete(): bool
    {
        return in_array(user_role(), ['admin', 'pembina'], true);
    }
}

if (!function_exists('can_manage_accounts')) {
    /**
     * Metode otorisasi peran ketat (user_role() === 'admin') dari materi Teori P3 dan Teori P10 (RBAC Menu Admin), berfungsi membatasi kemunculan tombol menuju halaman Manajemen Akun (/akun/manajemen) hanya bagi pengguna berstatus Admin.
     */
    function can_manage_accounts(): bool
    {
        return user_role() === 'admin';
    }
}

if (!function_exists('warna_fill_class')) {
    /**
     * Metode pemetaan match PHP 8 terhadap pilihan warna indikator badge/progress bar dari materi Teori P3-P4 dan Praktikum P9 (CSS Utility Kelas Warna), berfungsi mengubah nilai warna divisi/kategori ('cyan', 'emerald', 'indigo', 'amber', 'rose') menjadi kelas CSS .ko-fill-*.
     */
    function warna_fill_class(string $warna): string
    {
        return match ($warna) {
            'amber'   => 'ko-fill-amber',
            'rose'    => 'ko-fill-rose',
            'emerald' => 'ko-fill-emerald',
            'indigo'  => 'ko-fill-indigo',
            default   => 'ko-fill-cyan',
        };
    }
}

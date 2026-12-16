<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Metode Active Record & Query Builder agregasi bulanan pada tabel divisi ($allowedFields batas anggaran & warna indikator) dari materi Teori P9 (LEFT JOIN & GROUP BY) dan Praktikum P8 (Model CI4), berfungsi menyediakan data master divisi, serapan pengeluaran terhadap batas anggaran, dan validasi sebelum hapus.
 */
class DivisiModel extends Model
{
    protected $table            = 'divisi';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'kode_divisi',
        'nama_divisi',
        'warna_badge',
        'penanggung_jawab',
        'anggaran_bulanan',
    ];

    /**
     * Metode SQL LEFT JOIN kondisi tanggal BETWEEN ($this->db->escape) dengan fungsi agregat COALESCE(SUM(CASE ...), 0) dan COUNT() dari materi Teori P9 (JOIN, BETWEEN, SUM, GROUP BY) serta Teori P10 (Escape Parameter), berfungsi menghitung realisasi belanja tiap divisi terhadap batas anggaran bulan terpilih tanpa menghilangkan divisi yang belum bertransaksi.
     */
    public function getDivisiWithRealisasi(string $bulan = '2026-11'): array
    {
        $awal  = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));

        return $this->db->table('divisi d')
            ->select('d.*, COALESCE(SUM(CASE WHEN t.id IS NOT NULL THEN t.nominal ELSE 0 END), 0) AS total_keluar, COUNT(t.id) AS jumlah_transaksi')
            ->join(
                'transaksi_kas t',
                "t.divisi_id = d.id AND t.jenis = 'keluar' AND t.deleted_at IS NULL AND t.tanggal BETWEEN "
                . $this->db->escape($awal) . ' AND ' . $this->db->escape($akhir),
                'left'
            )
            ->groupBy('d.id')
            ->orderBy('d.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Metode pemeriksaan ketergantungan Foreign Key memakai countAllResults() terhadap tabel transaksi_kas dari materi Teori P9 (Integritas FK RESTRICT) dan Teori P10, berfungsi mencegah master divisi dihapus apabila masih dirujuk oleh transaksi aktif maupun terarsip.
     */
    public function isUsedInTransactions(int $divisiId): bool
    {
        $count = $this->db->table('transaksi_kas')
            ->where('divisi_id', $divisiId)
            ->countAllResults();

        return $count > 0;
    }
}

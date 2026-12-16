<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Metode Query Builder Model ($table, $primaryKey, $allowedFields) disertai loop post-test DO-WHILE dan agregasi SQL dari materi Teori P6 (DO-WHILE), Teori P9 (JOIN & GROUP BY), Teori P10 (Proteksi FK), dan Praktikum P8 (Model CI4), berfungsi mengelola kategori pemasukan/pengeluaran, statistik nominal, dan pembangkitan kode otomatis KAT-M/K.
 */
class KategoriKasModel extends Model
{
    protected $table            = 'kategori_kas';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'kode_kategori',
        'nama_kategori',
        'tipe',
        'warna_badge',
        'deskripsi',
    ];

    /**
     * Metode SQL LEFT JOIN bersyarat rentang tanggal BETWEEN yang diamankan $this->db->escape() serta preg_match() dari materi Teori P4 (Regex) dan Teori P9 (JOIN, COALESCE, SUM, GROUP BY), berfungsi menghitung jumlah transaksi serta total nominal per kategori baik lintas periode maupun per bulan tertentu.
     */
    public function getKategoriWithStats(?string $bulan = null): array
    {
        $joinCond = 't.kategori_id = k.id AND t.deleted_at IS NULL';
        if ($bulan !== null && preg_match('/^\d{4}-\d{2}$/', $bulan) === 1) {
            $awal  = $bulan . '-01';
            $akhir = date('Y-m-t', strtotime($awal));
            $joinCond .= ' AND t.tanggal BETWEEN ' . $this->db->escape($awal) . ' AND ' . $this->db->escape($akhir);
        }

        return $this->db->table('kategori_kas k')
            ->select('k.*, COUNT(t.id) AS jumlah_transaksi, COALESCE(SUM(t.nominal), 0) AS total_nominal')
            ->join('transaksi_kas t', $joinCond, 'left')
            ->groupBy('k.id')
            ->orderBy('k.tipe', 'ASC')
            ->orderBy('k.kode_kategori', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Metode pengecekan relasi Foreign Key menggunakan countAllResults() dari materi Teori P9 (Constraint FK) dan Teori P10 (Proteksi Hapus), berfungsi menolak penghapusan kategori kas yang sudah pernah dipakai dalam tabel transaksi_kas.
     */
    public function isUsedInTransactions(int $kategoriId): bool
    {
        $count = $this->db->table('transaksi_kas')
            ->where('kategori_id', $kategoriId)
            ->countAllResults();

        return $count > 0;
    }

    /**
     * Metode perulangan post-test do { ... } while ($exists) dan str_pad() dengan operator ternary dari materi Teori P6 (Slide 5-12 Perulangan DO-WHILE) dan Teori P4 (Manipulasi String), berfungsi membentuk kode unik KAT-Mxx / KAT-Kxx minimal satu kali lalu mengulang increment hingga bebas duplikasi di database.
     */
    public function generateNextKode(string $tipe): string
    {
        $prefix = $tipe === 'masuk' ? 'KAT-M' : 'KAT-K';
        $count = $this->where('tipe', $tipe)->countAllResults() + 1;

        do {
            $candidate = $prefix . str_pad((string) $count, 2, '0', STR_PAD_LEFT);
            $exists = $this->where('kode_kategori', $candidate)->countAllResults() > 0;
            $count++;
        } while ($exists);

        return $candidate;
    }
}

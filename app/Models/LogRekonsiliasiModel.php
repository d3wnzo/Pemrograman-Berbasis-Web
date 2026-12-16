<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

/**
 * Metode Query Builder MVC Multi-JOIN untuk tabel audit log_rekonsiliasi ($useTimestamps = false, $allowedFields ketat) dari materi Teori P9 (Multi-JOIN, ORDER BY, LIMIT) dan Teori P10 (Audit Trail Rekonsiliasi), berfungsi menyediakan riwayat perubahan status dan nominal dari fitur Cocokkan secara terstruktur.
 */
class LogRekonsiliasiModel extends Model
{
    protected $table            = 'log_rekonsiliasi';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'transaksi_id',
        'user_id',
        'status_sebelum',
        'status_sesudah',
        'nominal_sebelum',
        'nominal_sesudah',
        'nomor_bukti_baru',
        'catatan',
        'created_at',
    ];

    /**
     * Metode Query Builder INNER JOIN 3 tabel (log_rekonsiliasi + transaksi_kas + users) dengan filter opsional regex preg_match(), ORDER BY DESC, dan LIMIT dari materi Teori P4 dan Teori P9 (Multi-JOIN & Sorting), berfungsi menampilkan jejak audit rekonsiliasi terbaru bersama nama petugas pemeriksa di modul Laporan.
     */
    public function getRecentLogs(int $limit = 15, ?string $bulan = null): array
    {
        $builder = $this->db->table('log_rekonsiliasi l')
            ->select('l.*, t.kode_transaksi, t.judul, t.tanggal, u.nama AS nama_petugas')
            ->join('transaksi_kas t', 't.id = l.transaksi_id')
            ->join('users u', 'u.id = l.user_id')
            ->where('t.deleted_at', null);

        if ($bulan !== null && preg_match('/^\d{4}-\d{2}$/', $bulan) === 1) {
            $awal  = $bulan . '-01';
            $akhir = date('Y-m-t', strtotime($awal));
            $builder->where('t.tanggal >=', $awal)
                ->where('t.tanggal <=', $akhir);
        }

        return $builder->orderBy('l.created_at', 'DESC')
            ->orderBy('l.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}

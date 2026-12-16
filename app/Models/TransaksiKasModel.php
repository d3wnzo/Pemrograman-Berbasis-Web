<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

/**
 * Metode pusat data MVC Model ($useSoftDeletes = true, $allowedFields) menggunakan Query Builder terparameter, agregasi SQL, DO-WHILE, dan DB Transaction dari materi Teori P6, P9, P10, P11, serta Praktikum P8, berfungsi mengelola seluruh logika transaksi kas mulai dari KPI dashboard, grafik, pencarian berpaginasi, pembangkitan kode unik, hingga rekonsiliasi atomik.
 */
class TransaksiKasModel extends Model
{
    protected $table            = 'transaksi_kas';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $deletedField     = 'deleted_at';

    protected $allowedFields    = [
        'kode_transaksi',
        'tanggal',
        'jenis',
        'kategori_id',
        'divisi_id',
        'user_id',
        'judul',
        'deskripsi',
        'nominal',
        'nominal_mutasi',
        'metode_pembayaran',
        'nomor_bukti',
        'status_rekonsiliasi',
        'catatan_rekonsiliasi',
    ];

    /**
     * Metode agregasi SQL DATE_FORMAT() + GROUP BY + array_column() dari materi Teori P9 (Pengelompokan Waktu) dan Teori P3 (Manipulasi Array), berfungsi menghasilkan daftar bulan unik (YYYY-MM) yang memiliki transaksi aktif untuk dropdown filter Dashboard, Buku Kas, Kategori, dan Laporan.
     */
    public function getAvailableMonths(): array
    {
        $rows = $this->db->table('transaksi_kas')
            ->select("DATE_FORMAT(tanggal, '%Y-%m') AS ym", false)
            ->where('deleted_at', null)
            ->groupBy("DATE_FORMAT(tanggal, '%Y-%m')", false)
            ->orderBy('ym', 'DESC')
            ->get()
            ->getResultArray();

        $months = array_column($rows, 'ym');
        if (!in_array('2026-11', $months, true)) {
            $months[] = '2026-11';
        }

        return $months;
    }

    /**
     * Metode agregasi KPI multi-query menggunakan DATE_FORMAT/strtotime, COUNT(*) + GROUP BY, array asosiatif peta status, dan foreach dari materi Teori P3, P4, P5/P7 (foreach), serta Teori P9 (SQL Agregasi), berfungsi menghitung 4 KPI utama (saldo akumulatif, masuk/keluar bulanan, persentase pertumbuhan vs bulan lalu, dan status kepatuhan rekonsiliasi).
     */
    public function getDashboardKpis(string $bulan = '2026-11'): array
    {
        $awalBulan  = $bulan . '-01';
        $akhirBulan = date('Y-m-t', strtotime($awalBulan));

        $prevBulanTs = strtotime($awalBulan . ' -1 month');
        $prevBulan   = date('Y-m', $prevBulanTs);
        $awalPrev    = $prevBulan . '-01';
        $akhirPrev   = date('Y-m-t', $prevBulanTs);

        // 1. Saldo akumulatif s.d. akhir bulan terpilih vs s.d. akhir bulan sebelumnya
        $saldoNow = $this->sumCumulativeBalance($akhirBulan);
        $saldoPrev = $this->sumCumulativeBalance($akhirPrev);

        // 2. Total Masuk & Keluar bulan terpilih vs bulan sebelumnya
        $flowNow  = $this->sumMonthlyFlow($awalBulan, $akhirBulan);
        $flowPrev = $this->sumMonthlyFlow($awalPrev, $akhirPrev);

        // 3. Status rekonsiliasi transaksi bulan terpilih
        $rekonRows = $this->db->table('transaksi_kas')
            ->select('status_rekonsiliasi, COUNT(*) AS jml')
            ->where('deleted_at', null)
            ->where('tanggal >=', $awalBulan)
            ->where('tanggal <=', $akhirBulan)
            ->groupBy('status_rekonsiliasi')
            ->get()
            ->getResultArray();

        $rekonMap = ['cocok' => 0, 'selisih' => 0, 'tanpa_nota' => 0];
        foreach ($rekonRows as $row) {
            $rekonMap[$row['status_rekonsiliasi']] = (int) $row['jml'];
        }
        $totalTrxBulan = $rekonMap['cocok'] + $rekonMap['selisih'] + $rekonMap['tanpa_nota'];
        $perluRekon    = $rekonMap['selisih'] + $rekonMap['tanpa_nota'];

        return [
            'bulan'             => $bulan,
            'prev_bulan_label'  => strtoupper(substr(nama_bulan_id($prevBulan), 0, 3)),
            'saldo_utama'       => $saldoNow,
            'saldo_delta_pct'   => $this->calcGrowthPct($saldoNow, $saldoPrev),
            'masuk_bulan'       => $flowNow['masuk'],
            'masuk_delta_pct'   => $this->calcGrowthPct($flowNow['masuk'], $flowPrev['masuk']),
            'keluar_bulan'      => $flowNow['keluar'],
            'keluar_delta_pct'  => $this->calcGrowthPct($flowNow['keluar'], $flowPrev['keluar']),
            'rekon_cocok'       => $rekonMap['cocok'],
            'rekon_selisih'     => $rekonMap['selisih'],
            'rekon_tanpa_nota'  => $rekonMap['tanpa_nota'],
            'rekon_perlu'       => $perluRekon,
            'rekon_total'       => $totalTrxBulan,
            'rekon_persen'      => $totalTrxBulan > 0 ? round(($rekonMap['cocok'] / $totalTrxBulan) * 100, 1) : 100.0,
        ];
    }

    /**
     * Metode SQL Conditional Aggregation SUM(CASE WHEN ... THEN nominal ELSE 0 END) dikombinasikan dengan bucket array mingguan (Min 1-4) atau deret bulanan (LIMIT 6) dari materi Teori P3 (Array Multidimensi), Teori P5/P7 (foreach), dan Teori P9, berfungsi menyuplai data JSON grafik garis tren pemasukan vs pengeluaran Chart.js pada Dashboard login maupun publik.
     */
    public function getCashFlowChartSeries(string $bulan = '2026-11', string $periode = '30_hari'): array
    {
        if ($periode === 'bulanan') {
            $rows = $this->db->table('transaksi_kas')
                ->select("DATE_FORMAT(tanggal, '%Y-%m') AS ym,
                    SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE 0 END) AS total_masuk,
                    SUM(CASE WHEN jenis = 'keluar' THEN nominal ELSE 0 END) AS total_keluar", false)
                ->where('deleted_at', null)
                ->where('tanggal <=', date('Y-m-t', strtotime($bulan . '-01')))
                ->groupBy("DATE_FORMAT(tanggal, '%Y-%m')", false)
                ->orderBy('ym', 'ASC')
                ->limit(6)
                ->get()
                ->getResultArray();

            $labels = [];
            $masuk  = [];
            $keluar = [];
            foreach ($rows as $r) {
                $labels[] = nama_bulan_id((string) $r['ym']);
                $masuk[]  = (int) $r['total_masuk'];
                $keluar[] = (int) $r['total_keluar'];
            }

            return ['labels' => $labels, 'masuk' => $masuk, 'keluar' => $keluar];
        }

        // Default: agregasi 4 minggu pada bulan terpilih agar sesuai grafik Min 1 - Min 4 pada mockup
        $awal  = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));

        $rows = $this->db->table('transaksi_kas')
            ->select("LEAST(4, FLOOR((DAY(tanggal) - 1) / 7) + 1) AS minggu_ke,
                SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE 0 END) AS total_masuk,
                SUM(CASE WHEN jenis = 'keluar' THEN nominal ELSE 0 END) AS total_keluar", false)
            ->where('deleted_at', null)
            ->where('tanggal >=', $awal)
            ->where('tanggal <=', $akhir)
            ->groupBy('minggu_ke', false)
            ->orderBy('minggu_ke', 'ASC')
            ->get()
            ->getResultArray();

        $buckets = [
            1 => ['masuk' => 0, 'keluar' => 0],
            2 => ['masuk' => 0, 'keluar' => 0],
            3 => ['masuk' => 0, 'keluar' => 0],
            4 => ['masuk' => 0, 'keluar' => 0],
        ];

        foreach ($rows as $row) {
            $m = (int) $row['minggu_ke'];
            if (isset($buckets[$m])) {
                $buckets[$m]['masuk']  = (int) $row['total_masuk'];
                $buckets[$m]['keluar'] = (int) $row['total_keluar'];
            }
        }

        return [
            'labels' => ['Min 1', 'Min 2', 'Min 3', 'Min 4'],
            'masuk'  => array_column($buckets, 'masuk'),
            'keluar' => array_column($buckets, 'keluar'),
        ];
    }

    /**
     * Metode SQL JOIN kategori_kas + SUM(t.nominal) + GROUP BY + ORDER BY DESC dari materi Teori P9 (JOIN & Agregasi) dan Teori P3, berfungsi menyusun rincian persentase pengeluaran per kategori yang dinormalisasi tepat 100% untuk progress bar dan doughnut chart Dashboard.
     */
    public function getExpenseBreakdownByCategory(string $bulan = '2026-11'): array
    {
        $awal  = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));

        $rows = $this->db->table('transaksi_kas t')
            ->select('k.id, k.nama_kategori AS label, k.warna_badge AS warna, SUM(t.nominal) AS total')
            ->join('kategori_kas k', 'k.id = t.kategori_id')
            ->where('t.deleted_at', null)
            ->where('t.jenis', 'keluar')
            ->where('t.tanggal >=', $awal)
            ->where('t.tanggal <=', $akhir)
            ->groupBy('k.id, k.nama_kategori, k.warna_badge')
            ->orderBy('total', 'DESC')
            ->get()
            ->getResultArray();

        return $this->attachNormalizedPercentages($rows);
    }

    /**
     * Metode SQL JOIN tabel divisi + SUM(t.nominal) + GROUP BY + ORDER BY DESC dari materi Teori P9 dan Teori P3, berfungsi mengelompokkan pengeluaran bulanan per divisi organisasi sebagai pasangan tab Kategori/Divisi di Dashboard.
     */
    public function getExpenseBreakdownByDivision(string $bulan = '2026-11'): array
    {
        $awal  = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));

        $rows = $this->db->table('transaksi_kas t')
            ->select('d.id, d.nama_divisi AS label, d.warna_badge AS warna, SUM(t.nominal) AS total')
            ->join('divisi d', 'd.id = t.divisi_id')
            ->where('t.deleted_at', null)
            ->where('t.jenis', 'keluar')
            ->where('t.tanggal >=', $awal)
            ->where('t.tanggal <=', $akhir)
            ->groupBy('d.id, d.nama_divisi, d.warna_badge')
            ->orderBy('total', 'DESC')
            ->get()
            ->getResultArray();

        return $this->attachNormalizedPercentages($rows);
    }

    /**
     * Metode Query Builder multi-JOIN (kategori_kas + divisi) dengan filter WHERE IN(['selisih', 'tanpa_nota']) dan LIMIT dari materi Teori P9 (IN, JOIN, ORDER BY, LIMIT), berfungsi memuat antrean transaksi bermasalah di Dashboard untuk proses pencocokan oleh Admin atau Pembina.
     */
    public function getReconciliationQueue(string $bulan = '2026-11', int $limit = 6): array
    {
        $awal  = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));

        return $this->db->table('transaksi_kas t')
            ->select('t.*, k.nama_kategori, d.nama_divisi')
            ->join('kategori_kas k', 'k.id = t.kategori_id')
            ->join('divisi d', 'd.id = t.divisi_id')
            ->where('t.deleted_at', null)
            ->whereIn('t.status_rekonsiliasi', ['selisih', 'tanpa_nota'])
            ->where('t.tanggal >=', $awal)
            ->where('t.tanggal <=', $akhir)
            ->orderBy('t.tanggal', 'DESC')
            ->orderBy('t.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * Metode SQL SELECT terfilter tanggal >= dan <= dengan multi-JOIN serta LIMIT DESC dari materi Teori P9, berfungsi mengambil daftar mutasi kas terbaru untuk panel Aktivitas Terbaru di Dashboard login dan portal transparansi publik.
     */
    public function getRecentActivities(string $bulan = '2026-11', int $limit = 5): array
    {
        $awal  = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));

        return $this->db->table('transaksi_kas t')
            ->select('t.id, t.kode_transaksi, t.tanggal, t.jenis, t.judul, t.nominal, t.status_rekonsiliasi, k.nama_kategori, d.nama_divisi')
            ->join('kategori_kas k', 'k.id = t.kategori_id')
            ->join('divisi d', 'd.id = t.divisi_id')
            ->where('t.deleted_at', null)
            ->where('t.tanggal >=', $awal)
            ->where('t.tanggal <=', $akhir)
            ->orderBy('t.tanggal', 'DESC')
            ->orderBy('t.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * Metode Query Builder Filter Chaining dengan pengelompokan pencarian LIKE/OR LIKE dalam groupStart()/groupEnd() terikat parameter (anti-SQLi) serta method chaining $this untuk paginate() dari materi Teori P9 (LIKE, WHERE, JOIN) dan Teori P10 (Search & Pagination), berfungsi memfilter daftar Buku Kas berdasarkan kata kunci, jenis, status, kategori, divisi, dan periode bulan.
     */
    public function buildFilteredModel(array $filters): self
    {
        $this->select('transaksi_kas.*, kategori_kas.nama_kategori, divisi.nama_divisi, divisi.kode_divisi, users.nama AS nama_pencatat')
            ->join('kategori_kas', 'kategori_kas.id = transaksi_kas.kategori_id')
            ->join('divisi', 'divisi.id = transaksi_kas.divisi_id')
            ->join('users', 'users.id = transaksi_kas.user_id');

        $keyword = trim((string) ($filters['q'] ?? ''));
        if ($keyword !== '') {
            $this->groupStart()
                ->like('transaksi_kas.judul', $keyword)
                ->orLike('transaksi_kas.kode_transaksi', $keyword)
                ->orLike('transaksi_kas.nomor_bukti', $keyword)
                ->orLike('transaksi_kas.deskripsi', $keyword)
                ->groupEnd();
        }

        if (!empty($filters['jenis']) && in_array($filters['jenis'], ['masuk', 'keluar'], true)) {
            $this->where('transaksi_kas.jenis', $filters['jenis']);
        }

        if (!empty($filters['status']) && in_array($filters['status'], ['cocok', 'selisih', 'tanpa_nota'], true)) {
            $this->where('transaksi_kas.status_rekonsiliasi', $filters['status']);
        }

        if (!empty($filters['kategori_id'])) {
            $this->where('transaksi_kas.kategori_id', (int) $filters['kategori_id']);
        }

        if (!empty($filters['divisi_id'])) {
            $this->where('transaksi_kas.divisi_id', (int) $filters['divisi_id']);
        }

        if (!empty($filters['bulan']) && preg_match('/^\d{4}-\d{2}$/', (string) $filters['bulan']) === 1) {
            $awal  = $filters['bulan'] . '-01';
            $akhir = date('Y-m-t', strtotime($awal));
            $this->where('transaksi_kas.tanggal >=', $awal)
                ->where('transaksi_kas.tanggal <=', $akhir);
        }

        $this->orderBy('transaksi_kas.tanggal', 'DESC')
            ->orderBy('transaksi_kas.id', 'DESC');

        return $this;
    }

    /**
     * Metode perulangan post-test do { ... } while ($exists); digabung str_pad(..., 3, '0', STR_PAD_LEFT) dan prefix tanggal TRX-YYYYMM-NNN dari materi Teori P6 (DO-WHILE) dan Teori P4 (Manipulasi String), berfungsi menghasilkan nomor transaksi unik yang tidak bentrok termasuk terhadap baris berstatus soft-deleted.
     */
    public function generateNextKode(string $tanggal): string
    {
        $ym     = date('Ym', strtotime($tanggal));
        $prefix = 'TRX-' . $ym . '-';

        // Hitung termasuk soft-deleted agar kode transaksi historis tidak bertabrakan
        $count = $this->db->table('transaksi_kas')
            ->like('kode_transaksi', $prefix, 'after')
            ->countAllResults() + 1;

        do {
            $candidate = $prefix . str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $exists = $this->db->table('transaksi_kas')
                ->where('kode_transaksi', $candidate)
                ->countAllResults() > 0;
            $count++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Metode Database Transaction atomik (transBegin, transCommit, transRollback) yang dibungkus try-catch Throwable dari materi Teori P10 (Slide 37-39 Transaction BEGIN/COMMIT/ROLLBACK) dan PHP 8 Typed Methods, berfungsi menjamin pembaruan baris transaksi_kas dan penambahan jejak audit di log_rekonsiliasi berhasil bersama atau dibatalkan utuh bila terjadi error.
     */
    public function reconcileAtomic(
        int $transaksiId,
        int $userId,
        int $nominalBaru,
        int $nominalMutasi,
        ?string $nomorBukti,
        string $statusSesudah,
        string $catatan
    ): bool {
        $trx = $this->find($transaksiId);
        if (!$trx) {
            return false;
        }

        $db = $this->db;
        $db->transBegin();

        try {
            $updated = $db->table('transaksi_kas')
                ->where('id', $transaksiId)
                ->update([
                    'nominal'              => $nominalBaru,
                    'nominal_mutasi'       => $nominalMutasi,
                    'nomor_bukti'          => $nomorBukti !== '' ? $nomorBukti : null,
                    'status_rekonsiliasi'  => $statusSesudah,
                    'catatan_rekonsiliasi' => $catatan,
                    'updated_at'           => date('Y-m-d H:i:s'),
                ]);

            if (!$updated) {
                $db->transRollback();
                return false;
            }

            $logged = $db->table('log_rekonsiliasi')->insert([
                'transaksi_id'     => $transaksiId,
                'user_id'          => $userId,
                'status_sebelum'   => $trx['status_rekonsiliasi'],
                'status_sesudah'   => $statusSesudah,
                'nominal_sebelum'  => (int) $trx['nominal'],
                'nominal_sesudah'  => $nominalBaru,
                'nomor_bukti_baru' => $nomorBukti !== '' ? $nomorBukti : null,
                'catatan'          => $catatan,
                'created_at'       => date('Y-m-d H:i:s'),
            ]);

            if (!$logged || $db->transStatus() === false) {
                $db->transRollback();
                return false;
            }

            $db->transCommit();
            return true;
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal rekonsiliasi transaksi ID {id}: {msg}', [
                'id'  => $transaksiId,
                'msg' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Metode akumulasi rekap periodik via SQL multi-JOIN rentang tanggal, iterasi foreach() penjumlah masuk/keluar, dan penarikan saldo awal akumulatif H-1 dari materi Teori P5/P7 (Akumulator foreach), Teori P9, dan Teori P10 (Laporan Keuangan), berfungsi membentuk paket data saldo awal, mutasi periode, surplus, dan saldo akhir bagi tampilan web, cetak, serta CSV.
     */
    public function getReportData(string $tanggalAwal, string $tanggalAkhir, ?string $jenis = null): array
    {
        $builder = $this->db->table('transaksi_kas t')
            ->select('t.*, k.nama_kategori, d.nama_divisi, d.kode_divisi, u.nama AS nama_pencatat')
            ->join('kategori_kas k', 'k.id = t.kategori_id')
            ->join('divisi d', 'd.id = t.divisi_id')
            ->join('users u', 'u.id = t.user_id')
            ->where('t.deleted_at', null)
            ->where('t.tanggal >=', $tanggalAwal)
            ->where('t.tanggal <=', $tanggalAkhir);

        if ($jenis !== null && in_array($jenis, ['masuk', 'keluar'], true)) {
            $builder->where('t.jenis', $jenis);
        }

        $rows = $builder->orderBy('t.tanggal', 'ASC')
            ->orderBy('t.id', 'ASC')
            ->get()
            ->getResultArray();

        $totalMasuk  = 0;
        $totalKeluar = 0;
        $rekonStats  = ['cocok' => 0, 'selisih' => 0, 'tanpa_nota' => 0];

        foreach ($rows as $row) {
            if ($row['jenis'] === 'masuk') {
                $totalMasuk += (int) $row['nominal'];
            } else {
                $totalKeluar += (int) $row['nominal'];
            }
            $rekonStats[$row['status_rekonsiliasi']] = ($rekonStats[$row['status_rekonsiliasi']] ?? 0) + 1;
        }

        // Saldo awal sebelum tanggalAwal agar laporan mencerminkan saldo berjalan yang akurat
        $prevDate  = date('Y-m-d', strtotime($tanggalAwal . ' -1 day'));
        $saldoAwal = $this->sumCumulativeBalance($prevDate);

        return [
            'rows'         => $rows,
            'saldo_awal'   => $saldoAwal,
            'total_masuk'  => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'surplus'      => $totalMasuk - $totalKeluar,
            'saldo_akhir'  => $saldoAwal + $totalMasuk - $totalKeluar,
            'rekon_stats'  => $rekonStats,
        ];
    }

    /**
     * Metode helper privat SQL COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE -nominal END), 0) dari materi Teori P9 (SQL Aggregate) dan Teori P2 (Private Helper), berfungsi menghitung posisi saldo kas kumulatif hingga batas tanggal tertentu.
     */
    private function sumCumulativeBalance(string $upToDate): int
    {
        $row = $this->db->table('transaksi_kas')
            ->select("COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE -nominal END), 0) AS saldo", false)
            ->where('deleted_at', null)
            ->where('tanggal <=', $upToDate)
            ->get()
            ->getRowArray();

        return (int) ($row['saldo'] ?? 0);
    }

    /**
     * Metode helper privat SQL Conditional SUM untuk total kas masuk dan kas keluar pada rentang tanggal bulanan dari materi Teori P9 (SUM CASE & BETWEEN), berfungsi menyuplai angka pembanding arus dana ke getDashboardKpis().
     *
     * @return array{masuk: int, keluar: int}
     */
    private function sumMonthlyFlow(string $awal, string $akhir): array
    {
        $row = $this->db->table('transaksi_kas')
            ->select("
                COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE 0 END), 0) AS total_masuk,
                COALESCE(SUM(CASE WHEN jenis = 'keluar' THEN nominal ELSE 0 END), 0) AS total_keluar
            ", false)
            ->where('deleted_at', null)
            ->where('tanggal >=', $awal)
            ->where('tanggal <=', $akhir)
            ->get()
            ->getRowArray();

        return [
            'masuk'  => (int) ($row['total_masuk'] ?? 0),
            'keluar' => (int) ($row['total_keluar'] ?? 0),
        ];
    }

    /**
     * Metode perhitungan persentase pertumbuhan aritmatika ((current - previous) / abs(previous) * 100) dengan penjagaan pembagi nol dari materi Teori P4 (Operator Aritmatika & Kondisi), berfungsi menghasilkan nilai delta persen antarbulan untuk badge KPI Dashboard.
     */
    private function calcGrowthPct(int $current, int $previous): float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / abs($previous)) * 100, 1);
    }

    /**
     * Metode normalisasi array dengan array_sum(array_map(...)) dan loop foreach penyeimbang sisa pembulatan pada elemen terakhir dari materi Teori P3 (Array Multidimensi) dan Teori P5/P7 (foreach), berfungsi memastikan jumlah persentase breakdown pengeluaran selalu genap 100,0%.
     */
    private function attachNormalizedPercentages(array $rows): array
    {
        $grandTotal = array_sum(array_map(static fn (array $r): int => (int) $r['total'], $rows));
        if ($grandTotal <= 0) {
            return [];
        }

        $result    = [];
        $sumPersen = 0.0;
        $lastIndex = count($rows) - 1;

        foreach ($rows as $idx => $row) {
            $total = (int) $row['total'];
            if ($idx === $lastIndex) {
                $persen = round(max(0.0, 100.0 - $sumPersen), 1);
            } else {
                $persen = round(($total / $grandTotal) * 100, 1);
                $sumPersen += $persen;
            }

            $result[] = [
                'id'     => (int) $row['id'],
                'label'  => $row['label'],
                'warna'  => $row['warna'],
                'total'  => $total,
                'persen' => $persen,
            ];
        }

        return $result;
    }
}

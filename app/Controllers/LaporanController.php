<?php

namespace App\Controllers;

use App\Models\LogRekonsiliasiModel;
use App\Models\TransaksiKasModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Metode Controller pelaporan periodik MVC dengan validasi regex tanggal, pratinjau cetak print-ready, serta streaming ekspor CSV ber-UTF-8 BOM anti Formula Injection dari materi Teori P4 (Regex & String), Teori P10 (Laporan Keuangan & Keamanan Ekspor), Teori P11 (MVC), dan Praktikum P8-P9, berfungsi menyediakan laporan pertanggungjawaban kas lengkap beserta jejak audit rekonsiliasi secara instan.
 */
class LaporanController extends BaseController
{
    protected TransaksiKasModel $transaksiModel;
    protected LogRekonsiliasiModel $logModel;

    /**
     * Metode OOP Constructor (__construct()) menginisialisasi TransaksiKasModel dan LogRekonsiliasiModel dari materi Teori P2 dan Teori P11, berfungsi menyediakan akses agregasi laporan periodik dan histori log audit untuk seluruh endpoint laporan.
     */
    public function __construct()
    {
        $this->transaksiModel = new TransaksiKasModel();
        $this->logModel       = new LogRekonsiliasiModel();
    }

    /**
     * Metode penyajian halaman Laporan Keuangan via filter GET tanggal/bulan/jenis dari materi Teori P10 (Laporan Terfilter GET) dan Teori P11 (Thin Controller MVC), berfungsi menggabungkan rekap mutasi kas dan jejak audit rekonsiliasi ke view laporan/index.
     */
    public function index(): string
    {
        [$awal, $akhir, $bulan, $jenis] = $this->resolveFilterParams();

        $report = $this->transaksiModel->getReportData($awal, $akhir, $jenis);
        $logs   = $this->logModel->getRecentLogs(12, $bulan !== 'kustom' ? $bulan : null);

        return view('laporan/index', [
            'title'           => 'Laporan Kas & Audit — Velkasa',
            'activeMenu'      => 'laporan',
            'bulan'           => $bulan,
            'tanggalAwal'     => $awal,
            'tanggalAkhir'    => $akhir,
            'jenis'           => $jenis ?? '',
            'availableMonths' => $this->transaksiModel->getAvailableMonths(),
            'report'          => $report,
            'logs'            => $logs,
        ]);
    }

    /**
     * Metode penyajian tampilan pratinjau cetak mandiri (Print-Ready) lengkap dengan nama & jabatan petugas pencetak dari session aktif dari materi Praktikum P9 (@media print) dan Teori P10 (Session & Pelaporan), berfungsi merender view laporan/cetak siap dicetak atau disimpan ke PDF lewat browser.
     */
    public function cetak(): string
    {
        [$awal, $akhir, $bulan, $jenis] = $this->resolveFilterParams();
        $report = $this->transaksiModel->getReportData($awal, $akhir, $jenis);
        $logs   = $this->logModel->getRecentLogs(10, $bulan !== 'kustom' ? $bulan : null);

        return view('laporan/cetak', [
            'title'        => 'Cetak Laporan Kas (' . $awal . ' s.d. ' . $akhir . ')',
            'tanggalAwal'  => $awal,
            'tanggalAkhir' => $akhir,
            'jenis'        => $jenis ?? '',
            'report'       => $report,
            'logs'         => $logs,
            'dicetakOleh'  => (string) session()->get('user_nama'),
            'jabatanCetak' => (string) session()->get('user_jabatan'),
        ]);
    }

    /**
     * Metode streaming file CSV melalui php://temp dengan BOM UTF-8 (\xEF\xBB\xBF), fputcsv(), loop foreach(), serta header HTTP attachment dari materi Teori P4 (String & Upper), Teori P5/P7 (foreach), dan Teori P10 (Ekspor Data Aman), berfungsi mengunduh rekap transaksi periode tertentu dalam format spreadsheet yang aman dibuka di Excel.
     */
    public function exportCsv(): ResponseInterface
    {
        [$awal, $akhir, , $jenis] = $this->resolveFilterParams();
        $report = $this->transaksiModel->getReportData($awal, $akhir, $jenis);

        $stream = fopen('php://temp', 'r+');
        // UTF-8 BOM agar Excel langsung membaca karakter UTF-8 dengan benar
        fwrite($stream, "\xEF\xBB\xBF");

        fputcsv($stream, [
            'Kode Transaksi',
            'Tanggal',
            'Jenis',
            'Kategori',
            'Divisi',
            'Judul Transaksi',
            'Metode',
            'Nomor Bukti',
            'Nominal Buku (Rp)',
            'Nominal Mutasi (Rp)',
            'Status Rekonsiliasi',
            'Pencatat',
            'Catatan Rekonsiliasi',
        ]);

        foreach ($report['rows'] as $row) {
            fputcsv($stream, [
                $this->sanitizeCsvCell((string) $row['kode_transaksi']),
                (string) $row['tanggal'],
                strtoupper((string) $row['jenis']),
                $this->sanitizeCsvCell((string) $row['nama_kategori']),
                $this->sanitizeCsvCell((string) $row['nama_divisi']),
                $this->sanitizeCsvCell((string) $row['judul']),
                $this->sanitizeCsvCell((string) $row['metode_pembayaran']),
                $this->sanitizeCsvCell((string) ($row['nomor_bukti'] ?? '-')),
                (int) $row['nominal'],
                (int) ($row['nominal_mutasi'] ?? $row['nominal']),
                strtoupper((string) $row['status_rekonsiliasi']),
                $this->sanitizeCsvCell((string) $row['nama_pencatat']),
                $this->sanitizeCsvCell((string) ($row['catatan_rekonsiliasi'] ?? '')),
            ]);
        }

        rewind($stream);
        $csvContent = stream_get_contents($stream);
        fclose($stream);

        $filename = 'laporan_velkasa_' . $awal . '_sd_' . $akhir . '.csv';

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody((string) $csvContent);
    }

    /**
     * Metode mitigasi CSV Formula Injection via pengecekan karakter awal (=, +, -, @, tab, CR) dengan in_array(..., true) dari materi Teori P3-P4 (Pengecekan Indeks String & Perbandingan Ketat) dan Teori P10 (Keamanan Aplikasi Web), berfungsi mengawali sel berbahaya memakai tanda kutip tunggal agar tidak dieksekusi sebagai rumus Excel.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Metode validasi format tanggal preg_match() terhadap query GET, penukaran rentang tanggal terbalik (array destructuring), dan pemotongan substr() dari materi Teori P4 (Regex preg_match, substr, Logika Kondisi) dan Teori P10 (Validasi Parameter GET), berfungsi menormalkan parameter tanggal awal, akhir, preset bulan, dan jenis kas secara aman.
     *
     * @return array{0: string, 1: string, 2: string, 3: ?string}
     */
    private function resolveFilterParams(): array
    {
        $bulanParam = trim((string) ($this->request->getGet('bulan') ?? ''));
        $awalParam  = trim((string) ($this->request->getGet('tanggal_awal') ?? ''));
        $akhirParam = trim((string) ($this->request->getGet('tanggal_akhir') ?? ''));
        $jenisParam = trim((string) ($this->request->getGet('jenis') ?? ''));

        if ($bulanParam !== '' && preg_match('/^\d{4}-\d{2}$/', $bulanParam) === 1 && $awalParam === '' && $akhirParam === '') {
            $awal  = $bulanParam . '-01';
            $akhir = date('Y-m-t', strtotime($awal));
            $bulan = $bulanParam;
        } else {
            $awal  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $awalParam) === 1 ? $awalParam : '2026-11-01';
            $akhir = preg_match('/^\d{4}-\d{2}-\d{2}$/', $akhirParam) === 1 ? $akhirParam : '2026-11-30';
            if ($awal > $akhir) {
                [$awal, $akhir] = [$akhir, $awal];
            }
            $bulan = ($bulanParam !== '' && preg_match('/^\d{4}-\d{2}$/', $bulanParam) === 1)
                ? $bulanParam
                : ((substr($awal, 0, 7) === substr($akhir, 0, 7) && $awal === substr($awal, 0, 7) . '-01' && $akhir === date('Y-m-t', strtotime($awal)))
                    ? substr($awal, 0, 7)
                    : 'kustom');
        }

        $jenis = in_array($jenisParam, ['masuk', 'keluar'], true) ? $jenisParam : null;

        return [$awal, $akhir, $bulan, $jenis];
    }
}

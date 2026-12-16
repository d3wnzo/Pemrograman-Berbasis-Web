<?php
/**
 * Metode View Dokumen Cetak Mandiri (Print-Ready HTML5 + Bootstrap 5 table-bordered) dengan tombol aksi window.print() serta header pengesahan dinamis sesi pengguna dari materi Praktikum P9 (CSS @media print), Praktikum P10 (Bootstrap Table & Grid Tanda Tangan), dan Teori P10 (Pelaporan & esc), berfungsi mencetak laporan pertanggungjawaban kas berlatar putih bersih atau menyimpannya menjadi PDF browser.
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Cetak Laporan Velkasa') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #ffffff;
            color: #111827;
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: 12.5px;
        }
        .report-sheet {
            max-width: 960px;
            margin: 0 auto;
            padding: 24px;
        }
        .kop-header {
            border-bottom: 3px double #1e293b;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        /* Metode Media Query @media print CSS dari materi Praktikum P9 (Responsive & Print Stylesheet), berfungsi menyembunyikan bar tombol navigasi pratinjau (.no-print) dan melebarpenuhkan area kertas .report-sheet saat dicetak atau diekspor ke PDF. */
        @media print {
            .no-print { display: none !important; }
            .report-sheet { max-width: 100%; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print bg-dark text-light py-2 px-4 d-flex justify-content-between align-items-center">
        <div class="small">Pratinjau Cetak Laporan Kas Organisasi (Velkasa)</div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('laporan?tanggal_awal=' . urlencode($tanggalAwal) . '&tanggal_akhir=' . urlencode($tanggalAkhir)) ?>" class="btn btn-sm btn-outline-light">Kembali</a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-info fw-semibold">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="report-sheet">
        <div class="kop-header d-flex justify-content-between align-items-end">
            <div>
                <h1 class="h4 fw-bold mb-0">LAPORAN PERTANGGUNGJAWABAN KAS ORGANISASI</h1>
            </div>
            <div class="text-end small">
                <div><strong>Periode:</strong> <?= esc(format_tanggal_id($tanggalAwal, true)) ?> s.d. <?= esc(format_tanggal_id($tanggalAkhir, true)) ?></div>
                <div><strong>Dicetak:</strong> <?= esc(date('d M Y H:i')) ?> WIB</div>
            </div>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-3">
                <div class="border rounded p-2">
                    <div class="text-secondary small">Saldo Awal</div>
                    <div class="fw-bold tabular-nums"><?= esc(format_rupiah($report['saldo_awal'])) ?></div>
                </div>
            </div>
            <div class="col-3">
                <div class="border rounded p-2">
                    <div class="text-secondary small">Total Pemasukan</div>
                    <div class="fw-bold text-primary tabular-nums"><?= esc(format_rupiah($report['total_masuk'])) ?></div>
                </div>
            </div>
            <div class="col-3">
                <div class="border rounded p-2">
                    <div class="text-secondary small">Total Pengeluaran</div>
                    <div class="fw-bold text-danger tabular-nums"><?= esc(format_rupiah($report['total_keluar'])) ?></div>
                </div>
            </div>
            <div class="col-3">
                <div class="border rounded p-2 bg-light">
                    <div class="text-secondary small">Saldo Akhir</div>
                    <div class="fw-bold tabular-nums"><?= esc(format_rupiah($report['saldo_akhir'])) ?></div>
                </div>
            </div>
        </div>

        <table class="table table-bordered table-sm align-middle mb-4">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Kode</th>
                    <th>Bukti</th>
                    <th>Uraian Transaksi</th>
                    <th>Kategori / Divisi</th>
                    <th class="text-end">Masuk</th>
                    <th class="text-end">Keluar</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($report['rows'] as $row) : ?>
                    <tr>
                        <td class="text-nowrap"><?= esc(format_tanggal_id((string) $row['tanggal'], true)) ?></td>
                        <td class="text-nowrap"><?= esc($row['kode_transaksi']) ?></td>
                        <td class="text-nowrap"><?= esc($row['nomor_bukti'] ?: 'Tanpa Nota') ?></td>
                        <td><?= esc($row['judul']) ?></td>
                        <td><?= esc($row['nama_kategori']) ?> (<?= esc($row['kode_divisi']) ?>)</td>
                        <td class="text-end tabular-nums"><?= $row['jenis'] === 'masuk' ? esc(format_rupiah($row['nominal'])) : '-' ?></td>
                        <td class="text-end tabular-nums"><?= $row['jenis'] === 'keluar' ? esc(format_rupiah($row['nominal'])) : '-' ?></td>
                        <td><?= esc(strtoupper((string) $row['status_rekonsiliasi'])) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
            <tfoot>
                <tr class="fw-bold table-light">
                    <td colspan="5" class="text-end">TOTAL PERIODE</td>
                    <td class="text-end tabular-nums text-nowrap"><?= esc(format_rupiah($report['total_masuk'])) ?></td>
                    <td class="text-end tabular-nums text-nowrap"><?= esc(format_rupiah($report['total_keluar'])) ?></td>
                    <td class="text-nowrap"><?= esc((string) count($report['rows'])) ?> Trx</td>
                </tr>
            </tfoot>
        </table>
    </div>
</body>
</html>

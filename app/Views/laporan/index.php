<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
/* Metode Template Laporan Periodik dengan perakitan parameter query string http_build_query(), form filter rentang tanggal GET (preset bulan vs tanggal awal-akhir + jenis kas), serta tombol Ekspor CSV & Pratinjau Cetak dari materi Teori P4 (Format Tanggal & URL Query), Teori P10 (GET Filter & Pelaporan), dan Praktikum P10 (Grid & Card KPI), berfungsi menampilkan 4 metrik saldo periode secara instan. */
$queryExport = http_build_query([
    'tanggal_awal'  => $tanggalAwal,
    'tanggal_akhir' => $tanggalAkhir,
    'jenis'         => $jenis,
]);
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Laporan Kas &amp; Audit Rekonsiliasi</h1>
        <p class="text-secondary small mb-0">
            Laporan pertanggungjawaban otomatis periode <strong class="text-light"><?= esc(format_tanggal_id($tanggalAwal, true)) ?></strong> s.d. <strong class="text-light"><?= esc(format_tanggal_id($tanggalAkhir, true)) ?></strong>
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('laporan/export-csv?' . $queryExport) ?>" class="btn btn-sm btn-outline-info rounded-3 px-3">
            <i class="bi bi-filetype-csv me-1"></i>Unduh CSV
        </a>
        <a href="<?= site_url('laporan/cetak?' . $queryExport) ?>" target="_blank" class="btn btn-sm btn-light text-dark fw-semibold rounded-3 px-3">
            <i class="bi bi-printer me-1"></i>Cetak Laporan
        </a>
    </div>
</div>

<!-- Filter Periode Laporan -->
<div class="ko-card mb-3">
    <form action="<?= site_url('laporan') ?>" method="get" class="row g-2 align-items-end">
        <div class="col-12 col-md-3">
            <label for="lapBulan" class="form-label small text-secondary mb-1">Preset Bulan</label>
            <select id="lapBulan" class="form-select form-select-sm ko-control" onchange="if(this.value){window.location='<?= site_url('laporan?bulan=') ?>'+encodeURIComponent(this.value)}">
                <option value="">Rentang Kustom</option>
                <?php foreach ($availableMonths as $m) : ?>
                    <option value="<?= esc($m) ?>" <?= $bulan === $m ? 'selected' : '' ?>><?= esc(nama_bulan_id($m)) ?></option>
                <?php endforeach ?>
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
            <label for="lapAwal" class="form-label small text-secondary mb-1">Tanggal Awal</label>
            <input type="date" id="lapAwal" name="tanggal_awal" class="form-control form-control-sm ko-control" value="<?= esc($tanggalAwal) ?>">
        </div>

        <div class="col-12 col-sm-6 col-md-3">
            <label for="lapAkhir" class="form-label small text-secondary mb-1">Tanggal Akhir</label>
            <input type="date" id="lapAkhir" name="tanggal_akhir" class="form-control form-control-sm ko-control" value="<?= esc($tanggalAkhir) ?>">
        </div>

        <div class="col-12 col-sm-7 col-md-2">
            <label for="lapJenis" class="form-label small text-secondary mb-1">Jenis Kas</label>
            <select id="lapJenis" name="jenis" class="form-select form-select-sm ko-control">
                <option value="">Masuk &amp; Keluar</option>
                <option value="masuk" <?= $jenis === 'masuk' ? 'selected' : '' ?>>Pemasukan Saja</option>
                <option value="keluar" <?= $jenis === 'keluar' ? 'selected' : '' ?>>Pengeluaran Saja</option>
            </select>
        </div>

        <div class="col-12 col-sm-5 col-md-1">
            <button type="submit" class="btn btn-sm btn-info text-dark fw-bold rounded-3 w-100" style="min-height:38px;">
                Terapkan
            </button>
        </div>
    </form>
</div>

<!-- Ringkasan Saldo Periode -->
<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ko-card h-100">
            <div class="small text-secondary mb-1">Saldo Awal Periode</div>
            <div class="h4 fw-bold tabular-nums mb-0"><?= esc(format_rupiah($report['saldo_awal'])) ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ko-card ko-card-glow-cyan h-100">
            <div class="small text-secondary mb-1">Total Pemasukan</div>
            <div class="h4 fw-bold text-info tabular-nums mb-0"><?= esc(format_rupiah($report['total_masuk'])) ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ko-card ko-card-glow-coral h-100">
            <div class="small text-secondary mb-1">Total Pengeluaran</div>
            <div class="h4 fw-bold tabular-nums mb-0 ko-text-coral"><?= esc(format_rupiah($report['total_keluar'])) ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ko-card ko-card-glow-silver h-100">
            <div class="small text-secondary mb-1">Saldo Akhir Periode</div>
            <div class="h4 fw-bold text-light tabular-nums mb-1"><?= esc(format_rupiah($report['saldo_akhir'])) ?></div>
            <div class="small text-secondary">
                Surplus: <strong class="<?= $report['surplus'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= esc(format_rupiah($report['surplus'])) ?></strong>
            </div>
        </div>
    </div>
</div>

<?php /* Metode Rendering Dua Mode Responsif (kartu ringkas ko-mobile-item di layar HP d-md-none vs tabel lengkap .table-responsive dengan baris tfoot TOTAL PERIODE di desktop) memakai loop foreach() dan esc() dari materi Teori P5/P7 (foreach), Teori P10 (XSS Safe Output), dan Praktikum P9-P10 (RWD & Table Bootstrap), berfungsi menyajikan rincian transaksi masuk/keluar periode terpilih bebas terpotong di ponsel. */ ?>
<div class="ko-card p-0 overflow-hidden mb-3">
    <div class="p-3 border-bottom border-secondary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h5 fw-bold mb-0">Rincian Transaksi Periode</h2>
        <div class="d-flex flex-wrap gap-2 small">
            <span class="ko-status-badge badge-status-cocok">Cocok: <?= esc((string) $report['rekon_stats']['cocok']) ?></span>
            <span class="ko-status-badge badge-status-selisih">Selisih: <?= esc((string) $report['rekon_stats']['selisih']) ?></span>
            <span class="ko-status-badge badge-status-nota">Tanpa Nota: <?= esc((string) $report['rekon_stats']['tanpa_nota']) ?></span>
        </div>
    </div>

    <!-- Tampilan HP (< md): Kartu Rincian Transaksi -->
    <div class="d-md-none ko-mobile-list">
        <?php if ($report['rows'] === []) : ?>
            <div class="p-4 text-center text-secondary">Belum ada data transaksi pada rentang tanggal tersebut.</div>
        <?php else : ?>
            <?php foreach ($report['rows'] as $row) : ?>
                <?php
                $badge   = label_status_rekonsiliasi((string) $row['status_rekonsiliasi']);
                $isMasuk = $row['jenis'] === 'masuk';
                ?>
                <div class="ko-mobile-item">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                        <span class="small text-secondary">
                            <strong class="text-light"><?= esc(format_tanggal_id((string) $row['tanggal'], true)) ?></strong>
                            &middot; <?= esc($row['kode_transaksi']) ?>
                        </span>
                        <span class="ko-status-badge <?= esc($badge['badgeClass']) ?>"><?= esc($badge['label']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                        <div class="fw-semibold text-light min-w-0"><?= esc($row['judul']) ?></div>
                        <div class="tabular-nums fw-bold flex-shrink-0 <?= $isMasuk ? 'text-info' : 'ko-text-coral' ?>">
                            <?= $isMasuk ? '+' : '-' ?><?= esc(format_rupiah($row['nominal'])) ?>
                        </div>
                    </div>
                    <div class="small text-secondary">
                        <?= esc($row['nama_kategori']) ?> &middot; <?= esc($row['nama_divisi']) ?> &middot; <?= esc($row['nomor_bukti'] ?: 'Tanpa Nota') ?>
                    </div>
                </div>
            <?php endforeach ?>
            <div class="ko-mobile-item ko-surface-box">
                <div class="small fw-semibold text-secondary mb-1">TOTAL PERIODE</div>
                <div class="d-flex justify-content-between flex-wrap gap-2 small tabular-nums">
                    <span>Masuk: <strong class="text-info"><?= esc(format_rupiah($report['total_masuk'])) ?></strong></span>
                    <span>Keluar: <strong class="ko-text-coral"><?= esc(format_rupiah($report['total_keluar'])) ?></strong></span>
                </div>
            </div>
        <?php endif ?>
    </div>

    <div class="d-none d-md-block table-responsive">
        <table class="table table-hover ko-table align-middle">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kode &amp; Bukti</th>
                    <th>Uraian &amp; Divisi</th>
                    <th class="text-end">Masuk (Rp)</th>
                    <th class="text-end">Keluar (Rp)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($report['rows'] === []) : ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-secondary">Belum ada data transaksi pada rentang tanggal tersebut.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($report['rows'] as $row) : ?>
                        <?php $badge = label_status_rekonsiliasi((string) $row['status_rekonsiliasi']); ?>
                        <tr>
                            <td class="text-nowrap"><?= esc(format_tanggal_id((string) $row['tanggal'], true)) ?></td>
                            <td>
                                <div class="fw-medium text-light"><?= esc($row['kode_transaksi']) ?></div>
                                <div class="small text-secondary"><?= esc($row['nomor_bukti'] ?: 'Tanpa Nota') ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-light"><?= esc($row['judul']) ?></div>
                                <div class="small text-secondary"><?= esc($row['nama_kategori']) ?> &middot; <?= esc($row['nama_divisi']) ?></div>
                            </td>
                            <td class="text-end tabular-nums text-info fw-semibold">
                                <?= $row['jenis'] === 'masuk' ? esc(format_rupiah($row['nominal'])) : '-' ?>
                            </td>
                            <td class="text-end tabular-nums fw-semibold ko-text-coral">
                                <?= $row['jenis'] === 'keluar' ? esc(format_rupiah($row['nominal'])) : '-' ?>
                            </td>
                            <td>
                                <span class="ko-status-badge <?= esc($badge['badgeClass']) ?>"><?= esc($badge['label']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach ?>
                <?php endif ?>
            </tbody>
            <tfoot>
                <tr class="border-top border-secondary">
                    <th colspan="3" class="text-end text-secondary py-3">TOTAL PERIODE</th>
                    <th class="text-end text-info tabular-nums py-3"><?= esc(format_rupiah($report['total_masuk'])) ?></th>
                    <th class="text-end tabular-nums py-3 ko-text-coral"><?= esc(format_rupiah($report['total_keluar'])) ?></th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php /* Metode penyajian riwayat Audit Trail rekonsiliasi (log_rekonsiliasi) dalam dua mode tampilan kartu HP & tabel desktop dengan esc() dari materi Teori P9 (Audit Log Multi-JOIN), Teori P10 (Akuntabilitas Rekonsiliasi), dan Praktikum P9-P10, berfungsi menampilkan perubahan status, nominal sebelum-sesudah, nama petugas, dan catatan setiap pencocokan kas. */ ?>
<div class="ko-card p-0 overflow-hidden">
    <div class="p-3 border-bottom border-secondary-subtle">
        <h2 class="h5 fw-bold mb-0">Jejak Audit Rekonsiliasi Terbaru</h2>
        <p class="small text-secondary mb-0">Catatan perubahan status &amp; penyesuaian nominal dari modul Cocokkan</p>
    </div>

    <!-- Tampilan HP (< md): Jejak Audit Rekonsiliasi -->
    <div class="d-md-none ko-mobile-list">
        <?php if ($logs === []) : ?>
            <div class="p-4 text-center text-secondary">Belum ada aktivitas rekonsiliasi pada periode ini.</div>
        <?php else : ?>
            <?php foreach ($logs as $log) : ?>
                <div class="ko-mobile-item">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                        <strong class="text-light small"><?= esc($log['kode_transaksi']) ?></strong>
                        <span class="small text-secondary"><?= esc($log['created_at']) ?></span>
                    </div>
                    <div class="fw-semibold text-light mb-1"><?= esc($log['judul']) ?></div>
                    <div class="d-flex justify-content-between flex-wrap gap-2 small mb-1">
                        <span>
                            <span class="text-warning"><?= esc($log['status_sebelum']) ?></span> &rarr;
                            <span class="text-success fw-semibold"><?= esc($log['status_sesudah']) ?></span>
                        </span>
                        <span class="tabular-nums text-secondary">
                            <?= esc(format_rupiah($log['nominal_sebelum'])) ?> &rarr; <strong class="text-light"><?= esc(format_rupiah($log['nominal_sesudah'])) ?></strong>
                        </span>
                    </div>
                    <div class="small text-secondary">
                        Petugas: <strong class="text-light"><?= esc($log['nama_petugas']) ?></strong> &middot; <?= esc($log['catatan']) ?>
                    </div>
                </div>
            <?php endforeach ?>
        <?php endif ?>
    </div>

    <div class="d-none d-md-block table-responsive">
        <table class="table table-hover ko-table align-middle">
            <thead>
                <tr>
                    <th>Waktu Audit</th>
                    <th>Transaksi</th>
                    <th>Perubahan Status</th>
                    <th class="text-end">Nominal Sebelum &rarr; Sesudah</th>
                    <th>Petugas</th>
                    <th>Catatan Audit</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($logs === []) : ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-secondary">Belum ada aktivitas rekonsiliasi pada periode ini.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($logs as $log) : ?>
                        <tr>
                            <td class="small text-secondary text-nowrap"><?= esc($log['created_at']) ?></td>
                            <td>
                                <div class="fw-semibold text-light"><?= esc($log['kode_transaksi']) ?></div>
                                <div class="small text-secondary"><?= esc($log['judul']) ?></div>
                            </td>
                            <td class="small text-nowrap">
                                <span class="text-warning"><?= esc($log['status_sebelum']) ?></span>
                                &rarr;
                                <span class="text-success fw-semibold"><?= esc($log['status_sesudah']) ?></span>
                            </td>
                            <td class="text-end tabular-nums small">
                                <?= esc(format_rupiah($log['nominal_sebelum'])) ?> &rarr;
                                <strong class="text-light"><?= esc(format_rupiah($log['nominal_sesudah'])) ?></strong>
                            </td>
                            <td class="small text-light"><?= esc($log['nama_petugas']) ?></td>
                            <td class="small text-secondary"><?= esc($log['catatan']) ?></td>
                        </tr>
                    <?php endforeach ?>
                <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

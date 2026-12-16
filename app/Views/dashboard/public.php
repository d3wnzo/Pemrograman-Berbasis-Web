<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
/* Metode Template Inheritance View Publik Read-Only tanpa kontrol mutasi menggunakan perhitungan rasio aritmatika, array_map() closure pemetaan warna grafik, dan JSON payload preparation dari materi Teori P3 (Array Multidimensi), Teori P4 (Operator Aritmatika), Teori P11 (View Bebas SQL), serta Praktikum P9-P10, berfungsi menyiapkan metrik transparansi kas organisasi sebelum dirender untuk tamu tanpa login. */
$actionPath  = uri_string() === 'dashboard' ? site_url('dashboard') : site_url('/');
$netBulan    = (int) $kpis['masuk_bulan'] - (int) $kpis['keluar_bulan'];
$totalFlow   = (int) $kpis['masuk_bulan'] + (int) $kpis['keluar_bulan'];
$masukShare  = $totalFlow > 0 ? round(((int) $kpis['masuk_bulan'] / $totalFlow) * 100, 1) : 50.0;
$keluarShare = $totalFlow > 0 ? max(0.0, round(100.0 - $masukShare, 1)) : 50.0;
$rasioSerap  = (int) $kpis['masuk_bulan'] > 0
    ? round(((int) $kpis['keluar_bulan'] / (int) $kpis['masuk_bulan']) * 100, 1)
    : 0.0;

$chartTotal  = array_sum($chartSeries['masuk'] ?? []) + array_sum($chartSeries['keluar'] ?? []);
$rekonTotal  = (int) $kpis['rekon_total'];
$rekonPersen = (float) $kpis['rekon_persen'];
$rekonBarFill = (int) $kpis['rekon_perlu'] > 0 ? 'ko-fill-amber' : 'ko-fill-emerald';

$activeFeedTab = ($rekonQueue !== [] && $recentActivities === []) ? 'rekonsiliasi' : 'aktivitas';
$guestFormAction = $actionPath;

$colorHexMap = [
    'cyan'    => '#38bdf8',
    'emerald' => '#34d399',
    'indigo'  => '#818cf8',
    'amber'   => '#f59e0b',
    'rose'    => '#fb7185',
];

$mapChartItems = static function (array $items) use ($colorHexMap): array {
    return array_map(static function (array $row) use ($colorHexMap): array {
        $warna = (string) ($row['warna'] ?? 'cyan');
        return [
            'label'  => (string) $row['label'],
            'total'  => (int) $row['total'],
            'persen' => (float) $row['persen'],
            'color'  => $colorHexMap[$warna] ?? '#38bdf8',
        ];
    }, $items);
};

$doughnutPayload = [
    'kategori' => $mapChartItems($expenseKategori),
    'divisi'   => $mapChartItems($expenseDivisi),
];
?>

<?php /* Metode Bootstrap 5 Grid 12-kolom (col-12 col-lg-7 & col-lg-5) dengan Form Filter Metode GET bulan dan split comparison bar dari materi Teori P10 (GET Query Filter & esc), Praktikum P9 (RWD Flexbox Mobile), dan Praktikum P10 (Grid System & Cards), berfungsi menampilkan Hero saldo utama terakumulasi, perbandingan pemasukan vs pengeluaran, kepatuhan nota, serta pemberitahuan read-only menuju halaman login. */ ?>
<section id="ringkasan" class="mb-4" aria-labelledby="publicHeroTitle">
    <div class="row g-3 align-items-stretch">
        <div class="col-12 col-lg-7 ko-reveal">
            <div class="ko-hero-ledger h-100 d-flex flex-column justify-content-between gap-4">
                <div>
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-3 mb-4">
                        <div>
                            <h1 id="publicHeroTitle" class="h2 fw-bold text-light mb-1">Transparansi Kas Organisasi</h1>
                            <p class="small ko-text-muted-aa mb-0">
                                Ringkasan terbuka arus dana dan kepatuhan nota periode <strong class="text-light"><?= esc(nama_bulan_id($bulan)) ?></strong>
                            </p>
                        </div>

                        <form action="<?= esc($guestFormAction) ?>" method="get" class="d-flex align-items-center gap-2 flex-shrink-0">
                            <label for="filterBulanPublic" class="visually-hidden">Pilih Periode Bulan</label>
                            <select
                                id="filterBulanPublic"
                                name="bulan"
                                class="form-select form-select-sm ko-control ko-tap-target w-auto"
                                onchange="this.form.submit()"
                            >
                                <?php foreach ($availableMonths as $m) : ?>
                                    <option value="<?= esc($m) ?>" <?= $m === $bulan ? 'selected' : '' ?>>
                                        <?= esc(nama_bulan_id($m)) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                            <input type="hidden" name="periode" value="<?= esc($periode) ?>">
                            <input type="hidden" name="breakdown" value="<?= esc($breakdownTab) ?>">
                        </form>
                    </div>

                    <div class="mb-3">
                        <div class="small ko-text-muted-aa mb-1">Saldo Kas Utama Terakumulasi</div>
                        <div class="d-flex flex-wrap align-items-baseline gap-3">
                            <div class="ko-hero-balance tabular-nums"><?= esc(format_rupiah($kpis['saldo_utama'])) ?></div>
                            <span class="ko-badge-delta <?= $kpis['saldo_delta_pct'] >= 0 ? 'up' : 'warn' ?>">
                                <i class="bi <?= $kpis['saldo_delta_pct'] >= 0 ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow' ?>" aria-hidden="true"></i>
                                <span><?= esc(format_persen_id($kpis['saldo_delta_pct'])) ?> vs <?= esc($kpis['prev_bulan_label']) ?></span>
                            </span>
                        </div>
                    </div>

                    <div class="row g-2 pt-2">
                        <div class="col-12 col-sm-6">
                            <div class="ko-queue-row h-100">
                                <div class="small ko-text-muted-aa mb-1">Surplus / Defisit <?= esc(nama_bulan_id($bulan)) ?></div>
                                <div class="h5 fw-bold tabular-nums mb-0 <?= $netBulan >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= $netBulan > 0 ? '+' : '' ?><?= esc(format_rupiah($netBulan)) ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="ko-queue-row h-100">
                                <div class="small ko-text-muted-aa mb-1">Rasio Belanja terhadap Masuk</div>
                                <div class="h5 fw-bold tabular-nums text-light mb-0">
                                    <?= $kpis['masuk_bulan'] > 0 ? esc(format_persen_id($rasioSerap, false)) : '0,0%' ?>
                                    <span class="small fw-normal ko-text-muted-aa">dana terpakai</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5 d-flex flex-column gap-3 ko-reveal ko-reveal-delay-1">
            <!-- Kartu Perbandingan Pemasukan vs Pengeluaran -->
            <div class="ko-card ko-card-glow-silver flex-fill d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h6 fw-bold mb-0 text-light">Pergerakan Dana Bulan Ini</h2>
                        <span class="small ko-text-muted-aa text-nowrap"><?= esc(nama_bulan_id($bulan)) ?></span>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="ko-icon-chip text-info" style="width:28px;height:28px;font-size:0.85rem;">
                                    <i class="bi bi-arrow-down-left" aria-hidden="true"></i>
                                </span>
                                <span class="small ko-text-muted-aa">Pemasukan</span>
                            </div>
                            <div class="h5 fw-bold text-light tabular-nums mb-1"><?= esc(format_rupiah($kpis['masuk_bulan'])) ?></div>
                            <div class="ko-badge-delta <?= $kpis['masuk_delta_pct'] >= 0 ? 'cyan' : 'warn' ?>">
                                <span><?= esc(format_persen_id($kpis['masuk_delta_pct'])) ?> vs <?= esc($kpis['prev_bulan_label']) ?></span>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="ko-icon-chip ko-text-coral" style="width:28px;height:28px;font-size:0.85rem;">
                                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                                </span>
                                <span class="small ko-text-muted-aa">Pengeluaran</span>
                            </div>
                            <div class="h5 fw-bold text-light tabular-nums mb-1"><?= esc(format_rupiah($kpis['keluar_bulan'])) ?></div>
                            <div class="ko-badge-delta warn">
                                <span><?= esc(format_persen_id($kpis['keluar_delta_pct'])) ?> vs <?= esc($kpis['prev_bulan_label']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="ko-stat-split-bar mb-2" role="img" aria-label="Perbandingan proporsi pemasukan dan pengeluaran">
                        <div class="ko-fill-cyan" style="width: <?= esc((string) $masukShare) ?>%;"></div>
                        <div class="ko-fill-rose" style="width: <?= esc((string) $keluarShare) ?>%;"></div>
                    </div>
                    <div class="d-flex justify-content-between small ko-text-muted-aa tabular-nums">
                        <span>Masuk: <strong class="text-info"><?= esc(format_persen_id($masukShare, false)) ?></strong></span>
                        <span>Keluar: <strong class="ko-text-coral"><?= esc(format_persen_id($keluarShare, false)) ?></strong></span>
                    </div>
                </div>
            </div>

            <!-- Kartu Kepatuhan Nota & Rekonsiliasi -->
            <div class="ko-card flex-fill d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <h2 class="h6 fw-bold mb-1 text-light">Kepatuhan Nota &amp; Rekonsiliasi</h2>
                            <div class="small ko-text-muted-aa">Transaksi terverifikasi terhadap bukti</div>
                        </div>
                        <span class="ko-status-badge <?= (int) $kpis['rekon_perlu'] > 0 ? 'badge-status-nota' : 'badge-status-cocok' ?>">
                            <?= esc(format_persen_id($rekonPersen, false)) ?> cocok
                        </span>
                    </div>

                    <div class="d-flex align-items-baseline gap-2 mb-2">
                        <span class="h4 fw-bold text-light tabular-nums mb-0"><?= esc((string) $kpis['rekon_cocok']) ?> / <?= esc((string) $rekonTotal) ?></span>
                        <span class="small ko-text-muted-aa">transaksi terverifikasi</span>
                    </div>

                    <div class="ko-progress-track mb-3">
                        <div class="ko-progress-fill <?= $rekonBarFill ?>" style="width: <?= esc((string) min(100, $rekonPersen)) ?>%;"></div>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                    <div class="d-flex flex-wrap gap-2">
                        <span class="ko-status-badge badge-status-cocok">Cocok: <?= esc((string) $kpis['rekon_cocok']) ?></span>
                        <span class="ko-status-badge badge-status-selisih">Selisih: <?= esc((string) $kpis['rekon_selisih']) ?></span>
                        <span class="ko-status-badge badge-status-nota">Tanpa Nota: <?= esc((string) $kpis['rekon_tanpa_nota']) ?></span>
                    </div>
                    <a href="#aktivitas-mutasi" class="text-info text-decoration-none fw-semibold">Rincian</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php /* Metode Grid 8:4 Bootstrap 5 (col-12 col-lg-8 & col-lg-4) yang mengombinasikan form filter rentang grafik GET, tab aksesibel role='tab' Kategori/Divisi, serta kanvas Chart.js garis & donat dari materi Teori P1 (HTML+PHP Shorthand), Praktikum P9 (RWD), dan Praktikum P10 (Grid, Tabs, Progress Track), berfungsi memvisualisasikan tren arus kas sekaligus proporsi belanja per kategori dan divisi tanpa halaman reload. */ ?>
<section id="arus-kas" class="mb-4 ko-reveal ko-reveal-delay-2" aria-label="Grafik Arus Kas dan Pengeluaran">
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <div class="ko-card ko-card-glow-silver h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-1">Bagaimana Tren Arus Kas Masuk vs Keluar?</h2>
                            <p class="small ko-text-muted-aa mb-0">
                                Perbandingan dana masuk dan keluar pada periode <?= esc(nama_bulan_id($bulan)) ?>
                            </p>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div class="d-flex align-items-center gap-3 small">
                                <span class="d-inline-flex align-items-center gap-1 ko-text-muted-aa">
                                    <span class="rounded-circle d-inline-block ko-legend-dot-in" style="width:9px;height:9px;" aria-hidden="true"></span> Masuk
                                </span>
                                <span class="d-inline-flex align-items-center gap-1 ko-text-muted-aa">
                                    <span class="rounded-circle d-inline-block ko-legend-dot-out" style="width:9px;height:9px;" aria-hidden="true"></span> Keluar
                                </span>
                            </div>

                            <form action="<?= esc($guestFormAction) ?>" method="get" class="m-0 flex-shrink-0">
                                <input type="hidden" name="bulan" value="<?= esc($bulan) ?>">
                                <input type="hidden" name="breakdown" value="<?= esc($breakdownTab) ?>">
                                <label for="periodeGrafikPublic" class="visually-hidden">Rentang Grafik</label>
                                <select id="periodeGrafikPublic" name="periode" class="form-select form-select-sm ko-control ko-tap-target py-1 ps-3" onchange="this.form.submit()">
                                    <option value="30_hari" <?= $periode === '30_hari' ? 'selected' : '' ?>>Mingguan (30 Hari)</option>
                                    <option value="bulanan" <?= $periode === 'bulanan' ? 'selected' : '' ?>>Tren Bulanan</option>
                                </select>
                            </form>
                        </div>
                    </div>

                    <?php if ($chartTotal === 0) : ?>
                        <div class="p-4 text-center rounded-4 ko-surface-box my-2" style="min-height:265px;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                            <i class="bi bi-graph-up ko-text-muted-aa fs-2 mb-2" aria-hidden="true"></i>
                            <div class="fw-semibold text-light mb-1">Belum Ada Pergerakan Arus Kas</div>
                            <p class="small ko-text-muted-aa mb-0">Belum terdapat transaksi masuk maupun keluar pada periode <?= esc(nama_bulan_id($bulan)) ?>. Pilih bulan lain pada filter di atas.</p>
                        </div>
                    <?php else : ?>
                        <div class="ko-chart-box">
                            <canvas id="publicArusKasChart" role="img" aria-label="Grafik garis arus kas masuk dan keluar"></canvas>
                            <div id="publicArusKasFallback" class="d-none p-4 text-center small ko-text-muted-aa">
                                Grafik tidak dapat dimuat saat ini karena pustaka visual belum tersedia. Gunakan rincian angka di kartu atas.
                            </div>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="ko-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h6 fw-bold mb-0" id="publicBreakdownHeading">
                            <?= $breakdownTab === 'divisi' ? 'Pengeluaran per Divisi' : 'Pengeluaran per Kategori' ?>
                        </h2>
                        <div class="ko-subtab-group" role="tablist" aria-label="Pilih pengelompokan pengeluaran">
                            <button
                                type="button"
                                role="tab"
                                id="tabBtnKategori"
                                aria-selected="<?= $breakdownTab === 'kategori' ? 'true' : 'false' ?>"
                                aria-controls="publicBreakdownKategoriPanel"
                                class="ko-subtab-btn <?= $breakdownTab === 'kategori' ? 'active' : '' ?>"
                                data-public-breakdown="kategori"
                            >
                                Kategori
                            </button>
                            <button
                                type="button"
                                role="tab"
                                id="tabBtnDivisi"
                                aria-selected="<?= $breakdownTab === 'divisi' ? 'true' : 'false' ?>"
                                aria-controls="publicBreakdownDivisiPanel"
                                class="ko-subtab-btn <?= $breakdownTab === 'divisi' ? 'active' : '' ?>"
                                data-public-breakdown="divisi"
                            >
                                Divisi
                            </button>
                        </div>
                    </div>

                    <?php if ((int) $kpis['keluar_bulan'] > 0) : ?>
                        <div class="ko-doughnut-wrap">
                            <canvas id="publicBreakdownDoughnut" role="img" aria-label="Grafik donat distribusi pengeluaran"></canvas>
                            <div class="ko-doughnut-center">
                                <span class="small ko-text-muted-aa">Total Keluar</span>
                                <strong class="fw-bold text-light tabular-nums" style="font-size:0.95rem;">
                                    <?= esc(format_rupiah($kpis['keluar_bulan'])) ?>
                                </strong>
                            </div>
                        </div>
                    <?php endif ?>

                    <div
                        id="publicBreakdownKategoriPanel"
                        role="tabpanel"
                        aria-labelledby="tabBtnKategori"
                        class="<?= $breakdownTab === 'kategori' ? '' : 'd-none' ?>"
                    >
                        <?php if ($expenseKategori === []) : ?>
                            <div class="p-3 rounded-4 border border-secondary-subtle text-center">
                                <div class="fw-semibold small text-light mb-1">Belum Ada Pengeluaran</div>
                                <div class="small ko-text-muted-aa">Pilih periode lain untuk melihat distribusi kategori belanja.</div>
                            </div>
                        <?php else : ?>
                            <?php foreach ($expenseKategori as $item) : ?>
                                <?php $fillClass = warna_fill_class((string) $item['warna']); ?>
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-1 small mb-1">
                                        <span class="fw-medium text-light d-inline-flex align-items-center gap-2">
                                            <span class="ko-color-dot <?= esc($fillClass) ?>" aria-hidden="true"></span>
                                            <span><?= esc($item['label']) ?></span>
                                        </span>
                                        <span class="tabular-nums ko-text-muted-aa">
                                            <strong class="text-light"><?= esc(format_persen_id($item['persen'], false)) ?></strong>
                                            &middot; <?= esc(format_rupiah($item['total'])) ?>
                                        </span>
                                    </div>
                                    <div class="ko-progress-track">
                                        <div class="ko-progress-fill <?= $fillClass ?>" style="width: <?= esc((string) $item['persen']) ?>%;"></div>
                                    </div>
                                </div>
                            <?php endforeach ?>
                        <?php endif ?>
                    </div>

                    <div
                        id="publicBreakdownDivisiPanel"
                        role="tabpanel"
                        aria-labelledby="tabBtnDivisi"
                        class="<?= $breakdownTab === 'divisi' ? '' : 'd-none' ?>"
                    >
                        <?php if ($expenseDivisi === []) : ?>
                            <div class="p-3 rounded-4 border border-secondary-subtle text-center">
                                <div class="fw-semibold small text-light mb-1">Belum Ada Pengeluaran Divisi</div>
                                <div class="small ko-text-muted-aa">Pilih periode lain untuk melihat distribusi belanja divisi.</div>
                            </div>
                        <?php else : ?>
                            <?php foreach ($expenseDivisi as $item) : ?>
                                <?php $fillClass = warna_fill_class((string) $item['warna']); ?>
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-1 small mb-1">
                                        <span class="fw-medium text-light d-inline-flex align-items-center gap-2">
                                            <span class="ko-color-dot <?= esc($fillClass) ?>" aria-hidden="true"></span>
                                            <span><?= esc($item['label']) ?></span>
                                        </span>
                                        <span class="tabular-nums ko-text-muted-aa">
                                            <strong class="text-light"><?= esc(format_persen_id($item['persen'], false)) ?></strong>
                                            &middot; <?= esc(format_rupiah($item['total'])) ?>
                                        </span>
                                    </div>
                                    <div class="ko-progress-track">
                                        <div class="ko-progress-fill <?= $fillClass ?>" style="width: <?= esc((string) $item['persen']) ?>%;"></div>
                                    </div>
                                </div>
                            <?php endforeach ?>
                        <?php endif ?>
                    </div>
                </div>

                <div class="pt-3 mt-2 border-top border-secondary-subtle d-flex flex-wrap justify-content-between align-items-center gap-1 small">
                    <span class="ko-text-muted-aa">Total Keluar <?= esc(nama_bulan_id($bulan)) ?></span>
                    <strong class="text-light tabular-nums"><?= esc(format_rupiah($kpis['keluar_bulan'])) ?> (100%)</strong>
                </div>
            </div>
        </div>
    </div>
</section>

<?php /* Metode Looping foreach() ter-escape esc() pada grid 2-kolom serapan anggaran divisi (termasuk deteksi over-budget badge text-bg-danger) serta tab aktivitas terbaru & antrean audit strict read-only dari materi Teori P5/P7 (foreach), Teori P10 (Anti-XSS esc), dan Praktikum P10 (Cards & Progress Bars), berfungsi memperlihatkan realisasi anggaran tiap divisi dan daftar transaksi kepada publik tanpa tombol ubah atau hapus. */ ?>
<section class="row g-3 ko-reveal ko-reveal-delay-3" aria-label="Serapan Anggaran dan Pantauan Mutasi">
    <div id="serapan-divisi" class="col-12 col-lg-6">
        <div class="ko-card h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">Serapan Anggaran per Divisi</h2>
                    <p class="small ko-text-muted-aa mb-0">
                        Realisasi belanja terhadap batas anggaran bulanan pada <?= esc(nama_bulan_id($bulan)) ?>
                    </p>
                </div>
                <span class="small ko-text-muted-aa text-nowrap"><?= esc((string) count($divisiStats)) ?> Divisi</span>
            </div>

            <?php if ($divisiStats === []) : ?>
                <div class="p-4 text-center rounded-4 border border-secondary-subtle">
                    <div class="fw-semibold text-light mb-1">Belum Ada Data Divisi</div>
                    <div class="small ko-text-muted-aa">Divisi organisasi akan tampil setelah ditambahkan oleh Pembina atau Admin.</div>
                </div>
            <?php else : ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($divisiStats as $div) : ?>
                        <?php
                        $anggaran = (int) $div['anggaran_bulanan'];
                        $keluar   = (int) $div['total_keluar'];
                        $rasio    = $anggaran > 0 ? min(100.0, round(($keluar / $anggaran) * 100, 1)) : 0.0;
                        $over     = $anggaran > 0 && $keluar > $anggaran;
                        $warnaDiv = (string) ($div['warna_badge'] ?? 'cyan');
                        $dotClass = warna_fill_class($warnaDiv);
                        $fill     = $over ? 'ko-fill-rose' : $dotClass;
                        ?>
                        <div class="ko-queue-row">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div class="min-w-0">
                                    <div class="fw-semibold text-light d-flex align-items-start gap-2">
                                        <span class="ko-color-dot <?= esc($dotClass) ?> flex-shrink-0" aria-hidden="true" style="margin-top:0.42rem;"></span>
                                        <span class="min-w-0">
                                            <span><?= esc($div['nama_divisi']) ?></span>
                                            <span class="small text-info fw-normal text-nowrap">(<?= esc($div['kode_divisi']) ?>)</span>
                                        </span>
                                    </div>
                                    <div class="small ko-text-muted-aa">
                                        PJ: <?= esc($div['penanggung_jawab'] ?: '-') ?> &middot; <?= esc((string) $div['jumlah_transaksi']) ?> trx keluar
                                    </div>
                                </div>
                                <span class="badge rounded-pill flex-shrink-0 <?= $over ? 'text-bg-danger' : 'ko-chip-neutral' ?>">
                                    <?= esc(format_persen_id($rasio, false)) ?>
                                </span>
                            </div>
                            <div class="ko-progress-track mb-2">
                                <div class="ko-progress-fill <?= $fill ?>" style="width: <?= esc((string) $rasio) ?>%;"></div>
                            </div>
                            <div class="d-flex justify-content-between flex-wrap gap-1 small ko-text-muted-aa tabular-nums">
                                <span>Realisasi: <strong class="text-light"><?= esc(format_rupiah($keluar)) ?></strong></span>
                                <span>Batas Anggaran: <?= esc(format_rupiah($anggaran)) ?></span>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </div>

    <div id="aktivitas-mutasi" class="col-12 col-lg-6">
        <div class="ko-card h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Mutasi &amp; Pantauan Audit</h2>
                        <p class="small ko-text-muted-aa mb-0">Data dibaca publik secara read-only tanpa aksi perubahan</p>
                    </div>
                    <div class="ko-subtab-group" role="tablist" aria-label="Pilih tampilan aktivitas atau rekonsiliasi">
                        <button
                            type="button"
                            role="tab"
                            id="tabBtnAktivitas"
                            aria-selected="<?= $activeFeedTab === 'aktivitas' ? 'true' : 'false' ?>"
                            aria-controls="panelAktivitasPublik"
                            class="ko-subtab-btn <?= $activeFeedTab === 'aktivitas' ? 'active' : '' ?>"
                            data-public-feed="aktivitas"
                        >
                            Aktivitas Terbaru
                        </button>
                        <button
                            type="button"
                            role="tab"
                            id="tabBtnRekonsiliasi"
                            aria-selected="<?= $activeFeedTab === 'rekonsiliasi' ? 'true' : 'false' ?>"
                            aria-controls="panelRekonPublik"
                            class="ko-subtab-btn <?= $activeFeedTab === 'rekonsiliasi' ? 'active' : '' ?>"
                            data-public-feed="rekonsiliasi"
                        >
                            Antrean Audit (<?= esc((string) count($rekonQueue)) ?>)
                        </button>
                    </div>
                </div>

                <!-- Panel Tab 1: Aktivitas Terbaru (Read-Only) -->
                <div
                    id="panelAktivitasPublik"
                    role="tabpanel"
                    aria-labelledby="tabBtnAktivitas"
                    class="<?= $activeFeedTab === 'aktivitas' ? '' : 'd-none' ?>"
                >
                    <?php if ($recentActivities === []) : ?>
                        <div class="p-4 text-center rounded-4 border border-secondary-subtle">
                            <div class="fw-semibold text-light mb-1">Belum Ada Aktivitas Transaksi</div>
                            <div class="small ko-text-muted-aa">Belum terdapat transaksi pada periode <?= esc(nama_bulan_id($bulan)) ?>.</div>
                        </div>
                    <?php else : ?>
                        <div>
                            <?php foreach ($recentActivities as $act) : ?>
                                <?php $isMasuk = $act['jenis'] === 'masuk'; ?>
                                <div class="ko-activity-item">
                                    <div class="d-flex align-items-start gap-2 gap-sm-3 min-w-0">
                                        <span class="ko-icon-chip flex-shrink-0 <?= $isMasuk ? 'text-info' : 'text-danger' ?>">
                                            <i class="bi <?= $isMasuk ? 'bi-arrow-down-left' : 'bi-arrow-up-right' ?>" aria-hidden="true"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <span class="fw-semibold text-light d-block">
                                                <?= esc($act['judul']) ?>
                                            </span>
                                            <div class="ko-text-muted-aa" style="font-size:0.78rem;">
                                                <?= esc(format_tanggal_id((string) $act['tanggal'])) ?> &middot; <?= esc($act['nama_kategori']) ?> &middot; <?= esc($act['nama_divisi']) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end tabular-nums fw-bold flex-shrink-0 <?= $isMasuk ? 'text-success' : 'text-danger' ?>">
                                        <?= $isMasuk ? '+' : '-' ?><?= esc(format_rupiah($act['nominal'])) ?>
                                    </div>
                                </div>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                </div>

                <!-- Panel Tab 2: Antrean Rekonsiliasi Read-Only (Tanpa Tombol Konfirmasi Mutasi) -->
                <div
                    id="panelRekonPublik"
                    role="tabpanel"
                    aria-labelledby="tabBtnRekonsiliasi"
                    class="<?= $activeFeedTab === 'rekonsiliasi' ? '' : 'd-none' ?>"
                >
                    <?php if ($rekonQueue === []) : ?>
                        <div class="p-4 text-center rounded-4 border border-success-subtle bg-success bg-opacity-10">
                            <i class="bi bi-patch-check-fill text-success fs-3 d-block mb-2" aria-hidden="true"></i>
                            <div class="fw-semibold text-light">Semua Transaksi Sudah Cocok</div>
                            <div class="small ko-text-muted-aa">Tidak ada selisih mutasi atau nota hilang pada periode <?= esc(nama_bulan_id($bulan)) ?>.</div>
                        </div>
                    <?php else : ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($rekonQueue as $item) : ?>
                                <?php $badge = label_status_rekonsiliasi((string) $item['status_rekonsiliasi']); ?>
                                <div class="ko-queue-row">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="badge ko-chip-neutral fw-medium">
                                                <?= esc(format_tanggal_id((string) $item['tanggal'])) ?>
                                            </span>
                                            <span class="fw-semibold text-light"><?= esc($item['judul']) ?></span>
                                        </div>
                                        <span class="ko-status-badge <?= esc($badge['badgeClass']) ?>">
                                            <?= esc($badge['label']) ?>
                                        </span>
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small ko-text-muted-aa">
                                        <div>
                                            <?= esc($item['kode_transaksi']) ?> &middot; <?= esc($item['nama_divisi']) ?> &middot;
                                            Kas: <strong class="text-light tabular-nums"><?= esc(format_rupiah($item['nominal'])) ?></strong>
                                            <?php if ($item['status_rekonsiliasi'] === 'selisih') : ?>
                                                &middot; Mutasi: <strong class="text-warning tabular-nums"><?= esc(format_rupiah($item['nominal_mutasi'] ?? $item['nominal'])) ?></strong>
                                            <?php endif ?>
                                        </div>
                                        <span class="text-info fw-medium">
                                            <i class="bi bi-eye me-1" aria-hidden="true"></i>Menunggu Pembina/Admin
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
/* Metode Client-Side Scripting (DOM Manipulation, Event Listener, CustomEvent 'velkasa:themechange', & Chart.js v4.4.4) dengan injeksi data PHP json_encode() dari materi Teori P1 (Client-Side JavaScript Event), Praktikum P9 (Grafik Responsif), dan Praktikum P10, berfungsi merender grafik garis dan doughnut interaktif, mengganti tab panel Kategori/Divisi serta Aktivitas/Audit, dan memperbarui warna grafik saat mode terang/gelap berganti. */
(function () {
    const formatRp = new Intl.NumberFormat('id-ID');
    const doughnutPayload = <?= json_encode($doughnutPayload) ?>;
    let doughnutChart = null;

    // 1. Grafik Arus Kas Masuk vs Keluar (sinkron Mode Terang/Gelap)
    const lineCanvas = document.getElementById('publicArusKasChart');
    if (lineCanvas) {
        if (typeof Chart === 'undefined' || !window.VelkasaTheme) {
            lineCanvas.classList.add('d-none');
            document.getElementById('publicArusKasFallback')?.classList.remove('d-none');
        } else {
            const chartData = <?= json_encode($chartSeries) ?>;
            window.VelkasaTheme.buildCashFlowChart(lineCanvas, chartData, true);
        }
    }

    // 2. Grafik Doughnut Distribusi Pengeluaran + Tab Kategori/Divisi
    const doughnutCanvas = document.getElementById('publicBreakdownDoughnut');
    let activeDoughnutMode = <?= json_encode($breakdownTab) ?>;

    function renderDoughnut(mode) {
        activeDoughnutMode = mode;
        if (!doughnutCanvas || typeof Chart === 'undefined') return;
        const items = doughnutPayload[mode] || [];
        if (doughnutChart) {
            doughnutChart.destroy();
            doughnutChart = null;
        }
        if (items.length === 0) return;

        const c = window.VelkasaTheme ? window.VelkasaTheme.chartColors() : {
            doughnutBorder: '#15171d',
            tooltipBg: '#17191f',
            tooltipBorder: 'rgba(255,255,255,0.18)',
            tooltipTitle: '#f8fafc',
            tooltipBody: '#e2e8f0'
        };

        doughnutChart = new Chart(doughnutCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: items.map(function (i) { return i.label; }),
                datasets: [{
                    data: items.map(function (i) { return i.total; }),
                    backgroundColor: items.map(function (i) { return i.color; }),
                    borderColor: c.doughnutBorder,
                    borderWidth: 3,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: c.tooltipBg,
                        borderColor: c.tooltipBorder,
                        borderWidth: 1,
                        titleColor: c.tooltipTitle,
                        bodyColor: c.tooltipBody,
                        padding: 10,
                        callbacks: {
                            label: function (context) {
                                const row = items[context.dataIndex];
                                return ' Rp ' + formatRp.format(row.total) + ' (' + String(row.persen).replace('.', ',') + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    renderDoughnut(activeDoughnutMode);

    document.addEventListener('velkasa:themechange', function () {
        if (!doughnutChart || !window.VelkasaTheme) return;
        const c = window.VelkasaTheme.chartColors();
        doughnutChart.data.datasets[0].borderColor = c.doughnutBorder;
        doughnutChart.options.plugins.tooltip.backgroundColor = c.tooltipBg;
        doughnutChart.options.plugins.tooltip.borderColor = c.tooltipBorder;
        doughnutChart.options.plugins.tooltip.titleColor = c.tooltipTitle;
        doughnutChart.options.plugins.tooltip.bodyColor = c.tooltipBody;
        doughnutChart.update();
    });

    const breakdownButtons = document.querySelectorAll('[data-public-breakdown]');
    const katPanel = document.getElementById('publicBreakdownKategoriPanel');
    const divPanel = document.getElementById('publicBreakdownDivisiPanel');
    const heading = document.getElementById('publicBreakdownHeading');

    breakdownButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-public-breakdown');
            breakdownButtons.forEach(function (b) {
                const isTarget = b === btn;
                b.classList.toggle('active', isTarget);
                b.setAttribute('aria-selected', isTarget ? 'true' : 'false');
            });

            if (target === 'divisi') {
                katPanel?.classList.add('d-none');
                divPanel?.classList.remove('d-none');
                if (heading) heading.textContent = 'Pengeluaran per Divisi';
                renderDoughnut('divisi');
            } else {
                divPanel?.classList.add('d-none');
                katPanel?.classList.remove('d-none');
                if (heading) heading.textContent = 'Pengeluaran per Kategori';
                renderDoughnut('kategori');
            }
        });
    });

    // 3. Tab Aktivitas Terbaru <-> Antrean Audit (Baca Saja)
    const feedButtons = document.querySelectorAll('[data-public-feed]');
    const actPanel = document.getElementById('panelAktivitasPublik');
    const rekPanel = document.getElementById('panelRekonPublik');

    feedButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-public-feed');
            feedButtons.forEach(function (b) {
                const isTarget = b === btn;
                b.classList.toggle('active', isTarget);
                b.setAttribute('aria-selected', isTarget ? 'true' : 'false');
            });

            if (target === 'rekonsiliasi') {
                actPanel?.classList.add('d-none');
                rekPanel?.classList.remove('d-none');
            } else {
                rekPanel?.classList.add('d-none');
                actPanel?.classList.remove('d-none');
            }
        });
    });
})();
</script>
<?= $this->endSection() ?>

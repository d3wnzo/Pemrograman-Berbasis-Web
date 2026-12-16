<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php /* Metode Template View Dashboard Terautentikasi memakai Grid System Bootstrap 12-kolom (col-12 col-sm-6 col-xl-3), filter GET bulan/periode, dan fungsi helper format_rupiah()/format_persen_id() dari materi Teori P1 (<?= esc() ?>), Teori P11 (View MVC), Praktikum P9 (RWD 4-Kolom ke 1-Kolom HP), dan Praktikum P10 (Grid, Card, Delta Badge), berfungsi menyajikan ringkasan 4 KPI kas utama beserta pintasan menuju laporan periodik. */ ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Ringkasan Kas</h1>
        <p class="text-secondary small mb-0">
            Pantau arus kas organisasi dan rekonsiliasi transaksi periode <strong class="text-light"><?= esc(nama_bulan_id($bulan)) ?></strong>
        </p>
    </div>

    <form action="<?= site_url('dashboard') ?>" method="get" class="d-flex flex-wrap align-items-center gap-2">
        <label for="filterBulanDash" class="visually-hidden">Pilih Periode Bulan</label>
        <select id="filterBulanDash" name="bulan" class="form-select form-select-sm ko-control w-auto" onchange="this.form.submit()">
            <?php foreach ($availableMonths as $m) : ?>
                <option value="<?= esc($m) ?>" <?= $m === $bulan ? 'selected' : '' ?>>
                    <?= esc(nama_bulan_id($m)) ?>
                </option>
            <?php endforeach ?>
        </select>
        <input type="hidden" name="periode" value="<?= esc($periode) ?>">
        <input type="hidden" name="breakdown" value="<?= esc($breakdownTab) ?>">
        <a href="<?= site_url('laporan?bulan=' . urlencode($bulan)) ?>" class="btn btn-sm btn-outline-light rounded-3 px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Laporan
        </a>
    </form>
</div>

<!-- Baris 1: 4 Kartu KPI Utama -->
<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ko-card ko-card-glow-silver h-100 d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="ko-icon-chip text-light"><i class="bi bi-wallet2"></i></span>
                <span class="ko-kpi-label">Saldo Kas Utama</span>
            </div>
            <div class="ko-kpi-value tabular-nums mb-2"><?= esc(format_rupiah($kpis['saldo_utama'])) ?></div>
            <div>
                <span class="ko-badge-delta <?= $kpis['saldo_delta_pct'] >= 0 ? 'up' : 'warn' ?>">
                    <i class="bi <?= $kpis['saldo_delta_pct'] >= 0 ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow' ?>"></i>
                    <?= esc(format_persen_id($kpis['saldo_delta_pct'])) ?>
                    <span class="text-secondary fw-normal">vs <?= esc($kpis['prev_bulan_label']) ?></span>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ko-card ko-card-glow-cyan h-100 d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="ko-icon-chip text-info"><i class="bi bi-arrow-down-left-circle"></i></span>
                <span class="ko-kpi-label">Pemasukan Bulan Ini</span>
            </div>
            <div class="ko-kpi-value tabular-nums mb-2"><?= esc(format_rupiah($kpis['masuk_bulan'])) ?></div>
            <div>
                <span class="ko-badge-delta <?= $kpis['masuk_delta_pct'] >= 0 ? 'cyan' : 'warn' ?>">
                    <i class="bi <?= $kpis['masuk_delta_pct'] >= 0 ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow' ?>"></i>
                    <?= esc(format_persen_id($kpis['masuk_delta_pct'])) ?>
                    <span class="text-secondary fw-normal">vs <?= esc($kpis['prev_bulan_label']) ?></span>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ko-card ko-card-glow-coral h-100 d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="ko-icon-chip ko-text-coral"><i class="bi bi-arrow-up-right-circle"></i></span>
                <span class="ko-kpi-label">Pengeluaran Bulan Ini</span>
            </div>
            <div class="ko-kpi-value tabular-nums mb-2"><?= esc(format_rupiah($kpis['keluar_bulan'])) ?></div>
            <div>
                <span class="ko-badge-delta warn">
                    <i class="bi <?= $kpis['keluar_delta_pct'] >= 0 ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow' ?>"></i>
                    <?= esc(format_persen_id($kpis['keluar_delta_pct'])) ?>
                    <span class="text-secondary fw-normal">vs <?= esc($kpis['prev_bulan_label']) ?></span>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ko-card ko-card-glow-amber h-100 d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="ko-icon-chip text-warning"><i class="bi bi-shield-check"></i></span>
                <span class="ko-kpi-label">Status Rekonsiliasi</span>
            </div>
            <div class="d-flex align-items-baseline gap-2 mb-2">
                <span class="ko-kpi-value tabular-nums"><?= esc((string) $kpis['rekon_cocok']) ?> / <?= esc((string) $kpis['rekon_total']) ?></span>
                <span class="small text-secondary"><?= esc(format_persen_id($kpis['rekon_persen'], false)) ?> cocok</span>
            </div>
            <div>
                <?php if ($kpis['rekon_perlu'] > 0) : ?>
                    <a href="#antrean-rekonsiliasi" class="ko-pill-amber">
                        <i class="bi bi-exclamation-triangle"></i>
                        <span><?= esc((string) $kpis['rekon_perlu']) ?> Perlu Rekonsiliasi</span>
                    </a>
                <?php else : ?>
                    <span class="ko-status-badge badge-status-cocok">
                        <i class="bi bi-check2-circle"></i> Semua Cocok
                    </span>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>

<?php /* Metode Grid 8:4 Bootstrap + foreach() breakdown Kategori/Divisi memakai warna_fill_class() dan kanvas Chart.js arus kas dari materi Teori P5/P7 (foreach), Teori P10 (esc), serta Praktikum P9-P10 (Grid & Progress Bar), berfungsi memvisualisasikan perbandingan kas masuk vs keluar sekaligus persentase pengeluaran berdasarkan kategori dan divisi. */ ?>
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-8">
        <div class="ko-card ko-card-glow-silver h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-0">Arus Kas (Masuk vs Keluar)</h2>
                    <div class="small text-secondary">Perbandingan arus dana pada periode <?= esc(nama_bulan_id($bulan)) ?></div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3">
                    <div class="d-flex align-items-center gap-3 small">
                        <span class="d-inline-flex align-items-center gap-1 text-secondary">
                            <span class="rounded-circle d-inline-block ko-legend-dot-in" style="width:9px;height:9px;"></span> Masuk
                        </span>
                        <span class="d-inline-flex align-items-center gap-1 text-secondary">
                            <span class="rounded-circle d-inline-block ko-legend-dot-out" style="width:9px;height:9px;"></span> Keluar
                        </span>
                    </div>
                    <form action="<?= site_url('dashboard') ?>" method="get" class="m-0 flex-shrink-0">
                        <input type="hidden" name="bulan" value="<?= esc($bulan) ?>">
                        <input type="hidden" name="breakdown" value="<?= esc($breakdownTab) ?>">
                        <label for="periodeGrafik" class="visually-hidden">Rentang Grafik</label>
                        <select id="periodeGrafik" name="periode" class="form-select form-select-sm ko-control ko-tap-target py-1 ps-3" onchange="this.form.submit()">
                            <option value="30_hari" <?= $periode === '30_hari' ? 'selected' : '' ?>>Mingguan (30 Hari)</option>
                            <option value="bulanan" <?= $periode === 'bulanan' ? 'selected' : '' ?>>Tren Bulanan</option>
                        </select>
                    </form>
                </div>
            </div>
            <div class="ko-chart-box">
                <canvas id="arusKasChart" aria-label="Grafik Arus Kas Masuk dan Keluar"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="ko-card h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h6 fw-bold mb-0" id="breakdownHeading">
                        <?= $breakdownTab === 'divisi' ? 'Pengeluaran per Divisi' : 'Pengeluaran per Kategori' ?>
                    </h2>
                    <div class="ko-subtab-group" role="tablist" aria-label="Switch Breakdown Pengeluaran">
                        <button type="button" class="ko-subtab-btn <?= $breakdownTab === 'kategori' ? 'active' : '' ?>" data-breakdown-target="kategori">Kategori</button>
                        <button type="button" class="ko-subtab-btn <?= $breakdownTab === 'divisi' ? 'active' : '' ?>" data-breakdown-target="divisi">Divisi</button>
                    </div>
                </div>

                <!-- Panel Kategori -->
                <div id="breakdownKategoriPanel" class="<?= $breakdownTab === 'kategori' ? '' : 'd-none' ?>">
                    <?php if ($expenseKategori === []) : ?>
                        <p class="text-secondary small">Belum ada pengeluaran pada bulan ini.</p>
                    <?php else : ?>
                        <?php foreach ($expenseKategori as $item) : ?>
                            <?php $fillClass = warna_fill_class((string) $item['warna']); ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-1 small mb-1">
                                    <span class="fw-medium text-light"><?= esc($item['label']) ?></span>
                                    <span class="tabular-nums text-secondary">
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

                <!-- Panel Divisi -->
                <div id="breakdownDivisiPanel" class="<?= $breakdownTab === 'divisi' ? '' : 'd-none' ?>">
                    <?php if ($expenseDivisi === []) : ?>
                        <p class="text-secondary small">Belum ada pengeluaran divisi pada bulan ini.</p>
                    <?php else : ?>
                        <?php foreach ($expenseDivisi as $item) : ?>
                            <?php $fillClass = warna_fill_class((string) $item['warna']); ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-1 small mb-1">
                                    <span class="fw-medium text-light"><?= esc($item['label']) ?></span>
                                    <span class="tabular-nums text-secondary">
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
                <span class="text-secondary">Total Keluar <?= esc(nama_bulan_id($bulan)) ?></span>
                <strong class="text-light tabular-nums"><?= esc(format_rupiah($kpis['keluar_bulan'])) ?> (100%)</strong>
            </div>
        </div>
    </div>
</div>

<?php /* Metode kontrol akses RBAC UI memakai can_edit_or_delete() di dalam loop antrean rekonsiliasi & aktivitas terbaru serta Modal Bootstrap #reconcileModal ber-csrf_field() dari materi Teori P5/P7 (foreach), Teori P10 (CSRF & RBAC), dan Praktikum P10 (Bootstrap Modal), berfungsi menampilkan tombol pencocokan mutasi bank dan tautan sunting hanya bagi peran Admin dan Pembina. */ ?>
<div class="row g-3" id="antrean-rekonsiliasi">
    <div class="col-12 col-lg-7">
        <div class="ko-card h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-0">Antrean Rekonsiliasi</h2>
                    <p class="small text-secondary mb-0">Transaksi tanpa nota atau selisih mutasi yang perlu dicocokkan oleh Pembina/Admin</p>
                </div>
                <span class="ko-status-badge <?= $kpis['rekon_perlu'] > 0 ? 'badge-status-nota' : 'badge-status-cocok' ?>">
                    <?= esc((string) $kpis['rekon_cocok']) ?> dari <?= esc((string) $kpis['rekon_total']) ?> cocok
                </span>
            </div>

            <?php if ($rekonQueue === []) : ?>
                <div class="p-4 text-center rounded-4 border border-success-subtle bg-success bg-opacity-10">
                    <i class="bi bi-patch-check-fill text-success fs-3 d-block mb-2"></i>
                    <div class="fw-semibold text-light">Semua Transaksi Sudah Cocok</div>
                    <div class="small text-secondary">Tidak ada selisih mutasi atau nota hilang pada periode <?= esc(nama_bulan_id($bulan)) ?>.</div>
                </div>
            <?php else : ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($rekonQueue as $item) : ?>
                        <?php $badge = label_status_rekonsiliasi((string) $item['status_rekonsiliasi']); ?>
                        <div class="ko-queue-row d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="badge ko-chip-neutral fw-medium">
                                        <?= esc(format_tanggal_id((string) $item['tanggal'])) ?>
                                    </span>
                                    <span class="fw-semibold text-light"><?= esc($item['judul']) ?></span>
                                    <span class="ko-status-badge <?= esc($badge['badgeClass']) ?>">
                                        <?= esc($badge['label']) ?>
                                    </span>
                                </div>
                                <div class="small text-secondary">
                                    <?= esc($item['kode_transaksi']) ?> &middot; <?= esc($item['nama_divisi']) ?> &middot;
                                    Kas: <strong class="text-light tabular-nums"><?= esc(format_rupiah($item['nominal'])) ?></strong>
                                    <?php if ($item['status_rekonsiliasi'] === 'selisih') : ?>
                                        &middot; Mutasi: <strong class="text-warning tabular-nums"><?= esc(format_rupiah($item['nominal_mutasi'] ?? $item['nominal'])) ?></strong>
                                    <?php endif ?>
                                </div>
                            </div>

                            <?php if (can_edit_or_delete()) : ?>
                                <div class="d-flex align-items-center gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-light rounded-3 px-3 fw-semibold open-reconcile-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#reconcileModal"
                                        data-id="<?= esc((string) $item['id']) ?>"
                                        data-kode="<?= esc($item['kode_transaksi']) ?>"
                                        data-judul="<?= esc($item['judul']) ?>"
                                        data-nominal="<?= esc((string) $item['nominal']) ?>"
                                        data-mutasi="<?= esc((string) ($item['nominal_mutasi'] ?? $item['nominal'])) ?>"
                                        data-bukti="<?= esc((string) ($item['nomor_bukti'] ?? '')) ?>"
                                        data-status="<?= esc($item['status_rekonsiliasi']) ?>"
                                        data-catatan="<?= esc((string) ($item['catatan_rekonsiliasi'] ?? '')) ?>"
                                    >
                                        Cocokkan
                                    </button>
                                </div>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="ko-card h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 fw-bold mb-0">Aktivitas Terbaru</h2>
                <a href="<?= site_url('buku-kas?bulan=' . urlencode($bulan)) ?>" class="small text-info text-decoration-none fw-semibold">
                    Lihat Semua <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <?php if ($recentActivities === []) : ?>
                <p class="text-secondary small mb-0">Belum ada transaksi tercatat pada periode ini.</p>
            <?php else : ?>
                <div>
                    <?php foreach ($recentActivities as $act) : ?>
                        <?php $isMasuk = $act['jenis'] === 'masuk'; ?>
                        <div class="ko-activity-item">
                            <div class="d-flex align-items-start gap-2 gap-sm-3 min-w-0">
                                <span class="ko-icon-chip flex-shrink-0 <?= $isMasuk ? 'text-info' : 'text-danger' ?>">
                                    <i class="bi <?= $isMasuk ? 'bi-arrow-down-left' : 'bi-arrow-up-right' ?>"></i>
                                </span>
                                <div class="min-w-0">
                                    <?php if (can_edit_or_delete()) : ?>
                                        <a href="<?= site_url('buku-kas/edit/' . $act['id']) ?>" class="fw-semibold text-light text-decoration-none d-block">
                                            <?= esc($act['judul']) ?>
                                        </a>
                                    <?php else : ?>
                                        <span class="fw-semibold text-light d-block">
                                            <?= esc($act['judul']) ?>
                                        </span>
                                    <?php endif ?>
                                    <div class="text-secondary" style="font-size:0.78rem;">
                                        <?= esc(format_tanggal_id((string) $act['tanggal'])) ?> &middot; <?= esc($act['nama_kategori']) ?>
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
    </div>
</div>

<?php if (can_edit_or_delete()) : ?>
<!-- Modal Rekonsiliasi Transaksi ("Cocokkan") -->
<div class="modal fade" id="reconcileModal" tabindex="-1" aria-labelledby="reconcileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ko-modal-content">
            <form id="reconcileForm" method="post" action="#">
                <?= csrf_field() ?>
                <input type="hidden" name="redirect_to" value="/dashboard">

                <div class="modal-header border-secondary-subtle">
                    <div>
                        <h5 class="modal-title fw-bold" id="reconcileModalLabel">Rekonsiliasi Transaksi</h5>
                        <div class="small text-secondary" id="reconcileSubLabel">-</div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <div class="p-2 rounded-3 ko-surface-box">
                                <div class="small text-secondary">Nominal Buku Kas</div>
                                <div class="fw-bold tabular-nums" id="reconcileNominalBuku">Rp 0</div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="p-2 rounded-3 ko-surface-box">
                                <div class="small text-secondary">Status Saat Ini</div>
                                <div class="fw-bold" id="reconcileStatusNow">-</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="rekonMutasiInput" class="form-label small text-secondary">Nominal Mutasi Bank / Nota (Rp) <?= label_wajib_diisi() ?></label>
                        <input type="number" min="1" step="1" class="form-control ko-control" id="rekonMutasiInput" name="nominal_mutasi" required>
                    </div>

                    <div class="mb-3">
                        <label for="rekonBuktiInput" class="form-label small text-secondary">Nomor Bukti / Nota Verifikasi <?= label_wajib_diisi('rekonDashBuktiReq') ?></label>
                        <input type="text" class="form-control ko-control" id="rekonBuktiInput" name="nomor_bukti" placeholder="Contoh: BKK-2611-019 / NOTA-PERKAP-12" maxlength="80">
                    </div>

                    <div class="mb-3">
                        <label for="rekonStatusSelect" class="form-label small text-secondary">Status Hasil Rekonsiliasi <?= label_wajib_diisi() ?></label>
                        <select class="form-select ko-control" id="rekonStatusSelect" name="status_sesudah" required>
                            <option value="cocok">Cocok (Terverifikasi)</option>
                            <option value="selisih">Masih Selisih (Butuh Penyelidikan)</option>
                            <option value="tanpa_nota">Masih Tanpa Nota</option>
                        </select>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="samakanNominalCheck" name="samakan_nominal" checked>
                        <label class="form-check-label small text-light" for="samakanNominalCheck">
                            Sesuaikan nominal buku kas mengikuti nominal mutasi resmi bank
                        </label>
                    </div>

                    <div class="mb-1">
                        <label for="rekonCatatanInput" class="form-label small text-secondary">Catatan Audit Rekonsiliasi <?= label_wajib_diisi() ?></label>
                        <textarea class="form-control ko-control" id="rekonCatatanInput" name="catatan" rows="2" required minlength="5" maxlength="255" placeholder="Jelaskan hasil pengecekan bukti/mutasi..."></textarea>
                    </div>
                </div>

                <div class="modal-footer border-secondary-subtle">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info text-dark fw-bold rounded-3 px-4">Simpan Rekonsiliasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
/* Metode DOM Event Delegation JavaScript dengan json_encode() URL rute CI4 untuk tab Kategori/Divisi, pengisian dinamis atribut data-* tombol buka modal ke form POST, serta integrasi Chart.js adaptif tema dari materi Teori P1 (DOM & Event Script) dan Praktikum P10 (Bootstrap Modal Interaktif), berfungsi mengendalikan perpindahan panel breakdown, menyinkronkan penanda wajib nomor bukti, dan menginisialisasi grafik arus kas dashboard. */
(function () {
    // 1. Toggle Breakdown Kategori <-> Divisi (menyempurnakan teks ambigu mockup)
    const buttons = document.querySelectorAll('[data-breakdown-target]');
    const catPanel = document.getElementById('breakdownKategoriPanel');
    const divPanel = document.getElementById('breakdownDivisiPanel');
    const heading = document.getElementById('breakdownHeading');

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-breakdown-target');
            buttons.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');

            if (target === 'divisi') {
                catPanel.classList.add('d-none');
                divPanel.classList.remove('d-none');
                heading.textContent = 'Pengeluaran per Divisi';
            } else {
                divPanel.classList.add('d-none');
                catPanel.classList.remove('d-none');
                heading.textContent = 'Pengeluaran per Kategori';
            }
        });
    });

    // 2. Populasi Modal Rekonsiliasi "Cocokkan"
    const reconcileBaseUrl = <?= json_encode(site_url('buku-kas/rekonsiliasi/')) ?>;
    const formatRp = new Intl.NumberFormat('id-ID');

    const rekonDashStatus = document.getElementById('rekonStatusSelect');
    const rekonDashBuktiReq = document.getElementById('rekonDashBuktiReq');

    function syncRekonDashBuktiReq() {
        if (!rekonDashStatus || !rekonDashBuktiReq) return;
        rekonDashBuktiReq.classList.toggle('d-none', rekonDashStatus.value !== 'cocok');
    }

    rekonDashStatus?.addEventListener('change', syncRekonDashBuktiReq);

    document.querySelectorAll('.open-reconcile-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-id');
            const kode = btn.getAttribute('data-kode');
            const judul = btn.getAttribute('data-judul');
            const nominal = parseInt(btn.getAttribute('data-nominal') || '0', 10);
            const mutasi = parseInt(btn.getAttribute('data-mutasi') || '0', 10);
            const bukti = btn.getAttribute('data-bukti') || '';
            const status = btn.getAttribute('data-status') || '';

            document.getElementById('reconcileForm').action = reconcileBaseUrl + id;
            document.getElementById('reconcileSubLabel').textContent = kode + ' — ' + judul;
            document.getElementById('reconcileNominalBuku').textContent = 'Rp ' + formatRp.format(nominal);
            document.getElementById('reconcileStatusNow').textContent = status === 'tanpa_nota' ? 'Nota Hilang' : 'Selisih Nominal';
            document.getElementById('rekonMutasiInput').value = mutasi > 0 ? mutasi : nominal;
            document.getElementById('rekonBuktiInput').value = bukti !== '' ? bukti : ('REKON-' + kode.replace('TRX-', ''));
            document.getElementById('rekonStatusSelect').value = 'cocok';
            syncRekonDashBuktiReq();
            document.getElementById('rekonCatatanInput').value = status === 'tanpa_nota'
                ? 'Nota pengganti dan pengesahan pengeluaran telah dicocokkan.'
                : 'Penyesuaian nominal sesuai mutasi rekening koran resmi.';
        });
    });

    // 3. Chart.js Grafik Arus Kas (Masuk vs Keluar, sinkron dengan Mode Terang/Gelap)
    const canvas = document.getElementById('arusKasChart');
    if (canvas && window.VelkasaTheme) {
        const chartData = <?= json_encode($chartSeries) ?>;
        window.VelkasaTheme.buildCashFlowChart(canvas, chartData, false);
    }
})();
</script>
<?= $this->endSection() ?>

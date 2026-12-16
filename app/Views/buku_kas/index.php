<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php /* Metode Template View CRUD Buku Kas dengan Form Search & Filter HTTP GET serta kartu statistik ter-escape esc() dari materi Teori P10 (Search GET + Multi-Filter), Praktikum P8 (Controller-View Binding), dan Praktikum P10 (Bootstrap Grid col-12/col-md/col-xl & Button), berfungsi menampilkan tombol pencatatan transaksi baru, form filter 6 kriteria, serta ringkasan jumlah masuk/keluar hasil filter. */ ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Buku Kas Organisasi</h1>
        <p class="text-secondary small mb-0">Kelola pencatatan pemasukan, pengeluaran, pencarian, dan rekonsiliasi transaksi</p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('buku-kas/tambah?jenis=masuk') ?>" class="btn btn-sm btn-outline-info rounded-3 px-3">
            <i class="bi bi-arrow-down-left-circle me-1"></i>Catat Pemasukan
        </a>
        <a href="<?= site_url('buku-kas/tambah?jenis=keluar') ?>" class="btn btn-sm btn-light rounded-3 px-3 fw-semibold">
            <i class="bi bi-plus-lg me-1"></i>Tambah Transaksi
        </a>
    </div>
</div>

<!-- Form Pencarian & Filter (GET Method sesuai Pertemuan 10) -->
<div class="ko-card mb-3">
    <form action="<?= site_url('buku-kas') ?>" method="get" class="row g-2 align-items-end">
        <div class="col-12 col-md-4 col-xl-3">
            <label for="searchQ" class="form-label small text-secondary mb-1">Cari Transaksi / Kode / Nota</label>
            <input type="text" id="searchQ" name="q" class="form-control form-control-sm ko-control" placeholder="Ketik kata kunci..." value="<?= esc($filters['q']) ?>">
        </div>

        <div class="col-12 col-sm-6 col-md-2">
            <label for="filterBulan" class="form-label small text-secondary mb-1">Periode</label>
            <select id="filterBulan" name="bulan" class="form-select form-select-sm ko-control">
                <option value="">Semua Bulan</option>
                <?php foreach ($availableMonths as $m) : ?>
                    <option value="<?= esc($m) ?>" <?= $filters['bulan'] === $m ? 'selected' : '' ?>><?= esc(nama_bulan_id($m)) ?></option>
                <?php endforeach ?>
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-2">
            <label for="filterJenis" class="form-label small text-secondary mb-1">Jenis Kas</label>
            <select id="filterJenis" name="jenis" class="form-select form-select-sm ko-control">
                <option value="">Semua</option>
                <option value="masuk" <?= $filters['jenis'] === 'masuk' ? 'selected' : '' ?>>Pemasukan</option>
                <option value="keluar" <?= $filters['jenis'] === 'keluar' ? 'selected' : '' ?>>Pengeluaran</option>
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-2">
            <label for="filterStatus" class="form-label small text-secondary mb-1">Rekonsiliasi</label>
            <select id="filterStatus" name="status" class="form-select form-select-sm ko-control">
                <option value="">Semua Status</option>
                <option value="cocok" <?= $filters['status'] === 'cocok' ? 'selected' : '' ?>>Cocok</option>
                <option value="selisih" <?= $filters['status'] === 'selisih' ? 'selected' : '' ?>>Selisih</option>
                <option value="tanpa_nota" <?= $filters['status'] === 'tanpa_nota' ? 'selected' : '' ?>>Nota Hilang</option>
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-2">
            <label for="filterKategori" class="form-label small text-secondary mb-1">Kategori</label>
            <select id="filterKategori" name="kategori_id" class="form-select form-select-sm ko-control">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoriList as $kat) : ?>
                    <option value="<?= esc((string) $kat['id']) ?>" <?= (string) $filters['kategori_id'] === (string) $kat['id'] ? 'selected' : '' ?>>
                        <?= esc($kat['nama_kategori']) ?> (<?= esc($kat['tipe']) ?>)
                    </option>
                <?php endforeach ?>
            </select>
        </div>

        <div class="col-12 col-xl-1 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-info text-dark fw-bold rounded-3 flex-grow-1" style="min-height:36px;">
                <i class="bi bi-search"></i>
            </button>
            <a href="<?= site_url('buku-kas') ?>" class="btn btn-sm btn-outline-secondary rounded-3 d-inline-flex align-items-center justify-content-center" style="min-height:36px;" title="Reset Filter">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Ringkasan Cepat Hasil Filter -->
<div class="row g-2 mb-3">
    <div class="col-12 col-sm-6 col-md-3">
        <div class="ko-card py-2 px-3">
            <div class="small text-secondary">Total Baris</div>
            <div class="fw-bold tabular-nums"><?= esc((string) $totalFiltered) ?> Transaksi</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="ko-card py-2 px-3">
            <div class="small text-secondary">Total Masuk (Filter)</div>
            <div class="fw-bold text-info tabular-nums"><?= esc(format_rupiah($totalMasuk)) ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="ko-card py-2 px-3">
            <div class="small text-secondary">Total Keluar (Filter)</div>
            <div class="fw-bold tabular-nums ko-text-coral"><?= esc(format_rupiah($totalKeluar)) ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="ko-card py-2 px-3">
            <div class="small text-secondary">Perlu Rekonsiliasi</div>
            <div class="fw-bold text-warning tabular-nums"><?= esc((string) $perluRekon) ?> Baris</div>
        </div>
    </div>
</div>

<?php /* Metode Dual-View Responsive Design (daftar kartu d-md-none khusus layar HP agar bebas terpotong vs .d-none.d-md-block .table-responsive tabel penuh di tablet/desktop), pembatasan UI via can_edit_or_delete(), serta CI4 Pagination ($pager->links('kas', 'velkasa_pager')) dari materi Teori P5/P7 (foreach), Teori P10 (Pagination & RBAC), Praktikum P9 (Mobile-First RWD), dan Praktikum P10 (Table Hover), berfungsi menampilkan seluruh baris transaksi adaptif untuk setiap ukuran layar sambil menyembunyikan tombol ubah/arsip/cocokkan dari Pengurus. */ ?>
<?php $canModify = can_edit_or_delete(); ?>
<div class="ko-card p-0 overflow-hidden">
    <!-- Tampilan HP (< md): Kartu Transaksi Tanpa Scroll Samping -->
    <div class="d-md-none ko-mobile-list">
        <?php if ($transaksi === []) : ?>
            <div class="p-4 text-center text-secondary">
                <i class="bi bi-inbox fs-2 d-block mb-2" aria-hidden="true"></i>
                Tidak ada transaksi kas yang cocok dengan filter Anda.
            </div>
        <?php else : ?>
            <?php foreach ($transaksi as $row) : ?>
                <?php
                $isMasuk = $row['jenis'] === 'masuk';
                $badge   = label_status_rekonsiliasi((string) $row['status_rekonsiliasi']);
                ?>
                <div class="ko-mobile-item">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                        <span class="small text-secondary">
                            <strong class="text-light"><?= esc(format_tanggal_id((string) $row['tanggal'], true)) ?></strong>
                            &middot; <?= esc($row['kode_transaksi']) ?>
                        </span>
                        <span class="ko-status-badge <?= esc($badge['badgeClass']) ?>">
                            <?= esc($badge['label']) ?>
                        </span>
                    </div>

                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                        <div class="fw-semibold text-light min-w-0" style="word-break: break-word;">
                            <?= esc($row['judul']) ?>
                        </div>
                        <div class="tabular-nums fw-bold flex-shrink-0 <?= $isMasuk ? 'text-success' : 'text-danger' ?>">
                            <?= $isMasuk ? '+' : '-' ?><?= esc(format_rupiah($row['nominal'])) ?>
                        </div>
                    </div>

                    <?php if ($row['deskripsi'] !== '' && $row['deskripsi'] !== null) : ?>
                        <div class="small text-secondary mb-1"><?= esc($row['deskripsi']) ?></div>
                    <?php endif ?>

                    <div class="small text-secondary">
                        <?= esc($row['nama_kategori']) ?> (<?= esc($row['kode_divisi']) ?>) &middot;
                        <?= esc($row['nomor_bukti'] ?: 'Tanpa Nota') ?> &middot; <?= esc($row['metode_pembayaran']) ?>
                    </div>

                    <?php if ($row['status_rekonsiliasi'] === 'selisih') : ?>
                        <div class="small text-warning mt-1">Mutasi: <?= esc(format_rupiah($row['nominal_mutasi'] ?? $row['nominal'])) ?></div>
                    <?php endif ?>

                    <?php if ($canModify) : ?>
                        <div class="d-flex flex-wrap gap-2 mt-2 pt-2 border-top border-secondary-subtle">
                            <?php if ($row['status_rekonsiliasi'] !== 'cocok') : ?>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-warning text-dark fw-semibold rounded-3 px-3 open-reconcile-btn"
                                    style="min-height:38px;"
                                    data-bs-toggle="modal"
                                    data-bs-target="#reconcileBukuModal"
                                    data-id="<?= esc((string) $row['id']) ?>"
                                    data-kode="<?= esc($row['kode_transaksi']) ?>"
                                    data-judul="<?= esc($row['judul']) ?>"
                                    data-nominal="<?= esc((string) $row['nominal']) ?>"
                                    data-mutasi="<?= esc((string) ($row['nominal_mutasi'] ?? $row['nominal'])) ?>"
                                    data-bukti="<?= esc((string) ($row['nomor_bukti'] ?? '')) ?>"
                                    data-status="<?= esc($row['status_rekonsiliasi']) ?>"
                                >
                                    Cocokkan
                                </button>
                            <?php endif ?>
                            <a href="<?= site_url('buku-kas/edit/' . $row['id']) ?>" class="btn btn-sm btn-outline-light rounded-3 px-3 d-inline-flex align-items-center" style="min-height:38px;">
                                <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Ubah
                            </a>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-danger rounded-3 px-3 open-delete-btn"
                                style="min-height:38px;"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteModal"
                                data-id="<?= esc((string) $row['id']) ?>"
                                data-kode="<?= esc($row['kode_transaksi']) ?>"
                                data-judul="<?= esc($row['judul']) ?>"
                            >
                                <i class="bi bi-trash me-1" aria-hidden="true"></i>Arsipkan
                            </button>
                        </div>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        <?php endif ?>
    </div>

    <!-- Tampilan Tablet/Desktop (>= md): Tabel Lengkap -->
    <div class="d-none d-md-block table-responsive">
        <table class="table table-hover ko-table align-middle">
            <thead>
                <tr>
                    <th>Tanggal &amp; Kode</th>
                    <th>Uraian Transaksi</th>
                    <th>Kategori &amp; Divisi</th>
                    <th>Bukti &amp; Metode</th>
                    <th class="text-end">Nominal Kas</th>
                    <th>Rekonsiliasi</th>
                    <?php if ($canModify) : ?>
                        <th class="text-end">Aksi</th>
                    <?php endif ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($transaksi === []) : ?>
                    <tr>
                        <td colspan="<?= $canModify ? 7 : 6 ?>" class="text-center py-5 text-secondary">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            Tidak ada transaksi kas yang cocok dengan filter Anda.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($transaksi as $row) : ?>
                        <?php
                        $isMasuk = $row['jenis'] === 'masuk';
                        $badge   = label_status_rekonsiliasi((string) $row['status_rekonsiliasi']);
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-light"><?= esc(format_tanggal_id((string) $row['tanggal'], true)) ?></div>
                                <div class="small text-secondary"><?= esc($row['kode_transaksi']) ?></div>
                            </td>
                            <td style="min-width:210px;">
                                <div class="fw-semibold text-light"><?= esc($row['judul']) ?></div>
                                <div class="small text-secondary text-truncate" style="max-width:290px;">
                                    <?= esc($row['deskripsi'] !== '' && $row['deskripsi'] !== null ? $row['deskripsi'] : '-') ?>
                                </div>
                            </td>
                            <td>
                                <div class="small text-light fw-medium"><?= esc($row['nama_kategori']) ?></div>
                                <div class="small text-secondary"><?= esc($row['kode_divisi']) ?> &middot; <?= esc($row['nama_divisi']) ?></div>
                            </td>
                            <td>
                                <div class="small text-light"><?= esc($row['nomor_bukti'] ?: 'Tanpa Nota') ?></div>
                                <div class="small text-secondary"><?= esc($row['metode_pembayaran']) ?></div>
                            </td>
                            <td class="text-end tabular-nums">
                                <div class="fw-bold <?= $isMasuk ? 'text-success' : 'text-danger' ?>">
                                    <?= $isMasuk ? '+' : '-' ?><?= esc(format_rupiah($row['nominal'])) ?>
                                </div>
                                <?php if ($row['status_rekonsiliasi'] === 'selisih') : ?>
                                    <div class="small text-warning">Mutasi: <?= esc(format_rupiah($row['nominal_mutasi'] ?? $row['nominal'])) ?></div>
                                <?php endif ?>
                            </td>
                            <td>
                                <span class="ko-status-badge <?= esc($badge['badgeClass']) ?>">
                                    <?= esc($badge['label']) ?>
                                </span>
                            </td>
                            <?php if ($canModify) : ?>
                                <td class="text-end text-nowrap">
                                    <?php if ($row['status_rekonsiliasi'] !== 'cocok') : ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-warning text-dark fw-semibold rounded-3 px-2 me-1 open-reconcile-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#reconcileBukuModal"
                                            data-id="<?= esc((string) $row['id']) ?>"
                                            data-kode="<?= esc($row['kode_transaksi']) ?>"
                                            data-judul="<?= esc($row['judul']) ?>"
                                            data-nominal="<?= esc((string) $row['nominal']) ?>"
                                            data-mutasi="<?= esc((string) ($row['nominal_mutasi'] ?? $row['nominal'])) ?>"
                                            data-bukti="<?= esc((string) ($row['nomor_bukti'] ?? '')) ?>"
                                            data-status="<?= esc($row['status_rekonsiliasi']) ?>"
                                        >
                                            Cocokkan
                                        </button>
                                    <?php endif ?>

                                    <a href="<?= site_url('buku-kas/edit/' . $row['id']) ?>" class="btn btn-sm btn-outline-light rounded-3 me-1" title="Ubah Transaksi">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger rounded-3 open-delete-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal"
                                        data-id="<?= esc((string) $row['id']) ?>"
                                        data-kode="<?= esc($row['kode_transaksi']) ?>"
                                        data-judul="<?= esc($row['judul']) ?>"
                                        title="Arsipkan Transaksi"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            <?php endif ?>
                        </tr>
                    <?php endforeach ?>
                <?php endif ?>
            </tbody>
        </table>
    </div>

    <div class="p-3 border-top border-secondary-subtle d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
        <div class="small text-secondary">
            Menampilkan 10 baris per halaman &middot; Total <?= esc((string) $totalFiltered) ?> transaksi aktif
        </div>
        <?= $pager->links('kas', 'velkasa_pager') ?>
    </div>
</div>

<?php if ($canModify) : ?>
<?php /* Metode Bootstrap 5 Modal Konfirmasi POST + csrf_field() ganda (Soft Delete #deleteModal dan Rekonsiliasi #reconcileBukuModal) dengan penanda label_wajib_diisi() dari materi Teori P10 (Soft Delete, DB Transaction Trigger, Keamanan CSRF) dan Praktikum P10 (Modal Components), berfungsi menyediakan konfirmasi pengarsipan serta form pencocokan mutasi bank khusus peran Admin dan Pembina. */ ?>
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ko-modal-content">
            <form id="deleteForm" method="post" action="#">
                <?= csrf_field() ?>
                <div class="modal-header border-secondary-subtle">
                    <h5 class="modal-title fw-bold" id="deleteModalLabel">Arsipkan Transaksi Kas</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1">Apakah Anda yakin ingin mengarsipkan (Soft Delete) transaksi <strong id="delKode">-</strong>?</p>
                    <p class="small text-secondary mb-0" id="delJudul">-</p>
                </div>
                <div class="modal-footer border-secondary-subtle">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-3 px-4 fw-semibold">Ya, Arsipkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Rekonsiliasi dari Buku Kas -->
<div class="modal fade" id="reconcileBukuModal" tabindex="-1" aria-labelledby="reconcileBukuLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ko-modal-content">
            <form id="reconcileBukuForm" method="post" action="#">
                <?= csrf_field() ?>
                <input type="hidden" name="redirect_to" value="/buku-kas">
                <div class="modal-header border-secondary-subtle">
                    <div>
                        <h5 class="modal-title fw-bold" id="reconcileBukuLabel">Cocokkan Rekonsiliasi</h5>
                        <div class="small text-secondary" id="rekonBukuSub">-</div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="rekonBukuMutasi" class="form-label small text-secondary">Nominal Mutasi Bank / Nota (Rp) <?= label_wajib_diisi() ?></label>
                        <input type="number" min="1" step="1" class="form-control ko-control" id="rekonBukuMutasi" name="nominal_mutasi" required>
                    </div>
                    <div class="mb-3">
                        <label for="rekonBukuBukti" class="form-label small text-secondary">Nomor Bukti / Nota <?= label_wajib_diisi('rekonBukuBuktiReq') ?></label>
                        <input type="text" class="form-control ko-control" id="rekonBukuBukti" name="nomor_bukti" maxlength="80">
                    </div>
                    <div class="mb-3">
                        <label for="rekonBukuStatus" class="form-label small text-secondary">Status Akhir <?= label_wajib_diisi() ?></label>
                        <select class="form-select ko-control" id="rekonBukuStatus" name="status_sesudah" required>
                            <option value="cocok">Cocok (Terverifikasi)</option>
                            <option value="selisih">Masih Selisih</option>
                            <option value="tanpa_nota">Masih Tanpa Nota</option>
                        </select>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="rekonBukuSync" name="samakan_nominal" checked>
                        <label class="form-check-label small" for="rekonBukuSync">Sesuaikan nominal buku kas mengikuti nominal mutasi bank</label>
                    </div>
                    <div>
                        <label for="rekonBukuCatatan" class="form-label small text-secondary">Catatan Audit <?= label_wajib_diisi() ?></label>
                        <textarea class="form-control ko-control" id="rekonBukuCatatan" name="catatan" rows="2" required minlength="5" maxlength="255"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-secondary-subtle">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info text-dark fw-bold rounded-3 px-4">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($canModify) : ?>
<script>
/* Metode DOM Event Listener JavaScript (forEach, querySelectorAll, classList.toggle) yang menyuntikkan URL site_url() aman via json_encode() dari materi Teori P1 (Client-Side Script Event) dan Teori P4, berfungsi mengisi action form POST serta field modal Soft Delete dan Rekonsiliasi secara dinamis sekaligus mengatur visibilitas tanda wajib nomor bukti. */
(function () {
    const deleteBase = <?= json_encode(site_url('buku-kas/hapus/')) ?>;
    const rekonBase = <?= json_encode(site_url('buku-kas/rekonsiliasi/')) ?>;
    const rekonBukuStatus = document.getElementById('rekonBukuStatus');
    const rekonBukuBuktiReq = document.getElementById('rekonBukuBuktiReq');

    function syncRekonBukuBuktiReq() {
        if (!rekonBukuStatus || !rekonBukuBuktiReq) return;
        rekonBukuBuktiReq.classList.toggle('d-none', rekonBukuStatus.value !== 'cocok');
    }

    rekonBukuStatus?.addEventListener('change', syncRekonBukuBuktiReq);

    document.querySelectorAll('.open-delete-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('deleteForm').action = deleteBase + btn.getAttribute('data-id');
            document.getElementById('delKode').textContent = btn.getAttribute('data-kode');
            document.getElementById('delJudul').textContent = btn.getAttribute('data-judul');
        });
    });

    document.querySelectorAll('.open-reconcile-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-id');
            const kode = btn.getAttribute('data-kode');
            const judul = btn.getAttribute('data-judul');
            const mutasi = btn.getAttribute('data-mutasi') || btn.getAttribute('data-nominal');
            const bukti = btn.getAttribute('data-bukti') || ('REKON-' + kode.replace('TRX-', ''));
            const status = btn.getAttribute('data-status');

            document.getElementById('reconcileBukuForm').action = rekonBase + id;
            document.getElementById('rekonBukuSub').textContent = kode + ' — ' + judul;
            document.getElementById('rekonBukuMutasi').value = mutasi;
            document.getElementById('rekonBukuBukti').value = bukti;
            document.getElementById('rekonBukuStatus').value = 'cocok';
            syncRekonBukuBuktiReq();
            document.getElementById('rekonBukuCatatan').value = status === 'tanpa_nota'
                ? 'Nota susulan telah dilampirkan dan diverifikasi.'
                : 'Nominal kas telah dicocokkan dengan mutasi rekening.';
        });
    });
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>

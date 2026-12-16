<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
/* Metode Template View Master Data berproteksi RBAC (can_edit_or_delete()), filter periode GET, serta layout responsif kartu HP d-md-none vs tabel desktop d-none d-md-block table-responsive dari materi Teori P5/P7 (foreach), Teori P10 (RBAC & Anti-XSS esc(..., 'js')), Praktikum P9 (Flexbox & Progress Bar), dan Praktikum P10 (Grid 7:5 & Bootstrap Table), berfungsi menampilkan master kategori pemasukan/pengeluaran sambil membatasi tombol tambah, ubah, dan hapus hanya untuk Admin dan Pembina. */
$canModify = can_edit_or_delete();
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Kategori Kas &amp; Batas Anggaran Divisi</h1>
        <p class="text-secondary small mb-0">Kelola klasifikasi akun pemasukan/pengeluaran serta serapan anggaran tiap divisi</p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <form action="<?= site_url('kategori') ?>" method="get" class="m-0">
            <label for="katBulan" class="visually-hidden">Filter Periode Kategori</label>
            <select id="katBulan" name="bulan" class="form-select form-select-sm ko-control" onchange="this.form.submit()">
                <option value="semua" <?= $bulan === 'semua' ? 'selected' : '' ?>>Semua Periode</option>
                <?php foreach ($availableMonths as $m) : ?>
                    <option value="<?= esc($m) ?>" <?= $bulan === $m ? 'selected' : '' ?>><?= esc(nama_bulan_id($m)) ?></option>
                <?php endforeach ?>
            </select>
        </form>
        <?php if ($canModify) : ?>
            <button type="button" class="btn btn-sm btn-outline-info rounded-3 px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#createDivisiModal">
                <i class="bi bi-building-add me-1"></i>Tambah Divisi
            </button>
            <button type="button" class="btn btn-sm btn-light rounded-3 px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#createKategoriModal">
                <i class="bi bi-plus-lg me-1"></i>Tambah Kategori
            </button>
        <?php endif ?>
    </div>
</div>

<div class="row g-3">
    <!-- Daftar Kategori Kas (Master CRUD) -->
    <div class="col-12 col-xl-7">
        <div class="ko-card p-0 overflow-hidden h-100">
            <div class="p-3 border-bottom border-secondary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="h5 fw-bold mb-0">Master Kategori Kas</h2>
                <span class="small text-secondary text-nowrap"><?= esc((string) count($kategoriStats)) ?> Kategori Terdaftar</span>
            </div>

            <!-- Tampilan HP (< md): Kartu Kategori -->
            <div class="d-md-none ko-mobile-list">
                <?php foreach ($kategoriStats as $kat) : ?>
                    <?php $isMasuk = $kat['tipe'] === 'masuk'; ?>
                    <div class="ko-mobile-item">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                            <div class="min-w-0">
                                <div class="fw-semibold text-light"><?= esc($kat['nama_kategori']) ?></div>
                                <div class="small text-secondary"><?= esc($kat['kode_kategori']) ?></div>
                            </div>
                            <span class="ko-status-badge <?= $isMasuk ? 'badge-status-cocok' : 'badge-status-selisih' ?>">
                                <?= $isMasuk ? 'Pemasukan' : 'Pengeluaran' ?>
                            </span>
                        </div>
                        <div class="small text-secondary mb-2"><?= esc($kat['deskripsi'] ?: '-') ?></div>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 small">
                            <span class="text-secondary tabular-nums"><?= esc((string) $kat['jumlah_transaksi']) ?> transaksi</span>
                            <strong class="text-light tabular-nums"><?= esc(format_rupiah($kat['total_nominal'])) ?></strong>
                        </div>
                        <?php if ($canModify) : ?>
                            <div class="d-flex flex-wrap gap-2 mt-2 pt-2 border-top border-secondary-subtle">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-light rounded-3 px-3 open-edit-kat-btn"
                                    style="min-height:38px;"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editKategoriModal"
                                    data-id="<?= esc((string) $kat['id']) ?>"
                                    data-kode="<?= esc($kat['kode_kategori']) ?>"
                                    data-nama="<?= esc($kat['nama_kategori']) ?>"
                                    data-warna="<?= esc($kat['warna_badge']) ?>"
                                    data-deskripsi="<?= esc((string) ($kat['deskripsi'] ?? '')) ?>"
                                >
                                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit
                                </button>
                                <form action="<?= site_url('kategori/hapus/' . $kat['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-3" style="min-height:38px;" onclick="return confirm('Hapus kategori <?= esc($kat['nama_kategori'], 'js') ?>?')">
                                        <i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus
                                    </button>
                                </form>
                            </div>
                        <?php endif ?>
                    </div>
                <?php endforeach ?>
            </div>

            <!-- Tampilan Tablet/Desktop (>= md): Tabel Master Kategori -->
            <div class="d-none d-md-block table-responsive">
                <table class="table table-hover ko-table align-middle">
                    <thead>
                        <tr>
                            <th>Kode &amp; Nama</th>
                            <th>Tipe</th>
                            <th class="text-end">Transaksi</th>
                            <th class="text-end">Total Nominal</th>
                            <?php if ($canModify) : ?>
                                <th class="text-end">Aksi</th>
                            <?php endif ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kategoriStats as $kat) : ?>
                            <?php $isMasuk = $kat['tipe'] === 'masuk'; ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-light"><?= esc($kat['nama_kategori']) ?></div>
                                    <div class="small text-secondary"><?= esc($kat['kode_kategori']) ?> &middot; <?= esc($kat['deskripsi'] ?: '-') ?></div>
                                </td>
                                <td>
                                    <span class="ko-status-badge <?= $isMasuk ? 'badge-status-cocok' : 'badge-status-selisih' ?>">
                                        <?= $isMasuk ? 'Pemasukan' : 'Pengeluaran' ?>
                                    </span>
                                </td>
                                <td class="text-end tabular-nums"><?= esc((string) $kat['jumlah_transaksi']) ?>x</td>
                                <td class="text-end tabular-nums fw-semibold"><?= esc(format_rupiah($kat['total_nominal'])) ?></td>
                                <?php if ($canModify) : ?>
                                    <td class="text-end text-nowrap">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-light rounded-3 me-1 open-edit-kat-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editKategoriModal"
                                            data-id="<?= esc((string) $kat['id']) ?>"
                                            data-kode="<?= esc($kat['kode_kategori']) ?>"
                                            data-nama="<?= esc($kat['nama_kategori']) ?>"
                                            data-warna="<?= esc($kat['warna_badge']) ?>"
                                            data-deskripsi="<?= esc((string) ($kat['deskripsi'] ?? '')) ?>"
                                            title="Edit Kategori"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <form action="<?= site_url('kategori/hapus/' . $kat['id']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus Kategori" onclick="return confirm('Hapus kategori <?= esc($kat['nama_kategori'], 'js') ?>?')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                <?php endif ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php /* Metode Perhitungan Rasio Serapan Anggaran Bulanan di PHP View (perbandingan realisasi keluar vs anggaran_bulanan dengan penanda merah ko-fill-rose dan badge text-bg-danger saat melebihi batas anggaran) beserta tombol aksi edit/hapus terproteksi CSRF & RBAC dari materi Teori P4 (Operator Aritmatika/Logika), Teori P5/P7 (foreach), dan Praktikum P9-P10, berfungsi memonitor pemakaian batas anggaran tiap divisi secara visual sesuai warna indikator pilihannya. */ ?>
    <div class="col-12 col-xl-5">
        <div class="ko-card h-100">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">Serapan Anggaran Divisi</h2>
                    <p class="small text-secondary mb-0">
                        Realisasi pengeluaran terhadap batas anggaran bulanan periode <?= esc(nama_bulan_id($bulan === 'semua' ? '2026-11' : $bulan)) ?>
                    </p>
                </div>
                <span class="small text-secondary text-nowrap"><?= esc((string) count($divisiStats)) ?> Divisi</span>
            </div>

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
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="fw-semibold text-light d-flex align-items-start gap-2">
                                    <span class="ko-color-dot <?= esc($dotClass) ?> flex-shrink-0" aria-hidden="true" style="margin-top:0.42rem;"></span>
                                    <span class="min-w-0">
                                        <span><?= esc($div['nama_divisi']) ?></span>
                                        <span class="small text-info fw-normal text-nowrap">(<?= esc($div['kode_divisi']) ?>)</span>
                                    </span>
                                </div>
                                <div class="small text-secondary">PJ: <?= esc($div['penanggung_jawab'] ?: '-') ?> &middot; <?= esc((string) $div['jumlah_transaksi']) ?> trx keluar</div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0 ms-auto">
                                <span class="badge rounded-pill <?= $over ? 'text-bg-danger' : 'ko-chip-neutral' ?> <?= $canModify ? 'me-1' : '' ?>">
                                    <?= esc(format_persen_id($rasio, false)) ?>
                                </span>
                                <?php if ($canModify) : ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-light rounded-3 open-edit-div-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editDivisiModal"
                                        data-id="<?= esc((string) $div['id']) ?>"
                                        data-kode="<?= esc($div['kode_divisi']) ?>"
                                        data-nama="<?= esc($div['nama_divisi']) ?>"
                                        data-warna="<?= esc($warnaDiv) ?>"
                                        data-pj="<?= esc((string) ($div['penanggung_jawab'] ?? '')) ?>"
                                        data-anggaran="<?= esc((string) $anggaran) ?>"
                                        title="Edit Divisi"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form action="<?= site_url('divisi/hapus/' . $div['id']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus Divisi" onclick="return confirm('Hapus divisi <?= esc($div['nama_divisi'], 'js') ?>?')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif ?>
                            </div>
                        </div>
                        <div class="ko-progress-track mb-2">
                            <div class="ko-progress-fill <?= $fill ?>" style="width: <?= esc((string) $rasio) ?>%;"></div>
                        </div>
                        <div class="d-flex justify-content-between flex-wrap gap-1 small text-secondary tabular-nums">
                            <span>Realisasi: <strong class="text-light"><?= esc(format_rupiah($keluar)) ?></strong></span>
                            <span>Batas Anggaran: <?= esc(format_rupiah($anggaran)) ?></span>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</div>

<?php if ($canModify) : ?>
<?php /* Metode Bundling 4 Bootstrap 5 Modal CRUD (Tambah/Edit Kategori dan Tambah/Edit Divisi dengan pilihan warna_badge, batas anggaran_bulanan, penanda label_wajib_diisi(), dan token csrf_field()) dari materi Teori P10 (Keamanan Form POST + CSRF) dan Praktikum P10 (Bootstrap Modal & Grid row g-2), berfungsi menyediakan antarmuka pembuatan dan penyuntingan kategori kas serta divisi bagi Admin dan Pembina. */ ?>
<div class="modal fade" id="createKategoriModal" tabindex="-1" aria-labelledby="createKatLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ko-modal-content">
            <form action="<?= site_url('kategori/simpan') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header border-secondary-subtle">
                    <h5 class="modal-title fw-bold" id="createKatLabel">Tambah Kategori Kas Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="newKatNama" class="form-label small text-secondary">Nama Kategori <?= label_wajib_diisi() ?></label>
                        <input type="text" id="newKatNama" name="nama_kategori" class="form-control ko-control" required minlength="3" maxlength="80" placeholder="Contoh: Transportasi & Ekspedisi">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="newKatTipe" class="form-label small text-secondary">Tipe Arus Kas <?= label_wajib_diisi() ?></label>
                            <select id="newKatTipe" name="tipe" class="form-select ko-control" required>
                                <option value="masuk">Pemasukan</option>
                                <option value="keluar" selected>Pengeluaran</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="newKatWarna" class="form-label small text-secondary">Warna Indikator <?= label_wajib_diisi() ?></label>
                            <select id="newKatWarna" name="warna_badge" class="form-select ko-control" required>
                                <option value="cyan">Cyan</option>
                                <option value="emerald">Emerald</option>
                                <option value="indigo">Indigo</option>
                                <option value="amber">Amber</option>
                                <option value="rose">Coral / Rose</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="newKatDesc" class="form-label small text-secondary">Deskripsi</label>
                        <input type="text" id="newKatDesc" name="deskripsi" class="form-control ko-control" maxlength="255" placeholder="Keterangan singkat ruang lingkup kategori...">
                    </div>
                </div>
                <div class="modal-footer border-secondary-subtle">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-light text-dark fw-bold rounded-3 px-4">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Kategori -->
<div class="modal fade" id="editKategoriModal" tabindex="-1" aria-labelledby="editKatLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ko-modal-content">
            <form id="editKatForm" action="#" method="post">
                <?= csrf_field() ?>
                <div class="modal-header border-secondary-subtle">
                    <div>
                        <h5 class="modal-title fw-bold" id="editKatLabel">Edit Kategori</h5>
                        <div class="small text-secondary" id="editKatSub">-</div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editKatNama" class="form-label small text-secondary">Nama Kategori <?= label_wajib_diisi() ?></label>
                        <input type="text" id="editKatNama" name="nama_kategori" class="form-control ko-control" required minlength="3" maxlength="80">
                    </div>
                    <div class="mb-3">
                        <label for="editKatWarna" class="form-label small text-secondary">Warna Indikator <?= label_wajib_diisi() ?></label>
                        <select id="editKatWarna" name="warna_badge" class="form-select ko-control" required>
                            <option value="cyan">Cyan</option>
                            <option value="emerald">Emerald</option>
                            <option value="indigo">Indigo</option>
                            <option value="amber">Amber</option>
                            <option value="rose">Coral / Rose</option>
                        </select>
                    </div>
                    <div>
                        <label for="editKatDesc" class="form-label small text-secondary">Deskripsi</label>
                        <input type="text" id="editKatDesc" name="deskripsi" class="form-control ko-control" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer border-secondary-subtle">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info text-dark fw-bold rounded-3 px-4">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Divisi -->
<div class="modal fade" id="createDivisiModal" tabindex="-1" aria-labelledby="createDivLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ko-modal-content">
            <form action="<?= site_url('divisi/simpan') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header border-secondary-subtle">
                    <h5 class="modal-title fw-bold" id="createDivLabel">Tambah Divisi Organisasi Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="newDivKode" class="form-label small text-secondary">Kode Divisi <?= label_wajib_diisi() ?></label>
                            <input type="text" id="newDivKode" name="kode_divisi" class="form-control ko-control text-uppercase" required minlength="2" maxlength="15" placeholder="Contoh: DANUS">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="newDivWarna" class="form-label small text-secondary">Warna Indikator <?= label_wajib_diisi() ?></label>
                            <select id="newDivWarna" name="warna_badge" class="form-select ko-control" required>
                                <option value="cyan">Cyan</option>
                                <option value="emerald">Emerald</option>
                                <option value="indigo">Indigo</option>
                                <option value="amber">Amber</option>
                                <option value="rose">Coral / Rose</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="newDivNama" class="form-label small text-secondary">Nama Divisi <?= label_wajib_diisi() ?></label>
                        <input type="text" id="newDivNama" name="nama_divisi" class="form-control ko-control" required minlength="3" maxlength="80" placeholder="Contoh: Divisi Dana Usaha">
                    </div>
                    <div class="mb-3">
                        <label for="newDivAnggaran" class="form-label small text-secondary">Batas Anggaran Bulanan (Rp) <?= label_wajib_diisi() ?></label>
                        <input type="number" id="newDivAnggaran" name="anggaran_bulanan" class="form-control ko-control" required min="0" step="1" value="0">
                    </div>
                    <div>
                        <label for="newDivPj" class="form-label small text-secondary">Penanggung Jawab</label>
                        <input type="text" id="newDivPj" name="penanggung_jawab" class="form-control ko-control" maxlength="100" placeholder="Nama penanggung jawab (opsional)">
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

<!-- Modal Edit Divisi -->
<div class="modal fade" id="editDivisiModal" tabindex="-1" aria-labelledby="editDivLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ko-modal-content">
            <form id="editDivForm" action="#" method="post">
                <?= csrf_field() ?>
                <div class="modal-header border-secondary-subtle">
                    <div>
                        <h5 class="modal-title fw-bold" id="editDivLabel">Edit Divisi</h5>
                        <div class="small text-secondary" id="editDivSub">-</div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="editDivKode" class="form-label small text-secondary">Kode Divisi <?= label_wajib_diisi() ?></label>
                            <input type="text" id="editDivKode" name="kode_divisi" class="form-control ko-control text-uppercase" required minlength="2" maxlength="15">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="editDivWarna" class="form-label small text-secondary">Warna Indikator <?= label_wajib_diisi() ?></label>
                            <select id="editDivWarna" name="warna_badge" class="form-select ko-control" required>
                                <option value="cyan">Cyan</option>
                                <option value="emerald">Emerald</option>
                                <option value="indigo">Indigo</option>
                                <option value="amber">Amber</option>
                                <option value="rose">Coral / Rose</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="editDivNama" class="form-label small text-secondary">Nama Divisi <?= label_wajib_diisi() ?></label>
                        <input type="text" id="editDivNama" name="nama_divisi" class="form-control ko-control" required minlength="3" maxlength="80">
                    </div>
                    <div class="mb-3">
                        <label for="editDivAnggaran" class="form-label small text-secondary">Batas Anggaran Bulanan (Rp) <?= label_wajib_diisi() ?></label>
                        <input type="number" id="editDivAnggaran" name="anggaran_bulanan" class="form-control ko-control" required min="0" step="1">
                    </div>
                    <div>
                        <label for="editDivPj" class="form-label small text-secondary">Penanggung Jawab</label>
                        <input type="text" id="editDivPj" name="penanggung_jawab" class="form-control ko-control" maxlength="100">
                    </div>
                </div>
                <div class="modal-footer border-secondary-subtle">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info text-dark fw-bold rounded-3 px-4">Update</button>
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
/* Metode DOM Event Delegation untuk pengisian otomatis field Modal Edit Kategori dan Edit Divisi (termasuk warna indikator dan batas anggaran) dari atribut data-* memakai json_encode(site_url(...)) dari materi Teori P1 (JavaScript Event) dan Praktikum P10 (Modal Dinamis), berfungsi mengarahkan action form ke ID target sebelum pengguna mengirimkan perubahan ke Controller. */
(function () {
    const updateBase = <?= json_encode(site_url('kategori/update/')) ?>;
    document.querySelectorAll('.open-edit-kat-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('editKatForm').action = updateBase + btn.getAttribute('data-id');
            document.getElementById('editKatSub').textContent = btn.getAttribute('data-kode');
            document.getElementById('editKatNama').value = btn.getAttribute('data-nama');
            document.getElementById('editKatWarna').value = btn.getAttribute('data-warna');
            document.getElementById('editKatDesc').value = btn.getAttribute('data-deskripsi');
        });
    });

    const updateDivBase = <?= json_encode(site_url('divisi/update/')) ?>;
    document.querySelectorAll('.open-edit-div-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('editDivForm').action = updateDivBase + btn.getAttribute('data-id');
            document.getElementById('editDivSub').textContent = btn.getAttribute('data-kode');
            document.getElementById('editDivKode').value = btn.getAttribute('data-kode');
            document.getElementById('editDivNama').value = btn.getAttribute('data-nama');
            document.getElementById('editDivWarna').value = btn.getAttribute('data-warna') || 'cyan';
            document.getElementById('editDivPj').value = btn.getAttribute('data-pj');
            document.getElementById('editDivAnggaran').value = btn.getAttribute('data-anggaran');
        });
    });
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>

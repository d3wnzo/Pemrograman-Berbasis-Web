<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
/* Metode Shared Create/Edit Form Template CI4 dengan penentuan dinamis rute POST ($actionUrl), pemulihan input validasi gagal old(..., ...), penyisipan csrf_field(), dan penanda label_wajib_diisi() dari materi Teori P10 (CRUD Form + CSRF + PRG old), Praktikum P8 (Create/Edit Validation View), dan Praktikum P10 (Bootstrap Grid & Form Control), berfungsi menjadi satu formulir serbaguna untuk mencatat maupun mengubah transaksi kas. */
$isEdit      = ($mode ?? 'create') === 'edit';
$actionUrl   = $isEdit ? site_url('buku-kas/update/' . $transaksi['id']) : site_url('buku-kas/simpan');
$selectedJenis = (string) old('jenis', (string) ($transaksi['jenis'] ?? 'masuk'));
$selectedKat   = (string) old('kategori_id', (string) ($transaksi['kategori_id'] ?? ''));
$selectedDiv   = (string) old('divisi_id', (string) ($transaksi['divisi_id'] ?? ''));
$selectedStatus = (string) old('status_rekonsiliasi', (string) ($transaksi['status_rekonsiliasi'] ?? 'cocok'));
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1"><?= $isEdit ? 'Ubah Transaksi Kas' : 'Catat Transaksi Kas Baru' ?></h1>
        <p class="text-secondary small mb-0">
            Kode Transaksi: <strong class="text-info"><?= esc($transaksi['kode_transaksi']) ?></strong>
        </p>
    </div>
    <a href="<?= site_url('buku-kas') ?>" class="btn btn-sm btn-outline-light rounded-3 ko-tap-target px-3 align-self-start align-self-md-auto d-inline-flex align-items-center text-nowrap">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Buku Kas
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="ko-card ko-card-glow-silver">
            <form action="<?= $actionUrl ?>" method="post" novalidate>
                <?= csrf_field() ?>

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label for="formJenis" class="form-label small text-secondary">Jenis Transaksi <?= label_wajib_diisi() ?></label>
                        <select id="formJenis" name="jenis" class="form-select ko-control" required>
                            <option value="masuk" <?= $selectedJenis === 'masuk' ? 'selected' : '' ?>>Pemasukan (+)</option>
                            <option value="keluar" <?= $selectedJenis === 'keluar' ? 'selected' : '' ?>>Pengeluaran (-)</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="formTanggal" class="form-label small text-secondary">Tanggal Transaksi <?= label_wajib_diisi() ?></label>
                        <input type="date" id="formTanggal" name="tanggal" class="form-control ko-control" value="<?= esc((string) old('tanggal', (string) $transaksi['tanggal'])) ?>" required>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="formMetode" class="form-label small text-secondary">Metode Pembayaran <?= label_wajib_diisi() ?></label>
                        <?php $metode = (string) old('metode_pembayaran', (string) $transaksi['metode_pembayaran']); ?>
                        <select id="formMetode" name="metode_pembayaran" class="form-select ko-control" required>
                            <?php foreach (['Transfer Bank', 'QRIS Velkasa', 'Flip Transfer', 'Tunai'] as $opt) : ?>
                                <option value="<?= esc($opt) ?>" <?= $metode === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="formKategori" class="form-label small text-secondary">Kategori Kas <?= label_wajib_diisi() ?></label>
                        <select id="formKategori" name="kategori_id" class="form-select ko-control" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategoriList as $kat) : ?>
                                <option
                                    value="<?= esc((string) $kat['id']) ?>"
                                    data-tipe="<?= esc($kat['tipe']) ?>"
                                    <?= $selectedKat === (string) $kat['id'] ? 'selected' : '' ?>
                                >
                                    [<?= esc(strtoupper($kat['tipe'])) ?>] <?= esc($kat['nama_kategori']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="formDivisi" class="form-label small text-secondary">Divisi Terkait <?= label_wajib_diisi() ?></label>
                        <select id="formDivisi" name="divisi_id" class="form-select ko-control" required>
                            <option value="">-- Pilih Divisi --</option>
                            <?php foreach ($divisiList as $div) : ?>
                                <option value="<?= esc((string) $div['id']) ?>" <?= $selectedDiv === (string) $div['id'] ? 'selected' : '' ?>>
                                    <?= esc($div['kode_divisi']) ?> — <?= esc($div['nama_divisi']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="formJudul" class="form-label small text-secondary">Judul / Uraian Singkat Transaksi <?= label_wajib_diisi() ?></label>
                        <input
                            type="text"
                            id="formJudul"
                            name="judul"
                            class="form-control ko-control"
                            placeholder="Contoh: Sponsorship Acara Seminar / Pembelian Perlengkapan"
                            value="<?= esc((string) old('judul', (string) $transaksi['judul'])) ?>"
                            required
                            maxlength="150"
                        >
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="formNominal" class="form-label small text-secondary">Nominal Buku Kas (Rp) <?= label_wajib_diisi() ?></label>
                        <input
                            type="number"
                            min="1"
                            step="1"
                            id="formNominal"
                            name="nominal"
                            class="form-control ko-control"
                            placeholder="Contoh: 150000"
                            value="<?= esc((string) old('nominal', (string) $transaksi['nominal'])) ?>"
                            required
                        >
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="formNominalMutasi" class="form-label small text-secondary">Nominal Mutasi Rekening / Nota (Opsional)</label>
                        <input
                            type="number"
                            min="1"
                            step="1"
                            id="formNominalMutasi"
                            name="nominal_mutasi"
                            class="form-control ko-control"
                            placeholder="Kosongkan jika sama dengan nominal buku"
                            value="<?= esc((string) old('nominal_mutasi', (string) ($transaksi['nominal_mutasi'] ?? ''))) ?>"
                        >
                        <div class="form-text text-secondary" id="selisihPreviewHint"></div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="formStatus" class="form-label small text-secondary">Status Rekonsiliasi <?= label_wajib_diisi() ?></label>
                        <select id="formStatus" name="status_rekonsiliasi" class="form-select ko-control" required>
                            <option value="cocok" <?= $selectedStatus === 'cocok' ? 'selected' : '' ?>>Cocok (Nota &amp; Mutasi Sesuai)</option>
                            <option value="selisih" <?= $selectedStatus === 'selisih' ? 'selected' : '' ?>>Selisih (Nominal Beda dengan Rekening)</option>
                            <option value="tanpa_nota" <?= $selectedStatus === 'tanpa_nota' ? 'selected' : '' ?>>Nota Hilang (Belum Ada Bukti Fisik)</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="formBukti" class="form-label small text-secondary">Nomor Bukti / Nota / Referensi <?= label_wajib_diisi('formBuktiReq', $selectedStatus !== 'cocok') ?></label>
                        <input
                            type="text"
                            id="formBukti"
                            name="nomor_bukti"
                            class="form-control ko-control"
                            placeholder="Contoh: BKM-2611-013 (kosong jika tanpa nota)"
                            value="<?= esc((string) old('nomor_bukti', (string) ($transaksi['nomor_bukti'] ?? ''))) ?>"
                            maxlength="80"
                        >
                    </div>

                    <div class="col-12">
                        <label for="formDeskripsi" class="form-label small text-secondary">Deskripsi Rinci</label>
                        <textarea id="formDeskripsi" name="deskripsi" class="form-control ko-control" rows="2" placeholder="Rincian transaksi, nama vendor, atau kebutuhan acara..."><?= esc((string) old('deskripsi', (string) ($transaksi['deskripsi'] ?? ''))) ?></textarea>
                    </div>

                    <div class="col-12">
                        <label for="formCatatanRekon" class="form-label small text-secondary">Catatan Rekonsiliasi</label>
                        <input
                            type="text"
                            id="formCatatanRekon"
                            name="catatan_rekonsiliasi"
                            class="form-control ko-control"
                            placeholder="Catatan verifikasi bukti transaksi..."
                            value="<?= esc((string) old('catatan_rekonsiliasi', (string) ($transaksi['catatan_rekonsiliasi'] ?? ''))) ?>"
                            maxlength="255"
                        >
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top border-secondary-subtle">
                    <a href="<?= site_url('buku-kas') ?>" class="btn btn-outline-secondary rounded-3 ko-tap-target px-4 d-inline-flex align-items-center justify-content-center">Batal</a>
                    <button type="submit" class="btn btn-light rounded-3 ko-tap-target px-4 fw-bold text-dark">
                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Transaksi' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
/* Metode manipulasi DOM JavaScript berbasis atribut HTML5 data-tipe, Array.from().forEach(), event 'change'/'input', serta Intl.NumberFormat('id-ID') dari materi Teori P1 (Client-Side JavaScript DOM) dan Praktikum P10 (UX Form Interaktif), berfungsi menyaring opsi dropdown kategori agar cocok dengan jenis pemasukan/pengeluaran, menyembunyikan tanda wajib bukti saat tanpa nota, dan menghitung selisih mutasi real-time. */
(function () {
    const jenisSelect = document.getElementById('formJenis');
    const katSelect = document.getElementById('formKategori');
    const nomInput = document.getElementById('formNominal');
    const mutInput = document.getElementById('formNominalMutasi');
    const statusSelect = document.getElementById('formStatus');
    const buktiReq = document.getElementById('formBuktiReq');
    const hint = document.getElementById('selisihPreviewHint');
    const formatRp = new Intl.NumberFormat('id-ID');

    function syncBuktiRequired() {
        if (!statusSelect || !buktiReq) return;
        buktiReq.classList.toggle('d-none', statusSelect.value !== 'cocok');
    }

    function syncKategoriByJenis() {
        const jenis = jenisSelect.value;
        let firstMatch = '';
        let currentStillValid = false;

        Array.from(katSelect.options).forEach(function (opt) {
            if (!opt.value) return;
            const match = opt.getAttribute('data-tipe') === jenis;
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && firstMatch === '') firstMatch = opt.value;
            if (match && opt.selected) currentStillValid = true;
        });

        if (!currentStillValid && firstMatch !== '') {
            katSelect.value = firstMatch;
        }
    }

    function updateSelisihHint() {
        const nom = parseInt(nomInput.value || '0', 10);
        const mut = parseInt(mutInput.value || '0', 10);
        if (nom > 0 && mut > 0 && nom !== mut) {
            hint.innerHTML = '<span class="text-warning">Terdeteksi selisih Rp ' + formatRp.format(Math.abs(nom - mut)) + ' antara kas dan mutasi.</span>';
        } else {
            hint.textContent = '';
        }
    }

    jenisSelect?.addEventListener('change', syncKategoriByJenis);
    statusSelect?.addEventListener('change', syncBuktiRequired);
    nomInput?.addEventListener('input', updateSelisihHint);
    mutInput?.addEventListener('input', updateSelisihHint);
    syncKategoriByJenis();
    syncBuktiRequired();
    updateSelisihHint();
})();
</script>
<?= $this->endSection() ?>

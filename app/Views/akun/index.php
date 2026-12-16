<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
/* Metode Template View Profil Akun Bertahap berbasis RBAC ($isAdmin), ekspresi match PHP 8 untuk badge/deskripsi peran, manipulasi string explode()/substr() inisial avatar, serta pemulihan nilai old('keterangan', ...) dari materi Teori P3-P4 (Match & String), Teori P10 (RBAC & CSRF), dan Praktikum P10 (Grid 5:7 & Cards), berfungsi menjadi halaman awal menu Kelola Akun untuk melihat biodata dan mengubah keterangan akun sendiri bagi Pengurus, Pembina, maupun Admin sambil membatasi tombol Manajemen Akun hanya untuk Admin. */
$nama            = (string) ($profile['nama'] ?? 'Pengguna');
$email           = (string) ($profile['email'] ?? '-');
$role            = (string) ($profile['role'] ?? 'pengurus');
$jabatan         = (string) ($profile['jabatan'] ?? ucfirst($role));
$savedKeterangan = trim((string) ($profile['keterangan'] ?? ''));
$keterangan      = (string) old('keterangan', $savedKeterangan);
$hasKeteranganError = isset((session('errors') ?? [])['keterangan']);
$createdAt       = (string) ($profile['created_at'] ?? '');
$totalTrx        = (int) ($profile['total_transaksi'] ?? 0);

$inisial = '';
foreach (explode(' ', trim($nama)) as $kata) {
    if ($kata !== '') {
        $inisial .= strtoupper(substr($kata, 0, 1));
    }
    if (strlen($inisial) >= 2) {
        break;
    }
}
$inisial = $inisial !== '' ? $inisial : 'KO';

$roleBadge = match ($role) {
    'admin'   => 'badge-status-cocok',
    'pembina' => 'badge-status-nota',
    default   => 'badge-status-selisih',
};

$roleDesc = match ($role) {
    'admin'   => 'Akses penuh seluruh operasional kas serta manajemen akun pengguna.',
    'pembina' => 'Dapat melihat, mencatat, mengubah, menghapus, dan merekonsiliasi kas.',
    default   => 'Dapat memantau kas organisasi dan mencatat transaksi baru.',
};
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Profil Akun Saya</h1>
        <p class="ko-text-muted-aa small mb-0">
            Informasi akun aktif Anda dan pengaturan keterangan pribadi di Velkasa
        </p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="<?= site_url('dashboard') ?>" class="btn btn-sm btn-outline-light rounded-3 ko-tap-target px-3 d-inline-flex align-items-center">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Ringkasan
        </a>
    </div>
</div>

<div class="row g-3">
    <!-- Identitas Profil Akun -->
    <div class="col-12 col-lg-5">
        <div class="ko-card ko-card-glow-silver h-100 d-flex flex-column justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom border-secondary-subtle">
                    <div class="ko-avatar-pill" style="width:56px;height:56px;font-size:1.1rem;" aria-hidden="true">
                        <?= esc($inisial) ?>
                    </div>
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h2 class="h5 fw-bold text-light mb-0 text-truncate"><?= esc($nama) ?></h2>
                            <span class="ko-status-badge <?= esc($roleBadge) ?>">
                                <?= esc(ucfirst($role)) ?>
                            </span>
                        </div>
                        <div class="small ko-text-muted-aa text-truncate"><?= esc($email) ?></div>
                    </div>
                </div>

                <dl class="row g-2 small mb-0">
                    <dt class="col-12 col-sm-5 ko-text-muted-aa fw-medium mb-0 mb-sm-2">Jabatan</dt>
                    <dd class="col-12 col-sm-7 text-light fw-semibold mb-2"><?= esc($jabatan) ?></dd>

                    <dt class="col-12 col-sm-5 ko-text-muted-aa fw-medium mb-0 mb-sm-2">Hak Akses</dt>
                    <dd class="col-12 col-sm-7 text-light mb-2"><?= esc($roleDesc) ?></dd>

                    <dt class="col-12 col-sm-5 ko-text-muted-aa fw-medium mb-0 mb-sm-2">Transaksi Dicatat</dt>
                    <dd class="col-12 col-sm-7 text-light fw-semibold tabular-nums mb-2"><?= esc((string) $totalTrx) ?> transaksi</dd>

                    <dt class="col-12 col-sm-5 ko-text-muted-aa fw-medium mb-0">Terdaftar Sejak</dt>
                    <dd class="col-12 col-sm-7 text-light mb-0"><?= $createdAt !== '' ? esc(format_tanggal_id($createdAt, true)) : '-' ?></dd>
                </dl>
            </div>

            <?php if ($isAdmin) : ?>
                <div class="ko-queue-row d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                    <div class="small ko-text-muted-aa min-w-0">
                        <strong class="text-light d-block">Menu Admin</strong>
                        Kelola daftar pengguna, buat akun Pengurus/Pembina, ubah peran, atau hapus akun non-admin.
                    </div>
                    <a href="<?= site_url('akun/manajemen') ?>" class="btn btn-sm btn-outline-info rounded-3 ko-tap-target px-3 fw-semibold text-nowrap flex-shrink-0 d-inline-flex align-items-center justify-content-center">
                        Buka Manajemen
                    </a>
                </div>
            <?php endif ?>
        </div>
    </div>

    <?php /* Metode Tampilan Keterangan Akun Berbasis Tombol Pemicu Bootstrap Modal (#keteranganModal) dan Form POST Terproteksi csrf_field() dari materi Teori P10 (Keamanan CSRF & Anti-XSS) dan Praktikum P10 (Bootstrap Card & Modal Dialog), berfungsi menampilkan ringkasan keterangan tersimpan terlebih dahulu lalu membuka pop-up ubah/tambah keterangan saat tombol diklik. */ ?>
    <div class="col-12 col-lg-7">
        <div class="ko-card h-100 d-flex flex-column justify-content-between gap-3">
            <div>
                <div class="mb-3">
                    <h2 class="h5 fw-bold mb-1">Keterangan Akun</h2>
                    <p class="small ko-text-muted-aa mb-0">
                        Catatan bidang tugas, divisi, atau kontak internal pada profil akun Anda.
                    </p>
                </div>

                <div class="ko-queue-row">
                    <div class="small ko-text-muted-aa mb-1">Keterangan Tersimpan Saat Ini</div>
                    <?php if ($savedKeterangan !== '') : ?>
                        <div class="text-light small text-break" style="white-space: pre-line;"><?= esc($savedKeterangan) ?></div>
                    <?php else : ?>
                        <div class="small ko-text-muted-aa fst-italic">
                            Belum ada keterangan akun yang disimpan saat ini. Tekan tombol di bawah untuk menambahkan keterangan baru.
                        </div>
                    <?php endif ?>
                </div>
            </div>

            <div class="pt-3 border-top border-secondary-subtle d-flex flex-column flex-sm-row justify-content-sm-between align-items-stretch align-items-sm-center gap-2">
                <div class="small ko-text-muted-aa">
                    Klik tombol untuk melihat &amp; mengubah keterangan melalui pop-up.
                </div>
                <button
                    type="button"
                    id="openKeteranganModalBtn"
                    class="btn btn-info text-dark fw-bold rounded-3 ko-tap-target px-4 text-nowrap flex-shrink-0"
                    data-bs-toggle="modal"
                    data-bs-target="#keteranganModal"
                >
                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i><?= $savedKeterangan !== '' ? 'Edit / Tambah Keterangan' : 'Tambah Keterangan Akun' ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Pop-up Modal Ubah / Tambah Keterangan Akun -->
<div class="modal fade" id="keteranganModal" tabindex="-1" aria-labelledby="keteranganModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content ko-modal-content">
            <form id="keteranganModalForm" action="<?= site_url('akun/keterangan') ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <div class="modal-header border-secondary-subtle">
                    <div class="min-w-0">
                        <h2 class="h5 modal-title fw-bold mb-0" id="keteranganModalLabel">
                            <?= $savedKeterangan !== '' ? 'Ubah Keterangan Akun' : 'Tambah Keterangan Akun' ?>
                        </h2>
                        <div class="small ko-text-muted-aa text-truncate">
                            <?= esc($nama) ?> &middot; <?= esc(ucfirst($role)) ?>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="ko-queue-row mb-3">
                        <div class="small ko-text-muted-aa mb-1">Keterangan Akun Tersimpan Saat Ini</div>
                        <?php if ($savedKeterangan !== '') : ?>
                            <div class="text-light small text-break" style="white-space: pre-line;"><?= esc($savedKeterangan) ?></div>
                        <?php else : ?>
                            <div class="small ko-text-muted-aa fst-italic">Belum ada keterangan akun yang tersimpan saat ini.</div>
                        <?php endif ?>
                    </div>

                    <div class="mb-2">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <label for="akunKeteranganInput" class="form-label small ko-text-muted-aa fw-medium mb-0">
                                Ubah / Tambah Keterangan Akun
                            </label>
                            <span id="keteranganCharCount" class="small ko-text-muted-aa tabular-nums">0 / 500</span>
                        </div>
                        <textarea
                            id="akunKeteranganInput"
                            name="keterangan"
                            rows="4"
                            maxlength="500"
                            class="form-control ko-control"
                            placeholder="Contoh: Penanggung jawab pencatatan kas kegiatan divisi acara periode 2026/2027..."
                        ><?= esc($keterangan) ?></textarea>
                        <div class="form-text ko-text-muted-aa">Maksimal 500 karakter. Kosongkan lalu simpan jika ingin menghapus keterangan.</div>
                    </div>
                </div>

                <div class="modal-footer border-secondary-subtle flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-3 ko-tap-target px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info text-dark fw-bold rounded-3 ko-tap-target px-4">
                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan Keterangan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
/* Metode DOM Event Listener pada modal Bootstrap #keteranganModal dengan penghitung karakter real-time dan pemulihan input saat batal dari materi Teori P1 (JavaScript DOM) dan Praktikum P10 (Bootstrap Modal Events), berfungsi menjaga input keterangan tetap sinkron serta membuka ulang modal otomatis bila validasi server gagal. */
(function () {
    const modalEl = document.getElementById('keteranganModal');
    const textarea = document.getElementById('akunKeteranganInput');
    const counter = document.getElementById('keteranganCharCount');
    if (!modalEl || !textarea || !counter) return;

    const initialSaved = <?= json_encode($savedKeterangan) ?>;
    let keepOldValue = <?= json_encode($hasKeteranganError) ?>;

    function syncCounter() {
        counter.textContent = textarea.value.length + ' / 500';
    }

    textarea.addEventListener('input', syncCounter);
    modalEl.addEventListener('show.bs.modal', function () {
        if (!keepOldValue) {
            textarea.value = initialSaved;
        }
        keepOldValue = false;
        syncCounter();
    });
    modalEl.addEventListener('shown.bs.modal', function () {
        textarea.focus();
    });

    syncCounter();

    if (<?= json_encode($hasKeteranganError) ?> && window.bootstrap) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
})();
</script>
<?= $this->endSection() ?>

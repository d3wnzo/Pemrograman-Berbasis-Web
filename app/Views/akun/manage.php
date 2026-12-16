<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php /* Metode Template View Manajemen Akun Khusus Admin (/akun/manajemen) memakai Dual-View Responsive (kartu HP d-md-none vs tabel desktop d-none d-md-block table-responsive), penjagaan role !== 'admin' untuk tombol ubah peran & hapus (ikon shield-lock pelindung 5 Admin tetap), serta escaping dialog konfirmasi JS esc(..., 'js') dari materi Teori P5/P7 (foreach), Teori P10 (RBAC, Anti-XSS JS, CSRF), serta Praktikum P9-P10, berfungsi menampilkan seluruh daftar akun, form tambah Pengurus/Pembina, dan modal ubah peran antar Pengurus-Pembina. */ ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Manajemen Akun Pengguna</h1>
        <p class="ko-text-muted-aa small mb-0">
            Daftar akun pengguna Velkasa serta pembuatan, edit peran/jabatan Pengurus/Pembina, dan penghapusan akun oleh Admin
        </p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="<?= site_url('akun') ?>" class="btn btn-sm btn-outline-info rounded-3 ko-tap-target px-3 d-inline-flex align-items-center">
            <i class="bi bi-person-circle me-1" aria-hidden="true"></i>Profil Saya
        </a>
        <a href="<?= site_url('dashboard') ?>" class="btn btn-sm btn-outline-light rounded-3 ko-tap-target px-3 d-inline-flex align-items-center">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Ringkasan
        </a>
    </div>
</div>

<div class="row g-3">
    <!-- Daftar Pengguna Terdaftar -->
    <div class="col-12 col-xl-7">
        <div class="ko-card p-0 overflow-hidden h-100">
            <div class="p-3 border-bottom border-secondary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="h5 fw-bold mb-0">Daftar Akun Pengguna</h2>
                <span class="small ko-text-muted-aa text-nowrap"><?= esc((string) count($users)) ?> Akun Aktif</span>
            </div>

            <!-- Tampilan HP (< md): Kartu Akun Pengguna -->
            <div class="d-md-none ko-mobile-list">
                <?php foreach ($users as $u) : ?>
                    <?php
                    $roleBadge = match ($u['role']) {
                        'admin'   => 'badge-status-cocok',
                        'pembina' => 'badge-status-nota',
                        default   => 'badge-status-selisih',
                    };
                    $ket = trim((string) ($u['keterangan'] ?? ''));
                    ?>
                    <div class="ko-mobile-item">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                            <div class="min-w-0">
                                <div class="fw-semibold text-light"><?= esc($u['nama']) ?></div>
                                <div class="small ko-text-muted-aa text-break"><?= esc($u['email']) ?></div>
                            </div>
                            <span class="ko-status-badge <?= esc($roleBadge) ?>">
                                <?= esc(ucfirst((string) $u['role'])) ?>
                            </span>
                        </div>
                        <div class="small text-light fw-medium mb-1">
                            <span class="ko-text-muted-aa fw-normal">Jabatan:</span> <?= esc($u['jabatan']) ?>
                        </div>
                        <?php if ($ket !== '') : ?>
                            <div class="small ko-text-muted-aa mb-2"><?= esc($ket) ?></div>
                        <?php endif ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top border-secondary-subtle">
                            <span class="small tabular-nums fw-semibold text-light"><?= esc((string) $u['total_transaksi']) ?> trx dicatat</span>
                            <?php if ((string) $u['role'] !== 'admin') : ?>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-light rounded-3 px-3 open-edit-role-btn"
                                        style="min-height:38px;"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editRoleModal"
                                        data-id="<?= esc((string) $u['id']) ?>"
                                        data-nama="<?= esc($u['nama']) ?>"
                                        data-email="<?= esc($u['email']) ?>"
                                        data-role="<?= esc((string) $u['role']) ?>"
                                        data-jabatan="<?= esc((string) $u['jabatan']) ?>"
                                    >
                                        <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit Akun
                                    </button>
                                    <form action="<?= site_url('akun/hapus/' . $u['id']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-outline-danger rounded-3 px-3"
                                            style="min-height:38px;"
                                            onclick="return confirm('Hapus akun <?= esc($u['nama'], 'js') ?>?')"
                                        >
                                            <i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus
                                        </button>
                                    </form>
                                </div>
                            <?php else : ?>
                                <span class="ko-text-muted-aa small">
                                    <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Admin tetap
                                </span>
                            <?php endif ?>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>

            <div class="d-none d-md-block table-responsive">
                <table class="table table-hover ko-table align-middle">
                    <thead>
                        <tr>
                            <th>Nama &amp; Email</th>
                            <th>Jabatan &amp; Keterangan</th>
                            <th>Peran</th>
                            <th class="text-end">Transaksi</th>
                            <th class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u) : ?>
                            <?php
                            $roleBadge = match ($u['role']) {
                                'admin'   => 'badge-status-cocok',
                                'pembina' => 'badge-status-nota',
                                default   => 'badge-status-selisih',
                            };
                            $ket = trim((string) ($u['keterangan'] ?? ''));
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-light"><?= esc($u['nama']) ?></div>
                                    <div class="small ko-text-muted-aa"><?= esc($u['email']) ?></div>
                                </td>
                                <td>
                                    <div class="small text-light fw-medium"><?= esc($u['jabatan']) ?></div>
                                    <?php if ($ket !== '') : ?>
                                        <div class="small ko-text-muted-aa text-truncate" style="max-width: 190px;" title="<?= esc($ket) ?>">
                                            <?= esc($ket) ?>
                                        </div>
                                    <?php endif ?>
                                </td>
                                <td>
                                    <span class="ko-status-badge <?= esc($roleBadge) ?>">
                                        <?= esc(ucfirst((string) $u['role'])) ?>
                                    </span>
                                </td>
                                <td class="text-end tabular-nums fw-semibold"><?= esc((string) $u['total_transaksi']) ?> trx</td>
                                <td class="text-end text-nowrap pe-3">
                                    <?php if ((string) $u['role'] !== 'admin') : ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-light rounded-3 me-1 open-edit-role-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editRoleModal"
                                            data-id="<?= esc((string) $u['id']) ?>"
                                            data-nama="<?= esc($u['nama']) ?>"
                                            data-email="<?= esc($u['email']) ?>"
                                            data-role="<?= esc((string) $u['role']) ?>"
                                            data-jabatan="<?= esc((string) $u['jabatan']) ?>"
                                            title="Edit Peran &amp; Jabatan Akun"
                                            aria-label="Edit peran dan jabatan akun <?= esc($u['nama']) ?>"
                                        >
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        </button>
                                        <form action="<?= site_url('akun/hapus/' . $u['id']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-danger rounded-3"
                                                title="Hapus Akun"
                                                aria-label="Hapus akun <?= esc($u['nama']) ?>"
                                                onclick="return confirm('Hapus akun <?= esc($u['nama'], 'js') ?>?')"
                                            >
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    <?php else : ?>
                                        <span class="ko-text-muted-aa small" title="Akun Admin tetap dan terlindungi">
                                            <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                        </span>
                                    <?php endif ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php /* Metode Formulir HTML POST terproteksi csrf_field() dilengkapi penanda label_wajib_diisi(), Grid responsif col-12 col-sm-6, pemertahanan input old(), serta pilihan peran terbatas Pengurus/Pembina (5 Admin tetap) dari materi Praktikum P8 (Validation Form View) dan Praktikum P10 (Bootstrap Grid & Form), berfungsi memampukan Admin membuat akun Pengurus atau Pembina secara tervalidasi. */ ?>
    <div class="col-12 col-xl-5">
        <div class="ko-card ko-card-glow-cyan h-100">
            <div class="mb-3">
                <h2 class="h5 fw-bold mb-1">Tambah Akun Baru</h2>
                <p class="small ko-text-muted-aa mb-0">Buat akun internal baru khusus peran Pengurus atau Pembina (akun Admin tetap 5 pengguna)</p>
            </div>

            <form action="<?= site_url('akun/simpan') ?>" method="post" novalidate>
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="akunNama" class="form-label small ko-text-muted-aa">Nama Lengkap <?= label_wajib_diisi() ?></label>
                    <input type="text" id="akunNama" name="nama" class="form-control ko-control" value="<?= esc((string) old('nama')) ?>" placeholder="Contoh: Sinta Maharani" required minlength="3" maxlength="100">
                </div>

                <div class="mb-3">
                    <label for="akunEmail" class="form-label small ko-text-muted-aa">Alamat Email <?= label_wajib_diisi() ?></label>
                    <input type="email" id="akunEmail" name="email" class="form-control ko-control" value="<?= esc((string) old('email')) ?>" placeholder="sinta@velkasa.id" required maxlength="120">
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-12 col-sm-6">
                        <label for="akunJabatan" class="form-label small ko-text-muted-aa">Jabatan <?= label_wajib_diisi() ?></label>
                        <input type="text" id="akunJabatan" name="jabatan" class="form-control ko-control" value="<?= esc((string) old('jabatan', 'Pembina')) ?>" required minlength="3" maxlength="80">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="akunRole" class="form-label small ko-text-muted-aa">Peran Akses <?= label_wajib_diisi() ?></label>
                        <?php $oldRole = (string) old('role', 'pembina'); ?>
                        <select id="akunRole" name="role" class="form-select ko-control" required>
                            <option value="pengurus" <?= $oldRole === 'pengurus' ? 'selected' : '' ?>>Pengurus</option>
                            <option value="pembina" <?= $oldRole === 'pembina' ? 'selected' : '' ?>>Pembina</option>
                        </select>
                    </div>
                </div>

                <div class="row g-2 mb-4">
                    <div class="col-12 col-sm-6">
                        <label for="akunPassword" class="form-label small ko-text-muted-aa">Kata Sandi <?= label_wajib_diisi() ?></label>
                        <input type="password" id="akunPassword" name="password" class="form-control ko-control" placeholder="Min. 6 karakter" required minlength="6">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="akunPasswordConfirm" class="form-label small ko-text-muted-aa">Ulangi Sandi <?= label_wajib_diisi() ?></label>
                        <input type="password" id="akunPasswordConfirm" name="password_confirm" class="form-control ko-control" placeholder="Ulangi kata sandi" required minlength="6">
                    </div>
                </div>

                <button type="submit" class="btn btn-info text-dark fw-bold rounded-3 ko-tap-target w-100">
                    <i class="bi bi-person-plus-fill me-1" aria-hidden="true"></i>Simpan Akun Baru
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ubah Peran & Jabatan Akun (Pengurus <-> Pembina) -->
<div class="modal fade" id="editRoleModal" tabindex="-1" aria-labelledby="editRoleLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content ko-modal-content">
            <form id="editRoleForm" action="#" method="post">
                <?= csrf_field() ?>
                <div class="modal-header border-secondary-subtle">
                    <div class="min-w-0">
                        <h2 class="h5 modal-title fw-bold mb-0" id="editRoleLabel">Edit Peran &amp; Jabatan Akun</h2>
                        <div class="small ko-text-muted-aa text-truncate" id="editRoleSub">-</div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="ko-queue-row mb-3">
                        <div class="fw-semibold text-light" id="editRoleNama">-</div>
                        <div class="small ko-text-muted-aa text-break" id="editRoleEmail">-</div>
                    </div>
                    <div class="mb-3">
                        <label for="editRoleSelect" class="form-label small ko-text-muted-aa">Peran Akses <?= label_wajib_diisi() ?></label>
                        <select id="editRoleSelect" name="role" class="form-select ko-control" required>
                            <option value="pengurus">Pengurus (hanya input transaksi)</option>
                            <option value="pembina">Pembina (input, edit, hapus &amp; rekonsiliasi)</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="editRoleJabatan" class="form-label small ko-text-muted-aa">Jabatan <?= label_wajib_diisi() ?></label>
                        <input
                            type="text"
                            id="editRoleJabatan"
                            name="jabatan"
                            class="form-control ko-control"
                            placeholder="Contoh: Sekretaris Umum, Ketua Acara, Pembina"
                            required
                            minlength="3"
                            maxlength="80"
                        >
                    </div>
                    <div class="form-text ko-text-muted-aa">
                        Admin hanya dapat mengubah peran antara Pengurus dan Pembina serta memperbarui label jabatannya. Akun Admin tetap terlindungi.
                    </div>
                </div>
                <div class="modal-footer border-secondary-subtle flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-3 ko-tap-target px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info text-dark fw-bold rounded-3 ko-tap-target px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
/* Metode DOM Event Listener pada tombol .open-edit-role-btn dengan atribut data-* serta URL dasar json_encode(site_url(...)) dari materi Teori P1 (JavaScript DOM) dan Praktikum P10 (Bootstrap Modal), berfungsi mengarahkan form edit akun ke endpoint /akun/ubah-role/{id} sekaligus mengisi nilai peran dan jabatan akun saat ini ke modal. */
(function () {
    const updateRoleBase = <?= json_encode(site_url('akun/ubah-role/')) ?>;
    document.querySelectorAll('.open-edit-role-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('editRoleForm').action = updateRoleBase + btn.getAttribute('data-id');
            const currentRole = btn.getAttribute('data-role') || 'pengurus';
            const currentJabatan = btn.getAttribute('data-jabatan') || '';
            const roleLabel = currentRole.charAt(0).toUpperCase() + currentRole.slice(1);
            document.getElementById('editRoleSub').textContent = 'Saat ini: ' + roleLabel + (currentJabatan ? ' · ' + currentJabatan : '');
            document.getElementById('editRoleNama').textContent = btn.getAttribute('data-nama') || '-';
            document.getElementById('editRoleEmail').textContent = btn.getAttribute('data-email') || '-';
            document.getElementById('editRoleSelect').value = currentRole === 'pembina' ? 'pembina' : 'pengurus';
            document.getElementById('editRoleJabatan').value = currentJabatan;
        });
    });
})();
</script>
<?= $this->endSection() ?>

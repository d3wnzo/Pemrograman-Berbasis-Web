<?php
/**
 * Metode Master Layout Template CI4 ($this->renderSection('content'/'scripts')) dengan Viewport RWD, CDN Bootstrap 5.3.3 + Bootstrap Icons, anti-FOUC tema localStorage, serta escaping output esc() dari materi Teori P1 (Shorthand <?= ?>), Teori P10 (Anti-XSS, PRG Flash Message, Form POST Logout CSRF), Praktikum P9 (Viewport, base_url(), Flexbox), dan Praktikum P10 (Bootstrap 5 CDN & Navbar), berfungsi membungkus seluruh halaman login maupun publik Velkasa secara responsif dan aman.
 */
$activeMenu  = $activeMenu ?? 'dashboard';
$isLoggedIn  = (bool) session()->get('isLoggedIn');
$userNama    = (string) (session()->get('user_nama') ?? 'Pengurus');
$userRole    = user_role() !== '' ? user_role() : 'pengurus';
$userJabatan = (string) (session()->get('user_jabatan') ?: ucfirst($userRole));
$inisial     = '';
foreach (explode(' ', trim($userNama)) as $kata) {
    if ($kata !== '') {
        $inisial .= strtoupper(substr($kata, 0, 1));
    }
    if (strlen($inisial) >= 2) {
        break;
    }
}
$inisial = $inisial !== '' ? $inisial : 'KO';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Velkasa | Sistem Kas Organisasi') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script>
        (function () {
            var saved = 'dark';
            try { saved = localStorage.getItem('velkasa_theme') || 'dark'; } catch (e) {}
            if (saved !== 'light' && saved !== 'dark') saved = 'dark';
            document.documentElement.setAttribute('data-bs-theme', saved);
        })();
    </script>
    <link href="<?= base_url('assets/css/velkasa.css') ?>" rel="stylesheet">
</head>
<body class="ko-body">
    <a href="#mainContent" class="ko-skip-link">Lewati ke konten utama</a>
<?php /* Metode Bootstrap 5 Navbar Collapse + Partial View Theme Toggle dan navigasi adaptif Guest vs User Login dari materi Praktikum P9 (Mobile-First Responsive Header & base_url) dan Praktikum P10 (Navbar, Dropdown, Badge, csrf_field()), berfungsi menampilkan menu teks Velkasa, pengalih mode terang/gelap, tautan Masuk untuk tamu, serta dropdown profil dan tombol POST Logout terproteksi CSRF untuk pengguna masuk. */ ?>
    <header class="ko-navbar no-print">
        <nav class="navbar navbar-expand-lg navbar-dark py-0" aria-label="Navigasi utama">
            <div class="container-xxl">
                <a class="ko-brand" href="<?= site_url($isLoggedIn ? 'dashboard' : '') ?>">
                    <span>Velkasa</span>
                </a>

                <?php if ($isLoggedIn) : ?>
                    <div class="d-flex align-items-center gap-2 d-lg-none">
                        <?= view('partials/theme_toggle', ['showLabelDesktopOnly' => true]) ?>
                        <a href="<?= site_url('buku-kas/tambah') ?>" class="ko-btn-catat py-1 px-3" style="font-size:0.8rem;">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> Catat
                        </a>
                        <button class="navbar-toggler border-secondary-subtle ko-tap-target" type="button" data-bs-toggle="collapse" data-bs-target="#velkasaMainNav" aria-controls="velkasaMainNav" aria-expanded="false" aria-label="Buka navigasi">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                    </div>

                    <div class="collapse navbar-collapse justify-content-between mt-3 mt-lg-0" id="velkasaMainNav">
                        <div class="mx-lg-auto my-2 my-lg-0">
                            <ul class="navbar-nav ko-pill-nav flex-row flex-wrap justify-content-center">
                                <li class="nav-item">
                                    <a class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('dashboard') ?>">
                                        Ringkasan
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link <?= $activeMenu === 'buku-kas' ? 'active' : '' ?>" href="<?= site_url('buku-kas') ?>">
                                        Buku Kas
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link <?= $activeMenu === 'kategori' ? 'active' : '' ?>" href="<?= site_url('kategori') ?>">
                                        Kategori
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link <?= $activeMenu === 'laporan' ? 'active' : '' ?>" href="<?= site_url('laporan') ?>">
                                        Laporan
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div class="d-flex align-items-center justify-content-end gap-2 mt-2 mt-lg-0">
                            <?= view('partials/theme_toggle', ['extraBtnClass' => 'd-none d-lg-inline-flex']) ?>
                            <a href="<?= site_url('buku-kas/tambah') ?>" class="ko-btn-catat d-none d-lg-inline-flex">
                                <i class="bi bi-plus-circle" aria-hidden="true"></i>
                                <span>Catat Kas</span>
                            </a>

                            <div class="dropdown">
                                <button class="btn btn-link text-decoration-none p-0 d-flex align-items-center gap-2 text-light ko-tap-target" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun pengguna">
                                    <span class="ko-avatar-pill"><?= esc($inisial) ?></span>
                                    <span class="d-inline d-lg-none d-xl-inline text-start lh-sm">
                                        <span class="d-block fw-semibold" style="font-size:0.84rem;"><?= esc($userNama) ?></span>
                                        <span class="d-block ko-text-muted-aa" style="font-size:0.72rem;"><?= esc($userJabatan) ?></span>
                                    </span>
                                    <i class="bi bi-chevron-down small ko-text-muted-aa" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end border border-secondary-subtle shadow-lg rounded-4 p-2">
                                    <li class="px-3 py-2 border-bottom border-secondary-subtle mb-1">
                                        <div class="d-flex align-items-center justify-content-between gap-2">
                                            <span class="fw-semibold small"><?= esc($userNama) ?></span>
                                            <span class="badge rounded-pill ko-chip-neutral"><?= esc(ucfirst($userRole)) ?></span>
                                        </div>
                                        <div class="ko-text-muted-aa" style="font-size:0.75rem;"><?= esc((string) session()->get('user_email')) ?></div>
                                    </li>
                                    <li>
                                        <a class="dropdown-item rounded-3 py-2" href="<?= site_url('laporan') ?>">
                                            <i class="bi bi-file-earmark-bar-graph me-2 text-info" aria-hidden="true"></i>Rekap Laporan
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item rounded-3 py-2" href="<?= site_url('akun') ?>">
                                            <i class="bi bi-people me-2 text-info" aria-hidden="true"></i>Kelola Akun
                                        </a>
                                    </li>
                                    <li>
                                        <form action="<?= site_url('logout') ?>" method="post" class="m-0">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="dropdown-item rounded-3 py-2 text-danger">
                                                <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Keluar Sesi
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                    <div class="d-flex align-items-center gap-2 d-lg-none">
                        <?= view('partials/theme_toggle', ['showLabelDesktopOnly' => true]) ?>
                        <a href="<?= site_url('login') ?>" class="ko-btn-guest-login ko-btn-guest-login-sm">
                            <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                            <span>Masuk</span>
                        </a>
                        <button class="navbar-toggler border-secondary-subtle ko-tap-target px-2 d-inline-flex align-items-center gap-1" type="button" data-bs-toggle="collapse" data-bs-target="#velkasaMainNav" aria-controls="velkasaMainNav" aria-expanded="false" aria-label="Buka menu navigasi">
                            <span class="navbar-toggler-icon"></span>
                            <span class="small fw-medium text-light">Menu</span>
                        </button>
                    </div>

                    <div class="collapse navbar-collapse justify-content-between mt-3 mt-lg-0" id="velkasaMainNav">
                        <div class="mx-lg-auto my-2 my-lg-0">
                            <ul class="navbar-nav ko-pill-nav flex-row flex-wrap justify-content-center">
                                <li class="nav-item">
                                    <a class="nav-link active" href="#ringkasan">
                                        Ringkasan
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#arus-kas">
                                        Grafik Kas
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#serapan-divisi">
                                        Anggaran Divisi
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#aktivitas-mutasi">
                                        Mutasi &amp; Audit
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-lg-center justify-content-end gap-2 mt-2 mt-lg-0">
                            <?= view('partials/theme_toggle', ['extraBtnClass' => 'd-none d-lg-inline-flex']) ?>
                            <a href="<?= site_url('login') ?>" class="ko-btn-guest-login d-none d-lg-inline-flex">
                                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                                <span>Masuk</span>
                            </a>
                        </div>
                    </div>
                <?php endif ?>
            </div>
        </nav>
    </header>

    <?php /* Metode Rendering Flash Message hasil Post/Redirect/Get (PRG) disanitasi esc() dan penempatan slot $this->renderSection() dari materi Teori P10 (PRG & Flashdata Anti-XSS), Teori P11 (View Bebas SQL), serta Praktikum P8-P10, berfungsi menampilkan notifikasi sukses/error/validasi gagal dan memuat skrip Bootstrap 5 + theme.js secara terpusat. */ ?>
    <main id="mainContent" class="container-xxl py-4 flex-grow-1">
        <?php if (session()->getFlashdata('success')) : ?>
            <div class="alert alert-success alert-dismissible fade show border-success-subtle bg-success bg-opacity-10 text-light rounded-4 no-print" role="alert">
                <i class="bi bi-check-circle-fill text-success me-2"></i>
                <?= esc((string) session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif ?>

        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert alert-danger alert-dismissible fade show border-danger-subtle bg-danger bg-opacity-10 text-light rounded-4 no-print" role="alert">
                <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                <?= esc((string) session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif ?>

        <?php if (is_array(session()->getFlashdata('errors')) && session()->getFlashdata('errors') !== []) : ?>
            <div class="alert alert-warning border-warning-subtle bg-warning bg-opacity-10 text-light rounded-4 no-print" role="alert">
                <div class="fw-semibold mb-1"><i class="bi bi-shield-exclamation text-warning me-2"></i>Validasi Data Gagal:</div>
                <ul class="mb-0 small">
                    <?php foreach (session()->getFlashdata('errors') as $err) : ?>
                        <li><?= esc((string) $err) ?></li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endif ?>

        <?= $this->renderSection('content') ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= base_url('assets/js/theme.js') ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>

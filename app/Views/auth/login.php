<?php
/**
 * Metode Auth View HTML5 + Bootstrap 5 dengan skrip anti-FOUC tema localStorage, pengisian awal email dari flash/cookie (esc($prefillEmail)), tag label_wajib_diisi(), serta tampilan pesan flashdata dari materi Teori P1 (HTML+PHP), Teori P10 (Cookie Prefill & CSRF Session), Praktikum P9 (Viewport RWD), dan Praktikum P10 (Bootstrap Input Group), berfungsi menyediakan antarmuka login aman bagi admin, pembina, dan pengurus beserta tautan kembali ke Dashboard Publik.
 */
$prefillEmail = old('email') !== null && old('email') !== '' ? (string) old('email') : ($rememberedEmail ?? '');
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Masuk — Velkasa') ?></title>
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
    <header class="container-xxl pt-4 pb-2 d-flex justify-content-between align-items-center gap-2">
        <a href="<?= site_url('/') ?>" class="ko-brand">
            <span>Velkasa</span>
        </a>
        <div class="d-flex align-items-center gap-2">
            <?= view('partials/theme_toggle', ['showLabelDesktopOnly' => true]) ?>
            <a href="<?= site_url('/') ?>" class="btn btn-sm btn-outline-light rounded-3 ko-tap-target d-inline-flex align-items-center px-3">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Dashboard Publik
            </a>
        </div>
    </header>

    <main class="ko-login-wrapper">
        <div class="ko-login-card">
            <div class="ko-login-badge">
                <i class="bi bi-wallet2"></i>
            </div>
            <h1 class="h4 text-center fw-bold mb-4">Welcome back</h1>

            <?php if (session()->getFlashdata('success')) : ?>
                <div class="alert alert-success border-success-subtle bg-success bg-opacity-10 text-light small rounded-3 py-2 px-3">
                    <?= esc((string) session()->getFlashdata('success')) ?>
                </div>
            <?php endif ?>

            <?php if (session()->getFlashdata('error')) : ?>
                <div class="alert alert-danger border-danger-subtle bg-danger bg-opacity-10 text-light small rounded-3 py-2 px-3">
                    <i class="bi bi-exclamation-circle me-1"></i><?= esc((string) session()->getFlashdata('error')) ?>
                </div>
            <?php endif ?>

            <?php if (is_array(session()->getFlashdata('errors')) && session()->getFlashdata('errors') !== []) : ?>
                <div class="alert alert-warning border-warning-subtle bg-warning bg-opacity-10 text-light small rounded-3 py-2 px-3">
                    <?php foreach (session()->getFlashdata('errors') as $err) : ?>
                        <div><?= esc((string) $err) ?></div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>

            <?php /* Metode Formulir HTML POST terproteksi token csrf_field() dengan Bootstrap Input Group dan event listener JavaScript DOM toggle tipe password/text dari materi Teori P1 (Client-Side DOM Script), Teori P10 (Keamanan CSRF Form Login), dan Praktikum P10 (Form Utilities Bootstrap 5), berfungsi mengirim kredensial email/sandi serta opsi Ingat Email secara aman ke AuthController::attemptLogin(). */ ?>
            <form action="<?= site_url('login') ?>" method="post" novalidate>
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="loginEmail" class="form-label small text-secondary fw-medium">Email <?= label_wajib_diisi() ?></label>
                    <input
                        type="email"
                        id="loginEmail"
                        name="email"
                        class="form-control ko-login-input"
                        placeholder="Masukkan email"
                        value="<?= esc($prefillEmail) ?>"
                        required
                        autocomplete="email"
                    >
                </div>

                <div class="mb-3">
                    <label for="loginPassword" class="form-label small text-secondary fw-medium">Password <?= label_wajib_diisi() ?></label>
                    <div class="input-group">
                        <input
                            type="password"
                            id="loginPassword"
                            name="password"
                            class="form-control ko-login-input border-end-0 rounded-start-4"
                            placeholder="Masukkan kata sandi"
                            required
                            autocomplete="current-password"
                        >
                        <button
                            type="button"
                            class="btn ko-login-input border-start-0 rounded-end-4 text-secondary px-3"
                            id="togglePasswordBtn"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                        >
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-start align-items-center mb-4">
                    <div class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="remember"
                            value="1"
                            id="rememberMe"
                            <?= $prefillEmail !== '' ? 'checked' : '' ?>
                        >
                        <label class="form-check-label small text-secondary" for="rememberMe">
                            Ingat email saya
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn ko-btn-signin">Sign in</button>
            </form>
        </div>
    </main>

    <script src="<?= base_url('assets/js/theme.js') ?>"></script>
    <script>
        document.getElementById('togglePasswordBtn')?.addEventListener('click', function () {
            const pwdInput = document.getElementById('loginPassword');
            const icon = document.getElementById('togglePasswordIcon');
            const isHidden = pwdInput.type === 'password';
            pwdInput.type = isHidden ? 'text' : 'password';
            icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    </script>
</body>
</html>

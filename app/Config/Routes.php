<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Metode pemetaan Routing MVC eksplisit dengan pemisahan endpoint GET tampilan dan POST mutasi data serta pengelompokan middleware RBAC dari materi Teori P11 (Slide 13 & 37 Routing), Teori P10 (PRG Pattern), dan Praktikum P8 (Slide 14 & 35 Routes CI4), berfungsi memetakan seluruh 28 URL publik maupun privat Velkasa ke Controller yang tepat.
 *
 * @var RouteCollection $routes
 */

/**
 * Metode public route tanpa filter autentikasi dari materi Teori P11 (Routing Front Controller) dan Praktikum P8, berfungsi membuka portal transparansi dashboard publik ('/' dan '/dashboard'), form login, serta aksi logout.
 */
$routes->get('/', 'DashboardController::index');
$routes->get('dashboard', 'DashboardController::index');
$routes->get('login', 'AuthController::loginForm');
$routes->post('login', 'AuthController::attemptLogin');
$routes->post('logout', 'AuthController::logout');

/**
 * Metode nested route grouping dengan filter berantai ['filter' => 'auth'] dan ['filter' => 'role:...'] dari materi Teori P10 (Kontrol Akses RBAC) dan Praktikum P8 (Middleware CI4), berfungsi membatasi akses modul profil, transaksi Buku Kas (pengurus hanya input), master Kategori & Divisi (admin/pembina), laporan, serta manajemen akun khusus admin.
 */
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    // Modul Profil & Kelola Akun Pengguna
    $routes->get('akun', 'AkunController::index');
    $routes->post('akun/keterangan', 'AkunController::updateKeterangan');
    $routes->get('akun/manajemen', 'AkunController::manage', ['filter' => 'role:admin']);
    $routes->post('akun/simpan', 'AkunController::store', ['filter' => 'role:admin']);
    $routes->post('akun/ubah-role/(:num)', 'AkunController::updateRole/$1', ['filter' => 'role:admin']);
    $routes->post('akun/hapus/(:num)', 'AkunController::delete/$1', ['filter' => 'role:admin']);

    // Modul Buku Kas (Pengurus hanya input; Edit/Hapus/Rekonsiliasi khusus Admin & Pembina)
    $routes->get('buku-kas', 'BukuKasController::index');
    $routes->get('buku-kas/tambah', 'BukuKasController::create');
    $routes->post('buku-kas/simpan', 'BukuKasController::store');
    $routes->get('buku-kas/edit/(:num)', 'BukuKasController::edit/$1', ['filter' => 'role:admin,pembina']);
    $routes->post('buku-kas/update/(:num)', 'BukuKasController::update/$1', ['filter' => 'role:admin,pembina']);
    $routes->post('buku-kas/hapus/(:num)', 'BukuKasController::delete/$1', ['filter' => 'role:admin,pembina']);
    $routes->post('buku-kas/rekonsiliasi/(:num)', 'BukuKasController::reconcile/$1', ['filter' => 'role:admin,pembina']);

    // Modul Kategori Kas & Batas Anggaran Divisi (Pengurus hanya melihat; Tambah/Edit/Hapus khusus Admin & Pembina)
    $routes->get('kategori', 'KategoriController::index');
    $routes->post('kategori/simpan', 'KategoriController::store', ['filter' => 'role:admin,pembina']);
    $routes->post('kategori/update/(:num)', 'KategoriController::update/$1', ['filter' => 'role:admin,pembina']);
    $routes->post('kategori/hapus/(:num)', 'KategoriController::delete/$1', ['filter' => 'role:admin,pembina']);
    $routes->post('divisi/simpan', 'KategoriController::storeDivisi', ['filter' => 'role:admin,pembina']);
    $routes->post('divisi/update/(:num)', 'KategoriController::updateDivisi/$1', ['filter' => 'role:admin,pembina']);
    $routes->post('divisi/hapus/(:num)', 'KategoriController::deleteDivisi/$1', ['filter' => 'role:admin,pembina']);

    // Modul Laporan Keuangan & Rekonsiliasi
    $routes->get('laporan', 'LaporanController::index');
    $routes->get('laporan/cetak', 'LaporanController::cetak');
    $routes->get('laporan/export-csv', 'LaporanController::exportCsv');
});

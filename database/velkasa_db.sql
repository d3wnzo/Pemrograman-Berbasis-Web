-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 16, 2026 at 02:46 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `velkasa_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `divisi`
--

CREATE TABLE `divisi` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode_divisi` varchar(15) NOT NULL,
  `nama_divisi` varchar(80) NOT NULL,
  `warna_badge` varchar(20) NOT NULL DEFAULT 'cyan',
  `penanggung_jawab` varchar(100) DEFAULT NULL,
  `anggaran_bulanan` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kategori_kas`
--

CREATE TABLE `kategori_kas` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode_kategori` varchar(15) NOT NULL,
  `nama_kategori` varchar(80) NOT NULL,
  `tipe` enum('masuk','keluar') NOT NULL,
  `warna_badge` varchar(20) NOT NULL DEFAULT 'cyan',
  `deskripsi` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `log_rekonsiliasi`
--

CREATE TABLE `log_rekonsiliasi` (
  `id` int(10) UNSIGNED NOT NULL,
  `transaksi_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `status_sebelum` enum('cocok','selisih','tanpa_nota') NOT NULL,
  `status_sesudah` enum('cocok','selisih','tanpa_nota') NOT NULL,
  `nominal_sebelum` bigint(20) UNSIGNED NOT NULL,
  `nominal_sesudah` bigint(20) UNSIGNED NOT NULL,
  `nomor_bukti_baru` varchar(80) DEFAULT NULL,
  `catatan` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `version` varchar(255) NOT NULL,
  `class` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `namespace` varchar(255) NOT NULL,
  `time` int(11) NOT NULL,
  `batch` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `version`, `class`, `group`, `namespace`, `time`, `batch`) VALUES
(1, '2026-11-01-000001', 'App\\Database\\Migrations\\CreateUsersTable', 'default', 'App', 1796170415, 1),
(2, '2026-11-01-000002', 'App\\Database\\Migrations\\CreateDivisiTable', 'default', 'App', 1796170415, 1),
(3, '2026-11-01-000003', 'App\\Database\\Migrations\\CreateKategoriKasTable', 'default', 'App', 1796170415, 1),
(4, '2026-11-01-000004', 'App\\Database\\Migrations\\CreateTransaksiKasTable', 'default', 'App', 1796170415, 1),
(5, '2026-11-01-000005', 'App\\Database\\Migrations\\CreateLogRekonsiliasiTable', 'default', 'App', 1796170415, 1);

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_kas`
--

CREATE TABLE `transaksi_kas` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode_transaksi` varchar(30) NOT NULL,
  `tanggal` date NOT NULL,
  `jenis` enum('masuk','keluar') NOT NULL,
  `kategori_id` int(10) UNSIGNED NOT NULL,
  `divisi_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `judul` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `nominal` bigint(20) UNSIGNED NOT NULL,
  `nominal_mutasi` bigint(20) UNSIGNED DEFAULT NULL,
  `metode_pembayaran` varchar(50) NOT NULL DEFAULT 'Transfer Bank',
  `nomor_bukti` varchar(80) DEFAULT NULL,
  `status_rekonsiliasi` enum('cocok','selisih','tanpa_nota') NOT NULL DEFAULT 'cocok',
  `catatan_rekonsiliasi` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','pengurus','pembina') NOT NULL DEFAULT 'admin',
  `jabatan` varchar(80) NOT NULL DEFAULT 'Admin',
  `keterangan` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `password_hash`, `role`, `jabatan`, `keterangan`, `created_at`, `updated_at`) VALUES
(1, 'Nafero', 'nafero@gmail.com', '$2y$10$i7hxxFlmzL27CryhnucfB.hmC2kNDj6lbdg5MpV5/ssJz3apYwevW', 'admin', 'Admin', NULL, '2026-12-08 14:06:22', '2026-12-08 14:06:22'),
(2, 'Krisna', 'krisna@gmail.com', '$2y$10$i7hxxFlmzL27CryhnucfB.hmC2kNDj6lbdg5MpV5/ssJz3apYwevW', 'admin', 'Admin', NULL, '2026-12-08 14:06:22', '2026-12-08 14:06:22'),
(3, 'Dika', 'dika@gmail.com', '$2y$10$i7hxxFlmzL27CryhnucfB.hmC2kNDj6lbdg5MpV5/ssJz3apYwevW', 'admin', 'Admin', NULL, '2026-12-08 14:06:22', '2026-12-08 14:06:22'),
(4, 'Fariz', 'fariz@gmail.com', '$2y$10$i7hxxFlmzL27CryhnucfB.hmC2kNDj6lbdg5MpV5/ssJz3apYwevW', 'admin', 'Admin', NULL, '2026-12-08 14:06:22', '2026-12-08 14:06:22'),
(5, 'Abay', 'abay@gmail.com', '$2y$10$i7hxxFlmzL27CryhnucfB.hmC2kNDj6lbdg5MpV5/ssJz3apYwevW', 'admin', 'Admin', 'Atmin', '2026-12-08 14:06:22', '2026-12-16 20:40:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `divisi`
--
ALTER TABLE `divisi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_divisi_kode` (`kode_divisi`);

--
-- Indexes for table `kategori_kas`
--
ALTER TABLE `kategori_kas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_kategori_kode` (`kode_kategori`);

--
-- Indexes for table `log_rekonsiliasi`
--
ALTER TABLE `log_rekonsiliasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_log_user` (`user_id`),
  ADD KEY `idx_log_transaksi` (`transaksi_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transaksi_kas`
--
ALTER TABLE `transaksi_kas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_transaksi_kode` (`kode_transaksi`),
  ADD KEY `fk_transaksi_kategori` (`kategori_id`),
  ADD KEY `fk_transaksi_divisi` (`divisi_id`),
  ADD KEY `fk_transaksi_user` (`user_id`),
  ADD KEY `idx_transaksi_tanggal` (`tanggal`),
  ADD KEY `idx_transaksi_jenis` (`jenis`),
  ADD KEY `idx_transaksi_status_rekon` (`status_rekonsiliasi`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `divisi`
--
ALTER TABLE `divisi`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `kategori_kas`
--
ALTER TABLE `kategori_kas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `log_rekonsiliasi`
--
ALTER TABLE `log_rekonsiliasi`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `transaksi_kas`
--
ALTER TABLE `transaksi_kas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `log_rekonsiliasi`
--
ALTER TABLE `log_rekonsiliasi`
  ADD CONSTRAINT `fk_log_transaksi` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi_kas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `transaksi_kas`
--
ALTER TABLE `transaksi_kas`
  ADD CONSTRAINT `fk_transaksi_divisi` FOREIGN KEY (`divisi_id`) REFERENCES `divisi` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori_kas` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

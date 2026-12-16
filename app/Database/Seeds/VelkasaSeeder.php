<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Metode Seeding Idempoten berbasis Query Builder insertBatch(), hashing password_hash(..., PASSWORD_BCRYPT), array multidimensi, dan loop foreach dari materi Teori P2 (Bcrypt), Teori P3 (Array Multidimensi), Teori P5/P7 (foreach), Teori P9 (DML INSERT), serta Praktikum P8 (Database Seeder CI4), berfungsi mereset dan mengisi 4 akun uji deterministik, 4 divisi, 6 kategori, 39 transaksi lintas Sept-Nov 2026, serta 2 log audit awal untuk keperluan demo dan PHPUnit.
 */
class VelkasaSeeder extends Seeder
{
    public function run(): void
    {
        $now = '2026-11-30 18:00:00';

        // Nonaktifkan pengecekan FK sementara saat mengosongkan tabel secara bersih & idempoten
        $this->db->disableForeignKeyChecks();
        $this->db->table('log_rekonsiliasi')->truncate();
        $this->db->table('transaksi_kas')->truncate();
        $this->db->table('kategori_kas')->truncate();
        $this->db->table('divisi')->truncate();
        $this->db->table('users')->truncate();
        $this->db->enableForeignKeyChecks();

        // 1. Seed Users (Password demo: password123)
        $passwordHash = password_hash('password123', PASSWORD_BCRYPT);
        $this->db->table('users')->insertBatch([
            [
                'id'            => 1,
                'nama'          => 'Fariz Pratama',
                'email'         => 'fariz@gmail.com',
                'password_hash' => $passwordHash,
                'role'          => 'admin',
                'jabatan'       => 'Admin Utama',
                'keterangan'    => 'Koordinator pengelolaan kas dan verifikasi transaksi organisasi.',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 2,
                'nama'          => 'Akbar Rais Fadilla',
                'email'         => 'akbar@velkasa.id',
                'password_hash' => $passwordHash,
                'role'          => 'admin',
                'jabatan'       => 'Admin Keuangan',
                'keterangan'    => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 3,
                'nama'          => 'Nayunda Krisna',
                'email'         => 'nayunda@velkasa.id',
                'password_hash' => $passwordHash,
                'role'          => 'pengurus',
                'jabatan'       => 'Sekretaris Umum',
                'keterangan'    => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 4,
                'nama'          => 'Andika Prasetyo',
                'email'         => 'andika@velkasa.id',
                'password_hash' => $passwordHash,
                'role'          => 'pembina',
                'jabatan'       => 'Ketua Umum',
                'keterangan'    => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ]);

        // 2. Seed Divisi Organisasi
        $this->db->table('divisi')->insertBatch([
            [
                'id'               => 1,
                'kode_divisi'      => 'BPH',
                'nama_divisi'      => 'Badan Pengurus Harian',
                'warna_badge'      => 'cyan',
                'penanggung_jawab' => 'Fariz Pratama',
                'anggaran_bulanan' => 10000000,
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
            [
                'id'               => 2,
                'kode_divisi'      => 'ACARA',
                'nama_divisi'      => 'Divisi Acara & Event',
                'warna_badge'      => 'amber',
                'penanggung_jawab' => 'Akbar Rais Fadilla',
                'anggaran_bulanan' => 12000000,
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
            [
                'id'               => 3,
                'kode_divisi'      => 'HUMAS',
                'nama_divisi'      => 'Divisi Humas & Sponsorship',
                'warna_badge'      => 'indigo',
                'penanggung_jawab' => 'Nayunda Krisna',
                'anggaran_bulanan' => 5000000,
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
            [
                'id'               => 4,
                'kode_divisi'      => 'PERKAP',
                'nama_divisi'      => 'Divisi Perlengkapan',
                'warna_badge'      => 'rose',
                'penanggung_jawab' => 'Andika Prasetyo',
                'anggaran_bulanan' => 6000000,
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
        ]);

        // 3. Seed Kategori Kas (Pemasukan & Pengeluaran)
        $this->db->table('kategori_kas')->insertBatch([
            [
                'id'            => 1,
                'kode_kategori' => 'KAT-M01',
                'nama_kategori' => 'Iuran Anggota',
                'tipe'          => 'masuk',
                'warna_badge'   => 'cyan',
                'deskripsi'     => 'Iuran rutin bulanan anggota dan pengurus organisasi.',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 2,
                'kode_kategori' => 'KAT-M02',
                'nama_kategori' => 'Sponsorship & Mitra',
                'tipe'          => 'masuk',
                'warna_badge'   => 'emerald',
                'deskripsi'     => 'Dana sponsor eksternal, donasi alumni, dan tenant acara.',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 3,
                'kode_kategori' => 'KAT-M03',
                'nama_kategori' => 'Dana Kegiatan',
                'tipe'          => 'masuk',
                'warna_badge'   => 'indigo',
                'deskripsi'     => 'Registrasi peserta, penjualan tiket, dan subsidi kemahasiswaan.',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 4,
                'kode_kategori' => 'KAT-K01',
                'nama_kategori' => 'Operasional',
                'tipe'          => 'keluar',
                'warna_badge'   => 'cyan',
                'deskripsi'     => 'Biaya sekretariat, internet, ATK, dan perawatan inventaris.',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 5,
                'kode_kategori' => 'KAT-K02',
                'nama_kategori' => 'Event',
                'tipe'          => 'keluar',
                'warna_badge'   => 'amber',
                'deskripsi'     => 'Sewa venue, honor pembicara, dekorasi panggung, dan publikasi.',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 6,
                'kode_kategori' => 'KAT-K03',
                'nama_kategori' => 'Konsumsi',
                'tipe'          => 'keluar',
                'warna_badge'   => 'rose',
                'deskripsi'     => 'Konsumsi rapat pengurus, tamu undangan, dan panitia lapangan.',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ]);

        // 4. Seed Transaksi Kas (Sept saldo awal + Okt 8 baris + Nov tepat 30 baris)
        // Saldo Akhir Okt = 8.760.000 + 23.500.000 - 22.600.000 = Rp 9.660.000
        // Nov Masuk = Rp 26.340.000 (+12,1% vs Okt) | Nov Keluar = Rp 26.000.000 (+15,0% vs Okt)
        // Saldo Kas Utama = Rp 10.000.000 (+3,5% vs Okt)
        // Nov Rekonsiliasi: 28 cocok, 1 tanpa_nota (12 Nov), 1 selisih (04 Nov)
        $rows = [
            // --- SEPTEMBER 2026 (Saldo Awal) ---
            ['TRX-202609-001', '2026-09-25', 'masuk', 3, 1, 1, 'Saldo Awal Periode Kepengurusan', 'Saldo serah terima bendahara periode sebelumnya', 8760000, 8760000, 'Transfer Bank', 'BKM-2609-001', 'cocok', 'Terverifikasi berita acara serah terima'],

            // --- OKTOBER 2026 (Masuk: 23.500.000 | Keluar: 22.600.000) ---
            ['TRX-202610-001', '2026-10-03', 'masuk', 1, 1, 1, 'Iuran Kas Anggota Gelombang 1', 'Pembayaran iuran awal semester anggota aktif', 4500000, 4500000, 'Transfer Bank', 'BKM-2610-001', 'cocok', 'Sesuai mutasi rekening BCA'],
            ['TRX-202610-002', '2026-10-06', 'keluar', 4, 1, 1, 'Sewa Sekretariat & Internet Okt', 'Biaya operasional sekretariat dan jaringan', 5600000, 5600000, 'Transfer Bank', 'BKK-2610-001', 'cocok', 'Kwitansi resmi pemilik gedung'],
            ['TRX-202610-003', '2026-10-10', 'masuk', 2, 3, 3, 'Sponsorship PT Nusantara Digital', 'Termin 1 sponsor utama kegiatan organisasi', 10000000, 10000000, 'Transfer Bank', 'BKM-2610-002', 'cocok', 'Cocok mutasi rekening masuk'],
            ['TRX-202610-004', '2026-10-14', 'keluar', 5, 2, 2, 'Dekorasi & Stage Seminar Awal', 'Vendor panggung, backdrop, dan lighting', 9500000, 9500000, 'Transfer Bank', 'BKK-2610-002', 'cocok', 'Invoice lunas vendor terlampir'],
            ['TRX-202610-005', '2026-10-18', 'masuk', 3, 2, 1, 'Subsidi Kemahasiswaan Fakultas', 'Pencairan dana hibah kegiatan kemahasiswaan', 6000000, 6000000, 'Transfer Bank', 'BKM-2610-003', 'cocok', 'Sesuai SP2D kampus'],
            ['TRX-202610-006', '2026-10-21', 'keluar', 6, 2, 2, 'Konsumsi Rapat Pleno Oktober', 'Nasi kotak dan snack 60 pengurus', 4200000, 4200000, 'Tunai', 'BKK-2610-003', 'cocok', 'Nota katering lengkap'],
            ['TRX-202610-007', '2026-10-24', 'masuk', 2, 3, 3, 'Donasi Alumni Angkatan', 'Sumbangan sukarela alumni untuk proker', 3000000, 3000000, 'QRIS Velkasa', 'BKM-2610-004', 'cocok', 'Settlement QRIS sesuai'],
            ['TRX-202610-008', '2026-10-28', 'keluar', 4, 4, 4, 'Pengadaan Inventaris ATK & Kabel', 'Kertas, tinta printer, dan kabel roll', 3300000, 3300000, 'Transfer Bank', 'BKK-2610-004', 'cocok', 'Faktur toko alat tulis terarsip'],

            // --- NOVEMBER 2026 (Tepat 30 Transaksi: 12 Masuk = 26.340.000 | 18 Keluar = 26.000.000) ---
            ['TRX-202611-001', '2026-11-02', 'masuk', 1, 1, 1, 'Iuran Bulanan Anggota Pekan 1', 'Setoran kas wajib pengurus & anggota', 3200000, 3200000, 'Transfer Bank', 'BKM-2611-001', 'cocok', 'Terverifikasi mutasi masuk'],
            ['TRX-202611-002', '2026-11-03', 'keluar', 4, 1, 1, 'Biaya Operasional Sekretariat', 'Listrik, kebersihan, dan kebutuhan rutin sekretariat', 3200000, 3200000, 'Transfer Bank', 'BKK-2611-001', 'cocok', 'Bukti transfer PLN & kasir ada'],
            ['TRX-202611-003', '2026-11-04', 'masuk', 2, 3, 3, 'Transfer Sponsor', 'Sponsorship via Flip terpotong biaya admin transfer antarbank', 150000, 140000, 'Flip Transfer', 'INV-FLP-261104', 'selisih', 'Tercatat Rp 150.000 namun mutasi masuk Flip Rp 140.000 (selisih Rp 10.000)'],
            ['TRX-202611-004', '2026-11-04', 'keluar', 6, 2, 2, 'Snack Rapat Koordinasi Awal', 'Snack box rapat koordinasi divisi acara', 950000, 950000, 'Tunai', 'BKK-2611-002', 'cocok', 'Nota toko kue terlampir'],
            ['TRX-202611-005', '2026-11-05', 'keluar', 5, 2, 2, 'Booking Venue Auditorium Utama', 'Uang muka sewa auditorium kegiatan puncak', 2500000, 2500000, 'Transfer Bank', 'BKK-2611-003', 'cocok', 'Kwitansi pengelola gedung cocok'],
            ['TRX-202611-006', '2026-11-06', 'masuk', 2, 3, 3, 'Sponsorship Utama TechExpo', 'Pencairan sponsor paket Gold acara TechExpo', 6500000, 6500000, 'Transfer Bank', 'BKM-2611-003', 'cocok', 'Sesuai rekening koran'],
            ['TRX-202611-007', '2026-11-08', 'keluar', 4, 4, 4, 'Maintenance Proyektor & Sound', 'Servis rutin perangkat audiovisual organisasi', 2450000, 2450000, 'Transfer Bank', 'BKK-2611-004', 'cocok', 'Nota bengkel AV resmi'],
            ['TRX-202611-008', '2026-11-09', 'masuk', 3, 2, 2, 'Registrasi Peserta Workshop', 'Biaya pendaftaran gelombang awal 70 peserta', 2800000, 2800000, 'QRIS Velkasa', 'BKM-2611-004', 'cocok', 'Settlement Midtrans/QRIS cocok'],
            ['TRX-202611-009', '2026-11-10', 'keluar', 5, 2, 2, 'Honor Pembicara Tamu Workshop', 'Fee narasumber praktisi industri UI/UX', 1500000, 1500000, 'Transfer Bank', 'BKK-2611-005', 'cocok', 'Bukti transfer & tanda terima'],
            ['TRX-202611-010', '2026-11-11', 'masuk', 1, 1, 1, 'Iuran Bulanan Anggota Pekan 2', 'Setoran lanjutan iuran anggota aktif', 2450000, 2450000, 'Transfer Bank', 'BKM-2611-005', 'cocok', 'Cocok mutasi rekening'],
            ['TRX-202611-011', '2026-11-11', 'keluar', 6, 2, 2, 'Konsumsi Panitia Workshop', 'Makan siang panitia dan pembicara', 1450000, 1450000, 'Tunai', 'BKK-2611-006', 'cocok', 'Struk restoran tersimpan'],
            ['TRX-202611-012', '2026-11-12', 'keluar', 4, 4, 4, 'Pembelian peralatan', 'Pembelian lakban, baterai mic, dan alat kecil lapangan', 50000, 50000, 'Tunai', null, 'tanpa_nota', 'Nota pembelian fisik hilang saat bongkar muat perlengkapan'],
            ['TRX-202611-013', '2026-11-14', 'masuk', 2, 3, 3, 'Media Partner & Booth Tenant', 'Sewa 4 tenant UMKM selama rangkaian acara', 4100000, 4100000, 'Transfer Bank', 'BKM-2611-006', 'cocok', 'Terverifikasi mutasi masuk'],
            ['TRX-202611-014', '2026-11-15', 'keluar', 5, 2, 2, 'Dekorasi Panggung & Backdrop', 'Pelunasan backdrop acara dan standing banner', 1200000, 1200000, 'Transfer Bank', 'BKK-2611-008', 'cocok', 'Nota percetakan lengkap'],
            ['TRX-202611-015', '2026-11-16', 'keluar', 4, 1, 1, 'Langganan Internet & Cloud Velkasa', 'Perpanjangan domain, hosting, dan Wi-Fi sekretariat', 1800000, 1800000, 'Transfer Bank', 'BKK-2611-009', 'cocok', 'Invoice digital tersedia'],
            ['TRX-202611-016', '2026-11-17', 'masuk', 3, 2, 2, 'Penjualan Tiket Talkshow', 'Tiket presale dan reguler talkshow teknologi', 2690000, 2690000, 'QRIS Velkasa', 'BKM-2611-007', 'cocok', 'Rekap QRIS cocok'],
            ['TRX-202611-017', '2026-11-18', 'keluar', 6, 1, 1, 'Jamuan Tamu & Pembina', 'Konsumsi kunjungan pembina dan tamu fakultas', 1100000, 1100000, 'Tunai', 'BKK-2611-010', 'cocok', 'Nota katering sah'],
            ['TRX-202611-018', '2026-11-19', 'keluar', 5, 3, 3, 'Publikasi & Ads Event Kampus', 'Promosi Instagram Ads dan cetak poster', 900000, 900000, 'Transfer Bank', 'BKK-2611-011', 'cocok', 'Billing Meta Ads terlampir'],
            ['TRX-202611-019', '2026-11-20', 'masuk', 1, 1, 1, 'Pelunasan Kas Pengurus', 'Pelunasan tunggakan kas bulan berjalan', 1500000, 1500000, 'Transfer Bank', 'BKM-2611-008', 'cocok', 'Sesuai rekening koran'],
            ['TRX-202611-020', '2026-11-21', 'keluar', 6, 2, 2, 'Catering Talkshow Nasional', 'Makan siang 90 peserta dan panitia talkshow', 1650000, 1650000, 'Transfer Bank', 'BKK-2611-012', 'cocok', 'Invoice katering lunas'],
            ['TRX-202611-021', '2026-11-22', 'keluar', 4, 3, 3, 'Cetak Proposal & Spanduk', 'Jilid proposal sponsor dan spanduk publikasi', 2200000, 2200000, 'Transfer Bank', 'BKK-2611-013', 'cocok', 'Nota digital printing cocok'],
            ['TRX-202611-022', '2026-11-23', 'masuk', 2, 3, 3, 'Sponsorship Kopi Kampus', 'Dukungan sponsor produk dan dana tunai', 1800000, 1800000, 'Transfer Bank', 'BKM-2611-009', 'cocok', 'Bukti transfer masuk cocok'],
            ['TRX-202611-023', '2026-11-24', 'keluar', 6, 4, 4, 'Air Mineral & Konsumsi Tim Teknis', 'Konsumsi tim loading perlengkapan H-1', 750000, 750000, 'Tunai', 'BKK-2611-014', 'cocok', 'Struk minimarket terarsip'],
            ['TRX-202611-024', '2026-11-25', 'keluar', 5, 2, 2, 'Cetak Sertifikat & Lanyard Panitia', 'Sertifikat fisik dan ID card seluruh panitia', 1500000, 1500000, 'Transfer Bank', 'BKK-2611-015', 'cocok', 'Kwitansi vendor terverifikasi'],
            ['TRX-202611-025', '2026-11-26', 'masuk', 3, 2, 2, 'Dana Kegiatan A', 'Penerimaan dana tambahan kegiatan divisi acara', 150000, 150000, 'Transfer Bank', 'BKM-2611-010', 'cocok', 'Sesuai mutasi rekening'],
            ['TRX-202611-026', '2026-11-27', 'keluar', 4, 4, 4, 'Sewa HT & Logistik Lapangan', 'Penyewaan 12 unit handy talky dan kabel daya', 2000000, 2000000, 'Transfer Bank', 'BKK-2611-016', 'cocok', 'Nota sewa alat lengkap'],
            ['TRX-202611-027', '2026-11-28', 'masuk', 1, 1, 1, 'Iuran Susulan Anggota', 'Pembayaran iuran anggota gelombang akhir bulan', 700000, 700000, 'QRIS Velkasa', 'BKM-2611-011', 'cocok', 'Cocok rekap QRIS'],
            ['TRX-202611-028', '2026-11-28', 'keluar', 6, 1, 1, 'Konsumsi Rapat Evaluasi LPJ', 'Konsumsi penyusunan laporan pertanggungjawaban', 600000, 600000, 'Tunai', 'BKK-2611-017', 'cocok', 'Nota kasir terlampir'],
            ['TRX-202611-029', '2026-11-29', 'keluar', 5, 2, 2, 'Dana Kegiatan B', 'Pengeluaran dokumentasi & perlengkapan penutup acara', 200000, 200000, 'Tunai', 'BKK-2611-018', 'cocok', 'Kwitansi fotografer cocok'],
            ['TRX-202611-030', '2026-11-30', 'masuk', 3, 2, 1, 'Dana Kegiatan C', 'Pengembalian sisa panjar kegiatan dan tiket on-site', 300000, 300000, 'Transfer Bank', 'BKM-2611-012', 'cocok', 'Sesuai rekening koran akhir bulan'],
        ];

        /* Metode transformasi array multidimensi memakai perulangan foreach menjadi payload asosiatif lalu disimpan sekaligus lewat insertBatch() dari materi Teori P3 (Array Multidimensi), Teori P5/P7 (foreach), dan Teori P9 (Batch INSERT), berfungsi mempercepat penyemaian 39 catatan transaksi lintas periode ke tabel transaksi_kas secara konsisten. */
        $transaksiBatch = [];
        foreach ($rows as $row) {
            $transaksiBatch[] = [
                'kode_transaksi'       => $row[0],
                'tanggal'              => $row[1],
                'jenis'                => $row[2],
                'kategori_id'          => $row[3],
                'divisi_id'            => $row[4],
                'user_id'              => $row[5],
                'judul'                => $row[6],
                'deskripsi'            => $row[7],
                'nominal'              => $row[8],
                'nominal_mutasi'       => $row[9],
                'metode_pembayaran'    => $row[10],
                'nomor_bukti'          => $row[11],
                'status_rekonsiliasi'  => $row[12],
                'catatan_rekonsiliasi' => $row[13],
                'created_at'           => $row[1] . ' 09:00:00',
                'updated_at'           => $row[1] . ' 09:00:00',
                'deleted_at'           => null,
            ];
        }

        $this->db->table('transaksi_kas')->insertBatch($transaksiBatch);

        // 5. Seed Log Rekonsiliasi Awal (jejak audit pencocokan)
        $trxOkt = $this->db->table('transaksi_kas')->where('kode_transaksi', 'TRX-202610-003')->get()->getRowArray();
        $trxNov = $this->db->table('transaksi_kas')->where('kode_transaksi', 'TRX-202611-006')->get()->getRowArray();

        $logs = [];
        if ($trxOkt) {
            $logs[] = [
                'transaksi_id'    => $trxOkt['id'],
                'user_id'         => 1,
                'status_sebelum'  => 'selisih',
                'status_sesudah'  => 'cocok',
                'nominal_sebelum' => 10000000,
                'nominal_sesudah' => 10000000,
                'nomor_bukti_baru'=> 'BKM-2610-002',
                'catatan'         => 'Mutasi rekening koran PT Nusantara Digital terverifikasi lunas.',
                'created_at'      => '2026-10-12 10:15:00',
            ];
        }
        if ($trxNov) {
            $logs[] = [
                'transaksi_id'    => $trxNov['id'],
                'user_id'         => 1,
                'status_sebelum'  => 'tanpa_nota',
                'status_sesudah'  => 'cocok',
                'nominal_sebelum' => 6500000,
                'nominal_sesudah' => 6500000,
                'nomor_bukti_baru'=> 'BKM-2611-003',
                'catatan'         => 'Bukti transfer resmi sponsor TechExpo berhasil diunggah dan dicocokkan.',
                'created_at'      => '2026-11-07 14:20:00',
            ];
        }

        if ($logs !== []) {
            $this->db->table('log_rekonsiliasi')->insertBatch($logs);
        }
    }
}

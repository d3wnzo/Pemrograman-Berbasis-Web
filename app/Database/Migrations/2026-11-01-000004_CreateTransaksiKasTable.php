<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Metode Database Migration relasional CI4 lengkap dengan indeks sekunder, kolom soft delete deleted_at, dan 3 Foreign Key ON DELETE RESTRICT dari materi Teori P9 (Slide 12-13 PK, FK, Index), Teori P10 (Soft Delete & Rekonsiliasi), dan Praktikum P8, berfungsi menciptakan tabel pusat transaksi_kas yang menampung nominal buku vs mutasi bank sekaligus mencegah penghapusan master kategori, divisi, atau user yang telah bertransaksi.
 */
class CreateTransaksiKasTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'kode_transaksi' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'tanggal' => [
                'type' => 'DATE',
            ],
            'jenis' => [
                'type'       => 'ENUM',
                'constraint' => ['masuk', 'keluar'],
            ],
            'kategori_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'divisi_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'judul' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'deskripsi' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'nominal' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'nominal_mutasi' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'metode_pembayaran' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'Transfer Bank',
            ],
            'nomor_bukti' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'status_rekonsiliasi' => [
                'type'       => 'ENUM',
                'constraint' => ['cocok', 'selisih', 'tanpa_nota'],
                'default'    => 'cocok',
            ],
            'catatan_rekonsiliasi' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        /* Metode pendefinisian kunci indeks pencarian cepat serta relasi Foreign Key ON DELETE RESTRICT pada skema InnoDB dari materi Teori P9 (PK, FK, Index SQL) dan Praktikum P8, berfungsi mempercepat query filter tanggal/jenis/status sekaligus menjaga keutuhan integritas referensial tabel anak terhadap master. */
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_transaksi', 'uq_transaksi_kode');
        $this->forge->addKey('tanggal', false, false, 'idx_transaksi_tanggal');
        $this->forge->addKey('jenis', false, false, 'idx_transaksi_jenis');
        $this->forge->addKey('status_rekonsiliasi', false, false, 'idx_transaksi_status_rekon');

        $this->forge->addForeignKey('kategori_id', 'kategori_kas', 'id', 'CASCADE', 'RESTRICT', 'fk_transaksi_kategori');
        $this->forge->addForeignKey('divisi_id', 'divisi', 'id', 'CASCADE', 'RESTRICT', 'fk_transaksi_divisi');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_transaksi_user');

        $this->forge->createTable('transaksi_kas', true, [
            'ENGINE'  => 'InnoDB',
            'CHARSET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('transaksi_kas', true);
    }
}

<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Metode Database Migration tabel audit 1-ke-N dengan relasi ON DELETE CASCADE ke transaksi_kas dan ON DELETE RESTRICT ke users dari materi Teori P9 (Relasi Tabel) dan Teori P10 (Audit Trail DB Transaction), berfungsi membentuk tabel log_rekonsiliasi yang merekam status serta nominal sebelum-sesudah setiap aksi Cocokkan.
 */
class CreateLogRekonsiliasiTable extends Migration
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
            'transaksi_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'status_sebelum' => [
                'type'       => 'ENUM',
                'constraint' => ['cocok', 'selisih', 'tanpa_nota'],
            ],
            'status_sesudah' => [
                'type'       => 'ENUM',
                'constraint' => ['cocok', 'selisih', 'tanpa_nota'],
            ],
            'nominal_sebelum' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'nominal_sesudah' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'nomor_bukti_baru' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'catatan' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('transaksi_id', false, false, 'idx_log_transaksi');

        $this->forge->addForeignKey('transaksi_id', 'transaksi_kas', 'id', 'CASCADE', 'CASCADE', 'fk_log_transaksi');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_log_user');

        $this->forge->createTable('log_rekonsiliasi', true, [
            'ENGINE'  => 'InnoDB',
            'CHARSET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('log_rekonsiliasi', true);
    }
}

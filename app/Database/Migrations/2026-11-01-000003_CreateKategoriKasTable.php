<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Metode Database Migration CI4 dengan domain ENUM('masuk', 'keluar') dan UNIQUE constraint uq_kategori_kode dari materi Teori P9 (Slide 11-18 Domain Tipe & Normalisasi) serta Praktikum P8 (Migration CI4), berfungsi membangun tabel kategori_kas yang mengunci tipe arus dana di level skema sekaligus menyimpan warna_badge untuk grafik Dashboard.
 */
class CreateKategoriKasTable extends Migration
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
            'kode_kategori' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
            ],
            'nama_kategori' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'tipe' => [
                'type'       => 'ENUM',
                'constraint' => ['masuk', 'keluar'],
            ],
            'warna_badge' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'cyan',
            ],
            'deskripsi' => [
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
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_kategori', 'uq_kategori_kode');
        $this->forge->createTable('kategori_kas', true, [
            'ENGINE'  => 'InnoDB',
            'CHARSET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('kategori_kas', true);
    }
}

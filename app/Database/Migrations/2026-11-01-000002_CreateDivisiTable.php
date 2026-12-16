<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Metode Database Migration CI4 dengan tipe bilangan bulat BIGINT UNSIGNED dan constraint UNIQUE pada kode_divisi dari materi Teori P3 (Tipe Data Presisi Keuangan), Teori P9 (Skema Relasional MySQL), dan Praktikum P8 (Migration CI4), berfungsi membentuk tabel master divisi lengkap dengan warna_badge indikator, penanggung_jawab, dan batas anggaran_bulanan bebas galat pembulatan float.
 */
class CreateDivisiTable extends Migration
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
            'kode_divisi' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
            ],
            'nama_divisi' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'warna_badge' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'cyan',
            ],
            'penanggung_jawab' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'anggaran_bulanan' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'default'  => 0,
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
        $this->forge->addUniqueKey('kode_divisi', 'uq_divisi_kode');
        $this->forge->createTable('divisi', true, [
            'ENGINE'  => 'InnoDB',
            'CHARSET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('divisi', true);
    }
}

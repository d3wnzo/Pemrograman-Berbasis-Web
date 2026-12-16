<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Metode Database Migration CI4 ($this->forge->addField/addKey/addUniqueKey) bertipe InnoDB utf8mb4_unicode_ci dari materi Teori P9 (Slide 11-18 PK & UNIQUE Constraint), Teori P2 (Password Hash Bcrypt), dan Praktikum P8 (Migration CI4), berfungsi membentuk tabel users beserta ENUM peran ['admin', 'pengurus', 'pembina'], jabatan, serta kolom keterangan opsional.
 */
class CreateUsersTable extends Migration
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
            'nama' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'password_hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'role' => [
                'type'       => 'ENUM',
                'constraint' => ['admin', 'pengurus', 'pembina'],
                'default'    => 'admin',
            ],
            'jabatan' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'default'    => 'Admin',
            ],
            'keterangan' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
                'default'    => null,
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
        $this->forge->addUniqueKey('email', 'uq_users_email');
        $this->forge->createTable('users', true, [
            'ENGINE'  => 'InnoDB',
            'CHARSET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('users', true);
    }
}

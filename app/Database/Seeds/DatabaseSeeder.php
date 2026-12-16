<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Metode orkestrasi Seeder CodeIgniter 4 ($this->call()) dari materi Praktikum P8 (Database Seeder & CLI Spark), berfungsi menjadi titik masuk perintah php spark db:seed DatabaseSeeder untuk mengisi data awal secara konsisten melalui VelkasaSeeder.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(VelkasaSeeder::class);
    }
}

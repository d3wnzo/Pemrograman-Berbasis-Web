<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Metode Active Record & Query Builder MVC pada kelas Model ($allowedFields, $useTimestamps) dari materi Teori P9 (SQL Relasional), Teori P11 (Lapisan Model MVC), dan Praktikum P8 (Model CI4), berfungsi mengamankan mass-assignment tabel users serta menyediakan autentikasi email, statistik profil akun, dan proteksi relasi hapus akun.
 */
class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'nama',
        'email',
        'password_hash',
        'role',
        'jabatan',
        'keterangan',
    ];

    /**
     * Metode normalisasi string strtolower(trim($email)) dengan query WHERE berparameter dari materi Teori P4 (Manipulasi String) dan Teori P10 (Keamanan SQLi), berfungsi mencari baris akun berdasarkan email secara case-insensitive saat proses login.
     */
    public function findByEmail(string $email): ?array
    {
        $row = $this->where('email', strtolower(trim($email)))->first();
        return is_array($row) ? $row : null;
    }

    /**
     * Metode SQL SELECT beragregasi COUNT(t.id) dengan LEFT JOIN transaksi_kas (deleted_at IS NULL) dan GROUP BY dari materi Teori P9 (Slide 29-46 JOIN & Agregasi), berfungsi mengambil biodata profil akun aktif beserta jumlah transaksi aktif yang pernah dicatat untuk halaman /akun.
     */
    public function findProfileWithTransactionCount(int $userId): ?array
    {
        $row = $this->db->table('users u')
            ->select('u.id, u.nama, u.email, u.role, u.jabatan, u.keterangan, u.created_at, u.updated_at, COUNT(t.id) AS total_transaksi')
            ->join('transaksi_kas t', 't.user_id = u.id AND t.deleted_at IS NULL', 'left')
            ->where('u.id', $userId)
            ->groupBy('u.id')
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    /**
     * Metode SQL SELECT + LEFT JOIN + GROUP BY + ORDER BY ASC dari materi Teori P9 (Query Relasional & Agregasi), berfungsi menyusun daftar seluruh akun beserta keterangan dan total transaksi aktif pada halaman manajemen akun Admin.
     */
    public function getUsersWithTransactionCount(): array
    {
        return $this->db->table('users u')
            ->select('u.id, u.nama, u.email, u.role, u.jabatan, u.keterangan, u.created_at, COUNT(t.id) AS total_transaksi')
            ->join('transaksi_kas t', 't.user_id = u.id AND t.deleted_at IS NULL', 'left')
            ->groupBy('u.id')
            ->orderBy('u.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Metode pemeriksaan integritas referensial via COUNT(*) ke tabel anak transaksi_kas dan log_rekonsiliasi dari materi Teori P9 (Foreign Key RESTRICT) dan Teori P10 (Proteksi Hapus), berfungsi memblokir penghapusan akun non-admin yang masih memiliki riwayat transaksi atau log audit.
     */
    public function hasRelatedRecords(int $userId): bool
    {
        $trxCount = $this->db->table('transaksi_kas')
            ->where('user_id', $userId)
            ->countAllResults();
        if ($trxCount > 0) {
            return true;
        }

        $logCount = $this->db->table('log_rekonsiliasi')
            ->where('user_id', $userId)
            ->countAllResults();

        return $logCount > 0;
    }
}

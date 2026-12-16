<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Metode Middleware Role-Based Access Control (RBAC 3 peran: admin, pembina, pengurus) dengan perbandingan ketat in_array(..., true) dari materi Teori P10 (Keamanan & Kontrol Akses), Teori P2 (OOP Interface), dan Praktikum P8 (Filters CI4), berfungsi memeriksa otorisasi rute sesuai argumen role sehingga admin menguasai manajemen akun, pembina mengelola transaksi dan master data, sementara pengurus dibatasi input transaksi baru saja.
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (!$session->get('isLoggedIn')) {
            return redirect()->to('/login')
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses sistem Velkasa.');
        }

        $allowedRoles = is_array($arguments) ? $arguments : [];
        if ($allowedRoles === []) {
            return null;
        }

        $userRole = (string) ($session->get('user_role') ?? '');
        if (in_array($userRole, $allowedRoles, true)) {
            return null;
        }

        $path = trim($request->getUri()->getPath(), '/');
        [$target, $message] = $this->resolveDeniedRedirect($path, $allowedRoles);

        return redirect()->to($target)->with('error', $message);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada pemrosesan tambahan setelah controller dijalankan
    }

    /**
     * Metode pemetaan jalur URI menggunakan str_contains() dan implode()/array_map('ucfirst') dari materi Teori P4 (Manipulasi String) serta pola PRG Flashdata dari Teori P10, berfungsi menentukan halaman tujuan pengalihan dan pesan penolakan spesifik sesuai modul akun, kategori/divisi, atau buku kas ketika peran user tidak berwenang.
     *
     * @param list<string> $allowedRoles
     * @return array{0: string, 1: string}
     */
    private function resolveDeniedRedirect(string $path, array $allowedRoles): array
    {
        if (str_contains($path, 'akun')) {
            return [
                '/akun',
                'Hanya pengguna dengan peran Admin yang berwenang mengelola, menambahkan, mengubah peran, atau menghapus akun internal.',
            ];
        }

        if (str_contains($path, 'kategori') || str_contains($path, 'divisi')) {
            return [
                '/kategori',
                'Peran Pengurus hanya dapat melihat data kategori dan divisi. Penambahan, perubahan, dan penghapusan hanya tersedia untuk Admin atau Pembina.',
            ];
        }

        if (str_contains($path, 'buku-kas')) {
            return [
                '/buku-kas',
                'Peran Pengurus hanya dapat mencatat transaksi baru tanpa izin mengubah, menghapus, atau merekonsiliasi transaksi.',
            ];
        }

        $allowedLabel = implode(' atau ', array_map('ucfirst', $allowedRoles));

        return [
            '/dashboard',
            'Akses ditolak. Fitur ini hanya tersedia untuk peran ' . $allowedLabel . '.',
        ];
    }
}

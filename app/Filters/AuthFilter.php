<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Metode Middleware Interceptor (implements FilterInterface pada hook before()) berbasis Session Check dari materi Teori P10 (Session & Akses Kontrol) dan Praktikum P8 (Filters CI4), berfungsi mencegat request ke rute privat sebelum masuk Controller dan mengalihkan tamu yang belum login ke /login beserta flash error.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (!$session->get('isLoggedIn')) {
            return redirect()->to('/login')
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses sistem Velkasa.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada pemrosesan tambahan setelah controller dijalankan
    }
}

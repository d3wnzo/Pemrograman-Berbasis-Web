<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Metode MVC Controller autentikasi (AuthController extends BaseController) berbasis Session, Hashing Bcrypt, Cookie Remember Email, dan PRG Pattern dari materi Teori P2 (Password Hash/Verify), Teori P10 (Session Security & Validasi Server), Teori P11 (MVC), dan Praktikum P8, berfungsi menangani login serta logout aman tanpa fitur registrasi publik bebas.
 */
class AuthController extends BaseController
{
    public function index(): RedirectResponse
    {
        return redirect()->to('/dashboard');
    }

    /**
     * Metode tampilan halaman login dengan pra-pengisian (prefill) email dari HTTP Cookie (velkasa_remember_email) dan redirect guard session dari materi Teori P10 (Cookie & Session Control) dan Praktikum P8 (Controller View), berfungsi menampilkan form masuk atau mengalihkan pengguna yang sudah login ke /dashboard.
     */
    public function loginForm()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/dashboard');
        }

        $rememberedEmail = (string) ($this->request->getCookie('velkasa_remember_email') ?? '');

        return view('auth/login', [
            'title'           => 'Masuk — Velkasa',
            'rememberedEmail' => $rememberedEmail,
        ]);
    }

    /**
     * Metode verifikasi kredensial password_verify(), pencegahan Session Fixation via session()->regenerate(true), manajemen cookie 30 hari (->withCookies()), dan pola PRG dari materi Teori P2 (Verifikasi Hash) dan Teori P10 (Session Security & Validasi), berfungsi mengautentikasi admin/pembina/pengurus secara aman dan menyetel variabel identitas sesi.
     */
    public function attemptLogin(): RedirectResponse
    {
        $rules = [
            'email' => [
                'label' => 'Email',
                'rules' => 'required|valid_email|max_length[120]',
            ],
            'password' => [
                'label' => 'Kata Sandi',
                'rules' => 'required|min_length[6]|max_length[100]',
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()->to('/login')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $remember = $this->request->getPost('remember') !== null;

        $userModel = new UserModel();
        $user      = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            return redirect()->to('/login')
                ->withInput()
                ->with('error', 'Email atau kata sandi tidak cocok.');
        }

        // Regenerasi ID session untuk mencegah serangan Session Fixation
        session()->regenerate(true);
        session()->set([
            'isLoggedIn'   => true,
            'user_id'      => (int) $user['id'],
            'user_nama'    => (string) $user['nama'],
            'user_email'   => (string) $user['email'],
            'user_role'    => (string) $user['role'],
            'user_jabatan' => (string) $user['jabatan'],
        ]);

        $redirect = redirect()->to('/dashboard')
            ->with('success', 'Selamat datang kembali, ' . $user['nama'] . '.');

        if ($remember) {
            $redirect->setCookie('velkasa_remember_email', $email, 60 * 60 * 24 * 30);
        } else {
            $redirect->deleteCookie('velkasa_remember_email');
        }

        return $redirect->withCookies();
    }

    /**
     * Metode pembersihan kunci identitas session (session()->remove()) disertai regenerasi ID sesi baru dan redirect PRG dari materi Teori P10 (Session Lifecycle & Keamanan Logout), berfungsi mengakhiri sesi pengguna secara bersih dan mengarahkannya kembali ke /login dengan pesan sukses.
     */
    public function logout(): RedirectResponse
    {
        session()->remove([
            'isLoggedIn',
            'user_id',
            'user_nama',
            'user_email',
            'user_role',
            'user_jabatan',
        ]);
        session()->regenerate(true);

        return redirect()->to('/login')
            ->with('success', 'Anda telah keluar dari sesi Velkasa dengan aman.');
    }
}

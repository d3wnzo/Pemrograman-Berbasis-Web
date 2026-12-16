<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Metode Controller RBAC bertahap (Profil Akun Pribadi semua peran + Manajemen Akun Internal khusus Admin) dengan proteksi ulang session user_role, Bcrypt hashing, pembatasan pembuatan akun hanya Pengurus/Pembina, edit peran Pengurus-Pembina, dan pencegahan ubah/hapus akun Admin atau akun bertransaksi dari materi Teori P2 (Bcrypt), Teori P10 (RBAC, Validasi & Proteksi Hapus), dan Praktikum P8 (Controller CI4), berfungsi memisahkan halaman profil /akun dengan halaman kelola akun /akun/manajemen.
 */
class AkunController extends BaseController
{
    protected UserModel $userModel;

    /**
     * Metode OOP Constructor (__construct()) menginstansiasi UserModel dari materi Teori P2 dan Teori P11 (MVC), berfungsi menyediakan query profil, daftar akun, serta pengecekan relasi transaksi bagi controller Akun.
     */
    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    /**
     * Metode tampilan halaman profil pribadi berdasarkan user_id dari session aktif beserta penanda $isAdmin dari materi Teori P10 (Session RBAC) dan Teori P11 (MVC Controller), berfungsi menampilkan biodata, total transaksi dicatat, form keterangan akun sendiri, serta tombol menuju Manajemen Akun khusus untuk Admin.
     */
    public function index(): string
    {
        $userId  = (int) session()->get('user_id');
        $isAdmin = session()->get('user_role') === 'admin';
        $profile = $userId > 0 ? $this->userModel->findProfileWithTransactionCount($userId) : null;

        if ($profile === null) {
            $profile = [
                'id'              => $userId,
                'nama'            => (string) (session()->get('user_nama') ?? 'Pengguna'),
                'email'           => (string) (session()->get('user_email') ?? '-'),
                'role'            => (string) (session()->get('user_role') ?? 'pengurus'),
                'jabatan'         => (string) (session()->get('user_jabatan') ?? 'Pengurus'),
                'keterangan'      => null,
                'created_at'      => '',
                'total_transaksi' => 0,
            ];
        }

        return view('akun/index', [
            'title'      => 'Profil Akun | Velkasa',
            'activeMenu' => 'akun',
            'profile'    => $profile,
            'isAdmin'    => $isAdmin,
        ]);
    }

    /**
     * Metode pembaruan kolom keterangan akun milik pengguna aktif sendiri dengan mengambil user_id langsung dari session server, validasi max_length[500], dan PRG Redirect dari materi Teori P10 (Validasi Input, Session Authorization, PRG) serta Praktikum P8, berfungsi mencegah manipulasi parameter POST untuk menimpa keterangan akun milik pengguna lain.
     */
    public function updateKeterangan(): RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $user   = $userId > 0 ? $this->userModel->find($userId) : null;

        if (!$user) {
            return redirect()->to('/akun')
                ->with('error', 'Data akun aktif tidak ditemukan.');
        }

        $rules = [
            'keterangan' => [
                'label' => 'Keterangan Akun',
                'rules' => 'permit_empty|max_length[500]',
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()->to('/akun')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $keterangan = trim((string) $this->request->getPost('keterangan'));
        $this->userModel->update($userId, [
            'keterangan' => $keterangan !== '' ? $keterangan : null,
        ]);

        return redirect()->to('/akun')
            ->with('success', $keterangan !== '' ? 'Keterangan akun Anda berhasil disimpan.' : 'Keterangan akun Anda berhasil dikosongkan.');
    }

    /**
     * Metode double-layer authorization guard (memeriksa ulang user_role === 'admin' di samping RoleFilter) dari materi Teori P10 (Kontrol Akses RBAC) dan Praktikum P8, berfungsi menampilkan halaman /akun/manajemen berisi daftar akun, kontrol ubah peran Pengurus/Pembina, dan form tambah akun khusus Pengurus/Pembina hanya untuk Admin.
     */
    public function manage(): string|RedirectResponse
    {
        if (session()->get('user_role') !== 'admin') {
            return redirect()->to('/akun')
                ->with('error', 'Hanya pengguna dengan peran Admin yang berwenang mengakses manajemen akun.');
        }

        return view('akun/manage', [
            'title'      => 'Manajemen Akun | Velkasa',
            'activeMenu' => 'akun',
            'users'      => $this->userModel->getUsersWithTransactionCount(),
        ]);
    }

    /**
     * Metode CRUD Create Akun Internal oleh Admin dengan validasi is_unique email, in_list[pengurus,pembina] (mengunci jumlah akun Admin tetap), matches[password], hashing PASSWORD_BCRYPT, dan pola PRG dari materi Teori P2 (Bcrypt), Teori P10 (RBAC & PRG), dan Praktikum P8 (Validation Rules), berfungsi membuat akun Pengurus atau Pembina baru dari halaman manajemen akun.
     */
    public function store(): RedirectResponse
    {
        if (session()->get('user_role') !== 'admin') {
            return redirect()->to('/akun')
                ->with('error', 'Hanya pengguna dengan peran Admin yang berwenang menambahkan akun internal.');
        }

        $rules = [
            'nama' => [
                'label' => 'Nama Lengkap',
                'rules' => 'required|min_length[3]|max_length[100]',
            ],
            'email' => [
                'label' => 'Email',
                'rules' => 'required|valid_email|max_length[120]|is_unique[users.email]',
                'errors' => [
                    'is_unique' => 'Alamat email sudah terdaftar pada sistem Velkasa.',
                ],
            ],
            'jabatan' => [
                'label' => 'Jabatan',
                'rules' => 'required|min_length[3]|max_length[80]',
            ],
            'role' => [
                'label'  => 'Peran Akses',
                'rules'  => 'required|in_list[pengurus,pembina]',
                'errors' => [
                    'in_list' => 'Admin hanya dapat membuat akun dengan peran Pengurus atau Pembina.',
                ],
            ],
            'password' => [
                'label' => 'Kata Sandi',
                'rules' => 'required|min_length[6]|max_length[100]',
            ],
            'password_confirm' => [
                'label' => 'Konfirmasi Kata Sandi',
                'rules' => 'required|matches[password]',
                'errors' => [
                    'matches' => 'Konfirmasi kata sandi harus cocok dengan kata sandi.',
                ],
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()->to('/akun/manajemen')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $nama  = trim((string) $this->request->getPost('nama'));
        $email = strtolower(trim((string) $this->request->getPost('email')));

        $this->userModel->insert([
            'nama'          => $nama,
            'email'         => $email,
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT),
            'role'          => (string) $this->request->getPost('role'),
            'jabatan'       => trim((string) $this->request->getPost('jabatan')),
        ]);

        return redirect()->to('/akun/manajemen')
            ->with('success', 'Akun baru atas nama ' . $nama . ' (' . $email . ') berhasil dibuat.');
    }

    /**
     * Metode CRUD Update Peran & Jabatan Akun khusus Admin dengan penjagaan target !== 'admin' dan validasi ketat in_list[pengurus,pembina] serta panjang jabatan disertai PRG Redirect dari materi Teori P10 (RBAC Authorization & Validasi Server) serta Praktikum P8 (Controller Update), berfungsi mengizinkan Admin mengubah peran akun (Pengurus <-> Pembina) beserta jabatannya tanpa mengubah akun Admin tetap.
     */
    public function updateRole(int $id): RedirectResponse
    {
        if (session()->get('user_role') !== 'admin') {
            return redirect()->to('/akun')
                ->with('error', 'Hanya pengguna dengan peran Admin yang berwenang mengubah peran dan jabatan akun internal.');
        }

        $target = $this->userModel->find($id);
        if (!$target) {
            return redirect()->to('/akun/manajemen')
                ->with('error', 'Akun pengguna tidak ditemukan.');
        }

        if ((string) $target['role'] === 'admin') {
            return redirect()->to('/akun/manajemen')
                ->with('error', 'Peran dan jabatan akun Admin tetap tidak dapat diubah dari menu ini.');
        }

        $hasJabatanPost = $this->request->getPost('jabatan') !== null;

        $rules = [
            'role' => [
                'label'  => 'Peran Akses',
                'rules'  => 'required|in_list[pengurus,pembina]',
                'errors' => [
                    'in_list' => 'Peran akun hanya dapat diubah antara Pengurus dan Pembina.',
                ],
            ],
        ];

        if ($hasJabatanPost) {
            $rules['jabatan'] = [
                'label' => 'Jabatan',
                'rules' => 'required|min_length[3]|max_length[80]',
            ];
        }

        if (!$this->validate($rules)) {
            return redirect()->to('/akun/manajemen')
                ->with('errors', $this->validator->getErrors());
        }

        $oldRole    = (string) $target['role'];
        $newRole    = (string) $this->request->getPost('role');
        $oldJabatan = (string) $target['jabatan'];
        $newJabatan = $hasJabatanPost ? trim((string) $this->request->getPost('jabatan')) : $oldJabatan;

        if ($oldRole === $newRole && $oldJabatan === $newJabatan) {
            return redirect()->to('/akun/manajemen')
                ->with('success', 'Peran dan jabatan akun "' . $target['nama'] . '" tidak mengalami perubahan.');
        }

        $this->userModel->update($id, [
            'role'    => $newRole,
            'jabatan' => $newJabatan,
        ]);

        return redirect()->to('/akun/manajemen')
            ->with('success', 'Akun "' . $target['nama'] . '" berhasil diperbarui (Peran: ' . ucfirst($newRole) . ', Jabatan: ' . $newJabatan . ').');
    }

    /**
     * Metode CRUD Delete Akun khusus Admin dengan perlindungan ganda melarang penghapusan sesama peran 'admin' maupun akun berelasi (hasRelatedRecords()) disertai PRG Redirect dari materi Teori P9 (FK RESTRICT) dan Teori P10 (RBAC & Proteksi Hapus), berfungsi mengizinkan Admin menghapus hanya akun Pengurus atau Pembina yang belum memiliki riwayat transaksi atau log audit.
     */
    public function delete(int $id): RedirectResponse
    {
        if (session()->get('user_role') !== 'admin') {
            return redirect()->to('/akun')
                ->with('error', 'Hanya pengguna dengan peran Admin yang berwenang menghapus akun internal.');
        }

        $target = $this->userModel->find($id);
        if (!$target) {
            return redirect()->to('/akun/manajemen')
                ->with('error', 'Akun pengguna tidak ditemukan.');
        }

        if ((string) $target['role'] === 'admin') {
            return redirect()->to('/akun/manajemen')
                ->with('error', 'Akun dengan peran Admin tidak dapat dihapus.');
        }

        if ($this->userModel->hasRelatedRecords($id)) {
            return redirect()->to('/akun/manajemen')
                ->with('error', 'Akun "' . $target['nama'] . '" tidak dapat dihapus karena masih memiliki riwayat transaksi atau log rekonsiliasi terkait.');
        }

        $this->userModel->delete($id);

        return redirect()->to('/akun/manajemen')
            ->with('success', 'Akun "' . $target['nama'] . '" (' . $target['email'] . ') berhasil dihapus.');
    }
}

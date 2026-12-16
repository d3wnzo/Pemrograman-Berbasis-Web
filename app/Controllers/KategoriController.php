<?php

namespace App\Controllers;

use App\Models\DivisiModel;
use App\Models\KategoriKasModel;
use App\Models\TransaksiKasModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Metode Controller CRUD Master Data berproteksi Foreign Key dan RBAC (khusus Admin & Pembina untuk ubah/tambah/hapus) dari materi Teori P9 (Relasi & Agregasi), Teori P10 (CRUD, Proteksi Hapus, PRG), dan Praktikum P8 (Validation Rules), berfungsi menampilkan serta mengelola kategori kas beserta divisi lengkap dengan warna indikator dan batas anggaran bulanan.
 */
class KategoriController extends BaseController
{
    protected KategoriKasModel $kategoriModel;
    protected DivisiModel $divisiModel;
    protected TransaksiKasModel $transaksiModel;

    /**
     * Metode OOP Constructor (__construct()) menginstansiasi KategoriKasModel, DivisiModel, dan TransaksiKasModel dari materi Teori P2 dan Teori P11 (MVC), berfungsi menyiapkan ketiga Model untuk operasi baca statistik dan CRUD kategori/divisi.
     */
    public function __construct()
    {
        $this->kategoriModel  = new KategoriKasModel();
        $this->divisiModel    = new DivisiModel();
        $this->transaksiModel = new TransaksiKasModel();
    }

    /**
     * Metode pembacaan filter GET bulan tervalidasi terhadap daftar bulan tersedia lalu meneruskan hasil agregasi kategori & realisasi batas anggaran divisi ke View dari materi Teori P9 (Agregasi SQL) dan Praktikum P8 (Controller View), berfungsi menampilkan halaman master kategori & monitoring anggaran divisi bagi seluruh pengguna login.
     */
    public function index(): string
    {
        $availableMonths = $this->transaksiModel->getAvailableMonths();
        $bulan           = (string) ($this->request->getGet('bulan') ?? '2026-11');
        if ($bulan !== 'semua' && !in_array($bulan, $availableMonths, true)) {
            $bulan = '2026-11';
        }

        $filterBulan = $bulan === 'semua' ? null : $bulan;

        return view('kategori/index', [
            'title'           => 'Kategori & Divisi — Velkasa',
            'activeMenu'      => 'kategori',
            'bulan'           => $bulan,
            'availableMonths' => $availableMonths,
            'kategoriStats'   => $this->kategoriModel->getKategoriWithStats($filterBulan),
            'divisiStats'     => $this->divisiModel->getDivisiWithRealisasi($filterBulan ?? '2026-11'),
        ]);
    }

    /**
     * Metode CRUD Create Kategori dengan validasi CI4 (in_list warna indikator & tipe kas), pembangkitan kode unik via DO-WHILE generateNextKode(), dan pola PRG dari materi Teori P6, Teori P10, serta Praktikum P8, berfungsi menyimpan kategori pemasukan/pengeluaran baru oleh Admin atau Pembina.
     */
    public function store(): RedirectResponse
    {
        $rules = [
            'nama_kategori' => [
                'label' => 'Nama Kategori',
                'rules' => 'required|min_length[3]|max_length[80]',
            ],
            'tipe' => [
                'label' => 'Tipe Kategori',
                'rules' => 'required|in_list[masuk,keluar]',
            ],
            'warna_badge' => [
                'label' => 'Warna Indikator',
                'rules' => 'required|in_list[cyan,emerald,indigo,amber,rose]',
            ],
            'deskripsi' => [
                'label' => 'Deskripsi',
                'rules' => 'permit_empty|max_length[255]',
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()->to('/kategori')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $tipe = (string) $this->request->getPost('tipe');
        $kode = $this->kategoriModel->generateNextKode($tipe);

        $this->kategoriModel->insert([
            'kode_kategori' => $kode,
            'nama_kategori' => trim((string) $this->request->getPost('nama_kategori')),
            'tipe'          => $tipe,
            'warna_badge'   => (string) $this->request->getPost('warna_badge'),
            'deskripsi'     => trim((string) $this->request->getPost('deskripsi')),
        ]);

        return redirect()->to('/kategori')
            ->with('success', 'Kategori baru "' . $this->request->getPost('nama_kategori') . '" (' . $kode . ') berhasil ditambahkan.');
    }

    /**
     * Metode CRUD Update Kategori memakai validasi nama, warna indikator, dan deskripsi via POST + redirect PRG dari materi Teori P10 dan Praktikum P8, berfungsi memperbarui data kategori kas oleh Admin atau Pembina.
     */
    public function update(int $id): RedirectResponse
    {
        $existing = $this->kategoriModel->find($id);
        if (!$existing) {
            return redirect()->to('/kategori')->with('error', 'Kategori tidak ditemukan.');
        }

        $rules = [
            'nama_kategori' => [
                'label' => 'Nama Kategori',
                'rules' => 'required|min_length[3]|max_length[80]',
            ],
            'warna_badge' => [
                'label' => 'Warna Indikator',
                'rules' => 'required|in_list[cyan,emerald,indigo,amber,rose]',
            ],
            'deskripsi' => [
                'label' => 'Deskripsi',
                'rules' => 'permit_empty|max_length[255]',
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()->to('/kategori')
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $this->kategoriModel->update($id, [
            'nama_kategori' => trim((string) $this->request->getPost('nama_kategori')),
            'warna_badge'   => (string) $this->request->getPost('warna_badge'),
            'deskripsi'     => trim((string) $this->request->getPost('deskripsi')),
        ]);

        return redirect()->to('/kategori')
            ->with('success', 'Kategori ' . $existing['kode_kategori'] . ' berhasil diperbarui.');
    }

    /**
     * Metode CRUD Delete berproteksi integritas relasi (isUsedInTransactions()) via POST + PRG dari materi Teori P9 (FK RESTRICT) dan Teori P10 (Proteksi Hapus), berfungsi menghapus kategori kosong atau menolaknya secara aman bila sudah terikat transaksi.
     */
    public function delete(int $id): RedirectResponse
    {
        $existing = $this->kategoriModel->find($id);
        if (!$existing) {
            return redirect()->to('/kategori')->with('error', 'Kategori tidak ditemukan.');
        }

        if ($this->kategoriModel->isUsedInTransactions($id)) {
            return redirect()->to('/kategori')
                ->with('error', 'Kategori "' . $existing['nama_kategori'] . '" tidak dapat dihapus karena masih memiliki riwayat transaksi terkait.');
        }

        $this->kategoriModel->delete($id);

        return redirect()->to('/kategori')
            ->with('success', 'Kategori "' . $existing['nama_kategori'] . '" berhasil dihapus.');
    }

    /**
     * Metode CRUD Create Divisi dengan validasi terpusat (divisiValidationRules()), pengecekan kode divisi duplikat (isDuplicateKodeDivisi()), dan PRG dari materi Teori P10 dan Praktikum P8, berfungsi menambahkan divisi baru beserta warna indikator dan batas anggaran bulanan oleh Admin atau Pembina.
     */
    public function storeDivisi(): RedirectResponse
    {
        if (!$this->validate($this->divisiValidationRules())) {
            return redirect()->to('/kategori')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $payload = $this->extractDivisiPayload();
        if ($this->isDuplicateKodeDivisi($payload['kode_divisi'])) {
            return redirect()->to('/kategori')
                ->withInput()
                ->with('error', 'Kode divisi "' . $payload['kode_divisi'] . '" sudah terdaftar.');
        }

        $this->divisiModel->insert($payload);

        return redirect()->to('/kategori')
            ->with('success', 'Divisi baru "' . $payload['nama_divisi'] . '" (' . $payload['kode_divisi'] . ') berhasil ditambahkan.');
    }

    /**
     * Metode CRUD Update Divisi dengan validasi batas anggaran, warna indikator, serta pengecekan duplikasi kode sambil mengabaikan ID sendiri ($ignoreId) dari materi Teori P10 dan Praktikum P8, berfungsi menyimpan perubahan data divisi oleh Admin atau Pembina.
     */
    public function updateDivisi(int $id): RedirectResponse
    {
        $existing = $this->divisiModel->find($id);
        if (!$existing) {
            return redirect()->to('/kategori')->with('error', 'Divisi tidak ditemukan.');
        }

        if (!$this->validate($this->divisiValidationRules())) {
            return redirect()->to('/kategori')
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $payload = $this->extractDivisiPayload();
        if ($this->isDuplicateKodeDivisi($payload['kode_divisi'], $id)) {
            return redirect()->to('/kategori')
                ->with('error', 'Kode divisi "' . $payload['kode_divisi'] . '" sudah digunakan oleh divisi lain.');
        }

        $this->divisiModel->update($id, $payload);

        return redirect()->to('/kategori')
            ->with('success', 'Divisi ' . $payload['kode_divisi'] . ' berhasil diperbarui.');
    }

    /**
     * Metode CRUD Delete Divisi berproteksi Foreign Key memakai isUsedInTransactions() dan PRG dari materi Teori P9 (FK RESTRICT) dan Teori P10, berfungsi memblokir penghapusan divisi yang sudah bertransaksi dan mengizinkannya jika masih bersih.
     */
    public function deleteDivisi(int $id): RedirectResponse
    {
        $existing = $this->divisiModel->find($id);
        if (!$existing) {
            return redirect()->to('/kategori')->with('error', 'Divisi tidak ditemukan.');
        }

        if ($this->divisiModel->isUsedInTransactions($id)) {
            return redirect()->to('/kategori')
                ->with('error', 'Divisi "' . $existing['nama_divisi'] . '" tidak dapat dihapus karena masih memiliki riwayat transaksi terkait.');
        }

        $this->divisiModel->delete($id);

        return redirect()->to('/kategori')
            ->with('success', 'Divisi "' . $existing['nama_divisi'] . '" berhasil dihapus.');
    }

    /**
     * Metode encapsulation aturan validasi input divisi (alpha_dash kode_divisi, in_list warna indikator, is_natural batas anggaran bulanan) dari materi Teori P2 (Private Helper) dan Praktikum P8 (Validation Rules CI4), berfungsi memusatkan aturan validasi agar dipakai konsisten oleh storeDivisi() dan updateDivisi().
     */
    private function divisiValidationRules(): array
    {
        return [
            'kode_divisi' => [
                'label' => 'Kode Divisi',
                'rules' => 'required|min_length[2]|max_length[15]|alpha_dash',
            ],
            'nama_divisi' => [
                'label' => 'Nama Divisi',
                'rules' => 'required|min_length[3]|max_length[80]',
            ],
            'warna_badge' => [
                'label' => 'Warna Indikator',
                'rules' => 'required|in_list[cyan,emerald,indigo,amber,rose]',
            ],
            'penanggung_jawab' => [
                'label' => 'Penanggung Jawab',
                'rules' => 'permit_empty|max_length[100]',
            ],
            'anggaran_bulanan' => [
                'label' => 'Batas Anggaran Bulanan',
                'rules' => 'required|is_natural',
            ],
        ];
    }

    /**
     * Metode ekstraksi dan normalisasi payload POST (strtoupper(trim()) untuk kode_divisi, casting int anggaran_bulanan, null handling penanggung_jawab) dari materi Teori P3 (Casting & Tipe Data) dan Teori P4 (Manipulasi String), berfungsi menyiapkan array bersih sebelum insert/update ke DivisiModel.
     *
     * @return array{kode_divisi: string, nama_divisi: string, warna_badge: string, penanggung_jawab: ?string, anggaran_bulanan: int}
     */
    private function extractDivisiPayload(): array
    {
        $pj = trim((string) $this->request->getPost('penanggung_jawab'));

        return [
            'kode_divisi'      => strtoupper(trim((string) $this->request->getPost('kode_divisi'))),
            'nama_divisi'      => trim((string) $this->request->getPost('nama_divisi')),
            'warna_badge'      => (string) $this->request->getPost('warna_badge'),
            'penanggung_jawab' => $pj !== '' ? $pj : null,
            'anggaran_bulanan' => (int) $this->request->getPost('anggaran_bulanan'),
        ];
    }

    /**
     * Metode Query Builder pengecekan keunikan kode divisi memakai countAllResults() > 0 dengan pengecualian ID opsional ($ignoreId) dari materi Teori P9 (WHERE !=) dan Teori P10 (Validasi Unik), berfungsi mencegah bentrokan kode divisi kembar saat penambahan maupun penyuntingan data.
     */
    private function isDuplicateKodeDivisi(string $kode, ?int $ignoreId = null): bool
    {
        $builder = $this->divisiModel->where('kode_divisi', $kode);
        if ($ignoreId !== null) {
            $builder->where('id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }
}

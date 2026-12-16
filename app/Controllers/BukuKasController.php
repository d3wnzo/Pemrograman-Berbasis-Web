<?php

namespace App\Controllers;

use App\Models\DivisiModel;
use App\Models\KategoriKasModel;
use App\Models\TransaksiKasModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Metode MVC Resource Controller CRUD terintegrasi DB Transaction, Search GET, Pagination, Soft Delete, dan Validasi Server CI4 dari materi Teori P2 (OOP Constructor), Teori P10 (CRUD, PRG, Pagination, Transaction), Teori P11 (MVC), dan Praktikum P8 (Controller Validation), berfungsi menangani pencatatan, pencarian, perubahan, pengarsipan lembut, serta rekonsiliasi kas sesuai batas akses RBAC.
 */
class BukuKasController extends BaseController
{
    protected TransaksiKasModel $transaksiModel;
    protected KategoriKasModel $kategoriModel;
    protected DivisiModel $divisiModel;

    /**
     * Metode OOP Constructor (__construct()) inisialisasi 3 objek Model (TransaksiKasModel, KategoriKasModel, DivisiModel) dari materi Teori P2 (OOP Constructor & Instansiasi Objek) dan Teori P11 (MVC), berfungsi menyiapkan dependensi Model agar siap digunakan oleh semua method di controller Buku Kas.
     */
    public function __construct()
    {
        $this->transaksiModel = new TransaksiKasModel();
        $this->kategoriModel  = new KategoriKasModel();
        $this->divisiModel    = new DivisiModel();
    }

    /**
     * Metode HTTP GET Search & Filter Multi-Kriteria disertai CI4 Pagination (paginate(10, 'kas')) dan akumulator loop foreach() dari materi Teori P5/P7 (foreach), Teori P10 (Search GET + Pagination), dan Praktikum P8, berfungsi menampilkan daftar transaksi terfilter per 10 baris sekaligus menghitung ringkasan total masuk, keluar, dan transaksi perlu rekonsiliasi.
     */
    public function index(): string
    {
        $filters = [
            'q'           => trim((string) ($this->request->getGet('q') ?? '')),
            'jenis'       => (string) ($this->request->getGet('jenis') ?? ''),
            'status'      => (string) ($this->request->getGet('status') ?? ''),
            'kategori_id' => (string) ($this->request->getGet('kategori_id') ?? ''),
            'divisi_id'   => (string) ($this->request->getGet('divisi_id') ?? ''),
            'bulan'       => (string) ($this->request->getGet('bulan') ?? ''),
        ];

        $queryModel = $this->transaksiModel->buildFilteredModel($filters);
        $transaksi  = $queryModel->paginate(10, 'kas');
        $pager      = $this->transaksiModel->pager;

        // Ringkasan sesuai filter aktif agar pengguna langsung melihat total hasil pencarian/filter
        $summaryBuilder = new TransaksiKasModel();
        $summaryRows    = $summaryBuilder->buildFilteredModel($filters)->findAll();
        $totalMasuk     = 0;
        $totalKeluar    = 0;
        $perluRekon     = 0;

        foreach ($summaryRows as $row) {
            if ($row['jenis'] === 'masuk') {
                $totalMasuk += (int) $row['nominal'];
            } else {
                $totalKeluar += (int) $row['nominal'];
            }
            if ($row['status_rekonsiliasi'] !== 'cocok') {
                $perluRekon++;
            }
        }

        return view('buku_kas/index', [
            'title'           => 'Buku Kas Organisasi — Velkasa',
            'activeMenu'      => 'buku-kas',
            'filters'         => $filters,
            'transaksi'       => $transaksi,
            'pager'           => $pager,
            'totalFiltered'   => count($summaryRows),
            'totalMasuk'      => $totalMasuk,
            'totalKeluar'     => $totalKeluar,
            'perluRekon'      => $perluRekon,
            'availableMonths' => $this->transaksiModel->getAvailableMonths(),
            'kategoriList'    => $this->kategoriModel->orderBy('tipe', 'ASC')->orderBy('nama_kategori', 'ASC')->findAll(),
            'divisiList'      => $this->divisiModel->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    /**
     * Metode pemuatan form pembuatan transaksi baru dengan nilai awal jenis dari GET ($this->request->getGet('jenis')) dan pembangkitan kandidat kode otomatis DO-WHILE Model dari materi Teori P6 & Praktikum P8 (Controller Form), berfungsi menyiapkan kode transaksi siap pakai serta daftar kategori/divisi ke view buku_kas/form.
     */
    public function create(): string
    {
        $defaultJenis = (string) ($this->request->getGet('jenis') ?? 'masuk');
        if (!in_array($defaultJenis, ['masuk', 'keluar'], true)) {
            $defaultJenis = 'masuk';
        }

        $defaultTanggal = '2026-11-30';

        return view('buku_kas/form', [
            'title'        => 'Catat Transaksi Baru — Velkasa',
            'activeMenu'   => 'buku-kas',
            'mode'         => 'create',
            'transaksi'    => [
                'kode_transaksi'       => $this->transaksiModel->generateNextKode($defaultTanggal),
                'tanggal'              => $defaultTanggal,
                'jenis'                => $defaultJenis,
                'kategori_id'          => '',
                'divisi_id'            => '',
                'judul'                => '',
                'deskripsi'            => '',
                'nominal'              => '',
                'nominal_mutasi'       => '',
                'metode_pembayaran'    => 'Transfer Bank',
                'nomor_bukti'          => '',
                'status_rekonsiliasi'  => 'cocok',
                'catatan_rekonsiliasi' => '',
            ],
            'kategoriList' => $this->kategoriModel->orderBy('tipe', 'ASC')->orderBy('nama_kategori', 'ASC')->findAll(),
            'divisiList'   => $this->divisiModel->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    /**
     * Metode CRUD Create memakai POST Validation Rules CI4, validasi relasi tipe kategori-jenis, penjagaan nomor_bukti status 'cocok', insert ke Model, serta pola PRG (redirect()->to('/buku-kas')->with('success', ...)) dari materi Teori P10 (CRUD POST + PRG + Flashdata) dan Praktikum P8 (Validation Rules), berfungsi menyimpan transaksi baru secara aman bagi Pengurus, Pembina, dan Admin.
     */
    public function store(): RedirectResponse
    {
        $rules = $this->validationRules();
        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $jenis      = (string) $this->request->getPost('jenis');
        $kategoriId = (int) $this->request->getPost('kategori_id');
        $divisiId   = (int) $this->request->getPost('divisi_id');

        $kategori = $this->kategoriModel->find($kategoriId);
        $divisi   = $this->divisiModel->find($divisiId);

        if (!$kategori || !$divisi) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Kategori atau divisi yang dipilih tidak valid.');
        }

        if ($kategori['tipe'] !== $jenis) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Kategori "' . $kategori['nama_kategori'] . '" hanya berlaku untuk transaksi ' . $kategori['tipe'] . '.');
        }

        $tanggal       = (string) $this->request->getPost('tanggal');
        $nominal       = (int) $this->request->getPost('nominal');
        $nominalMutasi = trim((string) $this->request->getPost('nominal_mutasi'));
        $status        = (string) $this->request->getPost('status_rekonsiliasi');
        $nomorBukti    = trim((string) $this->request->getPost('nomor_bukti'));

        if ($status === 'tanpa_nota') {
            $nomorBukti = '';
        } elseif ($status === 'cocok' && $nomorBukti === '') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Transaksi berstatus Cocok wajib memiliki nomor bukti/nota.');
        }

        $mutasiInt = $nominalMutasi !== '' ? (int) $nominalMutasi : $nominal;
        if ($mutasiInt !== $nominal && $status === 'cocok') {
            $status = 'selisih';
        }

        $kodeBaru = $this->transaksiModel->generateNextKode($tanggal);

        $this->transaksiModel->insert([
            'kode_transaksi'       => $kodeBaru,
            'tanggal'              => $tanggal,
            'jenis'                => $jenis,
            'kategori_id'          => $kategoriId,
            'divisi_id'            => $divisiId,
            'user_id'              => (int) session()->get('user_id'),
            'judul'                => trim((string) $this->request->getPost('judul')),
            'deskripsi'            => trim((string) $this->request->getPost('deskripsi')),
            'nominal'              => $nominal,
            'nominal_mutasi'       => $mutasiInt,
            'metode_pembayaran'    => trim((string) $this->request->getPost('metode_pembayaran')),
            'nomor_bukti'          => $nomorBukti !== '' ? $nomorBukti : null,
            'status_rekonsiliasi'  => $status,
            'catatan_rekonsiliasi' => trim((string) $this->request->getPost('catatan_rekonsiliasi')),
        ]);

        return redirect()->to('/buku-kas')
            ->with('success', 'Transaksi ' . $kodeBaru . ' berhasil disimpan ke Buku Kas.');
    }

    /**
     * Metode pencarian baris transaksi via $this->transaksiModel->find($id) untuk form ubah (dibatasi role:admin,pembina di Routes) dari materi Teori P10 (CRUD Edit View) dan Praktikum P8, berfungsi mengisi nilai transaksi lama ke buku_kas/form mode 'edit' atau mengalihkan dengan flash error bila ID tidak ditemukan.
     */
    public function edit(int $id)
    {
        $trx = $this->transaksiModel->find($id);
        if (!$trx) {
            return redirect()->to('/buku-kas')
                ->with('error', 'Data transaksi tidak ditemukan atau sudah diarsipkan.');
        }

        return view('buku_kas/form', [
            'title'        => 'Ubah Transaksi ' . $trx['kode_transaksi'] . ' — Velkasa',
            'activeMenu'   => 'buku-kas',
            'mode'         => 'edit',
            'transaksi'    => $trx,
            'kategoriList' => $this->kategoriModel->orderBy('tipe', 'ASC')->orderBy('nama_kategori', 'ASC')->findAll(),
            'divisiList'   => $this->divisiModel->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    /**
     * Metode CRUD Update memakai POST Validation Rules CI4, pengecekan kecocokan kategori-jenis, pembaruan baris via Model->update(), dan pola PRG Redirect dari materi Teori P10 (CRUD Update + PRG + Validasi Server) dan Praktikum P8, berfungsi menyimpan revisi transaksi kas yang hanya boleh dilakukan oleh Admin atau Pembina.
     */
    public function update(int $id): RedirectResponse
    {
        $existing = $this->transaksiModel->find($id);
        if (!$existing) {
            return redirect()->to('/buku-kas')
                ->with('error', 'Transaksi tidak ditemukan.');
        }

        $rules = $this->validationRules();
        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $jenis      = (string) $this->request->getPost('jenis');
        $kategoriId = (int) $this->request->getPost('kategori_id');
        $divisiId   = (int) $this->request->getPost('divisi_id');

        $kategori = $this->kategoriModel->find($kategoriId);
        $divisi   = $this->divisiModel->find($divisiId);

        if (!$kategori || !$divisi) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Kategori atau divisi tidak ditemukan.');
        }

        if ($kategori['tipe'] !== $jenis) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Kategori "' . $kategori['nama_kategori'] . '" hanya berlaku untuk jenis kas ' . $kategori['tipe'] . '.');
        }

        $nominal       = (int) $this->request->getPost('nominal');
        $nominalMutasi = trim((string) $this->request->getPost('nominal_mutasi'));
        $status        = (string) $this->request->getPost('status_rekonsiliasi');
        $nomorBukti    = trim((string) $this->request->getPost('nomor_bukti'));

        if ($status === 'tanpa_nota') {
            $nomorBukti = '';
        } elseif ($status === 'cocok' && $nomorBukti === '') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Status Cocok wajib menyertakan nomor bukti transaksi.');
        }

        $mutasiInt = $nominalMutasi !== '' ? (int) $nominalMutasi : $nominal;
        if ($mutasiInt !== $nominal && $status === 'cocok') {
            $status = 'selisih';
        }

        $this->transaksiModel->update($id, [
            'tanggal'              => (string) $this->request->getPost('tanggal'),
            'jenis'                => $jenis,
            'kategori_id'          => $kategoriId,
            'divisi_id'            => $divisiId,
            'judul'                => trim((string) $this->request->getPost('judul')),
            'deskripsi'            => trim((string) $this->request->getPost('deskripsi')),
            'nominal'              => $nominal,
            'nominal_mutasi'       => $mutasiInt,
            'metode_pembayaran'    => trim((string) $this->request->getPost('metode_pembayaran')),
            'nomor_bukti'          => $nomorBukti !== '' ? $nomorBukti : null,
            'status_rekonsiliasi'  => $status,
            'catatan_rekonsiliasi' => trim((string) $this->request->getPost('catatan_rekonsiliasi')),
        ]);

        return redirect()->to('/buku-kas')
            ->with('success', 'Perubahan pada transaksi ' . $existing['kode_transaksi'] . ' berhasil diperbarui.');
    }

    /**
     * Metode Soft Delete CI4 ($this->transaksiModel->delete($id) mengisi kolom deleted_at) via POST dengan redirect PRG dari materi Teori P10 (CRUD Soft Delete & Audit Integrity) dan Praktikum P8, berfungsi mengarsipkan transaksi kas oleh Admin/Pembina tanpa menghapus histori audit dari database.
     */
    public function delete(int $id): RedirectResponse
    {
        $existing = $this->transaksiModel->find($id);
        if (!$existing) {
            return redirect()->to('/buku-kas')
                ->with('error', 'Transaksi tidak ditemukan atau sudah dihapus.');
        }

        // Soft Delete menjaga integritas histori audit organisasi (Teori Pertemuan 10 & Praktikum P8)
        $this->transaksiModel->delete($id);

        return redirect()->to('/buku-kas')
            ->with('success', 'Transaksi ' . $existing['kode_transaksi'] . ' berhasil diarsipkan (Soft Delete).');
    }

    /**
     * Metode proses rekonsiliasi ("Cocokkan") via POST yang memvalidasi nominal mutasi/catatan lalu memanggil reconcileAtomic() (BEGIN/COMMIT/ROLLBACK) dan PRG Redirect dari materi Teori P10 (DB Transaction & PRG) serta Praktikum P8, berfungsi menyelaraskan nominal kas terhadap mutasi bank dan mencatat jejak auditnya khusus oleh Admin/Pembina.
     */
    public function reconcile(int $id): RedirectResponse
    {
        $existing = $this->transaksiModel->find($id);
        if (!$existing) {
            return redirect()->back()->with('error', 'Transaksi yang akan direkonsiliasi tidak ditemukan.');
        }

        $rules = [
            'nominal_mutasi' => [
                'label' => 'Nominal Mutasi Bank/Nota',
                'rules' => 'required|is_natural_no_zero',
            ],
            'status_sesudah' => [
                'label' => 'Status Akhir',
                'rules' => 'required|in_list[cocok,selisih,tanpa_nota]',
            ],
            'nomor_bukti' => [
                'label' => 'Nomor Bukti / Nota',
                'rules' => 'permit_empty|max_length[80]',
            ],
            'catatan' => [
                'label' => 'Catatan Rekonsiliasi',
                'rules' => 'required|min_length[5]|max_length[255]',
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $nominalMutasi  = (int) $this->request->getPost('nominal_mutasi');
        $statusSesudah  = (string) $this->request->getPost('status_sesudah');
        $nomorBukti     = trim((string) $this->request->getPost('nomor_bukti'));
        $catatan        = trim((string) $this->request->getPost('catatan'));
        $samakanNominal = $this->request->getPost('samakan_nominal') === '1';

        if ($statusSesudah === 'cocok' && $nomorBukti === '') {
            return redirect()->back()
                ->with('error', 'Untuk menandai Cocok, wajib mengisi Nomor Bukti / Nota verifikasi.');
        }

        $nominalBaru = $samakanNominal ? $nominalMutasi : (int) $existing['nominal'];
        if ($statusSesudah === 'cocok' && $nominalBaru !== $nominalMutasi) {
            return redirect()->back()
                ->with('error', 'Nominal buku kas dan mutasi masih berbeda. Centang opsi penyesuaian nominal bila mengikuti mutasi bank.');
        }

        $ok = $this->transaksiModel->reconcileAtomic(
            $id,
            (int) session()->get('user_id'),
            $nominalBaru,
            $nominalMutasi,
            $nomorBukti,
            $statusSesudah,
            $catatan
        );

        $redirectTo = (string) ($this->request->getPost('redirect_to') ?? '/dashboard');
        if (!in_array($redirectTo, ['/dashboard', '/buku-kas', '/laporan'], true)) {
            $redirectTo = '/dashboard';
        }

        if (!$ok) {
            return redirect()->to($redirectTo)
                ->with('error', 'Proses rekonsiliasi gagal dan dibatalkan oleh transaksi database.');
        }

        return redirect()->to($redirectTo)
            ->with('success', 'Rekonsiliasi ' . $existing['kode_transaksi'] . ' berhasil dicatat ke log audit.');
    }

    /**
     * Metode pemusatan aturan validasi server-side CodeIgniter 4 (required, valid_date[Y-m-d], is_natural_no_zero, in_list) dalam private helper method dari materi Teori P2 (Private Encapsulation) dan Praktikum P8 (Slide 37 Validation Rules), berfungsi dipakai ulang oleh store() dan update() agar seluruh field transaksi tervalidasi konsisten.
     */
    private function validationRules(): array
    {
        return [
            'tanggal' => [
                'label' => 'Tanggal Transaksi',
                'rules' => 'required|valid_date[Y-m-d]',
            ],
            'jenis' => [
                'label' => 'Jenis Transaksi',
                'rules' => 'required|in_list[masuk,keluar]',
            ],
            'kategori_id' => [
                'label' => 'Kategori Kas',
                'rules' => 'required|is_natural_no_zero',
            ],
            'divisi_id' => [
                'label' => 'Divisi',
                'rules' => 'required|is_natural_no_zero',
            ],
            'judul' => [
                'label' => 'Judul / Keterangan Singkat',
                'rules' => 'required|min_length[3]|max_length[150]',
            ],
            'nominal' => [
                'label' => 'Nominal Kas',
                'rules' => 'required|is_natural_no_zero',
            ],
            'nominal_mutasi' => [
                'label' => 'Nominal Mutasi Bank',
                'rules' => 'permit_empty|is_natural_no_zero',
            ],
            'metode_pembayaran' => [
                'label' => 'Metode Pembayaran',
                'rules' => 'required|max_length[50]',
            ],
            'status_rekonsiliasi' => [
                'label' => 'Status Rekonsiliasi',
                'rules' => 'required|in_list[cocok,selisih,tanpa_nota]',
            ],
            'nomor_bukti' => [
                'label' => 'Nomor Bukti',
                'rules' => 'permit_empty|max_length[80]',
            ],
            'catatan_rekonsiliasi' => [
                'label' => 'Catatan Rekonsiliasi',
                'rules' => 'permit_empty|max_length[255]',
            ],
        ];
    }
}

<?php

namespace Tests\Feature;

use App\Database\Seeds\VelkasaSeeder;
use App\Models\LogRekonsiliasiModel;
use App\Models\TransaksiKasModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Metode Feature & Integration Testing PHPUnit (DatabaseTestTrait + FeatureTestTrait pada database terisolasi velkasa_test_db via VelkasaSeeder) dari materi Teori P10 (Keamanan Web, CRUD, DB Transaction) dan Teori P11 (Slide 38 Pengujian Konseptual MVC), berfungsi menguji 21 skenario end-to-end mencakup helper, mode dashboard publik read-only, penonaktifan register publik, autentikasi, CSRF, konsistensi KPI, CRUD + Soft Delete, rekonsiliasi atomik, proteksi FK, XSS/SQLi/CSV, serta RBAC 3 peran termasuk pembatasan buat akun dan edit peran Pengurus/Pembina.
 *
 * @internal
 */
final class VelkasaSystemTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = VelkasaSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'velkasa']);
    }

    private function authSession(): array
    {
        return [
            'isLoggedIn'   => true,
            'user_id'      => 1,
            'user_nama'    => 'Fariz Pratama',
            'user_email'   => 'fariz@gmail.com',
            'user_role'    => 'admin',
            'user_jabatan' => 'Admin Utama',
        ];
    }

    private function withCsrf(array $payload = []): array
    {
        $security = service('security');
        return array_merge($payload, [
            $security->getTokenName() => $security->getHash(),
        ]);
    }

    /**
     * Metode Unit Assertion terhadap fungsi format_rupiah(), format_tanggal_id(), nama_bulan_id(), format_persen_id(), dan label_status_rekonsiliasi() dari materi Teori P4 (Manipulasi String/Angka) dan Teori P11 (Testing MVC), berfungsi menjamin keluaran format Indonesia di velkasa_helper.php tetap akurat.
     */
    public function testHelpersFormatRupiahTanggalPersenDanStatus(): void
    {
        $this->assertSame('Rp 10.000.000', format_rupiah(10000000));
        $this->assertSame('-Rp 200.000', format_rupiah(-200000));
        $this->assertSame('12 Nov', format_tanggal_id('2026-11-12'));
        $this->assertSame('12 Nov 2026', format_tanggal_id('2026-11-12', true));
        $this->assertSame('November 2026', nama_bulan_id('2026-11'));
        $this->assertSame('+12,1%', format_persen_id(12.1));

        $badge = label_status_rekonsiliasi('tanpa_nota');
        $this->assertSame('Nota Hilang', $badge['label']);
    }

    /**
     * Metode HTTP Feature Test (get('/') dan rute terproteksi AuthFilter) dari materi Teori P10 (Akses Kontrol Session) dan Teori P11 (Feature Testing), berfungsi membuktikan dashboard publik '/' dan '/dashboard' terbuka read-only dengan grafik/tema sementara modul privat memaksa redirect ke /login.
     */
    public function testAuthFilterBlocksUnauthenticatedAccess(): void
    {
        // Root dan /dashboard terbuka untuk publik dalam mode baca-saja
        foreach (['/', 'dashboard'] as $publicUri) {
            $resPublic = $this->get($publicUri);
            $resPublic->assertStatus(200);
            $body = (string) $resPublic->getBody();

            $this->assertStringContainsString('Transparansi Kas Organisasi', $body);
            $this->assertStringContainsString('Velkasa', $body);
            $this->assertStringContainsString('<span>Velkasa</span>', $body);
            $this->assertStringContainsString('<title>Portal Transparansi Kas | Velkasa</title>', $body);
            $this->assertStringContainsString('publicArusKasChart', $body);
            $this->assertStringContainsString('publicBreakdownDoughnut', $body);
            $this->assertStringContainsString('data-theme-toggle', $body);
            $this->assertStringContainsString('assets/js/theme.js', $body);
            $this->assertStringContainsString(site_url('login'), $body);
            $this->assertStringNotContainsString(site_url('register'), $body);
            $this->assertStringNotContainsString('Buat Akun', $body);

            // Pastikan fitur mutasi/rekonsiliasi dan tautan internal tidak terbuka untuk tamu
            $this->assertStringNotContainsString('open-reconcile-btn', $body);
            $this->assertStringNotContainsString('reconcileModal', $body);
            $this->assertStringNotContainsString('Catat Kas', $body);
            $this->assertStringNotContainsString('buku-kas/edit/', $body);
            $this->assertStringNotContainsString('Mode lihat saja', $body);
            $this->assertStringNotContainsString('Masuk Akun', $body);
            $this->assertStringNotContainsString('Masuk ke Sistem', $body);
            $this->assertStringNotContainsString('Portal Transparansi Keuangan Organisasi', $body);
        }

        // Rute operasional & ekspor tetap wajib login
        foreach (['buku-kas', 'buku-kas/tambah', 'kategori', 'laporan', 'akun'] as $protectedUri) {
            $resProtected = $this->get($protectedUri);
            $resProtected->assertRedirectTo(site_url('login'));
        }
    }

    /**
     * Metode pengujian penolakan POST mutasi/rekonsiliasi oleh pengguna tamu memakai assertRedirectTo(site_url('login')) dan verifikasi integritas tabel database dari materi Teori P10 (AuthFilter & Keamanan Endpoint), berfungsi memastikan pengunjung tanpa login tidak bisa mengubah transaksi maupun log audit.
     */
    public function testGuestCannotMutateOrReconcileTransactions(): void
    {
        $model  = new TransaksiKasModel();
        $target = $model->where('kode_transaksi', 'TRX-202611-003')->first();
        $this->assertNotNull($target);

        $beforeStatus  = $target['status_rekonsiliasi'];
        $beforeNominal = (string) $target['nominal'];
        $beforeLogs    = (new LogRekonsiliasiModel())->countAllResults();

        $res = $this->post('buku-kas/rekonsiliasi/' . $target['id'], $this->withCsrf([
            'nominal_mutasi'  => 140000,
            'nomor_bukti'     => 'HACK-01',
            'status_sesudah'  => 'cocok',
            'samakan_nominal' => '1',
            'catatan'         => 'Percobaan rekonsiliasi tanpa sesi login.',
        ]));
        $res->assertRedirectTo(site_url('login'));

        $after = $model->find($target['id']);
        $this->assertSame($beforeStatus, $after['status_rekonsiliasi']);
        $this->assertSame($beforeNominal, (string) $after['nominal']);
        $this->assertSame($beforeLogs, (new LogRekonsiliasiModel())->countAllResults());
    }

    /**
     * Metode pengujian alur autentikasi POST /login (kredensial salah ditolak vs benar menyetel session dan cookie remember) dari materi Teori P2 (password_verify()) dan Teori P10 (Session & Cookie), berfungsi memvalidasi AuthController::attemptLogin().
     */
    public function testLoginValidAndInvalidCredentials(): void
    {
        // Uji kredensial salah
        $fail = $this->post('login', $this->withCsrf([
            'email'    => 'fariz@gmail.com',
            'password' => 'salah123',
        ]));
        $fail->assertRedirectTo(site_url('login'));
        $this->assertNull(session()->get('isLoggedIn'));

        // Uji kredensial valid
        $ok = $this->post('login', $this->withCsrf([
            'email'    => 'fariz@gmail.com',
            'password' => 'password123',
            'remember' => '1',
        ]));
        $ok->assertRedirectTo(site_url('dashboard'));
        $this->assertTrue((bool) session()->get('isLoggedIn'));
        $this->assertSame('fariz@gmail.com', session()->get('user_email'));
    }

    /**
     * Metode pengujian penolakan request POST tanpa token CSRF menggunakan expectException(SecurityException::class) dari materi Teori P10 (Keamanan CSRF) dan Praktikum P8 (Global Filter CSRF), berfungsi membuktikan proteksi Security/Filters bekerja aktif.
     */
    public function testCsrfFilterRejectsPostWithoutToken(): void
    {
        $this->expectException(SecurityException::class);

        $this->withSession($this->authSession())
            ->post('buku-kas/simpan', [
                'tanggal'     => '2026-11-30',
                'jenis'       => 'masuk',
                'kategori_id' => 1,
                'divisi_id'   => 1,
                'judul'       => 'Tanpa CSRF Token',
                'nominal'     => 100000,
            ]);
    }

    /**
     * Metode verifikasi kalkulasi agregat Model (getDashboardKpis() dan getExpenseBreakdownByCategory()) dengan assertSame() dan assertEqualsWithDelta() dari materi Teori P9 (SQL Aggregate SUM/COUNT/GROUP BY) dan Teori P11 (Model Testing), berfungsi menjamin saldo utama 10jt, arus bulanan, dan total persentase 100% akurat matematis.
     */
    public function testDashboardKpisAndBreakdownAreMathematicallyConsistent(): void
    {
        $model     = new TransaksiKasModel();
        $kpis      = $model->getDashboardKpis('2026-11');
        $breakdown = $model->getExpenseBreakdownByCategory('2026-11');

        $this->assertSame(10000000, $kpis['saldo_utama']);
        $this->assertSame(26340000, $kpis['masuk_bulan']);
        $this->assertSame(26000000, $kpis['keluar_bulan']);
        $this->assertSame(28, $kpis['rekon_cocok']);
        $this->assertSame(30, $kpis['rekon_total']);
        $this->assertSame(2, $kpis['rekon_perlu']);
        $this->assertEqualsWithDelta(3.5, $kpis['saldo_delta_pct'], 0.05);
        $this->assertEqualsWithDelta(12.1, $kpis['masuk_delta_pct'], 0.05);
        $this->assertEqualsWithDelta(15.0, $kpis['keluar_delta_pct'], 0.05);

        $totalPersen = array_sum(array_column($breakdown, 'persen'));
        $this->assertEqualsWithDelta(100.0, $totalPersen, 0.05);
        $this->assertSame(45.0, $breakdown[0]['persen']);
        $this->assertSame(30.0, $breakdown[1]['persen']);
        $this->assertSame(25.0, $breakdown[2]['persen']);
    }

    /**
     * Metode pengujian penuh alur CRUD (Create POST, Update POST, dan Soft Delete dengan withDeleted()) dari materi Teori P10 (CRUD PBL & PRG) serta Praktikum P8, berfungsi memastikan transaksi baru tersimpan, dapat diperbarui, dan terarsip lembut tanpa kehilangan kolom deleted_at.
     */
    public function testCreateUpdateAndSoftDeleteTransaksiKas(): void
    {
        // Create
        $createRes = $this->withSession($this->authSession())
            ->post('buku-kas/simpan', $this->withCsrf([
                'tanggal'              => '2026-11-30',
                'jenis'                => 'masuk',
                'kategori_id'          => 2,
                'divisi_id'            => 3,
                'judul'                => 'Sponsor Pengujian PHPUnit',
                'deskripsi'            => 'Dana masuk terverifikasi pengujian otomatis',
                'nominal'              => 500000,
                'nominal_mutasi'       => 500000,
                'metode_pembayaran'    => 'Transfer Bank',
                'nomor_bukti'          => 'BKM-TEST-901',
                'status_rekonsiliasi'  => 'cocok',
                'catatan_rekonsiliasi' => 'Valid',
            ]));
        $createRes->assertRedirectTo(site_url('buku-kas'));

        $model = new TransaksiKasModel();
        $row   = $model->where('judul', 'Sponsor Pengujian PHPUnit')->first();
        $this->assertNotNull($row);
        $this->assertSame('500000', (string) $row['nominal']);

        // Update
        $updateRes = $this->withSession($this->authSession())
            ->post('buku-kas/update/' . $row['id'], $this->withCsrf([
                'tanggal'              => '2026-11-30',
                'jenis'                => 'masuk',
                'kategori_id'          => 2,
                'divisi_id'            => 3,
                'judul'                => 'Sponsor Pengujian Revisi',
                'deskripsi'            => 'Nominal diperbarui',
                'nominal'              => 650000,
                'nominal_mutasi'       => 650000,
                'metode_pembayaran'    => 'Transfer Bank',
                'nomor_bukti'          => 'BKM-TEST-901',
                'status_rekonsiliasi'  => 'cocok',
                'catatan_rekonsiliasi' => 'Revisi valid',
            ]));
        $updateRes->assertRedirectTo(site_url('buku-kas'));

        $updated = $model->find($row['id']);
        $this->assertSame('Sponsor Pengujian Revisi', $updated['judul']);
        $this->assertSame('650000', (string) $updated['nominal']);

        // Soft Delete
        $delRes = $this->withSession($this->authSession())
            ->post('buku-kas/hapus/' . $row['id'], $this->withCsrf());
        $delRes->assertRedirectTo(site_url('buku-kas'));

        $this->assertNull($model->find($row['id']));
        $withDeleted = $model->withDeleted()->find($row['id']);
        $this->assertNotNull($withDeleted);
        $this->assertNotNull($withDeleted['deleted_at']);
    }

    /**
     * Metode negative testing Validasi Server CI4 untuk nominal negatif dan ketidakcocokan jenis kas terhadap tipe kategori dari materi Praktikum P8 (Validation Rules) dan Teori P10, berfungsi memastikan input invalid ditolak dan jumlah baris transaksi tidak berubah.
     */
    public function testValidationRejectsInvalidTransactionAndTypeMismatch(): void
    {
        $model  = new TransaksiKasModel();
        $before = $model->countAllResults();

        // Nominal negatif / 0 & jenis masuk dipasangkan dengan kategori keluar (ID 4 Operasional)
        $res = $this->withSession($this->authSession())
            ->post('buku-kas/simpan', $this->withCsrf([
                'tanggal'              => '2026-11-30',
                'jenis'                => 'masuk',
                'kategori_id'          => 4,
                'divisi_id'            => 1,
                'judul'                => 'AB',
                'nominal'              => -1000,
                'metode_pembayaran'    => 'Tunai',
                'status_rekonsiliasi'  => 'cocok',
            ]));

        $res->assertRedirect();
        $this->assertSame($before, $model->countAllResults());
    }

    /**
     * Metode pengujian DB Transaction atomik (reconcileAtomic()) via POST /buku-kas/rekonsiliasi/ dari materi Teori P10 (BEGIN/COMMIT/ROLLBACK & Audit Trail), berfungsi membuktikan pembaruan status/nominal pada transaksi_kas terjadi bersamaan dengan penulisan catatan ke log_rekonsiliasi.
     */
    public function testAtomicReconciliationUpdatesStatusAndWritesAuditLog(): void
    {
        $model  = new TransaksiKasModel();
        $target = $model->where('kode_transaksi', 'TRX-202611-003')->first();
        $this->assertNotNull($target);
        $this->assertSame('selisih', $target['status_rekonsiliasi']);

        $res = $this->withSession($this->authSession())
            ->post('buku-kas/rekonsiliasi/' . $target['id'], $this->withCsrf([
                'nominal_mutasi'  => 140000,
                'nomor_bukti'     => 'INV-FLP-261104',
                'status_sesudah'  => 'cocok',
                'samakan_nominal' => '1',
                'catatan'         => 'Disesuaikan sesuai mutasi bersih setelah potongan admin Flip.',
                'redirect_to'     => '/dashboard',
            ]));
        $res->assertRedirectTo(site_url('dashboard'));

        $updated = $model->find($target['id']);
        $this->assertSame('cocok', $updated['status_rekonsiliasi']);
        $this->assertSame('140000', (string) $updated['nominal']);

        $logModel = new LogRekonsiliasiModel();
        $log      = $logModel->where('transaksi_id', $target['id'])->orderBy('id', 'DESC')->first();
        $this->assertNotNull($log);
        $this->assertSame('selisih', $log['status_sebelum']);
        $this->assertSame('cocok', $log['status_sesudah']);
        $this->assertSame('150000', (string) $log['nominal_sebelum']);
        $this->assertSame('140000', (string) $log['nominal_sesudah']);
    }

    /**
     * Metode pengujian proteksi Foreign Key hapus kategori menggunakan seeInDatabase() dan dontSeeInDatabase() dari materi Teori P9 (Constraint FK RESTRICT) dan Teori P10, berfungsi memverifikasi kategori bertransaksi ditolak hapus sedangkan kategori baru yang kosong bisa dihapus.
     */
    public function testKategoriDeleteBlockedWhenReferencedAndAllowedWhenUnused(): void
    {
        // Kategori ID 1 (Iuran Anggota) dipakai oleh transaksi -> wajib ditolak
        $resBlocked = $this->withSession($this->authSession())
            ->post('kategori/hapus/1', $this->withCsrf());
        $resBlocked->assertRedirectTo(site_url('kategori'));
        $this->seeInDatabase('kategori_kas', ['id' => 1]);

        // Buat kategori baru yang belum dipakai -> lalu hapus
        $this->withSession($this->authSession())
            ->post('kategori/simpan', $this->withCsrf([
                'nama_kategori' => 'Kategori Uji Sementara',
                'tipe'          => 'keluar',
                'warna_badge'   => 'indigo',
                'deskripsi'     => 'Sementara',
            ]));
        $this->seeInDatabase('kategori_kas', ['nama_kategori' => 'Kategori Uji Sementara']);

        $newKat = $this->db->table('kategori_kas')->where('nama_kategori', 'Kategori Uji Sementara')->get()->getRowArray();
        $resOk  = $this->withSession($this->authSession())
            ->post('kategori/hapus/' . $newKat['id'], $this->withCsrf());
        $resOk->assertRedirectTo(site_url('kategori'));
        $this->dontSeeInDatabase('kategori_kas', ['id' => $newKat['id']]);
    }

    /**
     * Metode pengujian siklus lengkap CRUD divisi (kode uppercase otomatis, penolakan kode duplikat, update warna/batas anggaran, dan blokir hapus divisi berelasi) dari materi Teori P9-P10 dan Praktikum P8, berfungsi memverifikasi seluruh logika fitur manajemen divisi.
     */
    public function testDivisiCreateUpdateAndDeleteProtection(): void
    {
        // Divisi ID 1 (BPH) dipakai transaksi -> wajib ditolak
        $resBlocked = $this->withSession($this->authSession())
            ->post('divisi/hapus/1', $this->withCsrf());
        $resBlocked->assertRedirectTo(site_url('kategori'));
        $this->seeInDatabase('divisi', ['id' => 1]);

        // Tambah divisi baru
        $createRes = $this->withSession($this->authSession())
            ->post('divisi/simpan', $this->withCsrf([
                'kode_divisi'      => 'danus',
                'nama_divisi'      => 'Divisi Dana Usaha',
                'warna_badge'      => 'emerald',
                'penanggung_jawab' => 'Abay',
                'anggaran_bulanan' => 4500000,
            ]));
        $createRes->assertRedirectTo(site_url('kategori'));
        $this->seeInDatabase('divisi', [
            'kode_divisi'      => 'DANUS',
            'nama_divisi'      => 'Divisi Dana Usaha',
            'warna_badge'      => 'emerald',
            'anggaran_bulanan' => 4500000,
        ]);

        // Kode divisi duplikat -> ditolak
        $this->withSession($this->authSession())
            ->post('divisi/simpan', $this->withCsrf([
                'kode_divisi'      => 'DANUS',
                'nama_divisi'      => 'Divisi Duplikat',
                'warna_badge'      => 'cyan',
                'anggaran_bulanan' => 1000000,
            ]));
        $this->dontSeeInDatabase('divisi', ['nama_divisi' => 'Divisi Duplikat']);

        // Update divisi baru
        $newDiv = $this->db->table('divisi')->where('kode_divisi', 'DANUS')->get()->getRowArray();
        $updateRes = $this->withSession($this->authSession())
            ->post('divisi/update/' . $newDiv['id'], $this->withCsrf([
                'kode_divisi'      => 'DANUS2',
                'nama_divisi'      => 'Divisi Dana Usaha & Kemitraan',
                'warna_badge'      => 'indigo',
                'penanggung_jawab' => 'Fariz',
                'anggaran_bulanan' => 6000000,
            ]));
        $updateRes->assertRedirectTo(site_url('kategori'));
        $this->seeInDatabase('divisi', [
            'id'               => $newDiv['id'],
            'kode_divisi'      => 'DANUS2',
            'nama_divisi'      => 'Divisi Dana Usaha & Kemitraan',
            'warna_badge'      => 'indigo',
            'anggaran_bulanan' => 6000000,
        ]);

        // Hapus divisi yang belum dipakai transaksi -> berhasil
        $delRes = $this->withSession($this->authSession())
            ->post('divisi/hapus/' . $newDiv['id'], $this->withCsrf());
        $delRes->assertRedirectTo(site_url('kategori'));
        $this->dontSeeInDatabase('divisi', ['id' => $newDiv['id']]);
    }

    /**
     * Metode Security Testing untuk injeksi XSS (<script>), SQL Injection (' OR '1'='1), dan CSV Formula Injection (=SUM(1+1)) dari materi Teori P10 (Keamanan Web, esc(), Query Builder Parameter Binding, sanitizeCsvCell()), berfungsi membuktikan ketahanan HTML, query pencarian Buku Kas, serta file unduhan CSV.
     */
    public function testXssEscapingSqlInjectionResistanceAndCsvExportSafety(): void
    {
        // Simpan judul dengan payload XSS + formula CSV
        $xssPayload = '=SUM(1+1)<script>alert(1)</script>';
        $this->withSession($this->authSession())
            ->post('buku-kas/simpan', $this->withCsrf([
                'tanggal'              => '2026-11-30',
                'jenis'                => 'masuk',
                'kategori_id'          => 1,
                'divisi_id'            => 1,
                'judul'                => $xssPayload,
                'nominal'              => 10000,
                'metode_pembayaran'    => 'Tunai',
                'nomor_bukti'          => 'BKM-XSS-01',
                'status_rekonsiliasi'  => 'cocok',
            ]));

        // Cek halaman Buku Kas melakukan escaping esc() dan aman dari payload SQLi
        $page = $this->withSession($this->authSession())
            ->get("buku-kas?q=' OR '1'='1");
        $page->assertStatus(200);

        $xssPage = $this->withSession($this->authSession())
            ->get('buku-kas?q=alert');
        $xssPage->assertStatus(200);
        $xssBody = (string) $xssPage->getBody();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $xssBody);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $xssBody);

        // Cek ekspor CSV menetralkan awalan '=' agar tidak menjadi CSV formula injection
        $csv = $this->withSession($this->authSession())
            ->get('laporan/export-csv?tanggal_awal=2026-11-30&tanggal_akhir=2026-11-30');
        $csv->assertStatus(200);
        $this->assertStringContainsString("'=SUM(1+1)", $csv->getBody());
    }

    /**
     * Metode Smoke Test HTTP 200 terhadap seluruh 9 rute utama saat pengguna terautentikasi dan pemeriksaan tampilan dashboard login vs publik dari materi Teori P11 (Testing MVC) dan Praktikum P8-P10, berfungsi memastikan semua Controller dan View merender bebas error.
     */
    public function testAllAuthenticatedPagesRenderHttp200(): void
    {
        $routes = [
            '/',
            'dashboard',
            'buku-kas',
            'buku-kas/tambah',
            'kategori',
            'laporan',
            'laporan/cetak',
            'akun',
            'akun/manajemen',
        ];

        foreach ($routes as $uri) {
            $res = $this->withSession($this->authSession())->get($uri);
            $res->assertStatus(200);
            if ($uri === 'laporan/cetak') {
                $cetakBody = (string) $res->getBody();
                $this->assertStringContainsString('LAPORAN PERTANGGUNGJAWABAN KAS ORGANISASI', $cetakBody);
                $this->assertStringNotContainsString('Kelompok 8 PBW B', $cetakBody);
                $this->assertStringNotContainsString('Ketua Umum Organisasi', $cetakBody);
                $this->assertStringNotContainsString('Disusun oleh', $cetakBody);
            }
            if ($uri === '/' || $uri === 'dashboard') {
                $body = (string) $res->getBody();
                $this->assertStringContainsString('Catat Kas', $body);
                $this->assertStringContainsString('open-reconcile-btn', $body);
                $this->assertStringNotContainsString('Transparansi Kas Organisasi', $body);
            }
        }
    }

    /**
     * Metode pengujian peniadaan rute registrasi publik (/register GET/POST melempar PageNotFoundException 404) serta penghapusan tautan daftar akun pada halaman login dari materi Teori P10 (Kontrol Akses Tertutup) dan Teori P11 (Routing), berfungsi menjamin akun baru hanya dibuat oleh Admin melalui manajemen akun internal.
     */
    public function testPublicRegisterRoutesAreRemovedAndBlocked(): void
    {
        try {
            $this->get('register');
            $this->fail('Rute GET /register seharusnya sudah dihapus dan memicu PageNotFoundException.');
        } catch (PageNotFoundException $e) {
            $this->assertStringContainsString('register', $e->getMessage());
        }

        try {
            $this->post('register', $this->withCsrf([
                'nama'             => 'Raka Pengurus',
                'email'            => 'raka.pengurus@velkasa.id',
                'jabatan'          => 'Staf Administrasi',
                'password'         => 'rahasia123',
                'password_confirm' => 'rahasia123',
            ]));
            $this->fail('Rute POST /register seharusnya sudah dihapus dan memicu PageNotFoundException.');
        } catch (PageNotFoundException $e) {
            $this->assertStringContainsString('register', $e->getMessage());
        }

        $this->dontSeeInDatabase('users', ['email' => 'raka.pengurus@velkasa.id']);

        $loginHtml = (string) $this->get('login')->getBody();
        $this->assertStringNotContainsString(site_url('register'), $loginHtml);
        $this->assertStringNotContainsString('hanya dibuat oleh Admin', $loginHtml);
        $this->assertStringNotContainsString('Masuk ke akun admin', $loginHtml);
    }

    /**
     * Metode pengujian RBAC bertahap modul Akun (Pengurus/Pembina hanya melihat profil /akun, Admin membuat akun khusus peran Pengurus dan Pembina saja sambil menolak peran 'admin') dari materi Teori P10 (RBAC 3 Peran) dan Praktikum P8, berfungsi mengunci jumlah akun Admin dan memastikan hanya Admin yang berwenang membuat akun.
     */
    public function testAdminCanCreatePengurusOrPembinaOnlyWhileAdminCreationAndOtherRolesBlocked(): void
    {
        // Pengguna pengurus dan pembina masuk ke /akun hanya melihat Profil Akun & tanpa akses /akun/manajemen
        $pengurusSess = [
            'isLoggedIn'   => true,
            'user_id'      => 3,
            'user_nama'    => 'Nayunda Krisna',
            'user_email'   => 'nayunda@velkasa.id',
            'user_role'    => 'pengurus',
            'user_jabatan' => 'Sekretaris Umum',
        ];
        $pembinaSess = [
            'isLoggedIn'   => true,
            'user_id'      => 4,
            'user_nama'    => 'Andika Prasetyo',
            'user_email'   => 'andika@velkasa.id',
            'user_role'    => 'pembina',
            'user_jabatan' => 'Ketua Umum',
        ];

        foreach ([$pengurusSess, $pembinaSess] as $sess) {
            $profilPage = $this->withSession($sess)->get('akun');
            $profilPage->assertStatus(200);
            $profilBody = (string) $profilPage->getBody();
            $this->assertStringContainsString('Profil Akun Saya', $profilBody);
            $this->assertStringContainsString('Simpan Keterangan', $profilBody);
            $this->assertStringNotContainsString('akun/manajemen', $profilBody);
            $this->assertStringNotContainsString('Tambah Akun Baru', $profilBody);

            $this->withSession($sess)->get('akun/manajemen')->assertRedirectTo(site_url('akun'));

            $blocked = $this->withSession($sess)
                ->post('akun/simpan', $this->withCsrf([
                    'nama'             => 'Ilegal User',
                    'email'            => 'ilegal@velkasa.id',
                    'jabatan'          => 'Pembina',
                    'role'             => 'pembina',
                    'password'         => 'rahasia123',
                    'password_confirm' => 'rahasia123',
                ]));
            $blocked->assertRedirectTo(site_url('akun'));
            $this->dontSeeInDatabase('users', ['email' => 'ilegal@velkasa.id']);
        }

        // Admin masuk /akun melihat profilnya dulu + tombol Buka Manajemen ke /akun/manajemen (tanpa tombol duplikat atas)
        $adminProfil = (string) $this->withSession($this->authSession())->get('akun')->getBody();
        $this->assertStringContainsString('Profil Akun Saya', $adminProfil);
        $this->assertStringContainsString('Buka Manajemen', $adminProfil);
        $this->assertStringContainsString('akun/manajemen', $adminProfil);
        $this->assertStringNotContainsString('>Manajemen Akun', $adminProfil);
        $this->assertStringNotContainsString('Tambah Akun Baru', $adminProfil);

        // Di halaman /akun/manajemen, dropdown form tambah akun hanya memuat Pengurus & Pembina (tanpa opsi admin)
        $adminManage = (string) $this->withSession($this->authSession())->get('akun/manajemen')->getBody();
        $this->assertStringContainsString('Tambah Akun Baru', $adminManage);
        $this->assertStringContainsString('Daftar Akun Pengguna', $adminManage);
        $this->assertStringNotContainsString('<option value="admin"', $adminManage);

        // Admin berhasil membuat akun Pembina dan Pengurus
        $allowedPembina = $this->withSession($this->authSession())
            ->post('akun/simpan', $this->withCsrf([
                'nama'             => 'Rina Pembina',
                'email'            => 'rina.pembina@velkasa.id',
                'jabatan'          => 'Pembina Organisasi',
                'role'             => 'pembina',
                'password'         => 'rahasia123',
                'password_confirm' => 'rahasia123',
            ]));
        $allowedPembina->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', [
            'email' => 'rina.pembina@velkasa.id',
            'role'  => 'pembina',
        ]);

        $allowedPengurus = $this->withSession($this->authSession())
            ->post('akun/simpan', $this->withCsrf([
                'nama'             => 'Raka Pengurus',
                'email'            => 'raka.pengurus@velkasa.id',
                'jabatan'          => 'Staf Administrasi',
                'role'             => 'pengurus',
                'password'         => 'rahasia123',
                'password_confirm' => 'rahasia123',
            ]));
        $allowedPengurus->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', [
            'email' => 'raka.pengurus@velkasa.id',
            'role'  => 'pengurus',
        ]);

        // Admin ditolak jika mencoba menyuntikkan role='admin' agar jumlah Admin tetap terkunci
        $blockedAdmin = $this->withSession($this->authSession())
            ->post('akun/simpan', $this->withCsrf([
                'nama'             => 'Sinta Admin',
                'email'            => 'sinta.admin@velkasa.id',
                'jabatan'          => 'Admin Keuangan',
                'role'             => 'admin',
                'password'         => 'rahasia123',
                'password_confirm' => 'rahasia123',
            ]));
        $blockedAdmin->assertRedirectTo(site_url('akun/manajemen'));
        $this->dontSeeInDatabase('users', ['email' => 'sinta.admin@velkasa.id']);
    }

    /**
     * Metode pengujian fitur ubah peran akun (/akun/ubah-role/{id}) khusus Admin antar peran 'pengurus' dan 'pembina' (menolak target 'admin', peran baru 'admin', serta eksekusi oleh non-admin) dari materi Teori P10 (RBAC Authorization & Validasi Server), berfungsi memvalidasi fleksibilitas peralihan tugas Pengurus-Pembina secara aman.
     */
    public function testAdminCanEditNonAdminRoleBetweenPengurusAndPembinaOnly(): void
    {
        $pengurusSess = [
            'isLoggedIn'   => true,
            'user_id'      => 3,
            'user_nama'    => 'Nayunda Krisna',
            'user_email'   => 'nayunda@velkasa.id',
            'user_role'    => 'pengurus',
            'user_jabatan' => 'Sekretaris Umum',
        ];
        $pembinaSess = [
            'isLoggedIn'   => true,
            'user_id'      => 4,
            'user_nama'    => 'Andika Prasetyo',
            'user_email'   => 'andika@velkasa.id',
            'user_role'    => 'pembina',
            'user_jabatan' => 'Ketua Umum',
        ];

        // 1. Tamu, Pengurus, maupun Pembina dilarang mengubah peran akun
        $this->post('akun/ubah-role/3', $this->withCsrf(['role' => 'pembina']))
            ->assertRedirectTo(site_url('login'));
        $this->seeInDatabase('users', ['id' => 3, 'role' => 'pengurus']);

        foreach ([$pengurusSess, $pembinaSess] as $sess) {
            $this->withSession($sess)
                ->post('akun/ubah-role/3', $this->withCsrf(['role' => 'pembina']))
                ->assertRedirectTo(site_url('akun'));
            $this->seeInDatabase('users', ['id' => 3, 'role' => 'pengurus']);
        }

        // 2. UI manajemen menampilkan tombol edit akun + field jabatan hanya untuk Pengurus/Pembina (ID 3 & 4), tidak untuk Admin (ID 1 & 2)
        $adminHtml = (string) $this->withSession($this->authSession())->get('akun/manajemen')->getBody();
        $this->assertStringContainsString('open-edit-role-btn', $adminHtml);
        $this->assertStringContainsString('editRoleJabatan', $adminHtml);
        $this->assertStringContainsString('data-jabatan=', $adminHtml);
        $this->assertStringContainsString('akun/ubah-role/', $adminHtml);
        $this->assertStringContainsString('data-id="3"', $adminHtml);
        $this->assertStringContainsString('data-id="4"', $adminHtml);
        $this->assertStringNotContainsString('data-id="1"', $adminHtml);
        $this->assertStringNotContainsString('data-id="2"', $adminHtml);

        // 3. Admin mengubah peran & jabatan Pengurus (ID 3), mengubah jabatan saja, lalu mengembalikan lagi
        $this->withSession($this->authSession())
            ->post('akun/ubah-role/3', $this->withCsrf([
                'role'    => 'pembina',
                'jabatan' => 'Pengawas Harian',
            ]))
            ->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', [
            'id'      => 3,
            'role'    => 'pembina',
            'jabatan' => 'Pengawas Harian',
        ]);

        // Mengubah jabatan saja saat peran tetap sama tetap tersimpan
        $this->withSession($this->authSession())
            ->post('akun/ubah-role/3', $this->withCsrf([
                'role'    => 'pembina',
                'jabatan' => 'Koordinator Audit',
            ]))
            ->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', [
            'id'      => 3,
            'role'    => 'pembina',
            'jabatan' => 'Koordinator Audit',
        ]);

        // Validasi menolak jabatan kurang dari 3 karakter
        $this->withSession($this->authSession())
            ->post('akun/ubah-role/3', $this->withCsrf([
                'role'    => 'pembina',
                'jabatan' => 'ab',
            ]))
            ->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', [
            'id'      => 3,
            'role'    => 'pembina',
            'jabatan' => 'Koordinator Audit',
        ]);

        $this->withSession($this->authSession())
            ->post('akun/ubah-role/3', $this->withCsrf([
                'role'    => 'pengurus',
                'jabatan' => 'Sekretaris Umum',
            ]))
            ->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', [
            'id'      => 3,
            'role'    => 'pengurus',
            'jabatan' => 'Sekretaris Umum',
        ]);

        // 4. Admin mengubah Pembina (ID 4) -> Pengurus, lalu mengembalikan -> Pembina
        $this->withSession($this->authSession())
            ->post('akun/ubah-role/4', $this->withCsrf(['role' => 'pengurus']))
            ->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', ['id' => 4, 'role' => 'pengurus']);

        $this->withSession($this->authSession())
            ->post('akun/ubah-role/4', $this->withCsrf(['role' => 'pembina']))
            ->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', ['id' => 4, 'role' => 'pembina']);

        // 5. Ditolak bila mencoba menaikkan akun non-admin ke 'admin'
        $this->withSession($this->authSession())
            ->post('akun/ubah-role/3', $this->withCsrf(['role' => 'admin']))
            ->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', ['id' => 3, 'role' => 'pengurus']);

        // 6. Akun berstatus 'admin' (ID 2) tidak dapat diubah perannya
        $this->withSession($this->authSession())
            ->post('akun/ubah-role/2', $this->withCsrf(['role' => 'pengurus']))
            ->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', ['id' => 2, 'role' => 'admin']);
    }

    /**
     * Metode pengujian otorisasi IDOR-safe pada fitur ubah keterangan akun (/akun/keterangan) serta validasi batas 500 karakter dari materi Teori P10 (Session Ownership & Validasi), berfungsi membuktikan setiap pengguna hanya bisa mengubah keterangan miliknya sendiri meski payload POST dimanipulasi.
     */
    public function testAllUsersCanUpdateOwnKeteranganOnly(): void
    {
        $pengurusSess = [
            'isLoggedIn'   => true,
            'user_id'      => 3,
            'user_nama'    => 'Nayunda Krisna',
            'user_email'   => 'nayunda@velkasa.id',
            'user_role'    => 'pengurus',
            'user_jabatan' => 'Sekretaris Umum',
        ];
        $pembinaSess = [
            'isLoggedIn'   => true,
            'user_id'      => 4,
            'user_nama'    => 'Andika Prasetyo',
            'user_email'   => 'andika@velkasa.id',
            'user_role'    => 'pembina',
            'user_jabatan' => 'Ketua Umum',
        ];

        // Pengurus mengisi keterangan akunnya sendiri (meski payload mencoba menyuntik user_id lain)
        $this->withSession($pengurusSess)
            ->post('akun/keterangan', $this->withCsrf([
                'user_id'    => 1,
                'keterangan' => 'Pengelola pencatatan iuran divisi humas.',
            ]))
            ->assertRedirectTo(site_url('akun'));

        $this->seeInDatabase('users', [
            'id'         => 3,
            'keterangan' => 'Pengelola pencatatan iuran divisi humas.',
        ]);
        // Pastikan user ID 1 tidak ikut tertimpa
        $user1 = $this->db->table('users')->where('id', 1)->get()->getRowArray();
        $this->assertNotSame('Pengelola pencatatan iuran divisi humas.', $user1['keterangan']);

        // Pembina mengisi keterangan akunnya sendiri dan tampil di profil /akun
        $this->withSession($pembinaSess)
            ->post('akun/keterangan', $this->withCsrf([
                'keterangan' => 'Pembina pengawas audit dan rekonsiliasi.',
            ]))
            ->assertRedirectTo(site_url('akun'));
        $this->seeInDatabase('users', [
            'id'         => 4,
            'keterangan' => 'Pembina pengawas audit dan rekonsiliasi.',
        ]);

        $pembinaBody = (string) $this->withSession($pembinaSess)->get('akun')->getBody();
        $this->assertStringContainsString('Pembina pengawas audit dan rekonsiliasi.', $pembinaBody);
        $this->assertStringContainsString('openKeteranganModalBtn', $pembinaBody);
        $this->assertStringContainsString('keteranganModal', $pembinaBody);
        $this->assertStringContainsString('Keterangan Akun Tersimpan Saat Ini', $pembinaBody);
        $this->assertStringContainsString('Ubah / Tambah Keterangan Akun', $pembinaBody);

        // Validasi menolak keterangan melebihi 500 karakter
        $this->withSession($pengurusSess)
            ->post('akun/keterangan', $this->withCsrf([
                'keterangan' => str_repeat('a', 501),
            ]))
            ->assertRedirectTo(site_url('akun'));
        $this->seeInDatabase('users', [
            'id'         => 3,
            'keterangan' => 'Pengelola pencatatan iuran divisi humas.',
        ]);
    }

    /**
     * Metode pengujian matriks izin Pengurus (hanya input kas, tanpa edit/hapus/master kategori & divisi di controller maupun tombol HTML UI) dibandingkan Pembina (penuh kecuali manajemen akun) dari materi Teori P10 (RoleFilter RBAC) dan Praktikum P10 (UI Guard), berfungsi membuktikan keselarasan aturan backend dan antarmuka.
     */
    public function testPengurusInputOnlyWhilePembinaCanEditAndDelete(): void
    {
        $pengurusSess = [
            'isLoggedIn'   => true,
            'user_id'      => 3,
            'user_nama'    => 'Nayunda Krisna',
            'user_email'   => 'nayunda@velkasa.id',
            'user_role'    => 'pengurus',
            'user_jabatan' => 'Sekretaris Umum',
        ];
        $pembinaSess = [
            'isLoggedIn'   => true,
            'user_id'      => 4,
            'user_nama'    => 'Andika Prasetyo',
            'user_email'   => 'andika@velkasa.id',
            'user_role'    => 'pembina',
            'user_jabatan' => 'Ketua Umum',
        ];

        // 1. Pengurus BOLEH menginput transaksi baru, namun TIDAK BOLEH menambah kategori/divisi atau melihat tombol edit/hapus/tambah kategori-divisi
        $this->withSession($pengurusSess)
            ->post('buku-kas/simpan', $this->withCsrf([
                'tanggal'             => '2026-11-30',
                'jenis'               => 'masuk',
                'kategori_id'         => 1,
                'divisi_id'           => 1,
                'judul'               => 'Input Oleh Pengurus',
                'nominal'             => 250000,
                'metode_pembayaran'   => 'Tunai',
                'nomor_bukti'         => 'BKM-PGR-01',
                'status_rekonsiliasi' => 'cocok',
            ]))
            ->assertRedirectTo(site_url('buku-kas'));
        $trxModel = new TransaksiKasModel();
        $trx      = $trxModel->where('judul', 'Input Oleh Pengurus')->first();
        $this->assertNotNull($trx);

        // Pengurus diblokir menambah kategori & divisi baru
        $this->withSession($pengurusSess)
            ->post('kategori/simpan', $this->withCsrf([
                'nama_kategori' => 'Kategori Ditolak Pengurus',
                'tipe'          => 'keluar',
                'warna_badge'   => 'cyan',
            ]))
            ->assertRedirectTo(site_url('kategori'));
        $this->dontSeeInDatabase('kategori_kas', ['nama_kategori' => 'Kategori Ditolak Pengurus']);

        $this->withSession($pengurusSess)
            ->post('divisi/simpan', $this->withCsrf([
                'kode_divisi'      => 'DITOLAK',
                'nama_divisi'      => 'Divisi Ditolak Pengurus',
                'anggaran_bulanan' => 1000000,
            ]))
            ->assertRedirectTo(site_url('kategori'));
        $this->dontSeeInDatabase('divisi', ['kode_divisi' => 'DITOLAK']);

        // UI untuk Pengurus menyembunyikan tombol tambah/edit/hapus kategori & divisi serta tombol edit/hapus/cocokkan buku kas
        $katPagePengurus = (string) $this->withSession($pengurusSess)->get('kategori')->getBody();
        $this->assertStringNotContainsString('Tambah Kategori', $katPagePengurus);
        $this->assertStringNotContainsString('Tambah Divisi', $katPagePengurus);
        $this->assertStringNotContainsString('open-edit-kat-btn', $katPagePengurus);
        $this->assertStringNotContainsString('open-edit-div-btn', $katPagePengurus);
        $this->assertStringNotContainsString('kategori/hapus', $katPagePengurus);
        $this->assertStringNotContainsString('divisi/hapus', $katPagePengurus);

        $bukuPagePengurus = (string) $this->withSession($pengurusSess)->get('buku-kas')->getBody();
        $this->assertStringContainsString('Tambah Transaksi', $bukuPagePengurus);
        $this->assertStringNotContainsString('open-delete-btn', $bukuPagePengurus);
        $this->assertStringNotContainsString('open-reconcile-btn', $bukuPagePengurus);
        $this->assertStringNotContainsString('buku-kas/edit/', $bukuPagePengurus);

        // 2. Pembina BOLEH menambah kategori & divisi baru serta melihat tombolnya
        $this->withSession($pembinaSess)
            ->post('kategori/simpan', $this->withCsrf([
                'nama_kategori' => 'Kategori Input Pembina',
                'tipe'          => 'keluar',
                'warna_badge'   => 'cyan',
            ]))
            ->assertRedirectTo(site_url('kategori'));
        $kat = $this->db->table('kategori_kas')->where('nama_kategori', 'Kategori Input Pembina')->get()->getRowArray();
        $this->assertNotNull($kat);

        $this->withSession($pembinaSess)
            ->post('divisi/simpan', $this->withCsrf([
                'kode_divisi'      => 'KREATIF',
                'nama_divisi'      => 'Divisi Kreatif',
                'warna_badge'      => 'emerald',
                'anggaran_bulanan' => 3000000,
            ]))
            ->assertRedirectTo(site_url('kategori'));
        $div = $this->db->table('divisi')->where('kode_divisi', 'KREATIF')->get()->getRowArray();
        $this->assertNotNull($div);

        $katPagePembina = (string) $this->withSession($pembinaSess)->get('kategori')->getBody();
        $this->assertStringContainsString('Tambah Kategori', $katPagePembina);
        $this->assertStringContainsString('Tambah Divisi', $katPagePembina);
        $this->assertStringContainsString('open-edit-kat-btn', $katPagePembina);
        $this->assertStringContainsString('open-edit-div-btn', $katPagePembina);

        $akunPagePembina = (string) $this->withSession($pembinaSess)->get('akun')->getBody();
        $this->assertStringNotContainsString('Simpan Akun Baru', $akunPagePembina);

        // 3. Pengurus TIDAK BOLEH edit, hapus, atau rekonsiliasi
        $this->withSession($pengurusSess)->get('buku-kas/edit/' . $trx['id'])->assertRedirectTo(site_url('buku-kas'));
        $this->withSession($pengurusSess)
            ->post('buku-kas/update/' . $trx['id'], $this->withCsrf(['judul' => 'Diubah Pengurus']))
            ->assertRedirectTo(site_url('buku-kas'));
        $this->assertSame('Input Oleh Pengurus', $trxModel->find($trx['id'])['judul']);

        $this->withSession($pengurusSess)
            ->post('buku-kas/hapus/' . $trx['id'], $this->withCsrf())
            ->assertRedirectTo(site_url('buku-kas'));
        $this->assertNotNull($trxModel->find($trx['id']));

        $this->withSession($pengurusSess)
            ->post('kategori/update/' . $kat['id'], $this->withCsrf(['nama_kategori' => 'X', 'warna_badge' => 'cyan']))
            ->assertRedirectTo(site_url('kategori'));
        $this->withSession($pengurusSess)
            ->post('kategori/hapus/' . $kat['id'], $this->withCsrf())
            ->assertRedirectTo(site_url('kategori'));
        $this->seeInDatabase('kategori_kas', ['id' => $kat['id']]);

        $this->withSession($pengurusSess)
            ->post('divisi/hapus/' . $div['id'], $this->withCsrf())
            ->assertRedirectTo(site_url('kategori'));
        $this->seeInDatabase('divisi', ['id' => $div['id']]);

        // 4. Pembina BISA mengedit dan menghapus transaksi, kategori, dan divisi
        $this->withSession($pembinaSess)->get('buku-kas/edit/' . $trx['id'])->assertStatus(200);
        $this->withSession($pembinaSess)
            ->post('buku-kas/update/' . $trx['id'], $this->withCsrf([
                'tanggal'             => '2026-11-30',
                'jenis'               => 'masuk',
                'kategori_id'         => 1,
                'divisi_id'           => 1,
                'judul'               => 'Diedit Oleh Pembina',
                'nominal'             => 300000,
                'metode_pembayaran'   => 'Tunai',
                'nomor_bukti'         => 'BKM-PGR-01',
                'status_rekonsiliasi' => 'cocok',
            ]))
            ->assertRedirectTo(site_url('buku-kas'));
        $this->assertSame('Diedit Oleh Pembina', $trxModel->find($trx['id'])['judul']);

        $this->withSession($pembinaSess)->post('buku-kas/hapus/' . $trx['id'], $this->withCsrf())->assertRedirectTo(site_url('buku-kas'));
        $this->assertNull($trxModel->find($trx['id']));

        $this->withSession($pembinaSess)
            ->post('kategori/update/' . $kat['id'], $this->withCsrf(['nama_kategori' => 'Kategori Diedit Pembina', 'warna_badge' => 'amber']))
            ->assertRedirectTo(site_url('kategori'));
        $this->seeInDatabase('kategori_kas', ['id' => $kat['id'], 'nama_kategori' => 'Kategori Diedit Pembina']);
        $this->withSession($pembinaSess)->post('kategori/hapus/' . $kat['id'], $this->withCsrf())->assertRedirectTo(site_url('kategori'));
        $this->dontSeeInDatabase('kategori_kas', ['id' => $kat['id']]);

        $this->withSession($pembinaSess)
            ->post('divisi/update/' . $div['id'], $this->withCsrf(['kode_divisi' => 'KREATIF2', 'nama_divisi' => 'Divisi Kreatif Update', 'warna_badge' => 'indigo', 'anggaran_bulanan' => 3500000]))
            ->assertRedirectTo(site_url('kategori'));
        $this->seeInDatabase('divisi', ['id' => $div['id'], 'kode_divisi' => 'KREATIF2', 'warna_badge' => 'indigo']);
        $this->withSession($pembinaSess)->post('divisi/hapus/' . $div['id'], $this->withCsrf())->assertRedirectTo(site_url('kategori'));
        $this->dontSeeInDatabase('divisi', ['id' => $div['id']]);
    }

    /**
     * Metode pengujian hapus akun khusus Admin (akun role 'admin' dan akun non-admin yang memiliki relasi transaksi dilindungi shield-lock/FK, sedangkan akun non-admin kosong berhasil dihapus) dari materi Teori P9 (FK RESTRICT) dan Teori P10 (RBAC Hapus Akun), berfungsi memvalidasi keamanan siklus hidup akun pengguna.
     */
    public function testAdminCanDeleteNonAdminAccountWhileAdminAndReferencedAccountsProtected(): void
    {
        // Buat 1 akun pembina baru tanpa riwayat transaksi agar aman dihapus
        $this->withSession($this->authSession())
            ->post('akun/simpan', $this->withCsrf([
                'nama'             => 'Pembina Baru Hapus',
                'email'            => 'hapus.pembina@velkasa.id',
                'jabatan'          => 'Pembina II',
                'role'             => 'pembina',
                'password'         => 'rahasia123',
                'password_confirm' => 'rahasia123',
            ]))
            ->assertRedirectTo(site_url('akun/manajemen'));

        $targetNew = $this->db->table('users')->where('email', 'hapus.pembina@velkasa.id')->get()->getRowArray();
        $this->assertNotNull($targetNew);

        $pengurusSess = [
            'isLoggedIn'   => true,
            'user_id'      => 3,
            'user_nama'    => 'Nayunda Krisna',
            'user_email'   => 'nayunda@velkasa.id',
            'user_role'    => 'pengurus',
            'user_jabatan' => 'Sekretaris Umum',
        ];
        $pembinaSess = [
            'isLoggedIn'   => true,
            'user_id'      => 4,
            'user_nama'    => 'Andika Prasetyo',
            'user_email'   => 'andika@velkasa.id',
            'user_role'    => 'pembina',
            'user_jabatan' => 'Ketua Umum',
        ];

        // 1. Pengurus & Pembina tidak boleh menghapus akun dan tidak melihat tombol hapus atau tautan manajemen
        foreach ([$pengurusSess, $pembinaSess] as $sess) {
            $html = (string) $this->withSession($sess)->get('akun')->getBody();
            $this->assertStringNotContainsString('akun/hapus/', $html);
            $this->assertStringNotContainsString('akun/manajemen', $html);

            $this->withSession($sess)
                ->post('akun/hapus/' . $targetNew['id'], $this->withCsrf())
                ->assertRedirectTo(site_url('akun'));
            $this->seeInDatabase('users', ['id' => $targetNew['id']]);
        }

        // 2. UI Admin di /akun/manajemen menampilkan tombol hapus hanya untuk non-admin, tidak untuk admin
        $adminHtml = (string) $this->withSession($this->authSession())->get('akun/manajemen')->getBody();
        $this->assertStringContainsString('akun/hapus/' . $targetNew['id'], $adminHtml);
        $this->assertStringNotContainsString('akun/hapus/1', $adminHtml);
        $this->assertStringNotContainsString('akun/hapus/2', $adminHtml);

        // 3. Admin tidak boleh menghapus akun dengan role admin
        $this->withSession($this->authSession())
            ->post('akun/hapus/2', $this->withCsrf())
            ->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', ['id' => 2, 'role' => 'admin']);

        // 4. Admin tidak boleh menghapus akun non-admin (ID 3 pengurus) yang sudah punya transaksi (proteksi FK)
        $this->withSession($this->authSession())
            ->post('akun/hapus/3', $this->withCsrf())
            ->assertRedirectTo(site_url('akun/manajemen'));
        $this->seeInDatabase('users', ['id' => 3]);

        // 5. Admin berhasil menghapus akun non-admin yang belum punya riwayat transaksi/log
        $this->withSession($this->authSession())
            ->post('akun/hapus/' . $targetNew['id'], $this->withCsrf())
            ->assertRedirectTo(site_url('akun/manajemen'));
        $this->dontSeeInDatabase('users', ['id' => $targetNew['id']]);
    }
}

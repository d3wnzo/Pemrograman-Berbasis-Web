<?php

namespace App\Controllers;

use App\Models\DivisiModel;
use App\Models\KategoriKasModel;
use App\Models\TransaksiKasModel;

/**
 * Metode Thin Controller MVC tanpa SQL langsung dengan percabangan view mode Login vs Publik Read-Only dan whitelist parameter GET dari materi Teori P11 (Konsep MVC: Controller Ringkas), Teori P10 (Validasi Query GET), dan Praktikum P8-P9 (View Dashboard), berfungsi mengambil seluruh metrik dari 3 Model lalu merender 'dashboard/index' untuk user login atau 'dashboard/public' untuk pengunjung.
 */
class DashboardController extends BaseController
{
    /**
     * Metode pembacaan filter GET ($this->request->getGet()) tervalidasi daftar bulan/opsi (in_array(..., true)) serta penyusunan array asosiatif payload ke View dari materi Teori P3 (Array Asosiatif & Casting), Teori P11 (Controller-Model-View), dan Praktikum P9-P10, berfungsi menyuplai data KPI, grafik arus kas, breakdown kategori/divisi, serapan anggaran, dan antrean audit ke Dashboard terautentikasi maupun portal transparansi publik.
     */
    public function index(): string
    {
        $isLoggedIn     = (bool) session()->get('isLoggedIn');
        $transaksiModel = new TransaksiKasModel();
        $kategoriModel  = new KategoriKasModel();
        $divisiModel    = new DivisiModel();

        $availableMonths = $transaksiModel->getAvailableMonths();
        $defaultBulan    = in_array('2026-11', $availableMonths, true) ? '2026-11' : $availableMonths[0];
        $requestedBulan  = trim((string) ($this->request->getGet('bulan') ?? $defaultBulan));
        $bulan = in_array($requestedBulan, $availableMonths, true) ? $requestedBulan : $defaultBulan;

        $periode = (string) ($this->request->getGet('periode') ?? '30_hari');
        if (!in_array($periode, ['30_hari', 'bulanan'], true)) {
            $periode = '30_hari';
        }

        $breakdownTab = (string) ($this->request->getGet('breakdown') ?? 'kategori');
        if (!in_array($breakdownTab, ['kategori', 'divisi'], true)) {
            $breakdownTab = 'kategori';
        }

        $kpis             = $transaksiModel->getDashboardKpis($bulan);
        $chartSeries      = $transaksiModel->getCashFlowChartSeries($bulan, $periode);
        $expenseKategori  = $transaksiModel->getExpenseBreakdownByCategory($bulan);
        $expenseDivisi    = $transaksiModel->getExpenseBreakdownByDivision($bulan);
        $divisiStats      = $divisiModel->getDivisiWithRealisasi($bulan);
        $rekonQueue       = $transaksiModel->getReconciliationQueue($bulan, 6);
        $recentActivities = $transaksiModel->getRecentActivities($bulan, 6);
        $kategoriList     = $kategoriModel->orderBy('tipe', 'ASC')->findAll();

        $data = [
            'title'            => $isLoggedIn ? 'Ringkasan Kas | Velkasa' : 'Portal Transparansi Kas | Velkasa',
            'activeMenu'       => 'dashboard',
            'isLoggedIn'       => $isLoggedIn,
            'bulan'            => $bulan,
            'availableMonths'  => $availableMonths,
            'periode'          => $periode,
            'breakdownTab'     => $breakdownTab,
            'kpis'             => $kpis,
            'chartSeries'      => $chartSeries,
            'expenseKategori'  => $expenseKategori,
            'expenseDivisi'    => $expenseDivisi,
            'divisiStats'      => $divisiStats,
            'rekonQueue'       => $rekonQueue,
            'recentActivities' => $recentActivities,
            'kategoriList'     => $kategoriList,
        ];

        return view($isLoggedIn ? 'dashboard/index' : 'dashboard/public', $data);
    }
}

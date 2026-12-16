<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Metode konfigurasi template pagination ($templates['velkasa_pager']) dengan jumlah item per halaman default dari materi Teori P10 (Slide 35-36 Pagination SQL) dan Praktikum P10 (Bootstrap 5 Pagination), berfungsi menautkan pager CI4 di Buku Kas ke view app/Views/pagers/velkasa_pager.php agar tombol halaman responsif dan mendukung tema terang/gelap.
 */
class Pager extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * Templates
     * --------------------------------------------------------------------------
     *
     * Pagination links are rendered out using views to configure their
     * appearance. This array contains aliases and the view names to
     * use when rendering the links.
     *
     * Within each view, the Pager object will be available as $pager,
     * and the desired group as $pagerGroup;
     *
     * @var array<string, string>
     */
    public array $templates = [
        'default_full'   => 'CodeIgniter\Pager\Views\default_full',
        'default_simple' => 'CodeIgniter\Pager\Views\default_simple',
        'default_head'   => 'CodeIgniter\Pager\Views\default_head',
        'velkasa_pager'   => 'App\Views\pagers\velkasa_pager',
    ];

    /**
     * --------------------------------------------------------------------------
     * Items Per Page
     * --------------------------------------------------------------------------
     *
     * The default number of results shown in a single page.
     */
    public int $perPage = 20;
}

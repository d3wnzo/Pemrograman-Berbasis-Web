<?php

use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Tests\Support\Libraries\ConfigReader;

/**
 * Metode Unit Testing PHPUnit (extends CIUnitTestCase) menggunakan Service Validation CI4 dan ekspresi reguler file (.env) dari materi Teori P11 (Slide 38 Pengujian Konseptual MVC) dan Praktikum P8 (Konfigurasi BaseURL & APPPATH CI4), berfungsi memverifikasi kesiapan direktori app/ serta keabsahan format URL dasar sebelum suite integrasi sistem dijalankan.
 *
 * @internal
 */
final class HealthTest extends CIUnitTestCase
{
    /**
     * Metode assertion direktori assertDirectoryExists() dari materi Teori P11 (Unit Testing MVC) dan Praktikum P8, berfungsi memastikan konstanta APPPATH mengarah ke folder app/ yang valid.
     */
    public function testIsDefinedAppPath(): void
    {
        $this->assertDirectoryExists(APPPATH);
    }

    /**
     * Metode validasi format URL memakai service('validation')->check(..., 'valid_url') terhadap konfigurasi .env dan Config\App dari materi Teori P11 dan Praktikum P8, berfungsi menjamin nilai baseURL valid bagi seluruh pemanggilan base_url() dan site_url().
     */
    public function testBaseUrlHasBeenSet(): void
    {
        $validation = service('validation');

        $env = false;

        // Check the baseURL in .env
        if (is_file(HOMEPATH . '.env')) {
            $env = preg_grep('/^app\.baseURL = ./', file(HOMEPATH . '.env')) !== false;
        }

        if ($env) {
            // BaseURL in .env is a valid URL?
            // phpunit.dist.xml sets app.baseURL in $_SERVER
            // So if you set app.baseURL in .env, it takes precedence
            $config = new App();
            $this->assertTrue(
                $validation->check($config->baseURL, 'valid_url'),
                'baseURL "' . $config->baseURL . '" in .env is not valid URL',
            );
        }

        // Get the baseURL in app/Config/App.php
        // You can't use Config\App, because phpunit.dist.xml sets app.baseURL
        $reader = new ConfigReader();

        // BaseURL in app/Config/App.php is a valid URL?
        $this->assertTrue(
            $validation->check($reader->baseURL, 'valid_url'),
            'baseURL "' . $reader->baseURL . '" in app/Config/App.php is not valid URL',
        );
    }
}

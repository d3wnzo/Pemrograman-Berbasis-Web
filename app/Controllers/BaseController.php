<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Metode OOP Abstract Base Class (abstract class BaseController extends Controller) dari materi Teori P2 (Abstract Class & Inheritance) dan Praktikum P8 (Controller CI4), berfungsi mewariskan layanan HTTP Request, Response, Logger, Validator, dan helper global kepada seluruh 6 controller turunan secara seragam.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * Metode lifecycle initialization override initController() dari materi Teori P2 (Inheritance parent::) dan Praktikum P8 (CI4 Controller), berfungsi menyiapkan objek Request, Response, dan PSR Logger sebelum aksi method controller dijalankan.
     *
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }
}

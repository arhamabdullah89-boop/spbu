<?php

namespace App\Controllers;

use App\Libraries\AuditService;
use App\Libraries\FileVaultService;
use App\Libraries\SpbuContext;
use CodeIgniter\Controller;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['url', 'form', 'spbu'];

    protected BaseConnection $db;
    protected SpbuContext $spbu;
    protected AuditService $audit;
    protected FileVaultService $vault;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->db    = Database::connect();
        $this->spbu  = new SpbuContext($this->db);
        $this->audit = new AuditService();
        $this->vault = new FileVaultService();
    }

    /**
     * Build common view context injected into every authenticated page.
     */
    protected function viewData(string $title, string $activeMenu, array $extra = []): array
    {
        $session  = session();
        $spbuInfo = $this->spbu->getActiveSpbuInfo();

        return array_merge([
            'pageTitle'    => $title,
            'activeMenu'   => $activeMenu,
            'userNama'     => (string) ($session->get('nama_lengkap') ?? 'Petugas SPBU'),
            'username'     => (string) ($session->get('username') ?? ''),
            'userRole'     => (string) ($session->get('role') ?? 'kasir'),
            'isPusat'      => $this->spbu->isPusat(),
            'spbuId'       => (int) $spbuInfo['id'],
            'spbuKode'     => (string) $spbuInfo['kode_spbu'],
            'spbuNama'     => (string) $spbuInfo['nama_spbu'],
            'spbuLengkap'  => (string) $spbuInfo['nama_lengkap'],
            'jumlahShift'  => (int) $spbuInfo['jumlah_shift'],
            'allUnits'     => $this->spbu->isPusat() ? $this->spbu->getAllUnits() : [],
        ], $extra);
    }
}

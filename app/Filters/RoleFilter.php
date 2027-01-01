<?php

namespace App\Filters;

use App\Libraries\AuditService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $role    = (string) ($session->get('role') ?? 'kasir');

        // Role 'pusat' (Direksi / Pajak Pusat) always has full access
        if ($role === 'pusat') {
            return null;
        }

        $allowedRoles = is_array($arguments) ? $arguments : [];
        if (! empty($allowedRoles) && ! in_array($role, $allowedRoles, true)) {
            $uri = (string) $request->getUri()->getPath();
            (new AuditService())->log('AKSES_DITOLAK', $uri, "Role '{$role}' mencoba mengakses halaman terbatas.");

            $fallbackUrl = $role === 'operator' ? '/operator/meter' : '/dashboard';
            return redirect()->to($fallbackUrl)->with('error', 'Akses Ditolak: Akun (' . strtoupper($role) . ') tidak memiliki izin membuka halaman tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}

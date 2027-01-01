<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class LoginThrottleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtolower($request->getMethod()) !== 'post') {
            return null;
        }

        $throttler = Services::throttler();
        $key       = 'login_attempt_' . md5((string) $request->getIPAddress());

        // Maximum 8 login attempts per 60 seconds per IP
        if ($throttler->check($key, 8, MINUTE) === false) {
            return redirect()->to('/login')->with('error', 'Terlalu banyak percobaan login. Demi keamanan, silakan tunggu 1 menit sebelum mencoba kembali.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}

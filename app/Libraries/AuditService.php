<?php

namespace App\Libraries;

use Config\Database;
use Config\Services;

class AuditService
{
    public function log(string $aksi, string $halaman, string $detail, ?int $spbuId = null): void
    {
        try {
            $db      = Database::connect();
            $session = session();
            $request = Services::request();

            $username = (string) ($session->get('username') ?: ($session->get('nama_lengkap') ?: 'system'));
            if ($spbuId === null) {
                $ctx    = new SpbuContext($db);
                $spbuId = $session->get('user_id') ? $ctx->getActiveSpbuId() : 1;
            }

            $ip = method_exists($request, 'getIPAddress') ? (string) $request->getIPAddress() : '';
            $detailWithMeta = $detail . ($ip !== '' ? " [IP: {$ip}]" : '');

            $db->table('audit_log')->insert([
                'id_spbu'          => $spbuId,
                'waktu'            => date('Y-m-d H:i:s'),
                'username'         => mb_substr($username, 0, 50),
                'aksi'             => mb_substr(strtoupper($aksi), 0, 100),
                'halaman'          => mb_substr($halaman, 0, 50),
                'detail_perubahan' => $detailWithMeta,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AuditService::log failed: ' . $e->getMessage());
        }
    }
}

<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

class FileController extends BaseController
{
    /**
     * Serve uploaded documents securely after verifying authentication AND SPBU ownership in DB.
     */
    public function show(string $category, string $filename): ResponseInterface
    {
        $safeName = basename($filename);
        $spbuId   = $this->spbu->getActiveSpbuId();
        $isPusat  = $this->spbu->isPusat();

        $allowed = false;

        if ($category === 'bukti_so') {
            $q = $this->db->table('pembelian_so')->where('bukti_file', $safeName);
            if (! $isPusat) {
                $q->where('id_spbu', $spbuId);
            }
            $allowed = $q->countAllResults() > 0;
        } elseif ($category === 'bukti_lo') {
            $q = $this->db->table('penerimaan_bbm')->where('bukti_lo', $safeName);
            if (! $isPusat) {
                $q->where('id_spbu', $spbuId);
            }
            $allowed = $q->countAllResults() > 0;
        } elseif ($category === 'foto_meter') {
            $q = $this->db->table('penjualan_nozzle')->where('foto_meter', $safeName);
            if (! $isPusat) {
                $q->where('id_spbu', $spbuId);
            }
            if ((string) session()->get('role') === 'operator') {
                $q->where('user_id', (int) session()->get('user_id'));
            }
            $allowed = $q->countAllResults() > 0;
        } elseif ($category === 'bukti_nontunai') {
            $q = $this->db->table('pembayaran_non_tunai')->where('bukti_foto', $safeName);
            if (! $isPusat) {
                $q->where('id_spbu', $spbuId);
            }
            if ((string) session()->get('role') === 'operator') {
                $q->where('user_id', (int) session()->get('user_id'));
            }
            $allowed = $q->countAllResults() > 0;
        } elseif ($category === 'nota') {
            $q1 = $this->db->table('pengeluaran_shift')->where('bukti_nota', $safeName);
            $q2 = $this->db->table('buku_kas_keuangan')->where('bukti_nota', $safeName);
            $q3 = $this->db->table('mutasi_rekening_bank')->where('bukti_file', $safeName);
            if (! $isPusat) {
                $q1->where('id_spbu', $spbuId);
                $q2->where('id_spbu', $spbuId);
                $q3->where('id_spbu', $spbuId);
            }
            $allowed = ($q1->countAllResults() > 0) || ($q2->countAllResults() > 0) || ($q3->countAllResults() > 0);
        }

        if (! $allowed) {
            throw PageNotFoundException::forPageNotFound('Berkas tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $path = $this->vault->resolvePath($category, $safeName);
        if ($path === null) {
            throw PageNotFoundException::forPageNotFound('Berkas fisik tidak ditemukan di penyimpanan.');
        }

        $mime = mime_content_type($path) ?: 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }
}

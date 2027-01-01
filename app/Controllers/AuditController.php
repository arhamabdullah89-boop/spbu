<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class AuditController extends BaseController
{
    public function index(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tglAudit   = valid_date($this->request->getGet('tanggal'), date('Y-m-d'));
        $searchLog  = trim((string) ($this->request->getGet('q') ?? ''));
        $aksiFilter = trim((string) ($this->request->getGet('aksi') ?? ''));

        $shiftNames = $this->spbu->getAllowedShiftNames($spbuId);

        $shiftCards = [];
        foreach ($shiftNames as $sh) {
            $st = $this->db->table('status_shift')
                ->where('id_spbu', $spbuId)
                ->where('tanggal', $tglAudit)
                ->where('shift', $sh)
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            $sales = $this->db->table('penjualan_nozzle')
                ->select('COALESCE(SUM(liter_terjual), 0) AS lit, COALESCE(SUM(total_rupiah), 0) AS rp')
                ->where('id_spbu', $spbuId)
                ->where('tanggal', $tglAudit)
                ->where('shift', $sh)
                ->get()
                ->getRowArray();

            $exp = $this->db->table('pengeluaran_shift')
                ->select('COALESCE(SUM(nominal), 0) AS klr')
                ->where('id_spbu', $spbuId)
                ->where('tanggal', $tglAudit)
                ->where('shift', $sh)
                ->get()
                ->getRowArray();

            $shiftCards[] = [
                'shift'        => $sh,
                'status'       => $st['status'] ?? 'terbuka',
                'dikunci_oleh' => $st['dikunci_oleh'] ?? '-',
                'waktu_kunci'  => $st['waktu_kunci'] ?? null,
                'liter'        => (float) ($sales['lit'] ?? 0),
                'omzet'        => (float) ($sales['rp'] ?? 0),
                'pengeluaran'  => (float) ($exp['klr'] ?? 0),
            ];
        }

        // Filterable Audit Trail
        $logBuilder = $this->db->table('audit_log')
            ->where('id_spbu', $spbuId);

        if ($aksiFilter !== '') {
            $logBuilder->where('aksi', $aksiFilter);
        }
        if ($searchLog !== '') {
            $logBuilder->groupStart()
                ->like('username', $searchLog)
                ->orLike('aksi', $searchLog)
                ->orLike('halaman', $searchLog)
                ->orLike('detail_perubahan', $searchLog)
                ->groupEnd();
        }

        $auditLogs = $logBuilder->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();

        $distinctAksi = $this->db->table('audit_log')
            ->select('aksi')
            ->where('id_spbu', $spbuId)
            ->distinct()
            ->orderBy('aksi', 'ASC')
            ->get()
            ->getResultArray();

        return view('audit/index', $this->viewData('Kunci Shift & Audit Trail', 'audit', [
            'tglAudit'     => $tglAudit,
            'searchLog'    => $searchLog,
            'aksiFilter'   => $aksiFilter,
            'shiftCards'   => $shiftCards,
            'auditLogs'    => $auditLogs,
            'distinctAksi' => array_column($distinctAksi, 'aksi'),
        ]));
    }

    public function ubahStatusShift(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $shiftNames = $this->spbu->getAllowedShiftNames($spbuId);

        $tglShift  = valid_date((string) $this->request->getPost('tanggal_shift'), '');
        $namaShift = trim((string) $this->request->getPost('nama_shift'));
        $aksi      = trim((string) $this->request->getPost('aksi_status'));

        if ($tglShift === '' || ! in_array($namaShift, $shiftNames, true) || ! in_array($aksi, ['terkunci', 'terbuka'], true)) {
            return redirect()->back()->with('error', 'Parameter penguncian shift tidak valid.');
        }

        $oleh  = (string) (session()->get('nama_lengkap') ?? 'Supervisor');
        $waktu = date('Y-m-d H:i:s');

        $existing = $this->db->table('status_shift')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tglShift)
            ->where('shift', $namaShift)
            ->get()
            ->getRowArray();

        if ($existing) {
            $this->db->table('status_shift')
                ->where('id', (int) $existing['id'])
                ->where('id_spbu', $spbuId)
                ->update([
                    'status'       => $aksi,
                    'dikunci_oleh' => $oleh,
                    'waktu_kunci'  => $waktu,
                ]);
        } else {
            $this->db->table('status_shift')->insert([
                'id_spbu'      => $spbuId,
                'tanggal'      => $tglShift,
                'shift'        => $namaShift,
                'status'       => $aksi,
                'dikunci_oleh' => $oleh,
                'waktu_kunci'  => $waktu,
            ]);
        }

        $this->audit->log(
            strtoupper($aksi) . '_SHIFT',
            'audit',
            "[Unit {$spbuId}] Mengubah status {$namaShift} (" . tgl_id($tglShift) . ') menjadi ' . strtoupper($aksi)
        );

        return redirect()->to('/audit?tanggal=' . urlencode($tglShift))
            ->with('success', "Status {$namaShift} tanggal " . tgl_id($tglShift) . ' berhasil diubah menjadi ' . strtoupper($aksi) . '.');
    }
}

<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class OperatorController extends BaseController
{
    /**
     * Load live assigned nozzles for the logged-in user (empty array = all nozzles in unit).
     */
    private function getAssignedNozzles(int $userId): array
    {
        $row = $this->db->table('users')
            ->select('assigned_nozzles')
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        if (! $row || empty($row['assigned_nozzles'])) {
            return [];
        }

        $decoded = json_decode((string) $row['assigned_nozzles'], true);
        return is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];
    }

    public function meter(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $userId     = (int) session()->get('user_id');
        $userNama   = (string) (session()->get('nama_lengkap') ?? 'Operator');
        $hariIni    = date('Y-m-d');
        $shiftNames = $this->spbu->getAllowedShiftNames($spbuId);

        // Shift lock statuses for today
        $lockRows = $this->db->table('status_shift')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $hariIni)
            ->whereIn('shift', $shiftNames)
            ->get()
            ->getResultArray();
        $lockedShifts = [];
        foreach ($lockRows as $lr) {
            if (($lr['status'] ?? '') === 'terkunci') {
                $lockedShifts[$lr['shift']] = (string) ($lr['dikunci_oleh'] ?? 'SPV');
            }
        }

        // Load nozzles assigned to this operator (or all nozzles in unit if unassigned)
        $assigned = $this->getAssignedNozzles($userId);

        $nozzleBuilder = $this->db->table('master_nozzle')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC');
        if (! empty($assigned)) {
            $nozzleBuilder->whereIn('kode_nozzle', $assigned);
        }
        $nozzles = $nozzleBuilder->get()->getResultArray();

        $produkRows = $this->db->table('master_produk')->where('id_spbu', $spbuId)->get()->getResultArray();
        $hargaMap   = [];
        foreach ($produkRows as $pr) {
            $hargaMap[$pr['nama_produk']] = (float) $pr['harga_jual'];
        }

        // Batched latest meter_akhir per nozzle
        $lastMeters = $this->db->query("
            SELECT pn.nozzle_id, pn.meter_akhir
            FROM penjualan_nozzle pn
            INNER JOIN (
                SELECT nozzle_id, MAX(CONCAT(tanggal, '|', LPAD(id, 10, '0'))) AS max_key
                FROM penjualan_nozzle
                WHERE id_spbu = ?
                GROUP BY nozzle_id
            ) l ON pn.nozzle_id = l.nozzle_id AND CONCAT(pn.tanggal, '|', LPAD(pn.id, 10, '0')) = l.max_key
            WHERE pn.id_spbu = ?
        ", [$spbuId, $spbuId])->getResultArray();

        $meterMap = [];
        foreach ($lastMeters as $lm) {
            $meterMap[$lm['nozzle_id']] = (float) $lm['meter_akhir'];
        }

        $nozzleList = [];
        foreach ($nozzles as $n) {
            $nozzleList[] = [
                'kode_nozzle' => (string) $n['kode_nozzle'],
                'nama_produk' => (string) $n['nama_produk'],
                'keterangan'  => (string) ($n['keterangan'] ?? ''),
                'harga_jual'  => $hargaMap[$n['nama_produk']] ?? 0.0,
                'meter_akhir' => $meterMap[$n['kode_nozzle']] ?? 0.0,
            ];
        }

        // Operator's own submissions today (NO margin exposed!)
        $myLogs = $this->db->table('penjualan_nozzle')
            ->select('id, tanggal, shift, operator, nozzle_id, nama_produk, meter_awal, meter_akhir, tera, liter_terjual, harga_satuan, total_rupiah, foto_meter, status_verifikasi, diverifikasi_oleh')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $hariIni)
            ->groupStart()
                ->where('user_id', $userId)
                ->orWhere('operator', $userNama)
            ->groupEnd()
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        // Operator's own Kupon / Non-Tunai submissions today
        $myNonTunai = $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $hariIni)
            ->groupStart()
                ->where('user_id', $userId)
                ->orWhere('operator', $userNama)
            ->groupEnd()
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $myTotalKupon    = 0.0;
        $myTotalNonTunai = 0.0;
        foreach ($myNonTunai as $nt) {
            if ($nt['jenis'] === 'kupon_bbm') {
                $myTotalKupon += (float) $nt['nominal'];
            } else {
                $myTotalNonTunai += (float) $nt['nominal'];
            }
        }

        $instansiList = $this->db->table('master_instansi')
            ->where('id_spbu', $spbuId)
            ->where('status_aktif', 'aktif')
            ->orderBy('nama_instansi', 'ASC')
            ->get()
            ->getResultArray();

        $myTotalLiter = array_sum(array_map(static fn ($r) => (float) $r['liter_terjual'], $myLogs));
        $myTotalOmzet = array_sum(array_map(static fn ($r) => (float) $r['total_rupiah'], $myLogs));
        $myTotalSetor = $myTotalOmzet - $myTotalKupon - $myTotalNonTunai;
        $pendingCount = count(array_filter($myLogs, static fn ($r) => ($r['status_verifikasi'] ?? 'terverifikasi') === 'menunggu'));

        return view('operator/meter', $this->viewData('Portal Operator Nozzle (HP)', 'operator_meter', [
            'hariIni'         => $hariIni,
            'shiftNames'      => $shiftNames,
            'lockedShifts'    => $lockedShifts,
            'nozzleList'      => $nozzleList,
            'assignedCount'   => count($assigned),
            'myLogs'          => $myLogs,
            'myNonTunai'      => $myNonTunai,
            'myTotalKupon'    => $myTotalKupon,
            'myTotalNonTunai' => $myTotalNonTunai,
            'myTotalLiter'    => $myTotalLiter,
            'myTotalOmzet'    => $myTotalOmzet,
            'myTotalSetor'    => $myTotalSetor,
            'pendingCount'    => $pendingCount,
            'instansiList'    => $instansiList,
            'metodeList'      => NonTunaiController::METODE_LIST,
        ]));
    }

    public function simpanMeter(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $userId     = (int) session()->get('user_id');
        $userNama   = (string) (session()->get('nama_lengkap') ?? 'Operator');
        $shiftNames = $this->spbu->getAllowedShiftNames($spbuId);

        // Always lock date to today on Operator HP Portal to prevent backdating
        $tanggal    = date('Y-m-d');
        $shift      = trim((string) $this->request->getPost('shift'));
        $nozzleId   = trim((string) $this->request->getPost('nozzle_id'));
        $meterAwal  = (float) $this->request->getPost('meter_awal');
        $meterAkhir = (float) $this->request->getPost('meter_akhir');
        $tera       = max(0.0, (float) $this->request->getPost('tera'));

        if (! in_array($shift, $shiftNames, true) || $nozzleId === '') {
            return redirect()->back()->withInput()->with('error', 'Pilih shift dan nozzle yang valid terlebih dahulu.');
        }

        // Security 1: Enforce shift lock
        $lock = $this->spbu->getShiftLock($tanggal, $shift, $spbuId);
        if ($lock) {
            return redirect()->back()->withInput()->with(
                'error',
                "{$shift} hari ini sudah DIKUNCI oleh {$lock['dikunci_oleh']}. Hubungi Admin/Supervisor jika ada revisi."
            );
        }

        // Security 2: Verify nozzle assignment (if operator has specific assigned nozzles)
        $assigned = $this->getAssignedNozzles($userId);
        if (! empty($assigned) && ! in_array($nozzleId, $assigned, true)) {
            return redirect()->back()->withInput()->with('error', 'Nozzle tersebut bukan bagian dari penugasan akun Anda.');
        }

        // Security 3: Verify nozzle belongs to active SPBU and fetch authoritative product & price
        $nozzle = $this->db->table('master_nozzle')
            ->where('id_spbu', $spbuId)
            ->where('kode_nozzle', $nozzleId)
            ->get()
            ->getRowArray();

        if (! $nozzle) {
            return redirect()->back()->withInput()->with('error', 'Nozzle tidak ditemukan pada unit SPBU Anda.');
        }

        if ($meterAkhir < $meterAwal) {
            return redirect()->back()->withInput()->with('error', 'Meter Akhir (' . num($meterAkhir, 2) . ') tidak boleh lebih kecil dari Meter Awal (' . num($meterAwal, 2) . ').');
        }

        $literTerjual = round(($meterAkhir - $meterAwal) - $tera, 2);
        if ($literTerjual < 0) {
            return redirect()->back()->withInput()->with('error', 'Volume tera melebihi selisih meter totalisator.');
        }

        // Optional dispenser meter photo upload from smartphone camera
        $upload = $this->vault->upload($this->request->getFile('foto_meter'), 'foto_meter', "MTR_U{$spbuId}_OP{$userId}");
        if (! $upload['ok']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }

        $namaProduk = (string) $nozzle['nama_produk'];
        $produk     = $this->db->table('master_produk')
            ->where('id_spbu', $spbuId)
            ->where('nama_produk', $namaProduk)
            ->get()
            ->getRowArray();

        $hargaJual    = (float) ($produk['harga_jual'] ?? 0);
        $hargaBeli    = (float) ($produk['harga_beli'] ?? 0);
        $totalRupiah  = round($literTerjual * $hargaJual, 2);
        $marginRupiah = round($literTerjual * ($hargaJual - $hargaBeli), 2);

        $this->db->table('penjualan_nozzle')->insert([
            'id_spbu'           => $spbuId,
            'user_id'           => $userId,
            'tanggal'           => $tanggal,
            'shift'             => $shift,
            'operator'          => mb_substr($userNama, 0, 50),
            'nozzle_id'         => $nozzleId,
            'nama_produk'       => $namaProduk,
            'meter_awal'        => $meterAwal,
            'meter_akhir'       => $meterAkhir,
            'tera'              => $tera,
            'liter_terjual'     => $literTerjual,
            'harga_satuan'      => $hargaJual,
            'total_rupiah'      => $totalRupiah,
            'margin_rupiah'     => $marginRupiah,
            'sumber_input'      => 'operator_hp',
            'foto_meter'        => $upload['filename'],
            'status_verifikasi' => 'menunggu',
        ]);

        $this->audit->log(
            'INPUT_NOZZLE_HP',
            'operator/meter',
            "[Unit {$spbuId}] Operator HP {$userNama} kirim {$nozzleId} ({$shift}): " . num($meterAwal, 2) . ' → ' . num($meterAkhir, 2) . ' (' . num($literTerjual, 2) . ' L / ' . rp($totalRupiah) . ')'
        );

        return redirect()->to('/operator/meter')
            ->with('success', "Berhasil dikirim! {$nozzleId} ({$shift}): " . num($literTerjual, 2) . ' L • Setoran: ' . rp($totalRupiah) . ' (menunggu verifikasi Admin).');
    }

    public function hapusMeter(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $userId = (int) session()->get('user_id');

        $row = $this->db->table('penjualan_nozzle')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data input tidak ditemukan atau bukan milik akun Anda.');
        }

        if (($row['status_verifikasi'] ?? '') === 'terverifikasi') {
            return redirect()->back()->with('error', 'Data sudah diverifikasi Admin sehingga tidak dapat dibatalkan dari HP.');
        }

        $lock = $this->spbu->getShiftLock((string) $row['tanggal'], (string) $row['shift'], $spbuId);
        if ($lock) {
            return redirect()->back()->with('error', "{$row['shift']} sudah dikunci oleh {$lock['dikunci_oleh']}.");
        }

        if (! empty($row['foto_meter'])) {
            $this->vault->delete('foto_meter', (string) $row['foto_meter']);
        }

        $this->db->table('penjualan_nozzle')->where('id', $id)->where('id_spbu', $spbuId)->where('user_id', $userId)->delete();
        $this->audit->log('BATAL_NOZZLE_HP', 'operator/meter', "[Unit {$spbuId}] Operator batalkan input #{$id} ({$row['nozzle_id']} {$row['liter_terjual']} L)");

        return redirect()->to('/operator/meter')->with('success', "Input {$row['nozzle_id']} berhasil dibatalkan. Silakan input ulang bila perlu.");
    }

    public function simpanNonTunai(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $userId     = (int) session()->get('user_id');
        $userNama   = (string) (session()->get('nama_lengkap') ?? 'Operator');
        $shiftNames = $this->spbu->getAllowedShiftNames($spbuId);

        $tanggal    = date('Y-m-d');
        $shift      = trim((string) $this->request->getPost('shift_nt'));
        $jenis      = trim((string) $this->request->getPost('jenis_nt'));
        $idInstansi = (int) $this->request->getPost('id_instansi_nt');
        $namaManual = trim((string) $this->request->getPost('nama_instansi_manual_nt'));
        $nomorRef   = trim((string) $this->request->getPost('nomor_ref_nt'));
        $nominal    = round((float) $this->request->getPost('nominal_nt'), 2);
        $keterangan = trim((string) $this->request->getPost('keterangan_nt'));

        if (! in_array($shift, $shiftNames, true) || ! array_key_exists($jenis, NonTunaiController::METODE_LIST) || $nomorRef === '' || $nominal <= 0) {
            return redirect()->back()->withInput()->with('error', 'Lengkapi shift, metode bayar, nomor seri/referensi, dan nominal (> 0).');
        }

        $lock = $this->spbu->getShiftLock($tanggal, $shift, $spbuId);
        if ($lock) {
            return redirect()->back()->with('error', "{$shift} hari ini sudah DIKUNCI oleh {$lock['dikunci_oleh']}.");
        }

        $isKupon     = ($jenis === 'kupon_bbm');
        $finalInstId = null;
        $finalInstNm = null;

        if ($isKupon) {
            if ($idInstansi > 0) {
                $ins = $this->db->table('master_instansi')
                    ->where('id', $idInstansi)
                    ->where('id_spbu', $spbuId)
                    ->where('status_aktif', 'aktif')
                    ->get()
                    ->getRowArray();
                if (! $ins) {
                    return redirect()->back()->with('error', 'Instansi kupon tidak valid.');
                }
                $finalInstId = (int) $ins['id'];
                $finalInstNm = (string) $ins['nama_instansi'];
            } elseif ($namaManual !== '') {
                $finalInstNm = mb_substr($namaManual, 0, 120);
            } else {
                return redirect()->back()->with('error', 'Untuk Kupon BBM, pilih nama instansi terlebih dahulu.');
            }
        } elseif ($namaManual !== '') {
            $finalInstNm = mb_substr($namaManual, 0, 120);
        }

        // Anti-duplicate reference check
        $dup = $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('jenis', $jenis)
            ->where('nomor_referensi', $nomorRef)
            ->countAllResults();
        if ($dup > 0) {
            return redirect()->back()->with('error', "Nomor seri/ref '{$nomorRef}' sudah pernah dikirim sebelumnya!");
        }

        $upload = $this->vault->upload($this->request->getFile('bukti_nt'), 'bukti_nontunai', "NT_U{$spbuId}_OP{$userId}");
        if (! $upload['ok']) {
            return redirect()->back()->with('error', $upload['error']);
        }

        $this->db->transStart();
        $idBukuKas = null;
        if ($isKupon) {
            $this->db->table('buku_kas_keuangan')->insert([
                'id_spbu'       => $spbuId,
                'tanggal'       => $tanggal,
                'kategori'      => 'piutang_baru',
                'pihak_terkait' => $finalInstNm,
                'keterangan'    => mb_substr("Kupon BBM [{$nomorRef}] — {$finalInstNm} (HP: {$userNama})", 0, 255),
                'nominal'       => $nominal,
            ]);
            $idBukuKas = (int) $this->db->insertID();
        }

        $this->db->table('pembayaran_non_tunai')->insert([
            'id_spbu'           => $spbuId,
            'user_id'           => $userId,
            'tanggal'           => $tanggal,
            'shift'             => $shift,
            'operator'          => mb_substr($userNama, 0, 60),
            'jenis'             => $jenis,
            'id_instansi'       => $finalInstId,
            'nama_instansi'     => $finalInstNm,
            'nomor_referensi'   => mb_substr($nomorRef, 0, 80),
            'nominal'           => $nominal,
            'keterangan'        => mb_substr($keterangan, 0, 255),
            'bukti_foto'        => $upload['filename'],
            'sumber_input'      => 'operator_hp',
            'status_verifikasi' => 'menunggu',
            'id_buku_kas'       => $idBukuKas,
            'status_lunas'      => $isKupon ? 'belum' : 'lunas',
        ]);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            $this->vault->delete('bukti_nontunai', $upload['filename']);
            return redirect()->back()->with('error', 'Gagal mengirim bukti kupon/non-tunai.');
        }

        $lbl = NonTunaiController::METODE_LIST[$jenis]['short'];
        $this->audit->log('INPUT_NON_TUNAI_HP', 'operator/meter', "[Unit {$spbuId}] Operator HP {$userNama} kirim {$lbl} ({$nomorRef}) " . rp($nominal));

        return redirect()->to('/operator/meter')->with('success', "{$lbl} '{$nomorRef}' (" . rp($nominal) . ') terkirim! Uang tunai wajib setor Anda otomatis berkurang.');
    }

    public function hapusNonTunai(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $userId = (int) session()->get('user_id');

        $row = $this->db->table('pembayaran_non_tunai')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data tidak ditemukan atau bukan milik akun Anda.');
        }
        if ($row['status_verifikasi'] === 'terverifikasi') {
            return redirect()->back()->with('error', 'Data sudah diverifikasi Admin sehingga tidak dapat dibatalkan.');
        }
        if ($row['jenis'] === 'kupon_bbm' && $row['status_lunas'] === 'lunas') {
            return redirect()->back()->with('error', 'Kupon sudah lunas.');
        }

        $this->db->transStart();
        if (! empty($row['id_buku_kas'])) {
            $this->db->table('buku_kas_keuangan')->where('id', (int) $row['id_buku_kas'])->where('id_spbu', $spbuId)->delete();
        }
        $this->db->table('pembayaran_non_tunai')->where('id', $id)->where('id_spbu', $spbuId)->where('user_id', $userId)->delete();
        $this->db->transComplete();

        if (! empty($row['bukti_foto'])) {
            $this->vault->delete('bukti_nontunai', (string) $row['bukti_foto']);
        }

        $this->audit->log('BATAL_NON_TUNAI_HP', 'operator/meter', "[Unit {$spbuId}] Operator batalkan {$row['jenis']} #{$id} ({$row['nomor_referensi']})");

        return redirect()->to('/operator/meter')->with('success', "Kiriman {$row['nomor_referensi']} berhasil dibatalkan.");
    }
}

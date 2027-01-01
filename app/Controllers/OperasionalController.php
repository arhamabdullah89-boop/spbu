<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class OperasionalController extends BaseController
{
    public function index(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tglFilter  = valid_date($this->request->getGet('tanggal'), date('Y-m-d'));
        $shiftNames = $this->spbu->getAllowedShiftNames($spbuId);

        // 1. Merged & deduplicated Operator List (master_karyawan + master_operator + users[role=operator])
        $opKaryawan = $this->db->table('master_karyawan')
            ->select('nama_karyawan AS nama')
            ->where('id_spbu', $spbuId)
            ->where('jabatan', 'Operator')
            ->where('status_aktif', 'aktif')
            ->get()
            ->getResultArray();

        $opMaster = $this->db->table('master_operator')
            ->select('nama_operator AS nama')
            ->where('id_spbu', $spbuId)
            ->get()
            ->getResultArray();

        $opUsers = $this->db->table('users')
            ->select('nama_lengkap AS nama')
            ->where('id_spbu', $spbuId)
            ->where('role', 'operator')
            ->where('status_aktif', 'aktif')
            ->get()
            ->getResultArray();

        $opMap = [];
        foreach (array_merge($opKaryawan, $opMaster, $opUsers) as $o) {
            $n = trim((string) $o['nama']);
            if ($n !== '') {
                $opMap[strtolower($n)] = $n;
            }
        }
        $operatorList = array_values($opMap);
        natcasesort($operatorList);
        $operatorList = array_values($operatorList);

        // 2. Tank Early-Warning Alerts
        $tanks = $this->db->table('master_tangki')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $latestStocks = $this->db->query("
            SELECT kt.kode_tangki, kt.stok_fisik
            FROM kontrol_tangki kt
            INNER JOIN (
                SELECT kode_tangki, MAX(CONCAT(tanggal, '|', LPAD(id, 10, '0'))) AS max_key
                FROM kontrol_tangki
                WHERE id_spbu = ?
                GROUP BY kode_tangki
            ) l ON kt.kode_tangki = l.kode_tangki AND CONCAT(kt.tanggal, '|', LPAD(kt.id, 10, '0')) = l.max_key
            WHERE kt.id_spbu = ?
        ", [$spbuId, $spbuId])->getResultArray();

        $stockByTank = [];
        foreach ($latestStocks as $s) {
            $stockByTank[$s['kode_tangki']] = (float) $s['stok_fisik'];
        }

        $tankAlerts = [];
        foreach ($tanks as $t) {
            $kode = (string) $t['kode_tangki'];
            if (! array_key_exists($kode, $stockByTank)) {
                continue;
            }
            $fisik     = $stockByTank[$kode];
            $kapasitas = (float) ($t['kapasitas_maks'] ?? 0);
            $dead      = (float) ($t['dead_stock'] ?? 0);
            $persen    = $kapasitas > 0 ? round(($fisik / $kapasitas) * 100, 1) : 0;

            if ($dead > 0 && $fisik <= $dead) {
                $tankAlerts[] = [
                    'level'  => 'bahaya',
                    'kode'   => $kode,
                    'produk' => $t['nama_produk'],
                    'fisik'  => $fisik,
                    'persen' => $persen,
                    'pesan'  => 'Menyentuh batas Dead Stock (' . num($dead) . ' L)! Segera tebus SO.',
                ];
            } elseif ($kapasitas > 0 && $persen <= 25) {
                $tankAlerts[] = [
                    'level'  => 'peringatan',
                    'kode'   => $kode,
                    'produk' => $t['nama_produk'],
                    'fisik'  => $fisik,
                    'persen' => $persen,
                    'pesan'  => 'Stok tangki menipis (' . $persen . '% dari kapasitas).',
                ];
            }
        }

        // 3. Nozzle List hydrated with latest price & latest meter_akhir
        $nozzles = $this->db->table('master_nozzle')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $produkRows = $this->db->table('master_produk')
            ->where('id_spbu', $spbuId)
            ->get()
            ->getResultArray();
        $hargaMap = [];
        foreach ($produkRows as $pr) {
            $hargaMap[$pr['nama_produk']] = (float) $pr['harga_jual'];
        }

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
                'id'          => (int) $n['id'],
                'kode_nozzle' => (string) $n['kode_nozzle'],
                'nama_produk' => (string) $n['nama_produk'],
                'keterangan'  => (string) ($n['keterangan'] ?? ''),
                'harga_jual'  => $hargaMap[$n['nama_produk']] ?? 0.0,
                'meter_akhir' => $meterMap[$n['kode_nozzle']] ?? 0.0,
            ];
        }

        // 4. Logs for selected date
        $pengeluaranList = $this->db->table('pengeluaran_shift')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tglFilter)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $penjualanList = $this->db->table('penjualan_nozzle')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tglFilter)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        // 5. Rekap Setoran Per Operator + Pending HP Verification Counter
        $rekapOperator = [];
        $pendingHpCount = 0;
        foreach ($penjualanList as $row) {
            $opKey = trim((string) ($row['operator'] ?: 'Tanpa Nama'));
            if (! isset($rekapOperator[$opKey])) {
                $rekapOperator[$opKey] = [
                    'operator'  => $opKey,
                    'count'     => 0,
                    'liter'     => 0.0,
                    'omzet'     => 0.0,
                    'pot_kupon' => 0.0,
                    'pot_nt'    => 0.0,
                    'pending'   => 0,
                    'hp_count'  => 0,
                ];
            }
            $rekapOperator[$opKey]['count'] += 1;
            $rekapOperator[$opKey]['liter'] += (float) $row['liter_terjual'];
            $rekapOperator[$opKey]['omzet'] += (float) $row['total_rupiah'];
            if (($row['sumber_input'] ?? 'admin') === 'operator_hp') {
                $rekapOperator[$opKey]['hp_count'] += 1;
            }
            if (($row['status_verifikasi'] ?? 'terverifikasi') === 'menunggu') {
                $rekapOperator[$opKey]['pending'] += 1;
                $pendingHpCount += 1;
            }
        }

        // 6. Kupon BBM & Non-Tunai for selected date
        $nonTunaiList = $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tglFilter)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $sumKupon       = 0.0;
        $sumNonTunai    = 0.0;
        $pendingNtCount = 0;
        foreach ($nonTunaiList as $nt) {
            $opKey = trim((string) ($nt['operator'] ?: 'Tanpa Nama'));
            if (! isset($rekapOperator[$opKey])) {
                $rekapOperator[$opKey] = [
                    'operator'  => $opKey,
                    'count'     => 0,
                    'liter'     => 0.0,
                    'omzet'     => 0.0,
                    'pot_kupon' => 0.0,
                    'pot_nt'    => 0.0,
                    'pending'   => 0,
                    'hp_count'  => 0,
                ];
            }
            if ($nt['jenis'] === 'kupon_bbm') {
                $sumKupon += (float) $nt['nominal'];
                $rekapOperator[$opKey]['pot_kupon'] += (float) $nt['nominal'];
            } else {
                $sumNonTunai += (float) $nt['nominal'];
                $rekapOperator[$opKey]['pot_nt'] += (float) $nt['nominal'];
            }
            if (($nt['status_verifikasi'] ?? 'terverifikasi') === 'menunggu') {
                $pendingNtCount += 1;
            }
        }

        $instansiList = $this->db->table('master_instansi')
            ->where('id_spbu', $spbuId)
            ->where('status_aktif', 'aktif')
            ->orderBy('nama_instansi', 'ASC')
            ->get()
            ->getResultArray();

        $produkList = $this->db->table('master_produk')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        // Active operator HP accounts count for this unit
        $aktifAkunOp = $this->db->table('users')
            ->where('id_spbu', $spbuId)
            ->where('role', 'operator')
            ->where('status_aktif', 'aktif')
            ->countAllResults();

        $sumLiter       = array_sum(array_map(static fn ($r) => (float) $r['liter_terjual'], $penjualanList));
        $sumOmzet       = array_sum(array_map(static fn ($r) => (float) $r['total_rupiah'], $penjualanList));
        $sumMargin      = array_sum(array_map(static fn ($r) => (float) $r['margin_rupiah'], $penjualanList));
        $sumKeluar      = array_sum(array_map(static fn ($r) => (float) $r['nominal'], $pengeluaranList));
        $tunaiWajibSetor = $sumOmzet - $sumKeluar - $sumKupon - $sumNonTunai;

        return view('operasional/nozzle', $this->viewData('Input Nozzle & Kas Shift', 'nozzle', [
            'tglFilter'       => $tglFilter,
            'shiftNames'      => $shiftNames,
            'operatorList'    => $operatorList,
            'tankAlerts'      => $tankAlerts,
            'nozzleList'      => $nozzleList,
            'pengeluaranList' => $pengeluaranList,
            'penjualanList'   => $penjualanList,
            'nonTunaiList'    => $nonTunaiList,
            'instansiList'    => $instansiList,
            'produkList'      => $produkList,
            'metodeList'      => NonTunaiController::METODE_LIST,
            'rekapOperator'   => array_values($rekapOperator),
            'pendingHpCount'  => $pendingHpCount,
            'pendingNtCount'  => $pendingNtCount,
            'aktifAkunOp'     => $aktifAkunOp,
            'sumLiter'        => $sumLiter,
            'sumOmzet'        => $sumOmzet,
            'sumMargin'       => $sumMargin,
            'sumKeluar'       => $sumKeluar,
            'sumKupon'        => $sumKupon,
            'sumNonTunai'     => $sumNonTunai,
            'tunaiWajibSetor' => $tunaiWajibSetor,
        ]));
    }

    public function simpanNozzle(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $shiftNames = $this->spbu->getAllowedShiftNames($spbuId);

        $tanggal    = valid_date((string) $this->request->getPost('tanggal'), '');
        $shift      = trim((string) $this->request->getPost('shift'));
        $operator   = trim((string) $this->request->getPost('operator'));
        $nozzleId   = trim((string) $this->request->getPost('nozzle_id'));
        $meterAwal  = (float) $this->request->getPost('meter_awal');
        $meterAkhir = (float) $this->request->getPost('meter_akhir');
        $tera       = max(0.0, (float) $this->request->getPost('tera'));

        if ($tanggal === '' || ! in_array($shift, $shiftNames, true) || $operator === '' || $nozzleId === '') {
            return redirect()->back()->withInput()->with('error', 'Data input tidak lengkap atau shift tidak valid.');
        }

        $lock = $this->spbu->getShiftLock($tanggal, $shift, $spbuId);
        if ($lock) {
            return redirect()->back()->withInput()->with(
                'error',
                "AKSES DITOLAK: {$shift} tanggal " . tgl_id($tanggal) . " telah DIKUNCI oleh {$lock['dikunci_oleh']}."
            );
        }

        $nozzle = $this->db->table('master_nozzle')
            ->where('id_spbu', $spbuId)
            ->where('kode_nozzle', $nozzleId)
            ->get()
            ->getRowArray();

        if (! $nozzle) {
            return redirect()->back()->withInput()->with('error', 'Kode nozzle tidak terdaftar pada unit SPBU aktif.');
        }

        if ($meterAkhir < $meterAwal) {
            return redirect()->back()->withInput()->with('error', 'Meter Akhir tidak boleh lebih kecil dari Meter Awal.');
        }

        $literTerjual = round(($meterAkhir - $meterAwal) - $tera, 2);
        if ($literTerjual < 0) {
            return redirect()->back()->withInput()->with('error', 'Volume tera melebihi selisih meter dispenser.');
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
        $adminNama    = (string) (session()->get('nama_lengkap') ?? 'Admin');

        $this->db->table('penjualan_nozzle')->insert([
            'id_spbu'           => $spbuId,
            'user_id'           => (int) session()->get('user_id'),
            'tanggal'           => $tanggal,
            'shift'             => $shift,
            'operator'          => mb_substr($operator, 0, 50),
            'nozzle_id'         => $nozzleId,
            'nama_produk'       => $namaProduk,
            'meter_awal'        => $meterAwal,
            'meter_akhir'       => $meterAkhir,
            'tera'              => $tera,
            'liter_terjual'     => $literTerjual,
            'harga_satuan'      => $hargaJual,
            'total_rupiah'      => $totalRupiah,
            'margin_rupiah'     => $marginRupiah,
            'sumber_input'      => 'admin',
            'status_verifikasi' => 'terverifikasi',
            'diverifikasi_oleh' => mb_substr($adminNama, 0, 100),
            'waktu_verifikasi'  => date('Y-m-d H:i:s'),
        ]);

        $this->audit->log(
            'INPUT_NOZZLE',
            'operasional/nozzle',
            "[Unit {$spbuId}] Admin input penjualan {$nozzleId} ({$namaProduk}, " . num($literTerjual, 2) . ' L, ' . rp($totalRupiah) . ") operator {$operator}"
        );

        return redirect()->to('/operasional/nozzle?tanggal=' . urlencode($tanggal))
            ->with('success', "Penjualan nozzle {$nozzleId} (" . num($literTerjual, 2) . ' L / ' . rp($totalRupiah) . ') berhasil dicatat.');
    }

    public function editNozzle(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $id         = (int) $this->request->getPost('id_edit');
        $meterAwal  = (float) $this->request->getPost('meter_awal_edit');
        $meterAkhir = (float) $this->request->getPost('meter_akhir_edit');
        $tera       = max(0.0, (float) $this->request->getPost('tera_edit'));

        $row = $this->db->table('penjualan_nozzle')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Transaksi nozzle tidak ditemukan.');
        }

        $lock = $this->spbu->getShiftLock((string) $row['tanggal'], (string) $row['shift'], $spbuId);
        if ($lock) {
            return redirect()->back()->with('error', "Tidak dapat mengedit: {$row['shift']} tanggal " . tgl_id($row['tanggal']) . ' sudah dikunci.');
        }

        if ($meterAkhir < $meterAwal) {
            return redirect()->back()->with('error', 'Meter Akhir tidak boleh lebih kecil dari Meter Awal.');
        }

        $literTerjual = round(($meterAkhir - $meterAwal) - $tera, 2);
        if ($literTerjual < 0) {
            return redirect()->back()->with('error', 'Volume tera melebihi selisih meter.');
        }

        $produk = $this->db->table('master_produk')
            ->where('id_spbu', $spbuId)
            ->where('nama_produk', $row['nama_produk'])
            ->get()
            ->getRowArray();

        $hargaJual    = $produk ? (float) $produk['harga_jual'] : (float) $row['harga_satuan'];
        $hargaBeli    = $produk ? (float) $produk['harga_beli'] : 0.0;
        $totalRupiah  = round($literTerjual * $hargaJual, 2);
        $marginRupiah = round($literTerjual * ($hargaJual - $hargaBeli), 2);
        $adminNama    = (string) (session()->get('nama_lengkap') ?? 'Admin');

        $this->db->table('penjualan_nozzle')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->update([
                'meter_awal'        => $meterAwal,
                'meter_akhir'       => $meterAkhir,
                'tera'              => $tera,
                'liter_terjual'     => $literTerjual,
                'harga_satuan'      => $hargaJual,
                'total_rupiah'      => $totalRupiah,
                'margin_rupiah'     => $marginRupiah,
                'status_verifikasi' => 'terverifikasi',
                'diverifikasi_oleh' => mb_substr($adminNama, 0, 100),
                'waktu_verifikasi'  => date('Y-m-d H:i:s'),
            ]);

        $this->audit->log(
            'KOREKSI_NOZZLE',
            'operasional/nozzle',
            "[Unit {$spbuId}] Koreksi #{$id} ({$row['nozzle_id']}): Meter Akhir " . num($row['meter_akhir'], 2) . ' → ' . num($meterAkhir, 2) . ' (' . num($literTerjual, 2) . ' L)'
        );

        return redirect()->back()->with('success', "Transaksi {$row['nozzle_id']} berhasil dikoreksi & diverifikasi (" . num($literTerjual, 2) . ' L / ' . rp($totalRupiah) . ').');
    }

    public function verifikasiNozzle(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('penjualan_nozzle')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data transaksi tidak ditemukan.');
        }

        $oleh = (string) (session()->get('nama_lengkap') ?? 'Admin');
        $this->db->table('penjualan_nozzle')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->update([
                'status_verifikasi' => 'terverifikasi',
                'diverifikasi_oleh' => mb_substr($oleh, 0, 100),
                'waktu_verifikasi'  => date('Y-m-d H:i:s'),
            ]);

        $this->audit->log('VERIFIKASI_NOZZLE_HP', 'operasional/nozzle', "[Unit {$spbuId}] Verifikasi input HP #{$id} ({$row['nozzle_id']} / {$row['operator']} / " . rp($row['total_rupiah']) . ')');

        return redirect()->back()->with('success', "Input HP {$row['nozzle_id']} ({$row['operator']}) telah diverifikasi.");
    }

    public function verifikasiSemua(): RedirectResponse
    {
        $spbuId  = $this->spbu->getActiveSpbuId();
        $tanggal = valid_date((string) $this->request->getPost('tanggal'), date('Y-m-d'));
        $oleh    = (string) (session()->get('nama_lengkap') ?? 'Admin');

        $count = $this->db->table('penjualan_nozzle')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tanggal)
            ->where('status_verifikasi', 'menunggu')
            ->countAllResults();

        if ($count === 0) {
            return redirect()->back()->with('warning', 'Tidak ada data HP operator yang menunggu verifikasi pada tanggal tersebut.');
        }

        $this->db->table('penjualan_nozzle')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tanggal)
            ->where('status_verifikasi', 'menunggu')
            ->update([
                'status_verifikasi' => 'terverifikasi',
                'diverifikasi_oleh' => mb_substr($oleh, 0, 100),
                'waktu_verifikasi'  => date('Y-m-d H:i:s'),
            ]);

        $this->audit->log('VERIFIKASI_MASSAL_HP', 'operasional/nozzle', "[Unit {$spbuId}] Verifikasi massal {$count} transaksi HP operator tanggal {$tanggal}");

        return redirect()->to('/operasional/nozzle?tanggal=' . urlencode($tanggal))
            ->with('success', "{$count} input meter dari HP Operator berhasil diverifikasi sekaligus.");
    }

    public function hapusNozzle(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('penjualan_nozzle')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data penjualan nozzle tidak ditemukan.');
        }

        $lock = $this->spbu->getShiftLock((string) $row['tanggal'], (string) $row['shift'], $spbuId);
        if ($lock) {
            return redirect()->back()->with('error', "Tidak dapat menghapus: {$row['shift']} tanggal " . tgl_id($row['tanggal']) . ' sudah dikunci.');
        }

        if (! empty($row['foto_meter'])) {
            $this->vault->delete('foto_meter', (string) $row['foto_meter']);
        }

        $this->db->table('penjualan_nozzle')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->audit->log('HAPUS_NOZZLE', 'operasional/nozzle', "[Unit {$spbuId}] Hapus penjualan #{$id} ({$row['nozzle_id']} {$row['liter_terjual']} L)");

        return redirect()->back()->with('success', 'Data transaksi nozzle berhasil dihapus.');
    }

    public function simpanPengeluaran(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $shiftNames = $this->spbu->getAllowedShiftNames($spbuId);

        $tanggal    = valid_date((string) $this->request->getPost('tgl_pengeluaran'), '');
        $shift      = trim((string) $this->request->getPost('shift_pengeluaran'));
        $keterangan = trim((string) $this->request->getPost('keterangan'));
        $nominal    = (float) $this->request->getPost('nominal');

        if ($tanggal === '' || ! in_array($shift, $shiftNames, true) || $keterangan === '' || $nominal <= 0) {
            return redirect()->back()->withInput()->with('error', 'Lengkapi tanggal, shift, keterangan, dan nominal (> 0) dengan benar.');
        }

        $lock = $this->spbu->getShiftLock($tanggal, $shift, $spbuId);
        if ($lock) {
            return redirect()->back()->withInput()->with(
                'error',
                "AKSES DITOLAK: {$shift} tanggal " . tgl_id($tanggal) . " telah DIKUNCI oleh {$lock['dikunci_oleh']}."
            );
        }

        $upload = $this->vault->upload($this->request->getFile('file_nota'), 'nota', "NOTA_U{$spbuId}");
        if (! $upload['ok']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }

        $this->db->table('pengeluaran_shift')->insert([
            'id_spbu'    => $spbuId,
            'tanggal'    => $tanggal,
            'shift'      => $shift,
            'keterangan' => mb_substr($keterangan, 0, 255),
            'nominal'    => $nominal,
            'bukti_nota' => $upload['filename'],
        ]);

        $this->audit->log(
            'INPUT_PENGELUARAN',
            'operasional/nozzle',
            "[Unit {$spbuId}] Pengeluaran {$shift} " . rp($nominal) . " ({$keterangan})" . ($upload['filename'] ? " [Nota: {$upload['filename']}]" : '')
        );

        return redirect()->to('/operasional/nozzle?tanggal=' . urlencode($tanggal))
            ->with('success', 'Pengeluaran kas shift ' . rp($nominal) . ' berhasil dicatat.');
    }

    public function hapusPengeluaran(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('pengeluaran_shift')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data pengeluaran tidak ditemukan.');
        }

        $lock = $this->spbu->getShiftLock((string) $row['tanggal'], (string) $row['shift'], $spbuId);
        if ($lock) {
            return redirect()->back()->with('error', "Tidak dapat menghapus: {$row['shift']} tanggal " . tgl_id($row['tanggal']) . ' sudah dikunci.');
        }

        if (! empty($row['bukti_nota'])) {
            $this->vault->delete('nota', (string) $row['bukti_nota']);
        }

        $this->db->table('pengeluaran_shift')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->audit->log('HAPUS_PENGELUARAN', 'operasional/nozzle', "[Unit {$spbuId}] Hapus pengeluaran #{$id} ({$row['keterangan']}, " . rp($row['nominal']) . ')');

        return redirect()->back()->with('success', 'Data pengeluaran shift berhasil dihapus.');
    }

    public function cetakShift(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $shiftNames = $this->spbu->getAllowedShiftNames($spbuId);
        $tglFilter  = valid_date($this->request->getGet('tanggal'), date('Y-m-d'));
        $shiftReq   = trim((string) $this->request->getGet('shift'));
        $shiftAktif = in_array($shiftReq, $shiftNames, true) ? $shiftReq : $shiftNames[0];
        $pengawas   = trim((string) ($this->request->getGet('pengawas') ?? ''));

        $dataNozzle = $this->db->table('penjualan_nozzle')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tglFilter)
            ->where('shift', $shiftAktif)
            ->orderBy('nozzle_id', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $dataKeluar = $this->db->table('pengeluaran_shift')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tglFilter)
            ->where('shift', $shiftAktif)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $totalLiter  = 0.0;
        $totalTera   = 0.0;
        $totalOmzet  = 0.0;
        $operators   = [];
        foreach ($dataNozzle as $r) {
            $totalLiter += (float) $r['liter_terjual'];
            $totalTera  += (float) $r['tera'];
            $totalOmzet += (float) $r['total_rupiah'];
            if (trim((string) $r['operator']) !== '') {
                $operators[trim((string) $r['operator'])] = true;
            }
        }

        $totalKeluar   = array_sum(array_map(static fn ($r) => (float) $r['nominal'], $dataKeluar));

        $dataNonTunai = $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tglFilter)
            ->where('shift', $shiftAktif)
            ->orderBy('jenis', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $totalKupon    = 0.0;
        $totalNonTunai = 0.0;
        foreach ($dataNonTunai as $nt) {
            if ($nt['jenis'] === 'kupon_bbm') {
                $totalKupon += (float) $nt['nominal'];
            } else {
                $totalNonTunai += (float) $nt['nominal'];
            }
        }

        $setoranBersih = $totalOmzet - $totalKeluar - $totalKupon - $totalNonTunai;
        $lock          = $this->spbu->getShiftLock($tglFilter, $shiftAktif, $spbuId);

        return view('operasional/cetak_shift', $this->viewData('Buku Kecil (Tutup Shift)', 'cetak_shift', [
            'tglFilter'          => $tglFilter,
            'shiftNames'         => $shiftNames,
            'shiftAktif'         => $shiftAktif,
            'pengawas'           => $pengawas,
            'dataNozzle'         => $dataNozzle,
            'dataKeluar'         => $dataKeluar,
            'dataNonTunai'       => $dataNonTunai,
            'metodeList'         => NonTunaiController::METODE_LIST,
            'totalLiter'         => $totalLiter,
            'totalTera'          => $totalTera,
            'totalOmzet'         => $totalOmzet,
            'totalKeluar'        => $totalKeluar,
            'totalKupon'         => $totalKupon,
            'totalNonTunai'      => $totalNonTunai,
            'setoranBersih'      => $setoranBersih,
            'namaOperatorTampil' => ! empty($operators) ? implode(', ', array_keys($operators)) : '-',
            'shiftLock'          => $lock,
        ]));
    }
}

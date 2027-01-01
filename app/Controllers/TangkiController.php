<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class TangkiController extends BaseController
{
    public function stok(): string
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $tgl    = valid_date($this->request->getGet('tanggal'), date('Y-m-d'));

        $tanks = $this->db->table('master_tangki')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        // Count tanks per product (informational flag if multiple tanks share a product)
        $tanksPerProduct = [];
        foreach ($tanks as $tk) {
            $p = (string) $tk['nama_produk'];
            $tanksPerProduct[$p] = ($tanksPerProduct[$p] ?? 0) + 1;
        }

        $tangkiMap = [];
        foreach ($tanks as $tk) {
            $kode = (string) $tk['kode_tangki'];
            $prod = (string) $tk['nama_produk'];

            $prev = $this->db->table('kontrol_tangki')
                ->select('stok_fisik')
                ->where('id_spbu', $spbuId)
                ->where('kode_tangki', $kode)
                ->where('tanggal <', $tgl)
                ->orderBy('tanggal', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            $lo = $this->db->table('penerimaan_bbm')
                ->select('COALESCE(SUM(volume_liter), 0) AS total_lo')
                ->where('id_spbu', $spbuId)
                ->where('tangki_tujuan', $kode)
                ->where('tanggal_terima', $tgl)
                ->get()
                ->getRowArray();

            $jual = $this->db->table('penjualan_nozzle')
                ->select('COALESCE(SUM(liter_terjual), 0) AS total_jual')
                ->where('id_spbu', $spbuId)
                ->where('nama_produk', $prod)
                ->where('tanggal', $tgl)
                ->get()
                ->getRowArray();

            $exist = $this->db->table('kontrol_tangki')
                ->where('id_spbu', $spbuId)
                ->where('kode_tangki', $kode)
                ->where('tanggal', $tgl)
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            $tangkiMap[$kode] = [
                'kode_tangki'    => $kode,
                'nama_produk'    => $prod,
                'kapasitas_maks' => (float) ($tk['kapasitas_maks'] ?? 0),
                'dead_stock'     => (float) ($tk['dead_stock'] ?? 0),
                'shared_product' => ($tanksPerProduct[$prod] ?? 1) > 1,
                'stok_awal'      => $exist ? (float) $exist['stok_awal'] : (float) ($prev['stok_fisik'] ?? 0),
                'penerimaan'     => $exist ? (float) $exist['penerimaan'] : (float) ($lo['total_lo'] ?? 0),
                'penjualan'      => $exist ? (float) $exist['penjualan'] : (float) ($jual['total_jual'] ?? 0),
                'stok_fisik'     => $exist ? (string) $exist['stok_fisik'] : '',
                'petugas'        => $exist ? (string) $exist['petugas'] : (string) (session()->get('nama_lengkap') ?? ''),
                'is_edit'        => $exist !== null,
            ];
        }

        $kontrolList = $this->db->table('kontrol_tangki')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tgl)
            ->orderBy('kode_tangki', 'ASC')
            ->get()
            ->getResultArray();

        return view('tangki/stok', $this->viewData('Kontrol Celupan & Susut Tangki', 'stok_tangki', [
            'tgl'         => $tgl,
            'tanks'       => $tanks,
            'tangkiMap'   => $tangkiMap,
            'kontrolList' => $kontrolList,
        ]));
    }

    public function simpanStok(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tanggal    = valid_date((string) $this->request->getPost('tanggal'), '');
        $kodeTangki = trim((string) $this->request->getPost('kode_tangki'));
        $petugas    = trim((string) $this->request->getPost('petugas'));
        $stokAwal   = max(0.0, (float) $this->request->getPost('stok_awal'));
        $penerimaan = max(0.0, (float) $this->request->getPost('penerimaan'));
        $penjualan  = max(0.0, (float) $this->request->getPost('penjualan'));
        $stokFisik  = max(0.0, (float) $this->request->getPost('stok_fisik'));

        if ($tanggal === '' || $kodeTangki === '' || $petugas === '') {
            return redirect()->back()->withInput()->with('error', 'Tanggal, kode tangki, dan nama petugas wajib diisi.');
        }

        // Security: verify tank belongs to active SPBU and derive authoritative nama_produk
        $tank = $this->db->table('master_tangki')
            ->where('id_spbu', $spbuId)
            ->where('kode_tangki', $kodeTangki)
            ->get()
            ->getRowArray();

        if (! $tank) {
            return redirect()->back()->withInput()->with('error', 'Tangki tidak ditemukan pada unit SPBU aktif.');
        }

        $namaProduk   = (string) $tank['nama_produk'];
        $stokBuku     = round(($stokAwal + $penerimaan) - $penjualan, 2);
        $selisihSusut = round($stokFisik - $stokBuku, 2);
        $persenSusut  = $stokBuku > 0 ? round(($selisihSusut / $stokBuku) * 100, 2) : 0.0;

        // CRITICAL MULTI-SPBU FIX: Explicitly scope upsert by (id_spbu, tanggal, kode_tangki)!
        $existing = $this->db->table('kontrol_tangki')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tanggal)
            ->where('kode_tangki', $kodeTangki)
            ->get()
            ->getRowArray();

        $payload = [
            'id_spbu'       => $spbuId,
            'tanggal'       => $tanggal,
            'kode_tangki'   => $kodeTangki,
            'nama_produk'   => $namaProduk,
            'stok_awal'     => $stokAwal,
            'penerimaan'    => $penerimaan,
            'penjualan'     => $penjualan,
            'stok_buku'     => $stokBuku,
            'stok_fisik'    => $stokFisik,
            'selisih_susut' => $selisihSusut,
            'persen_susut'  => $persenSusut,
            'petugas'       => mb_substr($petugas, 0, 50),
        ];

        if ($existing) {
            $this->db->table('kontrol_tangki')->where('id', (int) $existing['id'])->update($payload);
        } else {
            $this->db->table('kontrol_tangki')->insert($payload);
        }

        $this->audit->log(
            'INPUT_CELUP_TANGKI',
            'tangki/stok',
            "[Unit {$spbuId}] Celup {$kodeTangki} ({$namaProduk}, {$tanggal}) Fisik: " . num($stokFisik) . ' L, Susut: ' . num($selisihSusut, 2) . " L ({$persenSusut}%)"
        );

        $msg = "Data celupan tangki {$kodeTangki} disimpan (Susut/Gain: " . num($selisihSusut, 2) . " L / {$persenSusut}%).";
        if (abs($persenSusut) > 0.5) {
            return redirect()->to('/tangki/stok?tanggal=' . urlencode($tanggal))
                ->with('warning', $msg . ' PERHATIAN: Selisih melebihi batas toleransi Pertamina (±0,50%).');
        }

        return redirect()->to('/tangki/stok?tanggal=' . urlencode($tanggal))->with('success', $msg);
    }

    public function hapusStok(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('kontrol_tangki')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data celupan tidak ditemukan.');
        }

        $this->db->table('kontrol_tangki')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->audit->log('HAPUS_CELUP_TANGKI', 'tangki/stok', "[Unit {$spbuId}] Hapus celupan #{$id} ({$row['kode_tangki']} {$row['tanggal']})");

        return redirect()->back()->with('success', "Data celupan tangki {$row['kode_tangki']} berhasil dihapus.");
    }

    public function cetakSusut(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tglMulai   = valid_date($this->request->getGet('tgl_mulai'), date('Y-m-01'));
        $tglSelesai = valid_date($this->request->getGet('tgl_selesai'), date('Y-m-t'));

        $rows = $this->db->table('kontrol_tangki')
            ->where('id_spbu', $spbuId)
            ->where('tanggal >=', $tglMulai)
            ->where('tanggal <=', $tglSelesai)
            ->orderBy('tanggal', 'ASC')
            ->orderBy('kode_tangki', 'ASC')
            ->get()
            ->getResultArray();

        $totTerima = 0.0;
        $totJual   = 0.0;
        $totBuku   = 0.0;
        $totSusut  = 0.0;
        foreach ($rows as $r) {
            $totTerima += (float) $r['penerimaan'];
            $totJual   += (float) $r['penjualan'];
            $totBuku   += (float) $r['stok_buku'];
            $totSusut  += (float) $r['selisih_susut'];
        }
        $avgPersenSusut = $totBuku > 0 ? round(($totSusut / $totBuku) * 100, 2) : 0.0;

        return view('tangki/cetak_susut', $this->viewData('Cetak Rekap Susut Tangki', 'stok_tangki', [
            'pageOrientation' => 'landscape',
            'tglMulai'        => $tglMulai,
            'tglSelesai'      => $tglSelesai,
            'rows'            => $rows,
            'totTerima'       => $totTerima,
            'totJual'         => $totJual,
            'totSusut'        => $totSusut,
            'avgPersenSusut'  => $avgPersenSusut,
        ]));
    }

    public function master(): string
    {
        $spbuId = $this->spbu->getActiveSpbuId();

        $produkList = $this->db->table('master_produk')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $tangkiList = $this->db->table('master_tangki')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $hasSpbuCol = $this->db->fieldExists('id_spbu', 'log_switching_tangki');
        $logBuilder = $this->db->table('log_switching_tangki');
        if ($hasSpbuCol) {
            $logBuilder->where('id_spbu', $spbuId);
        }
        $switchingLogs = $logBuilder->orderBy('id', 'DESC')->limit(25)->get()->getResultArray();

        return view('tangki/master', $this->viewData('Master Tangki & Switching BBM', 'master_tangki', [
            'produkList'    => $produkList,
            'tangkiList'    => $tangkiList,
            'switchingLogs' => $switchingLogs,
        ]));
    }

    public function tambahTangki(): RedirectResponse
    {
        $spbuId    = $this->spbu->getActiveSpbuId();
        $kode      = trim((string) $this->request->getPost('kode_tangki'));
        $produk    = trim((string) $this->request->getPost('nama_produk'));
        $kapasitas = (float) $this->request->getPost('kapasitas_maks');
        $dead      = max(0.0, (float) $this->request->getPost('dead_stock'));
        $ket       = trim((string) $this->request->getPost('keterangan'));

        if ($kode === '' || $produk === '' || $kapasitas <= 0) {
            return redirect()->back()->withInput()->with('error', 'Kode tangki, produk BBM, dan kapasitas maksimal (> 0) wajib diisi.');
        }

        if ($dead >= $kapasitas) {
            return redirect()->back()->withInput()->with('error', 'Dead stock tidak boleh lebih besar atau sama dengan kapasitas maksimal tangki.');
        }

        $dup = $this->db->table('master_tangki')
            ->where('id_spbu', $spbuId)
            ->where('kode_tangki', $kode)
            ->countAllResults();

        if ($dup > 0) {
            return redirect()->back()->withInput()->with('error', "Kode tangki '{$kode}' sudah terdaftar pada unit ini.");
        }

        $this->db->table('master_tangki')->insert([
            'id_spbu'        => $spbuId,
            'kode_tangki'    => mb_substr($kode, 0, 30),
            'nama_produk'    => mb_substr($produk, 0, 50),
            'kapasitas_maks' => $kapasitas,
            'dead_stock'     => $dead,
            'keterangan'     => mb_substr($ket, 0, 255),
        ]);

        $this->audit->log('TAMBAH_TANGKI', 'tangki/master', "[Unit {$spbuId}] Tambah tangki {$kode} ({$produk}, Kap: " . num($kapasitas) . ' L)');

        return redirect()->to('/tangki/master')->with('success', "Tangki {$kode} ({$produk}) berhasil didaftarkan.");
    }

    public function switching(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $idTangki   = (int) $this->request->getPost('id_tangki');
        $produkBaru = trim((string) $this->request->getPost('produk_baru'));
        $sisaStok   = max(0.0, (float) $this->request->getPost('sisa_stok_lama'));
        $alasan     = trim((string) $this->request->getPost('alasan'));
        $petugas    = trim((string) $this->request->getPost('petugas'));

        // Security: load authoritative tank record scoped by id_spbu (never trust hidden kode/produk_lama!)
        $tank = $this->db->table('master_tangki')
            ->where('id', $idTangki)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $tank) {
            return redirect()->back()->with('error', 'Tangki tidak ditemukan pada unit aktif.');
        }

        if ($produkBaru === '' || $alasan === '' || $petugas === '') {
            return redirect()->back()->with('error', 'Produk baru, alasan alih fungsi, dan petugas wajib diisi.');
        }

        if (strcasecmp((string) $tank['nama_produk'], $produkBaru) === 0) {
            return redirect()->back()->with('error', 'Produk baru tidak boleh sama dengan produk saat ini (' . $tank['nama_produk'] . ').');
        }

        $logData = [
            'tanggal'        => date('Y-m-d'),
            'kode_tangki'    => $tank['kode_tangki'],
            'produk_lama'    => $tank['nama_produk'],
            'produk_baru'    => mb_substr($produkBaru, 0, 50),
            'sisa_stok_lama' => $sisaStok,
            'alasan'         => mb_substr($alasan, 0, 255),
            'petugas'        => mb_substr($petugas, 0, 50),
        ];
        if ($this->db->fieldExists('id_spbu', 'log_switching_tangki')) {
            $logData['id_spbu'] = $spbuId;
        }

        // Atomic transaction for switching
        $this->db->transStart();
        $this->db->table('log_switching_tangki')->insert($logData);
        $this->db->table('master_tangki')
            ->where('id', $idTangki)
            ->where('id_spbu', $spbuId)
            ->update(['nama_produk' => mb_substr($produkBaru, 0, 50)]);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return redirect()->back()->with('error', 'Transaksi switching tangki gagal. Tidak ada perubahan yang disimpan.');
        }

        $this->audit->log(
            'SWITCHING_TANGKI',
            'tangki/master',
            "[Unit {$spbuId}] Alih fungsi {$tank['kode_tangki']}: {$tank['nama_produk']} → {$produkBaru} (Sisa: " . num($sisaStok, 2) . " L, Petugas: {$petugas})"
        );

        return redirect()->to('/tangki/master')->with('success', "Switching tangki {$tank['kode_tangki']} dari {$tank['nama_produk']} ke {$produkBaru} berhasil!");
    }

    public function hapusTangki(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $tank   = $this->db->table('master_tangki')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $tank) {
            return redirect()->back()->with('error', 'Tangki tidak ditemukan.');
        }

        $usedLo = $this->db->table('penerimaan_bbm')->where('id_spbu', $spbuId)->where('tangki_tujuan', $tank['kode_tangki'])->countAllResults();
        $usedKt = $this->db->table('kontrol_tangki')->where('id_spbu', $spbuId)->where('kode_tangki', $tank['kode_tangki'])->countAllResults();
        if ($usedLo > 0 || $usedKt > 0) {
            return redirect()->back()->with('error', "Tangki {$tank['kode_tangki']} memiliki riwayat LO ({$usedLo}) / celupan ({$usedKt}) sehingga tidak dapat dihapus.");
        }

        $this->db->table('master_tangki')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->audit->log('HAPUS_TANGKI', 'tangki/master', "[Unit {$spbuId}] Hapus tangki {$tank['kode_tangki']}");

        return redirect()->to('/tangki/master')->with('success', "Tangki {$tank['kode_tangki']} berhasil dihapus.");
    }
}

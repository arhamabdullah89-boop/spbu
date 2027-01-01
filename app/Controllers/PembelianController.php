<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class PembelianController extends BaseController
{
    public function index(): string
    {
        $spbuId = $this->spbu->getActiveSpbuId();

        $produkList = $this->db->table('master_produk')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $soList = $this->db->table('pembelian_so')
            ->where('id_spbu', $spbuId)
            ->orderBy('tanggal_tebus', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $loAggRows = $this->db->query("
            SELECT nomor_so, nama_produk, SUM(volume_liter) AS total_terima, COUNT(*) AS jml_lo
            FROM penerimaan_bbm
            WHERE id_spbu = ?
            GROUP BY nomor_so, nama_produk
        ", [$spbuId])->getResultArray();

        $loMap = [];
        foreach ($loAggRows as $agg) {
            $key = $agg['nomor_so'] . '||' . strtoupper(trim((string) $agg['nama_produk']));
            $loMap[$key] = [
                'total_terima' => (float) $agg['total_terima'],
                'jml_lo'       => (int) $agg['jml_lo'],
            ];
        }

        $totLiter = 0.0;
        $totBayar = 0.0;
        $totPajak = 0.0;
        foreach ($soList as &$s) {
            $totLiter += (float) $s['volume_liter'];
            $totBayar += (float) $s['total_bayar'];
            $totPajak += (float) $s['ppn'] + (float) $s['pbbkb'] + (float) ($s['pph22'] ?? 0);

            $key = $s['nomor_so'] . '||' . strtoupper(trim((string) $s['nama_produk']));
            $terima = $loMap[$key]['total_terima'] ?? 0.0;
            $s['terima_liter'] = $terima;
            $s['sisa_liter']   = max(0.0, (float) $s['volume_liter'] - $terima);
            $s['jml_lo']       = $loMap[$key]['jml_lo'] ?? 0;
        }
        unset($s);

        return view('logistik/pembelian', $this->viewData('Penebusan SO Pertamina', 'pembelian', [
            'produkList' => $produkList,
            'soList'     => $soList,
            'totLiter'   => $totLiter,
            'totBayar'   => $totBayar,
            'totPajak'   => $totPajak,
        ]));
    }

    public function simpan(): RedirectResponse
    {
        $spbuId       = $this->spbu->getActiveSpbuId();
        $nomorSo      = trim((string) $this->request->getPost('nomor_so'));
        $tanggalTebus = valid_date((string) $this->request->getPost('tanggal_tebus'), '');
        $namaProduk   = trim((string) $this->request->getPost('nama_produk'));
        $volumeKl     = (float) $this->request->getPost('volume_kl');
        $hargaDpp     = max(0.0, (float) $this->request->getPost('harga_dpp'));
        $ppn          = max(0.0, (float) $this->request->getPost('ppn'));
        $pbbkb        = max(0.0, (float) $this->request->getPost('pbbkb'));
        $pph22        = max(0.0, (float) $this->request->getPost('pph22'));
        $potMargin    = max(0.0, (float) $this->request->getPost('potongan_margin'));

        if ($nomorSo === '' || $tanggalTebus === '' || $namaProduk === '' || $volumeKl <= 0) {
            return redirect()->back()->withInput()->with('error', 'Nomor SO, tanggal tebus, produk, dan volume KL (> 0) wajib diisi.');
        }

        // Duplicate SO check: allow same nomor_so across different products within the same SPBU
        $exists = $this->db->table('pembelian_so')
            ->where('id_spbu', $spbuId)
            ->where('nomor_so', $nomorSo)
            ->where('nama_produk', $namaProduk)
            ->countAllResults();
        if ($exists > 0) {
            return redirect()->back()->withInput()->with('error', "Gagal menyimpan: Nomor SO '{$nomorSo}' untuk produk '{$namaProduk}' sudah pernah terdaftar pada unit ini. (Jika 1 SO berisi produk berbeda, pilih produk lainnya.)");
        }

        // Security: always recompute volume_liter and total_bayar server-side!
        $volumeLiter = round($volumeKl * 1000, 2);
        $totalBayar  = round(max(0.0, ($hargaDpp + $ppn + $pbbkb + $pph22) - $potMargin), 2);

        $upload = $this->vault->upload($this->request->getFile('bukti_file'), 'bukti_so', "SO_U{$spbuId}_{$nomorSo}");
        if (! $upload['ok']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }

        try {
            $this->db->table('pembelian_so')->insert([
                'id_spbu'         => $spbuId,
                'tanggal_tebus'   => $tanggalTebus,
                'nomor_so'        => mb_substr($nomorSo, 0, 50),
                'nama_produk'     => mb_substr($namaProduk, 0, 50),
                'volume_kl'       => $volumeKl,
                'volume_liter'    => $volumeLiter,
                'harga_dpp'       => $hargaDpp,
                'ppn'             => $ppn,
                'pbbkb'           => $pbbkb,
                'pph22'           => $pph22,
                'potongan_margin' => $potMargin,
                'total_bayar'     => $totalBayar,
                'bukti_file'      => $upload['filename'],
                'status_lo'       => 'Belum Selesai Bongkar',
            ]);
        } catch (\Throwable $e) {
            $this->vault->delete('bukti_so', $upload['filename']);
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan SO ke database: ' . $e->getMessage());
        }

        $this->audit->log(
            'INPUT_SO_PERTAMINA',
            'logistik/pembelian',
            "[Unit {$spbuId}] Tebus SO {$nomorSo} ({$namaProduk}, {$volumeKl} KL) Total VA: " . rp($totalBayar)
        );

        return redirect()->to('/logistik/pembelian')->with('success', "Penebusan SO {$nomorSo} ({$namaProduk}) berhasil dicatat (Total VA: " . rp($totalBayar) . ').');
    }

    public function hapus(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('pembelian_so')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data SO tidak ditemukan pada unit aktif.');
        }

        // Referential integrity check against penerimaan_bbm per SO + product
        $usedCount = $this->db->table('penerimaan_bbm')
            ->where('id_spbu', $spbuId)
            ->where('nomor_so', $row['nomor_so'])
            ->where('nama_produk', $row['nama_produk'])
            ->countAllResults();

        if ($usedCount > 0) {
            return redirect()->back()->with('error', "SO {$row['nomor_so']} ({$row['nama_produk']}) sudah memiliki {$usedCount} data penerimaan LO. Hapus LO terkait terlebih dahulu.");
        }

        if (! empty($row['bukti_file'])) {
            $this->vault->delete('bukti_so', (string) $row['bukti_file']);
        }

        $this->db->table('pembelian_so')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->audit->log('HAPUS_SO_PERTAMINA', 'logistik/pembelian', "[Unit {$spbuId}] Hapus SO {$row['nomor_so']} ({$row['nama_produk']})");

        return redirect()->to('/logistik/pembelian')->with('success', "Data SO {$row['nomor_so']} berhasil dihapus.");
    }

    public function cetakSoPajak(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tglMulai   = valid_date($this->request->getGet('tgl_mulai'), date('Y-m-01'));
        $tglSelesai = valid_date($this->request->getGet('tgl_selesai'), date('Y-m-t'));

        $rows = $this->db->table('pembelian_so')
            ->where('id_spbu', $spbuId)
            ->where('tanggal_tebus >=', $tglMulai)
            ->where('tanggal_tebus <=', $tglSelesai)
            ->orderBy('tanggal_tebus', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $totals = ['liter' => 0.0, 'dpp' => 0.0, 'ppn' => 0.0, 'pbbkb' => 0.0, 'pph22' => 0.0, 'pot' => 0.0, 'bayar' => 0.0];
        foreach ($rows as $r) {
            $totals['liter'] += (float) $r['volume_liter'];
            $totals['dpp']   += (float) $r['harga_dpp'];
            $totals['ppn']   += (float) $r['ppn'];
            $totals['pbbkb'] += (float) $r['pbbkb'];
            $totals['pph22'] += (float) ($r['pph22'] ?? 0);
            $totals['pot']   += (float) ($r['potongan_margin'] ?? 0);
            $totals['bayar'] += (float) $r['total_bayar'];
        }

        return view('logistik/cetak_so_pajak', $this->viewData('Cetak Rekap SO & Pajak', 'pembelian', [
            'pageOrientation' => 'landscape',
            'tglMulai'        => $tglMulai,
            'tglSelesai'      => $tglSelesai,
            'rows'            => $rows,
            'totals'          => $totals,
        ]));
    }
}

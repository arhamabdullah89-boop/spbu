<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class PenerimaanController extends BaseController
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
            ->select('nomor_so, nama_produk, volume_kl, volume_liter')
            ->where('id_spbu', $spbuId)
            ->orderBy('tanggal_tebus', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $tangkiList = $this->db->table('master_tangki')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $loList = $this->db->table('penerimaan_bbm')
            ->where('id_spbu', $spbuId)
            ->orderBy('tanggal_terima', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $totKl    = array_sum(array_map(static fn ($r) => (float) $r['volume_kl'], $loList));
        $totLiter = array_sum(array_map(static fn ($r) => (float) $r['volume_liter'], $loList));

        return view('logistik/penerimaan', $this->viewData('Penerimaan BBM (LO)', 'penerimaan', [
            'produkList' => $produkList,
            'soList'     => $soList,
            'tangkiList' => $tangkiList,
            'loList'     => $loList,
            'totKl'      => $totKl,
            'totLiter'   => $totLiter,
        ]));
    }

    public function simpan(): RedirectResponse
    {
        $spbuId        = $this->spbu->getActiveSpbuId();
        $tanggalTerima = valid_date((string) $this->request->getPost('tanggal_terima'), '');
        $nomorSo       = trim((string) $this->request->getPost('nomor_so'));
        $nomorLo       = trim((string) $this->request->getPost('nomor_lo'));
        $nomorPolisi   = trim((string) $this->request->getPost('nomor_polisi'));
        $namaProduk    = trim((string) $this->request->getPost('nama_produk'));
        $volumeKl      = (float) $this->request->getPost('volume_kl');
        $tangkiTujuan  = trim((string) $this->request->getPost('tangki_tujuan'));
        $penerima      = trim((string) $this->request->getPost('penerima'));

        if ($tanggalTerima === '' || $nomorSo === '' || $nomorLo === '' || $nomorPolisi === '' || $namaProduk === '' || $volumeKl <= 0 || $tangkiTujuan === '' || $penerima === '') {
            return redirect()->back()->withInput()->with('error', 'Semua kolom penerimaan LO wajib diisi dengan volume > 0.');
        }

        // Verify tank exists in active SPBU & warn/block product mismatch
        $tank = $this->db->table('master_tangki')
            ->where('id_spbu', $spbuId)
            ->where('kode_tangki', $tangkiTujuan)
            ->get()
            ->getRowArray();

        if (! $tank) {
            return redirect()->back()->withInput()->with('error', 'Tangki tujuan tidak terdaftar pada unit SPBU aktif.');
        }

        if (strcasecmp((string) $tank['nama_produk'], $namaProduk) !== 0) {
            return redirect()->back()->withInput()->with(
                'error',
                "Pencegahan Kontaminasi BBM: Tangki {$tangkiTujuan} berisi {$tank['nama_produk']}, tidak cocok dengan produk LO ({$namaProduk})!"
            );
        }

        $upload = $this->vault->upload($this->request->getFile('bukti_lo'), 'bukti_lo', "LO_U{$spbuId}_{$nomorLo}");
        if (! $upload['ok']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }

        $volumeLiter = round($volumeKl * 1000, 2);

        try {
            $this->db->table('penerimaan_bbm')->insert([
                'id_spbu'        => $spbuId,
                'tanggal_terima' => $tanggalTerima,
                'nomor_so'       => mb_substr($nomorSo, 0, 50),
                'nomor_lo'       => mb_substr($nomorLo, 0, 50),
                'nomor_polisi'   => mb_substr(strtoupper($nomorPolisi), 0, 20),
                'nama_produk'    => mb_substr($namaProduk, 0, 50),
                'volume_kl'      => $volumeKl,
                'volume_liter'   => $volumeLiter,
                'tangki_tujuan'  => mb_substr($tangkiTujuan, 0, 30),
                'penerima'       => mb_substr($penerima, 0, 50),
                'bukti_lo'       => $upload['filename'],
            ]);
        } catch (\Throwable $e) {
            $this->vault->delete('bukti_lo', $upload['filename']);
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data LO: ' . $e->getMessage());
        }

        $this->audit->log(
            'INPUT_PENERIMAAN_LO',
            'logistik/penerimaan',
            "[Unit {$spbuId}] Terima LO {$nomorLo} (SO: {$nomorSo}, {$namaProduk}, " . num($volumeLiter) . " L → {$tangkiTujuan})"
        );

        return redirect()->to('/logistik/penerimaan')->with('success', "Penerimaan LO {$nomorLo} (" . num($volumeLiter) . " L ke {$tangkiTujuan}) berhasil dicatat.");
    }

    public function hapus(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('penerimaan_bbm')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data penerimaan LO tidak ditemukan.');
        }

        if (! empty($row['bukti_lo'])) {
            $this->vault->delete('bukti_lo', (string) $row['bukti_lo']);
        }

        $this->db->table('penerimaan_bbm')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->audit->log('HAPUS_PENERIMAAN_LO', 'logistik/penerimaan', "[Unit {$spbuId}] Hapus LO {$row['nomor_lo']} (SO: {$row['nomor_so']}, " . num($row['volume_liter']) . ' L)');

        return redirect()->to('/logistik/penerimaan')->with('success', "Data penerimaan LO {$row['nomor_lo']} berhasil dihapus.");
    }

    public function cetakLoBulanan(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tglMulai   = valid_date($this->request->getGet('tgl_mulai'), date('Y-m-01'));
        $tglSelesai = valid_date($this->request->getGet('tgl_selesai'), date('Y-m-t'));

        $rows = $this->db->table('penerimaan_bbm')
            ->where('id_spbu', $spbuId)
            ->where('tanggal_terima >=', $tglMulai)
            ->where('tanggal_terima <=', $tglSelesai)
            ->orderBy('tanggal_terima', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $totKl    = array_sum(array_map(static fn ($r) => (float) $r['volume_kl'], $rows));
        $totLiter = array_sum(array_map(static fn ($r) => (float) $r['volume_liter'], $rows));

        return view('logistik/cetak_lo_bulanan', $this->viewData('Cetak Rekap Penerimaan LO', 'penerimaan', [
            'pageOrientation' => 'landscape',
            'tglMulai'        => $tglMulai,
            'tglSelesai'      => $tglSelesai,
            'rows'            => $rows,
            'totKl'           => $totKl,
            'totLiter'        => $totLiter,
        ]));
    }
}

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

        $soList = $this->db->query("
            SELECT
                so.nomor_so,
                so.nama_produk,
                so.volume_kl,
                so.volume_liter,
                COALESCE(pb.total_terima, 0) AS terima_liter
            FROM pembelian_so so
            LEFT JOIN (
                SELECT nomor_so, nama_produk, SUM(volume_liter) AS total_terima
                FROM penerimaan_bbm
                WHERE id_spbu = ?
                GROUP BY nomor_so, nama_produk
            ) pb ON so.nomor_so = pb.nomor_so AND so.nama_produk = pb.nama_produk
            WHERE so.id_spbu = ?
            ORDER BY so.tanggal_tebus DESC, so.id DESC
        ", [$spbuId, $spbuId])->getResultArray();

        foreach ($soList as &$so) {
            $so['sisa_liter'] = max(0.0, (float) $so['volume_liter'] - (float) $so['terima_liter']);
            $so['sisa_kl']    = $so['sisa_liter'] / 1000;
        }
        unset($so);

        $tangkiList = $this->db->table('master_tangki')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $loList = $this->db->query("
            SELECT *
            FROM penerimaan_bbm
            WHERE id_spbu = ?
            ORDER BY tanggal_terima DESC, COALESCE(jam_terima, '00:00:00') DESC, id DESC
        ", [$spbuId])->getResultArray();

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
        $jamRaw        = trim((string) $this->request->getPost('jam_terima'));
        $nomorSo       = trim((string) $this->request->getPost('nomor_so'));
        $nomorLo       = trim((string) $this->request->getPost('nomor_lo'));
        $nomorPolisi   = trim((string) $this->request->getPost('nomor_polisi'));
        $namaProduk    = trim((string) $this->request->getPost('nama_produk'));
        $volumeKl      = (float) $this->request->getPost('volume_kl');
        $tangkiTujuan  = trim((string) $this->request->getPost('tangki_tujuan'));
        $penerima      = trim((string) $this->request->getPost('penerima'));

        if ($jamRaw === '') {
            $jamTerima = date('H:i:00');
        } elseif (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $jamRaw, $m)) {
            $jamTerima = $m[1] . ':' . $m[2] . ':' . ($m[3] ?? '00');
        } else {
            return redirect()->back()->withInput()->with('error', 'Format jam penerimaan tidak valid (gunakan HH:MM).');
        }
        $jamLabel = substr($jamTerima, 0, 5);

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
                'jam_terima'     => $jamTerima,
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

        $quotaInfo = $this->syncSoStatus($spbuId, mb_substr($nomorSo, 0, 50), mb_substr($namaProduk, 0, 50));

        $this->audit->log(
            'INPUT_PENERIMAAN_LO',
            'logistik/penerimaan',
            "[Unit {$spbuId}] Terima LO {$nomorLo} pukul {$jamLabel} WITA (SO: {$nomorSo}, {$namaProduk}, " . num($volumeLiter) . " L → {$tangkiTujuan})"
        );

        $msg = "Penerimaan LO {$nomorLo} pukul {$jamLabel} WITA (" . num($volumeLiter) . " L ke {$tangkiTujuan}) berhasil dicatat.";
        if ($quotaInfo !== null) {
            if ($quotaInfo['sisa'] > 0) {
                $msg .= " Sisa SO {$nomorSo} ({$namaProduk}): " . num($quotaInfo['sisa']) . ' L.';
            } elseif ($quotaInfo['sisa'] < 0) {
                $msg .= " PERHATIAN: Total bongkar SO {$nomorSo} ({$namaProduk}) melebihi volume SO sebesar " . num(abs($quotaInfo['sisa'])) . ' L.';
            } else {
                $msg .= " SO {$nomorSo} ({$namaProduk}) sudah Selesai Bongkar.";
            }
        }

        return redirect()->to('/logistik/penerimaan')->with('success', $msg);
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
        $this->syncSoStatus($spbuId, (string) $row['nomor_so'], (string) $row['nama_produk']);
        $this->audit->log('HAPUS_PENERIMAAN_LO', 'logistik/penerimaan', "[Unit {$spbuId}] Hapus LO {$row['nomor_lo']} (SO: {$row['nomor_so']}, {$row['nama_produk']}, " . num($row['volume_liter']) . ' L)');

        return redirect()->to('/logistik/penerimaan')->with('success', "Data penerimaan LO {$row['nomor_lo']} berhasil dihapus.");
    }

    public function cetakLoBulanan(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tglMulai   = valid_date($this->request->getGet('tgl_mulai'), date('Y-m-01'));
        $tglSelesai = valid_date($this->request->getGet('tgl_selesai'), date('Y-m-t'));

        $rows = $this->db->query("
            SELECT *
            FROM penerimaan_bbm
            WHERE id_spbu = ? AND tanggal_terima >= ? AND tanggal_terima <= ?
            ORDER BY tanggal_terima ASC, COALESCE(jam_terima, '00:00:00') ASC, id ASC
        ", [$spbuId, $tglMulai, $tglSelesai])->getResultArray();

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

    private function syncSoStatus(int $spbuId, string $nomorSo, string $namaProduk): ?array
    {
        $so = $this->db->table('pembelian_so')
            ->select('id, volume_liter')
            ->where('id_spbu', $spbuId)
            ->where('nomor_so', $nomorSo)
            ->where('nama_produk', $namaProduk)
            ->get()
            ->getRowArray();

        if (! $so) {
            return null;
        }

        $agg = $this->db->table('penerimaan_bbm')
            ->selectSum('volume_liter', 'total_terima')
            ->where('id_spbu', $spbuId)
            ->where('nomor_so', $nomorSo)
            ->where('nama_produk', $namaProduk)
            ->get()
            ->getRowArray();

        $totalTerima = (float) ($agg['total_terima'] ?? 0);
        $soLiter     = (float) $so['volume_liter'];

        if ($totalTerima <= 0) {
            $status = 'Belum Selesai Bongkar';
        } elseif ($totalTerima + 0.01 < $soLiter) {
            $status = 'Sebagian Bongkar';
        } else {
            $status = 'Selesai Bongkar';
        }

        $this->db->table('pembelian_so')
            ->where('id', (int) $so['id'])
            ->update(['status_lo' => $status]);

        return [
            'so_liter'     => $soLiter,
            'total_terima' => $totalTerima,
            'sisa'         => round($soLiter - $totalTerima, 2),
            'status'       => $status,
        ];
    }
}

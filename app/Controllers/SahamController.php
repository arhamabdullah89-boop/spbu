<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class SahamController extends BaseController
{
    public function index(): string
    {
        $spbuId = $this->spbu->getActiveSpbuId();

        $pemilikList = $this->db->table('master_pemilik_saham')
            ->where('id_spbu', $spbuId)
            ->where('status_aktif', 'aktif')
            ->orderBy('persentase_saham', 'DESC')
            ->orderBy('nama_pemilik', 'ASC')
            ->get()
            ->getResultArray();

        $totalPersen = array_sum(array_map(static fn ($r) => (float) $r['persentase_saham'], $pemilikList));

        $riwayatDividen = $this->db->table('riwayat_dividen')
            ->where('id_spbu', $spbuId)
            ->orderBy('tanggal', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();

        // Batch load dividend details (zero N+1)
        $detailMap = [];
        if (! empty($riwayatDividen)) {
            $ids  = array_map(static fn ($r) => (int) $r['id'], $riwayatDividen);
            $dets = $this->db->table('riwayat_dividen_detail')
                ->whereIn('id_dividen', $ids)
                ->orderBy('persentase_saham', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($dets as $d) {
                $detailMap[(int) $d['id_dividen']][] = $d;
            }
        }

        return view('keuangan/saham', $this->viewData('Pemilik Saham & Dividen', 'saham', [
            'pemilikList'    => $pemilikList,
            'totalPersen'    => round($totalPersen, 2),
            'riwayatDividen' => $riwayatDividen,
            'detailMap'      => $detailMap,
        ]));
    }

    public function tambahPemilik(): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $nama   = trim((string) $this->request->getPost('nama_pemilik'));
        $persen = round((float) $this->request->getPost('persentase_saham'), 2);
        $bank   = trim((string) $this->request->getPost('bank'));
        $rek    = trim((string) $this->request->getPost('nomor_rekening'));
        $kontak = trim((string) $this->request->getPost('kontak'));

        if ($nama === '' || $persen <= 0 || $persen > 100) {
            return redirect()->back()->withInput()->with('error', 'Nama pemilik dan persentase saham (> 0% s/d 100%) wajib diisi.');
        }

        $rowSum = $this->db->table('master_pemilik_saham')
            ->select('COALESCE(SUM(persentase_saham), 0) AS tot')
            ->where('id_spbu', $spbuId)
            ->where('status_aktif', 'aktif')
            ->get()
            ->getRowArray();

        $totSkrg = (float) ($rowSum['tot'] ?? 0);
        if (($totSkrg + $persen) > 100.001) {
            $sisa = max(0.0, round(100 - $totSkrg, 2));
            return redirect()->back()->withInput()->with('error', "Total kepemilikan saham melebihi 100%! Sisa porsi tersedia: {$sisa}%.");
        }

        $this->db->table('master_pemilik_saham')->insert([
            'id_spbu'          => $spbuId,
            'nama_pemilik'     => mb_substr($nama, 0, 100),
            'persentase_saham' => $persen,
            'bank'             => mb_substr($bank, 0, 30),
            'nomor_rekening'   => mb_substr($rek, 0, 50),
            'kontak'           => mb_substr($kontak, 0, 30),
            'status_aktif'     => 'aktif',
        ]);

        $this->audit->log('TAMBAH_PEMILIK_SAHAM', 'keuangan/saham', "[Unit {$spbuId}] Tambah pemilik saham: {$nama} ({$persen}%)");

        return redirect()->to('/keuangan/saham')->with('success', "Pemilik saham {$nama} ({$persen}%) berhasil didaftarkan.");
    }

    public function hapusPemilik(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('master_pemilik_saham')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data pemilik saham tidak ditemukan.');
        }

        $this->db->table('master_pemilik_saham')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->audit->log('HAPUS_PEMILIK_SAHAM', 'keuangan/saham', "[Unit {$spbuId}] Hapus pemilik saham: {$row['nama_pemilik']} ({$row['persentase_saham']}%)");

        return redirect()->to('/keuangan/saham')->with('success', "Pemilik saham {$row['nama_pemilik']} berhasil dihapus.");
    }

    public function bagikanDividen(): RedirectResponse
    {
        $spbuId      = $this->spbu->getActiveSpbuId();
        $tanggalBagi = valid_date((string) $this->request->getPost('tanggal_bagi'), '');
        $tahunBuku   = preg_replace('/[^0-9]/', '', (string) $this->request->getPost('tahun_buku'));
        $totalNom    = round((float) $this->request->getPost('total_nominal_dividen'), 2);
        $keterangan  = trim((string) $this->request->getPost('keterangan_dividen'));

        if ($tanggalBagi === '' || strlen($tahunBuku) !== 4 || $totalNom <= 0) {
            return redirect()->back()->withInput()->with('error', 'Tanggal, tahun buku (4 digit), dan nominal dividen (> 0) wajib diisi.');
        }

        $owners = $this->db->table('master_pemilik_saham')
            ->where('id_spbu', $spbuId)
            ->where('status_aktif', 'aktif')
            ->orderBy('persentase_saham', 'DESC')
            ->get()
            ->getResultArray();

        if (empty($owners)) {
            return redirect()->back()->with('error', 'Belum ada pemegang saham aktif pada unit ini.');
        }

        $totalPersen = array_sum(array_map(static fn ($o) => (float) $o['persentase_saham'], $owners));
        if ($totalPersen <= 0) {
            return redirect()->back()->with('error', 'Total persentase saham aktif adalah 0%.');
        }

        $eksekutor = (string) (session()->get('nama_lengkap') ?? 'Admin');

        $this->db->transStart();

        $this->db->table('riwayat_dividen')->insert([
            'id_spbu'       => $spbuId,
            'tanggal'       => $tanggalBagi,
            'tahun_buku'    => $tahunBuku,
            'total_dividen' => $totalNom,
            'keterangan'    => mb_substr($keterangan, 0, 255),
            'dibuat_oleh'   => mb_substr($eksekutor, 0, 100),
        ]);
        $idDividen = (int) $this->db->insertID();

        foreach ($owners as $o) {
            $porsi   = (float) $o['persentase_saham'];
            $nominal = round(($porsi / 100) * $totalNom, 2);
            $this->db->table('riwayat_dividen_detail')->insert([
                'id_dividen'       => $idDividen,
                'id_pemilik'       => (int) $o['id'],
                'nama_pemilik'     => $o['nama_pemilik'],
                'persentase_saham' => $porsi,
                'nominal_diterima' => $nominal,
                'status_cair'      => 'lunas',
            ]);
        }

        $ketBuku = "Pembagian Dividen Tahun Buku {$tahunBuku}" . ($keterangan !== '' ? " ({$keterangan})" : '');
        $this->db->table('buku_kas_keuangan')->insert([
            'id_spbu'       => $spbuId,
            'tanggal'       => $tanggalBagi,
            'kategori'      => 'dividen_prive',
            'pihak_terkait' => 'Pemegang Saham',
            'keterangan'    => mb_substr($ketBuku, 0, 255),
            'nominal'       => $totalNom,
        ]);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return redirect()->back()->with('error', 'Transaksi pembagian dividen gagal disimpan.');
        }

        $this->audit->log('BAGI_DIVIDEN', 'keuangan/saham', "[Unit {$spbuId}] Eksekusi dividen " . rp($totalNom) . " Tahun Buku {$tahunBuku}");

        return redirect()->to('/keuangan/saham')->with('success', 'Dividen ' . rp($totalNom) . ' berhasil dihitung, dibagikan, dan diposting ke Buku Kas!');
    }

    public function cetakDividen(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $mode       = ($this->request->getGet('mode') === 'tahun') ? 'tahun' : 'bulan';
        $tahunReq   = preg_replace('/[^0-9]/', '', (string) ($this->request->getGet('tahun') ?? date('Y')));
        $tahunAktif = strlen($tahunReq) === 4 ? $tahunReq : date('Y');
        $bulanAktif = valid_month($this->request->getGet('bulan'), date('Y-m'));

        $pemilikList = $this->db->table('master_pemilik_saham')
            ->where('id_spbu', $spbuId)
            ->orderBy('persentase_saham', 'DESC')
            ->orderBy('nama_pemilik', 'ASC')
            ->get()
            ->getResultArray();

        $rekapTahunan        = [];
        $totalDividenTahunan = 0.0;
        $listBulanan         = [];
        $totalDividenBulan   = 0.0;

        if ($mode === 'tahun') {
            foreach ($pemilikList as $pl) {
                $rekapTahunan[(int) $pl['id']] = [
                    'nama'           => $pl['nama_pemilik'],
                    'persen'         => (float) $pl['persentase_saham'],
                    'bank'           => trim(($pl['bank'] ?? '') . ' - ' . ($pl['nomor_rekening'] ?? ''), ' -') ?: '-',
                    'frekuensi'      => 0,
                    'total_diterima' => 0.0,
                ];
            }

            // Fixed: strictly filter by tahun_buku (avoids cross-year double counting!)
            $rows = $this->db->table('riwayat_dividen d')
                ->select('d.id, d.tanggal, d.tahun_buku, dt.id_pemilik, dt.nama_pemilik AS nama_det, dt.persentase_saham, dt.nominal_diterima')
                ->join('riwayat_dividen_detail dt', 'd.id = dt.id_dividen')
                ->where('d.id_spbu', $spbuId)
                ->where('d.tahun_buku', $tahunAktif)
                ->orderBy('d.tanggal', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $r) {
                $pid = (int) $r['id_pemilik'];
                if (! isset($rekapTahunan[$pid])) {
                    $rekapTahunan[$pid] = [
                        'nama'           => $r['nama_det'],
                        'persen'         => (float) $r['persentase_saham'],
                        'bank'           => '-',
                        'frekuensi'      => 0,
                        'total_diterima' => 0.0,
                    ];
                }
                $rekapTahunan[$pid]['frekuensi']      += 1;
                $rekapTahunan[$pid]['total_diterima'] += (float) $r['nominal_diterima'];
                $totalDividenTahunan                  += (float) $r['nominal_diterima'];
            }
        } else {
            $headers = $this->db->table('riwayat_dividen')
                ->where('id_spbu', $spbuId)
                ->like('tanggal', $bulanAktif . '-', 'after')
                ->orderBy('tanggal', 'DESC')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();

            if (! empty($headers)) {
                $ids  = array_map(static fn ($h) => (int) $h['id'], $headers);
                $dets = $this->db->table('riwayat_dividen_detail')
                    ->whereIn('id_dividen', $ids)
                    ->orderBy('persentase_saham', 'DESC')
                    ->get()
                    ->getResultArray();
                $byDiv = [];
                foreach ($dets as $dt) {
                    $byDiv[(int) $dt['id_dividen']][] = $dt;
                }
                foreach ($headers as $h) {
                    $h['details']       = $byDiv[(int) $h['id']] ?? [];
                    $totalDividenBulan += (float) $h['total_dividen'];
                    $listBulanan[]      = $h;
                }
            }
        }

        return view('keuangan/cetak_dividen', $this->viewData('Cetak Rekapitulasi Dividen', 'saham', [
            'pageOrientation'     => 'landscape',
            'mode'                => $mode,
            'tahunAktif'          => $tahunAktif,
            'bulanAktif'          => $bulanAktif,
            'rekapTahunan'        => $rekapTahunan,
            'totalDividenTahunan' => $totalDividenTahunan,
            'listBulanan'         => $listBulanan,
            'totalDividenBulan'   => $totalDividenBulan,
        ]));
    }
}

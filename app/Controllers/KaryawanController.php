<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class KaryawanController extends BaseController
{
    private const JABATAN_LIST = [
        'Direktur', 'Manager', 'Pengawas', 'Admin', 'Operator', 'Security', 'Cleaning Service',
    ];

    /**
     * Authoritative server-side payroll calculation for active unit & month.
     */
    private function computePayroll(int $spbuId, string $bulanAktif): array
    {
        $employees = $this->db->query("
            SELECT * FROM master_karyawan
            WHERE id_spbu = ? AND status_aktif = 'aktif'
            ORDER BY FIELD(jabatan, 'Direktur', 'Manager', 'Pengawas', 'Admin', 'Operator', 'Security', 'Cleaning Service'),
                     nama_karyawan ASC
        ", [$spbuId])->getResultArray();

        $panjarRows = $this->db->table('panjar_karyawan')
            ->select('id_karyawan, COALESCE(SUM(nominal), 0) AS tot_panjar')
            ->where('id_spbu', $spbuId)
            ->where('periode_bulan', $bulanAktif)
            ->groupBy('id_karyawan')
            ->get()
            ->getResultArray();

        $panjarByEmp = [];
        foreach ($panjarRows as $pr) {
            $panjarByEmp[(int) $pr['id_karyawan']] = (float) $pr['tot_panjar'];
        }

        $totKotorAll  = 0.0;
        $totPanjarAll = 0.0;
        $totBersihAll = 0.0;
        $sisaDireksi  = 0.0;
        $sisaKaryawan = 0.0;

        foreach ($employees as &$emp) {
            $gapok  = (float) $emp['gaji_pokok'];
            $tunj   = (float) $emp['tunjangan'];
            $kotor  = $gapok + $tunj;
            $panjar = $panjarByEmp[(int) $emp['id']] ?? 0.0;
            $bersih = $kotor - $panjar;

            $emp['gaji_kotor']   = $kotor;
            $emp['total_panjar'] = $panjar;
            $emp['gaji_bersih']  = $bersih;

            $totKotorAll  += $kotor;
            $totPanjarAll += $panjar;
            $totBersihAll += $bersih;

            $payable = max(0.0, $bersih);
            if (in_array($emp['jabatan'], ['Direktur', 'Manager'], true)) {
                $sisaDireksi += $payable;
            } else {
                $sisaKaryawan += $payable;
            }
        }
        unset($emp);

        return [
            'employees'    => $employees,
            'totKotorAll'  => $totKotorAll,
            'totPanjarAll' => $totPanjarAll,
            'totBersihAll' => $totBersihAll,
            'sisaDireksi'  => $sisaDireksi,
            'sisaKaryawan' => $sisaKaryawan,
        ];
    }

    private function syncMasterOperator(int $spbuId, string $oldNama, string $oldJab, string $newNama, string $newJab): void
    {
        if ($oldJab === 'Operator' && ($newJab !== 'Operator' || strcasecmp($oldNama, $newNama) !== 0)) {
            $this->db->table('master_operator')
                ->where('id_spbu', $spbuId)
                ->where('nama_operator', $oldNama)
                ->delete();
        }

        if ($newJab === 'Operator') {
            $exists = $this->db->table('master_operator')
                ->where('id_spbu', $spbuId)
                ->where('nama_operator', $newNama)
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('master_operator')->insert([
                    'id_spbu'       => $spbuId,
                    'nama_operator' => mb_substr($newNama, 0, 100),
                    'keterangan'    => 'Operator Nozzle',
                ]);
            }
        }
    }

    public function index(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $bulanAktif = valid_month($this->request->getGet('bulan'), date('Y-m'));

        $payroll = $this->computePayroll($spbuId, $bulanAktif);

        $panjarList = $this->db->table('panjar_karyawan')
            ->where('id_spbu', $spbuId)
            ->where('periode_bulan', $bulanAktif)
            ->orderBy('tanggal', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $postingRow = $this->db->table('riwayat_posting_gaji')
            ->where('id_spbu', $spbuId)
            ->where('periode_bulan', $bulanAktif)
            ->get()
            ->getRowArray();

        return view('keuangan/karyawan', $this->viewData('Karyawan, Panjar & Gaji', 'karyawan', [
            'bulanAktif'  => $bulanAktif,
            'jabatanList' => self::JABATAN_LIST,
            'payroll'     => $payroll,
            'panjarList'  => $panjarList,
            'postingRow'  => $postingRow,
        ]));
    }

    public function tambahKaryawan(): RedirectResponse
    {
        $spbuId  = $this->spbu->getActiveSpbuId();
        $nama    = trim((string) $this->request->getPost('nama_karyawan'));
        $jabatan = trim((string) $this->request->getPost('jabatan'));
        $gapok   = max(0.0, (float) $this->request->getPost('gaji_pokok'));
        $tunj    = max(0.0, (float) $this->request->getPost('tunjangan'));

        if ($nama === '' || ! in_array($jabatan, self::JABATAN_LIST, true)) {
            return redirect()->back()->withInput()->with('error', 'Nama karyawan dan jabatan yang valid wajib diisi.');
        }

        $this->db->transStart();
        $this->db->table('master_karyawan')->insert([
            'id_spbu'       => $spbuId,
            'nama_karyawan' => mb_substr($nama, 0, 100),
            'jabatan'       => $jabatan,
            'gaji_pokok'    => $gapok,
            'tunjangan'     => $tunj,
            'status_aktif'  => 'aktif',
        ]);
        $this->syncMasterOperator($spbuId, '', '', $nama, $jabatan);
        $this->db->transComplete();

        $this->audit->log('TAMBAH_KARYAWAN', 'keuangan/karyawan', "[Unit {$spbuId}] Tambah {$nama} ({$jabatan}, Bruto: " . rp($gapok + $tunj) . ')');

        return redirect()->back()->with('success', "Karyawan {$nama} ({$jabatan}) berhasil ditambahkan.");
    }

    public function editKaryawan(): RedirectResponse
    {
        $spbuId  = $this->spbu->getActiveSpbuId();
        $id      = (int) $this->request->getPost('id_karyawan_edit');
        $nama    = trim((string) $this->request->getPost('nama_karyawan_edit'));
        $jabatan = trim((string) $this->request->getPost('jabatan_edit'));
        $gapok   = max(0.0, (float) $this->request->getPost('gaji_pokok_edit'));
        $tunj    = max(0.0, (float) $this->request->getPost('tunjangan_edit'));

        $old = $this->db->table('master_karyawan')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $old || $nama === '' || ! in_array($jabatan, self::JABATAN_LIST, true)) {
            return redirect()->back()->with('error', 'Data karyawan tidak ditemukan atau input tidak valid.');
        }

        $this->db->transStart();
        $this->db->table('master_karyawan')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->update([
                'nama_karyawan' => mb_substr($nama, 0, 100),
                'jabatan'       => $jabatan,
                'gaji_pokok'    => $gapok,
                'tunjangan'     => $tunj,
            ]);
        $this->syncMasterOperator($spbuId, (string) $old['nama_karyawan'], (string) $old['jabatan'], $nama, $jabatan);
        $this->db->transComplete();

        $this->audit->log('EDIT_KARYAWAN', 'keuangan/karyawan', "[Unit {$spbuId}] Update {$nama} ({$jabatan}, Bruto: " . rp($gapok + $tunj) . ')');

        return redirect()->back()->with('success', "Data karyawan {$nama} berhasil diperbarui.");
    }

    public function hapusKaryawan(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('master_karyawan')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data karyawan tidak ditemukan.');
        }

        $this->db->transStart();
        if ($row['jabatan'] === 'Operator') {
            $this->db->table('master_operator')
                ->where('id_spbu', $spbuId)
                ->where('nama_operator', $row['nama_karyawan'])
                ->delete();
        }
        $this->db->table('master_karyawan')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->db->transComplete();

        $this->audit->log('HAPUS_KARYAWAN', 'keuangan/karyawan', "[Unit {$spbuId}] Hapus karyawan: {$row['nama_karyawan']} ({$row['jabatan']})");

        return redirect()->back()->with('success', "Karyawan {$row['nama_karyawan']} berhasil dihapus.");
    }

    public function simpanPanjar(): RedirectResponse
    {
        $spbuId        = $this->spbu->getActiveSpbuId();
        $tanggal       = valid_date((string) $this->request->getPost('tanggal_panjar'), '');
        $idKaryawan    = (int) $this->request->getPost('id_karyawan');
        $nominal       = round((float) $this->request->getPost('nominal_panjar'), 2);
        $keterangan    = trim((string) $this->request->getPost('keterangan_panjar'));
        $periodePotong = valid_month((string) $this->request->getPost('periode_potong'), '');

        if ($tanggal === '' || $idKaryawan <= 0 || $nominal <= 0 || $periodePotong === '') {
            return redirect()->back()->withInput()->with('error', 'Tanggal, karyawan, periode potong, dan nominal panjar (> 0) wajib diisi.');
        }

        // Prevent adding panjar to an already-posted payroll period
        $posted = $this->db->table('riwayat_posting_gaji')
            ->where('id_spbu', $spbuId)
            ->where('periode_bulan', $periodePotong)
            ->countAllResults();
        if ($posted > 0) {
            return redirect()->back()->with('error', "Payroll periode {$periodePotong} sudah diposting. Batalkan posting gaji terlebih dahulu sebelum menambah panjar.");
        }

        $emp = $this->db->table('master_karyawan')
            ->where('id', $idKaryawan)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $emp) {
            return redirect()->back()->with('error', 'Karyawan tidak ditemukan pada unit ini.');
        }

        $katKas = in_array($emp['jabatan'], ['Direktur', 'Manager'], true) ? 'gaji_direksi' : 'gaji_karyawan';
        $ketKas = "Panjar/Kasbon {$emp['jabatan']}: {$emp['nama_karyawan']}" . ($keterangan !== '' ? " ({$keterangan})" : '');

        $this->db->transStart();
        $this->db->table('panjar_karyawan')->insert([
            'id_spbu'       => $spbuId,
            'tanggal'       => $tanggal,
            'id_karyawan'   => $idKaryawan,
            'nama_karyawan' => $emp['nama_karyawan'],
            'nominal'       => $nominal,
            'keterangan'    => mb_substr($keterangan, 0, 255),
            'periode_bulan' => $periodePotong,
            'status_potong' => 'belum',
        ]);
        $this->db->table('buku_kas_keuangan')->insert([
            'id_spbu'       => $spbuId,
            'tanggal'       => $tanggal,
            'kategori'      => $katKas,
            'pihak_terkait' => $emp['nama_karyawan'],
            'keterangan'    => mb_substr($ketKas, 0, 255),
            'nominal'       => $nominal,
        ]);
        $this->db->transComplete();

        $this->audit->log('INPUT_PANJAR', 'keuangan/karyawan', "[Unit {$spbuId}] Panjar {$emp['nama_karyawan']} " . rp($nominal) . " (Potong: {$periodePotong})");

        return redirect()->to('/keuangan/karyawan?bulan=' . urlencode($periodePotong))
            ->with('success', "Panjar/kasbon {$emp['nama_karyawan']} (" . rp($nominal) . ') dicatat & disinkronkan ke Buku Kas.');
    }

    public function hapusPanjar(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('panjar_karyawan')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data panjar tidak ditemukan.');
        }

        $posted = $this->db->table('riwayat_posting_gaji')
            ->where('id_spbu', $spbuId)
            ->where('periode_bulan', $row['periode_bulan'])
            ->countAllResults();
        if ($posted > 0) {
            return redirect()->back()->with('error', 'Panjar tidak dapat dihapus karena payroll periode ' . $row['periode_bulan'] . ' sudah diposting.');
        }

        $this->db->transStart();
        $kasMatch = $this->db->table('buku_kas_keuangan')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $row['tanggal'])
            ->where('pihak_terkait', $row['nama_karyawan'])
            ->where('nominal', $row['nominal'])
            ->like('keterangan', 'Panjar/Kasbon', 'after')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($kasMatch) {
            $this->db->table('buku_kas_keuangan')->where('id', (int) $kasMatch['id'])->delete();
        }
        $this->db->table('panjar_karyawan')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->db->transComplete();

        $this->audit->log('HAPUS_PANJAR', 'keuangan/karyawan', "[Unit {$spbuId}] Hapus panjar {$row['nama_karyawan']} " . rp($row['nominal']));

        return redirect()->to('/keuangan/karyawan?bulan=' . urlencode($row['periode_bulan']))
            ->with('success', 'Data panjar berhasil dihapus dan disinkronkan dari Buku Kas.');
    }

    public function postingGaji(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $periode    = valid_month((string) $this->request->getPost('periode_posting'), '');
        $tglBayar   = valid_date((string) $this->request->getPost('tanggal_bayar_gaji'), date('Y-m-d'));

        if ($periode === '') {
            return redirect()->back()->with('error', 'Periode posting gaji tidak valid.');
        }

        $already = $this->db->table('riwayat_posting_gaji')
            ->where('id_spbu', $spbuId)
            ->where('periode_bulan', $periode)
            ->countAllResults();

        if ($already > 0) {
            return redirect()->to('/keuangan/karyawan?bulan=' . urlencode($periode))
                ->with('warning', "Gaji periode {$periode} sudah pernah diposting sebelumnya.");
        }

        // CRITICAL SECURITY FIX: Always compute exact payroll amounts server-side!
        $payroll     = $this->computePayroll($spbuId, $periode);
        $nomKaryawan = round($payroll['sisaKaryawan'], 2);
        $nomDireksi  = round($payroll['sisaDireksi'], 2);

        if (($nomKaryawan + $nomDireksi) <= 0) {
            return redirect()->back()->with('error', 'Tidak ada sisa gaji bersih yang perlu diposting untuk periode ini.');
        }

        $labelPeriode = bulan_id($periode);
        $eksekutor    = (string) (session()->get('nama_lengkap') ?? 'Admin');

        $this->db->transStart();

        if ($nomKaryawan > 0) {
            $this->db->table('buku_kas_keuangan')->insert([
                'id_spbu'       => $spbuId,
                'tanggal'       => $tglBayar,
                'kategori'      => 'gaji_karyawan',
                'pihak_terkait' => 'Staf & Operator SPBU',
                'keterangan'    => "Pelunasan Sisa Gaji Bersih Karyawan & Operator Periode {$labelPeriode} [REF:{$periode}]",
                'nominal'       => $nomKaryawan,
            ]);
        }

        if ($nomDireksi > 0) {
            $this->db->table('buku_kas_keuangan')->insert([
                'id_spbu'       => $spbuId,
                'tanggal'       => $tglBayar,
                'kategori'      => 'gaji_direksi',
                'pihak_terkait' => 'Direktur & Manager SPBU',
                'keterangan'    => "Pelunasan Sisa Gaji/Honorarium Direksi & Manager Periode {$labelPeriode} [REF:{$periode}]",
                'nominal'       => $nomDireksi,
            ]);
        }

        $this->db->table('panjar_karyawan')
            ->where('id_spbu', $spbuId)
            ->where('periode_bulan', $periode)
            ->update(['status_potong' => 'lunas']);

        $this->db->table('riwayat_posting_gaji')->insert([
            'id_spbu'             => $spbuId,
            'periode_bulan'       => $periode,
            'tanggal_posting'     => $tglBayar,
            'total_gaji_karyawan' => $nomKaryawan,
            'total_gaji_direksi'  => $nomDireksi,
            'diposting_oleh'      => mb_substr($eksekutor, 0, 100),
        ]);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return redirect()->back()->with('error', 'Gagal memposting gaji ke Buku Kas.');
        }

        $this->audit->log(
            'POSTING_GAJI',
            'keuangan/karyawan',
            "[Unit {$spbuId}] Posting Gaji {$periode}: Staf " . rp($nomKaryawan) . ' | Direksi ' . rp($nomDireksi)
        );

        return redirect()->to('/keuangan/karyawan?bulan=' . urlencode($periode))
            ->with('success', "Pelunasan gaji {$labelPeriode} berhasil diposting ke Buku Kas (Staf: " . rp($nomKaryawan) . ', Direksi: ' . rp($nomDireksi) . ').');
    }

    public function batalPostingGaji(): RedirectResponse
    {
        $spbuId  = $this->spbu->getActiveSpbuId();
        $periode = valid_month((string) $this->request->getPost('periode_batal'), '');

        if ($periode === '') {
            return redirect()->back()->with('error', 'Periode pembatalan tidak valid.');
        }

        $labelPeriode = bulan_id($periode);
        $enLabel      = date('F Y', strtotime($periode . '-01'));

        $this->db->transStart();

        // Remove both CI4-tagged and legacy native-formatted payroll entries cleanly
        $this->db->table('buku_kas_keuangan')
            ->where('id_spbu', $spbuId)
            ->whereIn('kategori', ['gaji_karyawan', 'gaji_direksi'])
            ->groupStart()
                ->like('keterangan', "[REF:{$periode}]")
                ->orLike('keterangan', "Periode {$labelPeriode}")
                ->orLike('keterangan', "Periode {$enLabel}")
            ->groupEnd()
            ->delete();

        $this->db->table('panjar_karyawan')
            ->where('id_spbu', $spbuId)
            ->where('periode_bulan', $periode)
            ->update(['status_potong' => 'belum']);

        $this->db->table('riwayat_posting_gaji')
            ->where('id_spbu', $spbuId)
            ->where('periode_bulan', $periode)
            ->delete();

        $this->db->transComplete();

        $this->audit->log('BATAL_POSTING_GAJI', 'keuangan/karyawan', "[Unit {$spbuId}] Batalkan posting gaji periode {$periode}");

        return redirect()->to('/keuangan/karyawan?bulan=' . urlencode($periode))
            ->with('success', "Posting gaji periode {$labelPeriode} telah dibatalkan & panjar dikembalikan ke status Belum.");
    }
}

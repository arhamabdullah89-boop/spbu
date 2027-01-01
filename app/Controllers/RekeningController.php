<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class RekeningController extends BaseController
{
    public const JENIS_REKENING = [
        'operasional'  => 'Operasional SPBU',
        'penampung_va' => 'Penampung / VA Pertamina',
        'giro'         => 'Giro Perusahaan',
        'tabungan'     => 'Tabungan / Deposito',
    ];

    public const SUMBER_MUTASI = [
        'setor_tunai'        => 'Setoran Tunai Penjualan',
        'transfer_pelanggan' => 'Transfer / QRIS / EDC Pelanggan',
        'pelunasan_kupon'    => 'Pelunasan Piutang Kupon BBM',
        'pencairan_kredit'   => 'Pencairan Kredit Bank',
        'tebus_so'           => 'Penebusan SO Pertamina (VA)',
        'bayar_gaji'         => 'Pembayaran Gaji / BPJS',
        'angsuran_bank'      => 'Angsuran Pokok / Bunga Bank',
        'biaya_operasional'  => 'Biaya Operasional / Pajak / Admin',
        'tarik_tunai'        => 'Tarik Tunai Operasional',
        'rekonsiliasi_koran' => 'Penyesuaian Saldo Rekening Koran',
        'lainnya'            => 'Lainnya',
    ];

    /**
     * Reusable helper returning active bank accounts with computed live balances up to $asOfDate.
     *
     * @return array{accounts: array<int, array>, total: float}
     */
    public static function computeBalances(\CodeIgniter\Database\BaseConnection $db, int $spbuId, string $asOfDate): array
    {
        if (! $db->tableExists('master_rekening_bank')) {
            return ['accounts' => [], 'total' => 0.0];
        }

        $accounts = $db->table('master_rekening_bank')
            ->where('id_spbu', $spbuId)
            ->where('status_aktif', 'aktif')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($accounts)) {
            return ['accounts' => [], 'total' => 0.0];
        }

        $mutasiRows = $db->query("
            SELECT id_rekening,
                   COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE 0 END), 0) AS total_masuk,
                   COALESCE(SUM(CASE WHEN jenis = 'keluar' THEN nominal ELSE 0 END), 0) AS total_keluar
            FROM mutasi_rekening_bank
            WHERE id_spbu = ? AND tanggal <= ?
            GROUP BY id_rekening
        ", [$spbuId, $asOfDate])->getResultArray();

        $mutMap = [];
        foreach ($mutasiRows as $mr) {
            $mutMap[(int) $mr['id_rekening']] = [
                'masuk'  => (float) $mr['total_masuk'],
                'keluar' => (float) $mr['total_keluar'],
            ];
        }

        $grandTotal = 0.0;
        foreach ($accounts as &$acc) {
            $m = $mutMap[(int) $acc['id']] ?? ['masuk' => 0.0, 'keluar' => 0.0];
            // Only count saldo_awal if asOfDate >= tanggal_saldo_awal (or always include if same/later)
            $awalAktif = ($acc['tanggal_saldo_awal'] <= $asOfDate) ? (float) $acc['saldo_awal'] : 0.0;
            $saldo     = round($awalAktif + $m['masuk'] - $m['keluar'], 2);

            $acc['total_masuk']  = $m['masuk'];
            $acc['total_keluar'] = $m['keluar'];
            $acc['saldo_akhir']  = $saldo;
            $grandTotal         += $saldo;
        }
        unset($acc);

        return ['accounts' => $accounts, 'total' => round($grandTotal, 2)];
    }

    public function index(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tglMulai   = valid_date($this->request->getGet('tgl_mulai'), date('Y-m-01'));
        $tglSelesai = valid_date($this->request->getGet('tgl_selesai'), date('Y-m-d'));
        $filterRek  = (int) ($this->request->getGet('id_rekening') ?? 0);

        if ($tglSelesai < $tglMulai) {
            [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
        }

        $allAccounts = $this->db->table('master_rekening_bank')
            ->where('id_spbu', $spbuId)
            ->orderBy('status_aktif', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $balanceData = self::computeBalances($this->db, $spbuId, $tglSelesai);
        $balById = [];
        foreach ($balanceData['accounts'] as $ba) {
            $balById[(int) $ba['id']] = $ba;
        }

        foreach ($allAccounts as &$acc) {
            $id = (int) $acc['id'];
            $acc['total_masuk']  = $balById[$id]['total_masuk'] ?? 0.0;
            $acc['total_keluar'] = $balById[$id]['total_keluar'] ?? 0.0;
            $acc['saldo_akhir']  = $balById[$id]['saldo_akhir'] ?? (float) $acc['saldo_awal'];
        }
        unset($acc);

        // Mutations list for period
        $mb = $this->db->table('mutasi_rekening_bank m')
            ->select('m.*, r.nama_bank, r.nomor_rekening')
            ->join('master_rekening_bank r', 'm.id_rekening = r.id', 'left')
            ->where('m.id_spbu', $spbuId)
            ->where('m.tanggal >=', $tglMulai)
            ->where('m.tanggal <=', $tglSelesai);

        if ($filterRek > 0) {
            $mb->where('m.id_rekening', $filterRek);
        }

        $mutasiList = $mb->orderBy('m.tanggal', 'DESC')->orderBy('m.id', 'DESC')->get()->getResultArray();

        $sumMasuk  = 0.0;
        $sumKeluar = 0.0;
        foreach ($mutasiList as $mt) {
            if ($mt['jenis'] === 'masuk') {
                $sumMasuk += (float) $mt['nominal'];
            } else {
                $sumKeluar += (float) $mt['nominal'];
            }
        }

        return view('keuangan/rekening', $this->viewData('Rekening Bank Perusahaan', 'rekening', [
            'tglMulai'      => $tglMulai,
            'tglSelesai'    => $tglSelesai,
            'filterRek'     => $filterRek,
            'allAccounts'   => $allAccounts,
            'totalSaldo'    => $balanceData['total'],
            'mutasiList'    => $mutasiList,
            'sumMasuk'      => $sumMasuk,
            'sumKeluar'     => $sumKeluar,
            'jenisList'     => self::JENIS_REKENING,
            'sumberList'    => self::SUMBER_MUTASI,
        ]));
    }

    public function tambahRekening(): RedirectResponse
    {
        $spbuId   = $this->spbu->getActiveSpbuId();
        $bank     = trim((string) $this->request->getPost('nama_bank'));
        $norek    = trim((string) $this->request->getPost('nomor_rekening'));
        $atasNama = trim((string) $this->request->getPost('atas_nama'));
        $jenis    = trim((string) $this->request->getPost('jenis_rekening'));
        $saldo    = round((float) $this->request->getPost('saldo_awal'), 2);
        $tglAwal  = valid_date((string) $this->request->getPost('tanggal_saldo_awal'), date('Y-m-d'));

        if ($bank === '' || $norek === '' || $atasNama === '' || ! array_key_exists($jenis, self::JENIS_REKENING)) {
            return redirect()->back()->withInput()->with('error', 'Nama bank, nomor rekening, atas nama, dan jenis rekening wajib diisi.');
        }

        $dup = $this->db->table('master_rekening_bank')
            ->where('id_spbu', $spbuId)
            ->where('nomor_rekening', $norek)
            ->countAllResults();

        if ($dup > 0) {
            return redirect()->back()->withInput()->with('error', "Nomor rekening '{$norek}' sudah terdaftar pada unit ini.");
        }

        $this->db->table('master_rekening_bank')->insert([
            'id_spbu'            => $spbuId,
            'nama_bank'          => mb_substr(strtoupper($bank), 0, 50),
            'nomor_rekening'     => mb_substr($norek, 0, 50),
            'atas_nama'          => mb_substr($atasNama, 0, 100),
            'jenis_rekening'     => $jenis,
            'saldo_awal'         => $saldo,
            'tanggal_saldo_awal' => $tglAwal,
            'status_aktif'       => 'aktif',
        ]);

        $this->audit->log('TAMBAH_REKENING', 'keuangan/rekening', "[Unit {$spbuId}] Tambah rekening {$bank} {$norek} a/n {$atasNama} (Saldo Awal: " . rp($saldo) . ')');

        return redirect()->to('/keuangan/rekening')->with('success', "Rekening {$bank} ({$norek}) berhasil didaftarkan & otomatis terhubung ke Neraca!");
    }

    public function editRekening(): RedirectResponse
    {
        $spbuId   = $this->spbu->getActiveSpbuId();
        $id       = (int) $this->request->getPost('id_rek_edit');
        $bank     = trim((string) $this->request->getPost('nama_bank_edit'));
        $norek    = trim((string) $this->request->getPost('nomor_rekening_edit'));
        $atasNama = trim((string) $this->request->getPost('atas_nama_edit'));
        $jenis    = trim((string) $this->request->getPost('jenis_rekening_edit'));
        $saldo    = round((float) $this->request->getPost('saldo_awal_edit'), 2);
        $tglAwal  = valid_date((string) $this->request->getPost('tanggal_saldo_awal_edit'), date('Y-m-d'));

        $row = $this->db->table('master_rekening_bank')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if (! $row || $bank === '' || $norek === '' || $atasNama === '' || ! array_key_exists($jenis, self::JENIS_REKENING)) {
            return redirect()->back()->with('error', 'Data rekening tidak valid.');
        }

        $this->db->table('master_rekening_bank')->where('id', $id)->where('id_spbu', $spbuId)->update([
            'nama_bank'          => mb_substr(strtoupper($bank), 0, 50),
            'nomor_rekening'     => mb_substr($norek, 0, 50),
            'atas_nama'          => mb_substr($atasNama, 0, 100),
            'jenis_rekening'     => $jenis,
            'saldo_awal'         => $saldo,
            'tanggal_saldo_awal' => $tglAwal,
        ]);

        $this->audit->log('EDIT_REKENING', 'keuangan/rekening', "[Unit {$spbuId}] Update rekening #{$id} {$bank} {$norek} (Saldo Awal: " . rp($saldo) . ')');

        return redirect()->to('/keuangan/rekening')->with('success', "Data rekening {$bank} ({$norek}) berhasil diperbarui.");
    }

    public function toggleRekening(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('master_rekening_bank')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Rekening tidak ditemukan.');
        }

        $next = $row['status_aktif'] === 'aktif' ? 'nonaktif' : 'aktif';
        $this->db->table('master_rekening_bank')->where('id', $id)->where('id_spbu', $spbuId)->update(['status_aktif' => $next]);
        $this->audit->log('STATUS_REKENING', 'keuangan/rekening', "[Unit {$spbuId}] Ubah status rekening {$row['nama_bank']} {$row['nomor_rekening']} menjadi {$next}");

        return redirect()->to('/keuangan/rekening')->with('success', 'Status rekening berhasil diubah menjadi ' . strtoupper($next) . '.');
    }

    public function hapusRekening(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('master_rekening_bank')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Rekening tidak ditemukan.');
        }

        $used = $this->db->table('mutasi_rekening_bank')->where('id_spbu', $spbuId)->where('id_rekening', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('error', "Rekening {$row['nama_bank']} memiliki {$used} riwayat mutasi. Nonaktifkan saja bila tidak digunakan.");
        }

        $this->db->table('master_rekening_bank')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->audit->log('HAPUS_REKENING', 'keuangan/rekening', "[Unit {$spbuId}] Hapus rekening {$row['nama_bank']} {$row['nomor_rekening']}");

        return redirect()->to('/keuangan/rekening')->with('success', "Rekening {$row['nama_bank']} berhasil dihapus.");
    }

    public function simpanMutasi(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $idRek      = (int) $this->request->getPost('id_rekening');
        $tanggal    = valid_date((string) $this->request->getPost('tanggal_mutasi'), '');
        $jenis      = trim((string) $this->request->getPost('jenis_mutasi'));
        $sumber     = trim((string) $this->request->getPost('sumber_mutasi'));
        $keterangan = trim((string) $this->request->getPost('keterangan_mutasi'));
        $nominal    = round((float) $this->request->getPost('nominal_mutasi'), 2);

        if ($idRek <= 0 || $tanggal === '' || ! in_array($jenis, ['masuk', 'keluar'], true) || ! array_key_exists($sumber, self::SUMBER_MUTASI) || $keterangan === '' || $nominal <= 0) {
            return redirect()->back()->withInput()->with('error', 'Lengkapi rekening, tanggal, jenis, sumber, keterangan, dan nominal (> 0).');
        }

        $rek = $this->db->table('master_rekening_bank')
            ->where('id', $idRek)
            ->where('id_spbu', $spbuId)
            ->where('status_aktif', 'aktif')
            ->get()
            ->getRowArray();

        if (! $rek) {
            return redirect()->back()->with('error', 'Rekening bank tidak valid atau nonaktif.');
        }

        $upload = $this->vault->upload($this->request->getFile('bukti_mutasi'), 'nota', "BNK_U{$spbuId}");
        if (! $upload['ok']) {
            return redirect()->back()->with('error', $upload['error']);
        }

        $this->db->table('mutasi_rekening_bank')->insert([
            'id_spbu'     => $spbuId,
            'id_rekening' => $idRek,
            'tanggal'     => $tanggal,
            'jenis'       => $jenis,
            'sumber'      => $sumber,
            'keterangan'  => mb_substr($keterangan, 0, 255),
            'nominal'     => $nominal,
            'bukti_file'  => $upload['filename'],
        ]);

        $this->audit->log('MUTASI_REKENING', 'keuangan/rekening', "[Unit {$spbuId}] Mutasi {$jenis} {$rek['nama_bank']} {$rek['nomor_rekening']} " . rp($nominal) . " ({$keterangan})");

        return redirect()->to('/keuangan/rekening')->with('success', "Mutasi {$jenis} " . rp($nominal) . " pada {$rek['nama_bank']} berhasil dicatat.");
    }

    /**
     * One-click reconciliation: user enters actual bank statement balance, system logs exact adjustment delta.
     */
    public function sesuaikanSaldo(): RedirectResponse
    {
        $spbuId      = $this->spbu->getActiveSpbuId();
        $idRek       = (int) $this->request->getPost('id_rek_koran');
        $tanggal     = valid_date((string) $this->request->getPost('tanggal_koran'), date('Y-m-d'));
        $saldoAktual = round((float) $this->request->getPost('saldo_aktual_koran'), 2);
        $catatan     = trim((string) ($this->request->getPost('catatan_koran') ?: 'Rekonsiliasi sesuai saldo rekening koran bank'));

        $balData = self::computeBalances($this->db, $spbuId, $tanggal);
        $target  = null;
        foreach ($balData['accounts'] as $acc) {
            if ((int) $acc['id'] === $idRek) {
                $target = $acc;
                break;
            }
        }

        if (! $target) {
            return redirect()->back()->with('error', 'Rekening bank tidak ditemukan atau tidak aktif.');
        }

        $selisih = round($saldoAktual - (float) $target['saldo_akhir'], 2);
        if (abs($selisih) < 0.01) {
            return redirect()->to('/keuangan/rekening')->with('success', "Saldo {$target['nama_bank']} ({$target['nomor_rekening']}) sudah cocok 100% dengan rekening koran!");
        }

        $jenis   = $selisih > 0 ? 'masuk' : 'keluar';
        $nominal = abs($selisih);
        $ket     = "{$catatan} (Dari " . rp($target['saldo_akhir']) . ' → ' . rp($saldoAktual) . ')';

        $this->db->table('mutasi_rekening_bank')->insert([
            'id_spbu'     => $spbuId,
            'id_rekening' => $idRek,
            'tanggal'     => $tanggal,
            'jenis'       => $jenis,
            'sumber'      => 'rekonsiliasi_koran',
            'keterangan'  => mb_substr($ket, 0, 255),
            'nominal'     => $nominal,
        ]);

        $this->audit->log('REKONSILIASI_BANK', 'keuangan/rekening', "[Unit {$spbuId}] Sesuaikan saldo {$target['nama_bank']} {$target['nomor_rekening']} menjadi " . rp($saldoAktual) . " (Selisih {$jenis}: " . rp($nominal) . ')');

        return redirect()->to('/keuangan/rekening')->with('success', "Saldo {$target['nama_bank']} berhasil disesuaikan ke " . rp($saldoAktual) . ' (Selisih ' . strtoupper($jenis) . ' ' . rp($nominal) . ').');
    }

    public function hapusMutasi(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('mutasi_rekening_bank')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Data mutasi tidak ditemukan.');
        }

        if (! empty($row['bukti_file'])) {
            $this->vault->delete('nota', (string) $row['bukti_file']);
        }

        $this->db->table('mutasi_rekening_bank')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->audit->log('HAPUS_MUTASI_BANK', 'keuangan/rekening', "[Unit {$spbuId}] Hapus mutasi #{$id} ({$row['jenis']} " . rp($row['nominal']) . ')');

        return redirect()->to('/keuangan/rekening')->with('success', 'Data mutasi rekening berhasil dihapus.');
    }
}

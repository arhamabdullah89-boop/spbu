<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class NonTunaiController extends BaseController
{
    public const METODE_LIST = [
        'kupon_bbm'     => ['label' => 'Kupon BBM (Piutang Instansi)', 'short' => 'Kupon BBM', 'badge' => 'bg-amber-100 text-amber-800 border-amber-300', 'is_piutang' => true],
        'transfer_bank' => ['label' => 'Transfer Bank (Non-Tunai)', 'short' => 'Transfer Bank', 'badge' => 'bg-sky-100 text-sky-800 border-sky-300', 'is_piutang' => false],
        'qris'          => ['label' => 'QRIS (Non-Tunai)', 'short' => 'QRIS', 'badge' => 'bg-indigo-100 text-indigo-800 border-indigo-300', 'is_piutang' => false],
        'edc'           => ['label' => 'EDC Debit / Kredit', 'short' => 'EDC', 'badge' => 'bg-teal-100 text-teal-800 border-teal-300', 'is_piutang' => false],
        'mypertamina'   => ['label' => 'MyPertamina / E-Wallet', 'short' => 'MyPertamina', 'badge' => 'bg-purple-100 text-purple-800 border-purple-300', 'is_piutang' => false],
    ];

    public function index(): string
    {
        $spbuId         = $this->spbu->getActiveSpbuId();
        $tglMulai       = valid_date($this->request->getGet('tgl_mulai'), date('Y-m-01'));
        $tglSelesai     = valid_date($this->request->getGet('tgl_selesai'), date('Y-m-t'));
        $filterJenis    = trim((string) ($this->request->getGet('jenis') ?? ''));
        $filterStatus   = trim((string) ($this->request->getGet('status') ?? ''));
        $filterInstansi = (int) ($this->request->getGet('id_instansi') ?? 0);

        if ($tglSelesai < $tglMulai) {
            [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
        }

        // 1. Master Instansi + live unpaid balance per instansi (batched, no N+1)
        $instansiList = $this->db->table('master_instansi')
            ->where('id_spbu', $spbuId)
            ->orderBy('status_aktif', 'ASC')
            ->orderBy('nama_instansi', 'ASC')
            ->get()
            ->getResultArray();

        $piutangRows = $this->db->table('pembayaran_non_tunai')
            ->select("id_instansi, COUNT(id) AS jml_belum, COALESCE(SUM(nominal), 0) AS total_belum")
            ->where('id_spbu', $spbuId)
            ->where('jenis', 'kupon_bbm')
            ->where('status_lunas', 'belum')
            ->groupBy('id_instansi')
            ->get()
            ->getResultArray();

        $piutangMap = [];
        foreach ($piutangRows as $pr) {
            $piutangMap[(int) $pr['id_instansi']] = [
                'jml_belum'   => (int) $pr['jml_belum'],
                'total_belum' => (float) $pr['total_belum'],
            ];
        }

        $totalPiutangAll = 0.0;
        $totalKuponBelum = 0;
        foreach ($instansiList as &$ins) {
            $info               = $piutangMap[(int) $ins['id']] ?? ['jml_belum' => 0, 'total_belum' => 0.0];
            $ins['jml_belum']   = $info['jml_belum'];
            $ins['total_belum'] = $info['total_belum'];
            $totalPiutangAll   += $info['total_belum'];
            $totalKuponBelum   += $info['jml_belum'];
        }
        unset($ins);

        // 2. Filtered Transactions List
        $qb = $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('tanggal >=', $tglMulai)
            ->where('tanggal <=', $tglSelesai);

        if ($filterJenis !== '' && array_key_exists($filterJenis, self::METODE_LIST)) {
            $qb->where('jenis', $filterJenis);
        }
        if (in_array($filterStatus, ['belum', 'lunas'], true)) {
            $qb->where('status_lunas', $filterStatus);
        }
        if ($filterInstansi > 0) {
            $qb->where('id_instansi', $filterInstansi);
        }

        $transaksiList = $qb->orderBy('tanggal', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();

        $sumKuponBelum = 0.0;
        $sumKuponLunas = 0.0;
        $sumNonTunai   = 0.0;
        foreach ($transaksiList as $t) {
            if ($t['jenis'] === 'kupon_bbm') {
                if ($t['status_lunas'] === 'belum') {
                    $sumKuponBelum += (float) $t['nominal'];
                } else {
                    $sumKuponLunas += (float) $t['nominal'];
                }
            } else {
                $sumNonTunai += (float) $t['nominal'];
            }
        }

        $produkList = $this->db->table('master_produk')->where('id_spbu', $spbuId)->orderBy('id', 'ASC')->get()->getResultArray();

        return view('kupon/index', $this->viewData('Kupon BBM & Non-Tunai', 'kupon', [
            'tglMulai'       => $tglMulai,
            'tglSelesai'     => $tglSelesai,
            'filterJenis'    => $filterJenis,
            'filterStatus'   => $filterStatus,
            'filterInstansi' => $filterInstansi,
            'metodeList'     => self::METODE_LIST,
            'instansiList'   => $instansiList,
            'transaksiList'  => $transaksiList,
            'produkList'     => $produkList,
            'totalPiutangAll' => $totalPiutangAll,
            'totalKuponBelum' => $totalKuponBelum,
            'sumKuponBelum'  => $sumKuponBelum,
            'sumKuponLunas'  => $sumKuponLunas,
            'sumNonTunai'    => $sumNonTunai,
        ]));
    }

    public function tambahInstansi(): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $nama   = trim((string) $this->request->getPost('nama_instansi'));
        $pic    = trim((string) $this->request->getPost('pic_nama'));
        $kontak = trim((string) $this->request->getPost('kontak'));
        $alamat = trim((string) $this->request->getPost('alamat'));
        $plafon = max(0.0, (float) $this->request->getPost('plafon_piutang'));

        if ($nama === '') {
            return redirect()->back()->withInput()->with('error', 'Nama instansi / pelanggan kupon wajib diisi.');
        }

        $dup = $this->db->table('master_instansi')
            ->where('id_spbu', $spbuId)
            ->where('nama_instansi', $nama)
            ->countAllResults();

        if ($dup > 0) {
            return redirect()->back()->withInput()->with('error', "Instansi '{$nama}' sudah terdaftar pada unit ini.");
        }

        $this->db->table('master_instansi')->insert([
            'id_spbu'        => $spbuId,
            'nama_instansi'  => mb_substr($nama, 0, 120),
            'pic_nama'       => mb_substr($pic, 0, 100),
            'kontak'         => mb_substr($kontak, 0, 40),
            'alamat'         => mb_substr($alamat, 0, 255),
            'plafon_piutang' => $plafon,
            'status_aktif'   => 'aktif',
        ]);

        $this->audit->log('TAMBAH_INSTANSI', 'kupon', "[Unit {$spbuId}] Tambah instansi kupon: {$nama} (Plafon: " . rp($plafon) . ')');

        return redirect()->to('/kupon')->with('success', "Instansi '{$nama}' berhasil ditambahkan.");
    }

    public function editInstansi(): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $id     = (int) $this->request->getPost('id_instansi_edit');
        $nama   = trim((string) $this->request->getPost('nama_instansi_edit'));
        $pic    = trim((string) $this->request->getPost('pic_nama_edit'));
        $kontak = trim((string) $this->request->getPost('kontak_edit'));
        $alamat = trim((string) $this->request->getPost('alamat_edit'));
        $plafon = max(0.0, (float) $this->request->getPost('plafon_piutang_edit'));

        $row = $this->db->table('master_instansi')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if (! $row || $nama === '') {
            return redirect()->back()->with('error', 'Data instansi tidak ditemukan atau nama kosong.');
        }

        $this->db->transStart();
        $this->db->table('master_instansi')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->update([
                'nama_instansi'  => mb_substr($nama, 0, 120),
                'pic_nama'       => mb_substr($pic, 0, 100),
                'kontak'         => mb_substr($kontak, 0, 40),
                'alamat'         => mb_substr($alamat, 0, 255),
                'plafon_piutang' => $plafon,
            ]);
        // Keep snapshot name synced on existing records
        $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('id_instansi', $id)
            ->update(['nama_instansi' => mb_substr($nama, 0, 120)]);
        $this->db->transComplete();

        $this->audit->log('EDIT_INSTANSI', 'kupon', "[Unit {$spbuId}] Update instansi #{$id}: {$nama}");

        return redirect()->to('/kupon')->with('success', "Data instansi '{$nama}' berhasil diperbarui.");
    }

    public function toggleInstansi(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('master_instansi')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Instansi tidak ditemukan.');
        }

        $next = $row['status_aktif'] === 'aktif' ? 'nonaktif' : 'aktif';
        $this->db->table('master_instansi')->where('id', $id)->where('id_spbu', $spbuId)->update(['status_aktif' => $next]);
        $this->audit->log('STATUS_INSTANSI', 'kupon', "[Unit {$spbuId}] Ubah status instansi '{$row['nama_instansi']}' menjadi {$next}");

        return redirect()->to('/kupon')->with('success', "Status instansi '{$row['nama_instansi']}' diubah menjadi " . strtoupper($next) . '.');
    }

    public function hapusInstansi(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('master_instansi')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Instansi tidak ditemukan.');
        }

        $used = $this->db->table('pembayaran_non_tunai')->where('id_spbu', $spbuId)->where('id_instansi', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('error', "Instansi '{$row['nama_instansi']}' memiliki {$used} riwayat kupon sehingga tidak dapat dihapus. Nonaktifkan saja bila sudah tidak bekerja sama.");
        }

        $this->db->table('master_instansi')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->audit->log('HAPUS_INSTANSI', 'kupon', "[Unit {$spbuId}] Hapus instansi '{$row['nama_instansi']}'");

        return redirect()->to('/kupon')->with('success', "Instansi '{$row['nama_instansi']}' berhasil dihapus.");
    }

    /**
     * Save Kupon BBM / Non-Tunai entry from Admin/Kasir screen (/operasional/nozzle).
     */
    public function simpanShift(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $shiftNames = $this->spbu->getAllowedShiftNames($spbuId);

        $tanggal    = valid_date((string) $this->request->getPost('tgl_nontunai'), '');
        $shift      = trim((string) $this->request->getPost('shift_nontunai'));
        $operator   = trim((string) ($this->request->getPost('operator_nontunai') ?: session()->get('nama_lengkap')));
        $jenis      = trim((string) $this->request->getPost('jenis_nontunai'));
        $idInstansi = (int) $this->request->getPost('id_instansi');
        $namaInst   = trim((string) $this->request->getPost('nama_instansi_manual'));
        $namaProduk = trim((string) $this->request->getPost('produk_nontunai'));
        $nomorRef   = trim((string) $this->request->getPost('nomor_referensi'));
        $nominal    = round((float) $this->request->getPost('nominal_nontunai'), 2);
        $keterangan = trim((string) $this->request->getPost('keterangan_nontunai'));

        if ($tanggal === '' || ! in_array($shift, $shiftNames, true) || ! array_key_exists($jenis, self::METODE_LIST) || $nomorRef === '' || $nominal <= 0) {
            return redirect()->back()->withInput()->with('error', 'Lengkapi tanggal, shift, metode bayar, nomor seri/referensi, dan nominal (> 0).');
        }

        // Security: enforce shift lock
        $lock = $this->spbu->getShiftLock($tanggal, $shift, $spbuId);
        if ($lock) {
            return redirect()->back()->withInput()->with(
                'error',
                "AKSES DITOLAK: {$shift} tanggal " . tgl_id($tanggal) . " sudah DIKUNCI oleh {$lock['dikunci_oleh']}."
            );
        }

        $isKupon = ($jenis === 'kupon_bbm');
        $finalInstansiId   = null;
        $finalInstansiNama = null;

        if ($isKupon) {
            if ($idInstansi > 0) {
                $ins = $this->db->table('master_instansi')
                    ->where('id', $idInstansi)
                    ->where('id_spbu', $spbuId)
                    ->where('status_aktif', 'aktif')
                    ->get()
                    ->getRowArray();
                if (! $ins) {
                    return redirect()->back()->withInput()->with('error', 'Instansi yang dipilih tidak valid atau sudah nonaktif.');
                }
                // Check credit ceiling (plafon_piutang) if configured
                $plafon = (float) ($ins['plafon_piutang'] ?? 0);
                if ($plafon > 0) {
                    $curUnpaid = (float) ($this->db->table('pembayaran_non_tunai')
                        ->select('COALESCE(SUM(nominal), 0) AS tot')
                        ->where('id_spbu', $spbuId)
                        ->where('id_instansi', $idInstansi)
                        ->where('jenis', 'kupon_bbm')
                        ->where('status_lunas', 'belum')
                        ->get()
                        ->getRowArray()['tot'] ?? 0);
                    if (($curUnpaid + $nominal) > $plafon) {
                        return redirect()->back()->withInput()->with(
                            'error',
                            "Melebihi plafon piutang {$ins['nama_instansi']}! Plafon: " . rp($plafon) . ', Piutang berjalan: ' . rp($curUnpaid) . '.'
                        );
                    }
                }
                $finalInstansiId   = (int) $ins['id'];
                $finalInstansiNama = (string) $ins['nama_instansi'];
            } elseif ($namaInst !== '') {
                $finalInstansiNama = mb_substr($namaInst, 0, 120);
            } else {
                return redirect()->back()->withInput()->with('error', 'Untuk Kupon BBM, wajib memilih Instansi atau mengisi nama instansi.');
            }
        } elseif ($namaInst !== '') {
            $finalInstansiNama = mb_substr($namaInst, 0, 120);
        }

        // Duplicate reference protection within active SPBU
        $dupRef = $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('jenis', $jenis)
            ->where('nomor_referensi', $nomorRef)
            ->countAllResults();

        if ($dupRef > 0) {
            $lbl = self::METODE_LIST[$jenis]['short'];
            return redirect()->back()->withInput()->with('error', "Anti-Duplikat: Nomor referensi/seri {$lbl} '{$nomorRef}' sudah pernah dicatat sebelumnya!");
        }

        $upload = $this->vault->upload($this->request->getFile('bukti_nontunai'), 'bukti_nontunai', "NT_U{$spbuId}");
        if (! $upload['ok']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }

        $adminNama = (string) (session()->get('nama_lengkap') ?? 'Admin');

        $this->db->transStart();
        $idBukuKas = null;
        if ($isKupon) {
            $ketKas = "Kupon BBM [{$nomorRef}] — {$finalInstansiNama}" . ($namaProduk !== '' ? " ({$namaProduk})" : '');
            $this->db->table('buku_kas_keuangan')->insert([
                'id_spbu'       => $spbuId,
                'tanggal'       => $tanggal,
                'kategori'      => 'piutang_baru',
                'pihak_terkait' => $finalInstansiNama,
                'keterangan'    => mb_substr($ketKas, 0, 255),
                'nominal'       => $nominal,
                'bukti_nota'    => null,
            ]);
            $idBukuKas = (int) $this->db->insertID();
        }

        $this->db->table('pembayaran_non_tunai')->insert([
            'id_spbu'           => $spbuId,
            'user_id'           => (int) session()->get('user_id'),
            'tanggal'           => $tanggal,
            'shift'             => $shift,
            'operator'          => mb_substr($operator, 0, 60),
            'jenis'             => $jenis,
            'id_instansi'       => $finalInstansiId,
            'nama_instansi'     => $finalInstansiNama,
            'nama_produk'       => $namaProduk !== '' ? mb_substr($namaProduk, 0, 50) : null,
            'nomor_referensi'   => mb_substr($nomorRef, 0, 80),
            'nominal'           => $nominal,
            'keterangan'        => mb_substr($keterangan, 0, 255),
            'bukti_foto'        => $upload['filename'],
            'sumber_input'      => 'admin',
            'status_verifikasi' => 'terverifikasi',
            'diverifikasi_oleh' => mb_substr($adminNama, 0, 100),
            'waktu_verifikasi'  => date('Y-m-d H:i:s'),
            'id_buku_kas'       => $idBukuKas,
            'status_lunas'      => $isKupon ? 'belum' : 'lunas',
        ]);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            $this->vault->delete('bukti_nontunai', $upload['filename']);
            return redirect()->back()->with('error', 'Gagal menyimpan transaksi kupon/non-tunai.');
        }

        $lbl = self::METODE_LIST[$jenis]['short'];
        $this->audit->log(
            'INPUT_NON_TUNAI',
            'operasional/nozzle',
            "[Unit {$spbuId}] Catat {$lbl} ({$nomorRef}) " . rp($nominal) . ($finalInstansiNama ? " — {$finalInstansiNama}" : '')
        );

        $msg = $isKupon
            ? "Kupon BBM '{$nomorRef}' ({$finalInstansiNama}, " . rp($nominal) . ') dicatat & otomatis masuk Piutang Buku Kas.'
            : "{$lbl} '{$nomorRef}' (" . rp($nominal) . ') berhasil dicatat sebagai Kas Non-Tunai / Bank.';

        return redirect()->to('/operasional/nozzle?tanggal=' . urlencode($tanggal))->with('success', $msg);
    }

    public function verifikasi(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('pembayaran_non_tunai')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Transaksi kupon/non-tunai tidak ditemukan.');
        }

        $oleh = (string) (session()->get('nama_lengkap') ?? 'Admin');
        $this->db->table('pembayaran_non_tunai')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->update([
                'status_verifikasi' => 'terverifikasi',
                'diverifikasi_oleh' => mb_substr($oleh, 0, 100),
                'waktu_verifikasi'  => date('Y-m-d H:i:s'),
            ]);

        $this->audit->log('VERIFIKASI_NON_TUNAI', 'operasional/nozzle', "[Unit {$spbuId}] Verifikasi #{$id} ({$row['jenis']} {$row['nomor_referensi']} " . rp($row['nominal']) . ')');

        return redirect()->back()->with('success', "Transaksi {$row['nomor_referensi']} telah diverifikasi.");
    }

    public function verifikasiSemua(): RedirectResponse
    {
        $spbuId  = $this->spbu->getActiveSpbuId();
        $tanggal = valid_date((string) $this->request->getPost('tanggal'), date('Y-m-d'));
        $oleh    = (string) (session()->get('nama_lengkap') ?? 'Admin');

        $count = $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tanggal)
            ->where('status_verifikasi', 'menunggu')
            ->countAllResults();

        if ($count === 0) {
            return redirect()->back()->with('warning', 'Tidak ada kiriman kupon/non-tunai yang menunggu verifikasi.');
        }

        $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $tanggal)
            ->where('status_verifikasi', 'menunggu')
            ->update([
                'status_verifikasi' => 'terverifikasi',
                'diverifikasi_oleh' => mb_substr($oleh, 0, 100),
                'waktu_verifikasi'  => date('Y-m-d H:i:s'),
            ]);

        $this->audit->log('VERIFIKASI_MASSAL_NT', 'operasional/nozzle', "[Unit {$spbuId}] Verifikasi massal {$count} transaksi kupon/non-tunai tanggal {$tanggal}");

        return redirect()->back()->with('success', "{$count} transaksi kupon/non-tunai berhasil diverifikasi sekaligus.");
    }

    public function hapusShift(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('pembayaran_non_tunai')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Data tidak ditemukan.');
        }

        $lock = $this->spbu->getShiftLock((string) $row['tanggal'], (string) $row['shift'], $spbuId);
        if ($lock) {
            return redirect()->back()->with('error', "Tidak dapat menghapus: {$row['shift']} tanggal " . tgl_id($row['tanggal']) . ' sudah dikunci.');
        }

        if ($row['jenis'] === 'kupon_bbm' && $row['status_lunas'] === 'lunas') {
            return redirect()->back()->with('error', 'Kupon BBM yang sudah dilunasi instansi tidak dapat dihapus.');
        }

        $this->db->transStart();
        if (! empty($row['id_buku_kas'])) {
            $this->db->table('buku_kas_keuangan')
                ->where('id', (int) $row['id_buku_kas'])
                ->where('id_spbu', $spbuId)
                ->delete();
        }
        $this->db->table('pembayaran_non_tunai')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->db->transComplete();

        if (! empty($row['bukti_foto'])) {
            $this->vault->delete('bukti_nontunai', (string) $row['bukti_foto']);
        }

        $this->audit->log('HAPUS_NON_TUNAI', 'operasional/nozzle', "[Unit {$spbuId}] Hapus {$row['jenis']} #{$id} ({$row['nomor_referensi']} " . rp($row['nominal']) . ')');

        return redirect()->back()->with('success', 'Data kupon/non-tunai berhasil dihapus' . (! empty($row['id_buku_kas']) ? ' dan disinkronkan dari Buku Kas.' : '.'));
    }

    /**
     * Mark selected unpaid kupon_bbm as paid & auto-post single bayar_piutang into buku_kas_keuangan.
     */
    public function lunasiKupon(): RedirectResponse
    {
        $spbuId      = $this->spbu->getActiveSpbuId();
        $idsRaw      = $this->request->getPost('kupon_ids');
        $tglLunas    = valid_date((string) $this->request->getPost('tanggal_lunas'), date('Y-m-d'));
        $metodeLunas = trim((string) ($this->request->getPost('metode_lunas') ?: 'Transfer Bank'));
        $catatan     = trim((string) $this->request->getPost('catatan_lunas'));

        if (! is_array($idsRaw) || empty($idsRaw)) {
            return redirect()->back()->with('error', 'Centang minimal 1 transaksi Kupon BBM yang akan dilunasi.');
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $idsRaw))));
        if (empty($ids)) {
            return redirect()->back()->with('error', 'Daftar kupon tidak valid.');
        }

        $rows = $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('jenis', 'kupon_bbm')
            ->where('status_lunas', 'belum')
            ->whereIn('id', $ids)
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return redirect()->back()->with('warning', 'Kupon yang dipilih sudah berstatus lunas atau tidak ditemukan.');
        }

        $totalBayar = 0.0;
        $instNames  = [];
        $refs       = [];
        foreach ($rows as $r) {
            $totalBayar += (float) $r['nominal'];
            if (! empty($r['nama_instansi'])) {
                $instNames[$r['nama_instansi']] = true;
            }
            $refs[] = $r['nomor_referensi'];
        }

        $pihak = implode(', ', array_keys($instNames)) ?: 'Instansi Pelanggan';
        $ket   = 'Pelunasan Kupon BBM (' . count($rows) . ' lbr: ' . mb_substr(implode(', ', $refs), 0, 80) . ") via {$metodeLunas}" . ($catatan !== '' ? " — {$catatan}" : '');

        $upload = $this->vault->upload($this->request->getFile('bukti_lunas'), 'nota', "LNS_U{$spbuId}");
        if (! $upload['ok']) {
            return redirect()->back()->with('error', $upload['error']);
        }

        $this->db->transStart();
        $this->db->table('buku_kas_keuangan')->insert([
            'id_spbu'       => $spbuId,
            'tanggal'       => $tglLunas,
            'kategori'      => 'bayar_piutang',
            'pihak_terkait' => mb_substr($pihak, 0, 100),
            'keterangan'    => mb_substr($ket, 0, 255),
            'nominal'       => $totalBayar,
            'bukti_nota'    => $upload['filename'],
        ]);
        $idKasLunas = (int) $this->db->insertID();

        $paidIds = array_map(static fn ($r) => (int) $r['id'], $rows);
        $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->whereIn('id', $paidIds)
            ->update([
                'status_lunas'      => 'lunas',
                'tanggal_lunas'     => $tglLunas,
                'metode_lunas'      => mb_substr($metodeLunas, 0, 40),
                'id_buku_kas_lunas' => $idKasLunas,
            ]);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            $this->vault->delete('nota', $upload['filename']);
            return redirect()->back()->with('error', 'Gagal memproses pelunasan kupon.');
        }

        $this->audit->log('PELUNASAN_KUPON', 'kupon', "[Unit {$spbuId}] Pelunasan " . count($rows) . " kupon ({$pihak}) " . rp($totalBayar) . " via {$metodeLunas}");

        return redirect()->back()->with('success', count($rows) . ' Kupon BBM (' . rp($totalBayar) . ') ditandai LUNAS & otomatis dicatat ke Buku Kas sebagai Pelunasan Piutang!');
    }

    public function cetakInvoice(int $idInstansi): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tglMulai   = valid_date($this->request->getGet('tgl_mulai'), date('Y-m-01'));
        $tglSelesai = valid_date($this->request->getGet('tgl_selesai'), date('Y-m-t'));
        $hanyaBelum = ($this->request->getGet('status') ?? 'belum') !== 'semua';

        $instansi = $this->db->table('master_instansi')
            ->where('id', $idInstansi)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $instansi) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Data instansi tidak ditemukan.');
        }

        $qb = $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('jenis', 'kupon_bbm')
            ->where('id_instansi', $idInstansi)
            ->where('tanggal >=', $tglMulai)
            ->where('tanggal <=', $tglSelesai);

        if ($hanyaBelum) {
            $qb->where('status_lunas', 'belum');
        }

        $rows = $qb->orderBy('tanggal', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();

        $totalTagihan = 0.0;
        $totalLunas   = 0.0;
        foreach ($rows as $r) {
            if ($r['status_lunas'] === 'belum') {
                $totalTagihan += (float) $r['nominal'];
            } else {
                $totalLunas += (float) $r['nominal'];
            }
        }

        $noInvoice = 'INV-KPN/' . $spbuId . '/' . date('Ym', strtotime($tglSelesai)) . '/' . str_pad((string) $idInstansi, 3, '0', STR_PAD_LEFT);

        return view('kupon/cetak_invoice', $this->viewData('Invoice Tagihan Kupon BBM', 'kupon', [
            'pageOrientation' => 'portrait',
            'instansi'        => $instansi,
            'tglMulai'        => $tglMulai,
            'tglSelesai'      => $tglSelesai,
            'hanyaBelum'      => $hanyaBelum,
            'noInvoice'       => $noInvoice,
            'rows'            => $rows,
            'totalTagihan'    => $totalTagihan,
            'totalLunas'      => $totalLunas,
        ]));
    }
}

<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class LaporanController extends BaseController
{
    private const KAS_CATEGORIES = [
        // Modal & Ekuitas
        'modal_awal'           => ['label' => 'Modal Awal Kas', 'badge' => 'bg-sky-100 text-sky-800', 'grup' => 'Ekuitas'],
        'dividen_prive'        => ['label' => 'Dividen / Prive Pemilik', 'badge' => 'bg-pink-100 text-pink-800', 'grup' => 'Ekuitas'],
        // SDM & BPJS (Beban SPT Badan)
        'gaji_karyawan'        => ['label' => 'Gaji Karyawan / Operator', 'badge' => 'bg-orange-100 text-orange-800', 'grup' => 'Beban SDM'],
        'gaji_direksi'         => ['label' => 'Gaji Direksi / Manager', 'badge' => 'bg-purple-100 text-purple-800', 'grup' => 'Beban SDM'],
        'bpjs_kesehatan'       => ['label' => 'Iuran BPJS Kesehatan (Perusahaan)', 'badge' => 'bg-lime-100 text-lime-800', 'grup' => 'Beban SDM'],
        'bpjs_ketenagakerjaan' => ['label' => 'Iuran BPJS Ketenagakerjaan (Perusahaan)', 'badge' => 'bg-green-100 text-green-800', 'grup' => 'Beban SDM'],
        // Operasional Kantor / Non-Shift (Beban SPT Badan)
        'biaya_operasional'    => ['label' => 'Biaya Operasional Kantor (Listrik/Internet/Servis)', 'badge' => 'bg-slate-200 text-slate-800', 'grup' => 'Beban Usaha'],
        // Pinjaman & Kredit Perbankan (Pisah Pokok vs Bunga!)
        'utang_baru'           => ['label' => 'Utang / Pencairan Kredit Bank Baru', 'badge' => 'bg-rose-100 text-rose-800', 'grup' => 'Pinjaman Bank'],
        'angsuran_pokok_bank'  => ['label' => 'Angsuran Pokok Kredit Bank (Kurang Utang)', 'badge' => 'bg-cyan-100 text-cyan-800', 'grup' => 'Pinjaman Bank'],
        'bunga_biaya_bank'     => ['label' => 'Bunga & Biaya Admin Kredit Bank (Beban)', 'badge' => 'bg-fuchsia-100 text-fuchsia-800', 'grup' => 'Beban Keuangan'],
        'bayar_utang'          => ['label' => 'Pembayaran Utang SPBU / Vendor Lain', 'badge' => 'bg-teal-100 text-teal-800', 'grup' => 'Utang Usaha'],
        // Piutang Pelanggan / Kupon BBM
        'piutang_baru'         => ['label' => 'Piutang Baru (Kupon/Bon)', 'badge' => 'bg-amber-100 text-amber-800', 'grup' => 'Piutang'],
        'bayar_piutang'        => ['label' => 'Pelunasan Piutang', 'badge' => 'bg-emerald-100 text-emerald-800', 'grup' => 'Piutang'],
    ];

    /**
     * Unified financial & inventory snapshot reused across Laporan Terpadu, Neraca PDF, and Excel Export.
     */
    private function buildFinancialSnapshot(int $spbuId, string $tglMulai, string $tglSelesai): array
    {
        if ($tglSelesai < $tglMulai) {
            [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
        }

        $hariSelisih = (int) round((strtotime($tglSelesai) - strtotime($tglMulai)) / 86400) + 1;
        $labelPeriode = ($tglMulai === $tglSelesai)
            ? 'Harian (' . tgl_id($tglMulai, 'd F Y') . ')'
            : tgl_id($tglMulai) . ' s/d ' . tgl_id($tglSelesai) . " ({$hariSelisih} Hari)";

        // 1. Product cost map
        $produkRows   = $this->db->table('master_produk')->where('id_spbu', $spbuId)->get()->getResultArray();
        $hargaBeliMap = [];
        foreach ($produkRows as $pr) {
            $hargaBeliMap[$pr['nama_produk']] = (float) $pr['harga_beli'];
        }

        // 2. Sales aggregated by product
        $salesByProduk = $this->db->table('penjualan_nozzle')
            ->select('nama_produk, COALESCE(SUM(liter_terjual),0) AS total_liter, MAX(harga_satuan) AS harga_satuan, COALESCE(SUM(total_rupiah),0) AS total_omzet, COALESCE(SUM(margin_rupiah),0) AS total_margin')
            ->where('id_spbu', $spbuId)
            ->where('tanggal >=', $tglMulai)
            ->where('tanggal <=', $tglSelesai)
            ->groupBy('nama_produk')
            ->orderBy('total_liter', 'DESC')
            ->get()
            ->getResultArray();

        $totalLiter  = 0.0;
        $totalOmzet  = 0.0;
        $totalMargin = 0.0;
        foreach ($salesByProduk as $sp) {
            $totalLiter  += (float) $sp['total_liter'];
            $totalOmzet  += (float) $sp['total_omzet'];
            $totalMargin += (float) $sp['total_margin'];
        }

        // 3. Shift expenses
        $pengeluaranList = $this->db->table('pengeluaran_shift')
            ->where('id_spbu', $spbuId)
            ->where('tanggal >=', $tglMulai)
            ->where('tanggal <=', $tglSelesai)
            ->orderBy('tanggal', 'DESC')
            ->orderBy('shift', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $totalPengeluaran = array_sum(array_map(static fn ($r) => (float) $r['nominal'], $pengeluaranList));

        // 3b. Kupon BBM & Non-Tunai Shift Breakdown
        $nonTunaiList = $this->db->table('pembayaran_non_tunai')
            ->where('id_spbu', $spbuId)
            ->where('tanggal >=', $tglMulai)
            ->where('tanggal <=', $tglSelesai)
            ->orderBy('tanggal', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $totalKuponPeriode = 0.0;
        $totalNonTunaiBank = 0.0;
        foreach ($nonTunaiList as $nt) {
            if ($nt['jenis'] === 'kupon_bbm') {
                $totalKuponPeriode += (float) $nt['nominal'];
            } else {
                $totalNonTunaiBank += (float) $nt['nominal'];
            }
        }

        // Kas Tunai Fisik (Laci) vs Kas Non-Tunai (Bank)
        $kasTunaiLaci   = $totalOmzet - $totalPengeluaran - $totalKuponPeriode - $totalNonTunaiBank;
        $kasBersihSetor = $kasTunaiLaci + $totalNonTunaiBank; // Total kas masuk (tunai + bank, exclude kupon piutang)

        // 4. Tank reconciliation
        $tanks           = $this->db->table('master_tangki')->where('id_spbu', $spbuId)->orderBy('id', 'ASC')->get()->getResultArray();
        $rekapTangki     = [];
        $totSusutLiter   = 0.0;
        $totStokTangkiL  = 0.0;
        $totValuasiTangki = 0.0;

        foreach ($tanks as $tk) {
            $kode = (string) $tk['kode_tangki'];
            $prod = (string) $tk['nama_produk'];

            $rAwal = $this->db->table('kontrol_tangki')
                ->select('stok_awal')
                ->where('id_spbu', $spbuId)
                ->where('kode_tangki', $kode)
                ->where('tanggal >=', $tglMulai)
                ->where('tanggal <=', $tglSelesai)
                ->orderBy('tanggal', 'ASC')
                ->orderBy('id', 'ASC')
                ->limit(1)
                ->get()
                ->getRowArray();

            $rAkhir = $this->db->table('kontrol_tangki')
                ->select('stok_fisik')
                ->where('id_spbu', $spbuId)
                ->where('kode_tangki', $kode)
                ->where('tanggal >=', $tglMulai)
                ->where('tanggal <=', $tglSelesai)
                ->orderBy('tanggal', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            // Smart fallback: if no dipping inside period, use latest physical stock <= tglSelesai
            if (! $rAkhir) {
                $rAkhir = $this->db->table('kontrol_tangki')
                    ->select('stok_fisik')
                    ->where('id_spbu', $spbuId)
                    ->where('kode_tangki', $kode)
                    ->where('tanggal <=', $tglSelesai)
                    ->orderBy('tanggal', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();
            }

            $rSum = $this->db->table('kontrol_tangki')
                ->select('COUNT(id) AS cnt, COALESCE(SUM(penerimaan),0) AS sum_terima, COALESCE(SUM(penjualan),0) AS sum_jual, COALESCE(SUM(selisih_susut),0) AS sum_susut')
                ->where('id_spbu', $spbuId)
                ->where('kode_tangki', $kode)
                ->where('tanggal >=', $tglMulai)
                ->where('tanggal <=', $tglSelesai)
                ->get()
                ->getRowArray();

            $stokAwal   = $rAwal ? (float) $rAwal['stok_awal'] : 0.0;
            $stokFisik  = $rAkhir ? (float) $rAkhir['stok_fisik'] : 0.0;
            $penerimaan = (float) ($rSum['sum_terima'] ?? 0);
            $penjualan  = (float) ($rSum['sum_jual'] ?? 0);
            $stokBuku   = ($stokAwal + $penerimaan) - $penjualan;
            $susut      = ((int) ($rSum['cnt'] ?? 0) > 0) ? (float) $rSum['sum_susut'] : 0.0;
            $persenSusut = $stokBuku > 0 ? round(($susut / $stokBuku) * 100, 2) : 0.0;
            $hargaModal = $hargaBeliMap[$prod] ?? 0.0;
            $nilaiRp    = $stokFisik * $hargaModal;

            $totSusutLiter    += $susut;
            $totStokTangkiL   += $stokFisik;
            $totValuasiTangki += $nilaiRp;

            $rekapTangki[] = [
                'kode_tangki'  => $kode,
                'nama_produk'  => $prod,
                'stok_awal'    => $stokAwal,
                'penerimaan'   => $penerimaan,
                'penjualan'    => $penjualan,
                'stok_buku'    => $stokBuku,
                'stok_fisik'   => $stokFisik,
                'susut'        => $susut,
                'persen_susut' => $persenSusut,
                'harga_modal'  => $hargaModal,
                'nilai_rp'     => $nilaiRp,
            ];
        }

        // 5. Depot SO Quotas up to tglSelesai (subquery avoids join duplication)
        $soRows = $this->db->query("
            SELECT so.id, so.nomor_so, so.tanggal_tebus, so.nama_produk,
                   so.volume_kl AS so_kl, so.volume_liter AS so_liter, so.total_bayar,
                   COALESCE(pb.total_dibongkar, 0) AS total_dibongkar
            FROM pembelian_so so
            LEFT JOIN (
                SELECT nomor_so, nama_produk, SUM(volume_liter) AS total_dibongkar
                FROM penerimaan_bbm
                WHERE id_spbu = ? AND tanggal_terima <= ?
                GROUP BY nomor_so, nama_produk
            ) pb ON so.nomor_so = pb.nomor_so AND so.nama_produk = pb.nama_produk
            WHERE so.id_spbu = ? AND so.tanggal_tebus <= ?
            ORDER BY so.tanggal_tebus DESC, so.id DESC
        ", [$spbuId, $tglSelesai, $spbuId, $tglSelesai])->getResultArray();

        $totSisaDepotL   = 0.0;
        $totValuasiDepot = 0.0;
        foreach ($soRows as &$so) {
            $sisaL  = (float) $so['so_liter'] - (float) $so['total_dibongkar'];
            $modal  = $hargaBeliMap[$so['nama_produk']] ?? 0.0;
            $valRp  = max(0.0, $sisaL) * $modal;
            $so['sisa_liter']  = $sisaL;
            $so['sisa_kl']     = $sisaL / 1000;
            $so['harga_modal'] = $modal;
            $so['nilai_rp']    = $valRp;
            if ($sisaL > 0) {
                $totSisaDepotL   += $sisaL;
                $totValuasiDepot += $valRp;
            }
        }
        unset($so);

        // 6. Buku Kas Keuangan Aggregations
        $rModal = $this->db->table('buku_kas_keuangan')
            ->select('nominal')
            ->where('id_spbu', $spbuId)
            ->where('kategori', 'modal_awal')
            ->where('tanggal <=', $tglSelesai)
            ->orderBy('tanggal', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();
        $modalAwal = (float) ($rModal['nominal'] ?? 0);

        $rPiutangUtang = $this->db->query("
            SELECT
                COALESCE(SUM(CASE WHEN kategori = 'piutang_baru' THEN nominal ELSE 0 END), 0) -
                COALESCE(SUM(CASE WHEN kategori = 'bayar_piutang' THEN nominal ELSE 0 END), 0) AS saldo_piutang,
                COALESCE(SUM(CASE WHEN kategori = 'utang_baru' THEN nominal ELSE 0 END), 0) -
                COALESCE(SUM(CASE WHEN kategori IN ('bayar_utang', 'angsuran_pokok_bank') THEN nominal ELSE 0 END), 0) AS saldo_utang
            FROM buku_kas_keuangan
            WHERE id_spbu = ? AND tanggal <= ?
        ", [$spbuId, $tglSelesai])->getRowArray();

        $saldoPiutang = (float) ($rPiutangUtang['saldo_piutang'] ?? 0);
        $saldoUtang   = (float) ($rPiutangUtang['saldo_utang'] ?? 0);

        $rBeban = $this->db->query("
            SELECT
                COALESCE(SUM(CASE WHEN kategori = 'gaji_karyawan' THEN nominal ELSE 0 END), 0) AS total_gaji_karyawan,
                COALESCE(SUM(CASE WHEN kategori = 'gaji_direksi' THEN nominal ELSE 0 END), 0) AS total_gaji_direksi,
                COALESCE(SUM(CASE WHEN kategori = 'bpjs_kesehatan' THEN nominal ELSE 0 END), 0) AS total_bpjs_kes,
                COALESCE(SUM(CASE WHEN kategori = 'bpjs_ketenagakerjaan' THEN nominal ELSE 0 END), 0) AS total_bpjs_tk,
                COALESCE(SUM(CASE WHEN kategori = 'biaya_operasional' THEN nominal ELSE 0 END), 0) AS total_biaya_op,
                COALESCE(SUM(CASE WHEN kategori = 'bunga_biaya_bank' THEN nominal ELSE 0 END), 0) AS total_bunga_bank,
                COALESCE(SUM(CASE WHEN kategori = 'angsuran_pokok_bank' THEN nominal ELSE 0 END), 0) AS total_angsuran_pokok,
                COALESCE(SUM(CASE WHEN kategori = 'dividen_prive' THEN nominal ELSE 0 END), 0) AS total_dividen
            FROM buku_kas_keuangan
            WHERE id_spbu = ? AND tanggal >= ? AND tanggal <= ?
        ", [$spbuId, $tglMulai, $tglSelesai])->getRowArray();

        $totGajiKaryawan  = (float) ($rBeban['total_gaji_karyawan'] ?? 0);
        $totGajiDireksi   = (float) ($rBeban['total_gaji_direksi'] ?? 0);
        $totBpjsKes       = (float) ($rBeban['total_bpjs_kes'] ?? 0);
        $totBpjsTk        = (float) ($rBeban['total_bpjs_tk'] ?? 0);
        $totBiayaOp       = (float) ($rBeban['total_biaya_op'] ?? 0);
        $totBungaBank     = (float) ($rBeban['total_bunga_bank'] ?? 0);
        $totAngsuranPokok = (float) ($rBeban['total_angsuran_pokok'] ?? 0);
        $totDividen       = (float) ($rBeban['total_dividen'] ?? 0);
        $totBebanGaji     = $totGajiKaryawan + $totGajiDireksi;
        $totBpjs          = $totBpjsKes + $totBpjsTk;
        $totBebanSpt      = $totalPengeluaran + $totBebanGaji + $totBpjs + $totBiayaOp + $totBungaBank;

        // 6b. Actual Company Bank Account Balances (Posisi s/d tglSelesai)
        $bankData        = RekeningController::computeBalances($this->db, $spbuId, $tglSelesai);
        $bankAccounts    = $bankData['accounts'];
        $totSaldoBank    = $bankData['total'];
        $hasBankAccounts = ! empty($bankAccounts);

        // Laba Bersih Usaha (Dasar SPT Badan — angsuran pokok bank & dividen BUKAN pengurang laba SPT!)
        // Anti-double-count: jika rekening bank perusahaan sudah dicatat (A0), A2 (non-tunai shift) hanya ditampilkan sebagai info
        $kasMasukNeraca   = $hasBankAccounts ? ($totSaldoBank + $kasTunaiLaci) : $kasBersihSetor;
        $labaBersihOp     = $totalMargin - $totBebanSpt;
        $totAsetOp        = $kasMasukNeraca + $totValuasiTangki + $totValuasiDepot + $saldoPiutang - $saldoUtang - $totBebanGaji - $totBpjs - $totBiayaOp - $totBungaBank - $totDividen;
        $pertumbuhanModal = $modalAwal > 0 ? ($totAsetOp - $modalAwal) : $labaBersihOp;

        $riwayatKas = $this->db->table('buku_kas_keuangan')
            ->where('id_spbu', $spbuId)
            ->where('tanggal >=', $tglMulai)
            ->where('tanggal <=', $tglSelesai)
            ->orderBy('tanggal', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        return [
            'tglMulai'          => $tglMulai,
            'tglSelesai'        => $tglSelesai,
            'hariSelisih'       => $hariSelisih,
            'labelPeriode'      => $labelPeriode,
            'salesByProduk'     => $salesByProduk,
            'totalLiter'        => $totalLiter,
            'totalOmzet'        => $totalOmzet,
            'totalMargin'       => $totalMargin,
            'pengeluaranList'   => $pengeluaranList,
            'totalPengeluaran'  => $totalPengeluaran,
            'nonTunaiList'      => $nonTunaiList,
            'totalKuponPeriode' => $totalKuponPeriode,
            'totalNonTunaiBank' => $totalNonTunaiBank,
            'kasTunaiLaci'      => $kasTunaiLaci,
            'kasBersihSetor'    => $kasBersihSetor,
            'rekapTangki'       => $rekapTangki,
            'totSusutLiter'     => $totSusutLiter,
            'totStokTangkiL'    => $totStokTangkiL,
            'totValuasiTangki'  => $totValuasiTangki,
            'soRows'            => $soRows,
            'totSisaDepotL'     => $totSisaDepotL,
            'totValuasiDepot'   => $totValuasiDepot,
            'modalAwal'         => $modalAwal,
            'saldoPiutang'      => $saldoPiutang,
            'saldoUtang'        => $saldoUtang,
            'totGajiKaryawan'   => $totGajiKaryawan,
            'totGajiDireksi'    => $totGajiDireksi,
            'totBpjsKes'        => $totBpjsKes,
            'totBpjsTk'         => $totBpjsTk,
            'totBpjs'           => $totBpjs,
            'totBiayaOp'        => $totBiayaOp,
            'totBungaBank'      => $totBungaBank,
            'totAngsuranPokok'  => $totAngsuranPokok,
            'totBebanSpt'       => $totBebanSpt,
            'totDividen'        => $totDividen,
            'totBebanGaji'      => $totBebanGaji,
            'bankAccounts'      => $bankAccounts,
            'totSaldoBank'      => $totSaldoBank,
            'hasBankAccounts'   => $hasBankAccounts,
            'labaBersihOp'      => $labaBersihOp,
            'totAsetOp'         => $totAsetOp,
            'pertumbuhanModal'  => $pertumbuhanModal,
            'riwayatKas'        => $riwayatKas,
            'kasCategories'     => self::KAS_CATEGORIES,
        ];
    }

    public function terpadu(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tglMulai   = valid_date($this->request->getGet('tgl_mulai') ?? $this->request->getGet('tanggal'), date('Y-m-d'));
        $tglSelesai = valid_date($this->request->getGet('tgl_selesai'), $tglMulai);

        $snap = $this->buildFinancialSnapshot($spbuId, $tglMulai, $tglSelesai);

        return view('laporan/terpadu', $this->viewData('Laporan Terpadu & Buku Kas', 'laporan', $snap));
    }

    public function simpanKeuangan(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tanggal    = valid_date((string) $this->request->getPost('tgl_keuangan'), date('Y-m-d'));
        $kategori   = trim((string) $this->request->getPost('kategori'));
        $pihak      = trim((string) $this->request->getPost('pihak_terkait'));
        $keterangan = trim((string) $this->request->getPost('keterangan'));
        $nominal    = round((float) $this->request->getPost('nominal'), 2);
        $tglMulai   = valid_date((string) $this->request->getPost('redirect_mulai'), $tanggal);
        $tglSelesai = valid_date((string) $this->request->getPost('redirect_selesai'), $tanggal);

        if (! array_key_exists($kategori, self::KAS_CATEGORIES) || $keterangan === '' || $nominal <= 0) {
            return redirect()->back()->withInput()->with('error', 'Kategori, keterangan, dan nominal (> 0) wajib diisi dengan benar.');
        }

        $upload = $this->vault->upload($this->request->getFile('file_nota_kas'), 'nota', "KAS_U{$spbuId}");
        if (! $upload['ok']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }

        $this->db->table('buku_kas_keuangan')->insert([
            'id_spbu'       => $spbuId,
            'tanggal'       => $tanggal,
            'kategori'      => $kategori,
            'pihak_terkait' => mb_substr($pihak, 0, 100),
            'keterangan'    => mb_substr($keterangan, 0, 255),
            'nominal'       => $nominal,
            'bukti_nota'    => $upload['filename'],
        ]);

        $this->audit->log(
            'INPUT_BUKU_KAS',
            'laporan/terpadu',
            "[Unit {$spbuId}] Buku Kas [{$kategori}] " . rp($nominal) . " ({$keterangan})"
        );

        return redirect()->to('/laporan/terpadu?tgl_mulai=' . urlencode($tglMulai) . '&tgl_selesai=' . urlencode($tglSelesai))
            ->with('success', 'Catatan Buku Kas Keuangan (' . rp($nominal) . ') berhasil disimpan.');
    }

    public function hapusKeuangan(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('buku_kas_keuangan')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Catatan keuangan tidak ditemukan.');
        }

        if (! empty($row['bukti_nota'])) {
            $this->vault->delete('nota', (string) $row['bukti_nota']);
        }

        $this->db->table('buku_kas_keuangan')->where('id', $id)->where('id_spbu', $spbuId)->delete();
        $this->audit->log('HAPUS_BUKU_KAS', 'laporan/terpadu', "[Unit {$spbuId}] Hapus Buku Kas #{$id} [{$row['kategori']}] " . rp($row['nominal']));

        return redirect()->back()->with('success', 'Catatan Buku Kas berhasil dihapus.');
    }

    public function uploadNotaSusulan(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $jenisTabel = trim((string) $this->request->getPost('jenis_tabel'));
        $idRow      = (int) $this->request->getPost('id_row_nota');

        if (! in_array($jenisTabel, ['shift', 'kas'], true) || $idRow <= 0) {
            return redirect()->back()->with('error', 'Parameter upload nota tidak valid.');
        }

        $table  = $jenisTabel === 'kas' ? 'buku_kas_keuangan' : 'pengeluaran_shift';
        $prefix = $jenisTabel === 'kas' ? "KAS_U{$spbuId}" : "NOTA_U{$spbuId}";

        $row = $this->db->table($table)->where('id', $idRow)->where('id_spbu', $spbuId)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Baris transaksi tidak ditemukan pada unit aktif.');
        }

        $file = $this->request->getFile('file_nota_susulan');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->back()->with('error', 'Pilih file bukti nota terlebih dahulu.');
        }

        $upload = $this->vault->upload($file, 'nota', $prefix);
        if (! $upload['ok']) {
            return redirect()->back()->with('error', $upload['error']);
        }

        // Remove old file if replacing
        if (! empty($row['bukti_nota'])) {
            $this->vault->delete('nota', (string) $row['bukti_nota']);
        }

        $this->db->table($table)
            ->where('id', $idRow)
            ->where('id_spbu', $spbuId)
            ->update(['bukti_nota' => $upload['filename']]);

        $this->audit->log('UPLOAD_NOTA_SUSULAN', 'laporan/terpadu', "[Unit {$spbuId}] Lampirkan nota susulan pada {$table} #{$idRow} ({$upload['filename']})");

        return redirect()->back()->with('success', 'Bukti nota susulan berhasil dilampirkan!');
    }

    public function pajak(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tglMulai   = valid_date($this->request->getGet('tgl_mulai'), date('Y-m-01'));
        $tglSelesai = valid_date($this->request->getGet('tgl_selesai'), date('Y-m-t'));
        $prevMonth  = prev_month_range();

        $fakturRows = $this->db->table('pembelian_so')
            ->select('id, nomor_so, tanggal_tebus, nama_produk, volume_kl, volume_liter, harga_dpp, ppn, pbbkb, COALESCE(pph22, 0) AS pph22, total_bayar')
            ->where('id_spbu', $spbuId)
            ->where('tanggal_tebus >=', $tglMulai)
            ->where('tanggal_tebus <=', $tglSelesai)
            ->orderBy('tanggal_tebus', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $tot = ['liter' => 0.0, 'dpp' => 0.0, 'ppn' => 0.0, 'pbbkb' => 0.0, 'pph22' => 0.0, 'bayar' => 0.0];
        foreach ($fakturRows as $r) {
            $tot['liter'] += (float) $r['volume_liter'];
            $tot['dpp']   += (float) $r['harga_dpp'];
            $tot['ppn']   += (float) $r['ppn'];
            $tot['pbbkb'] += (float) $r['pbbkb'];
            $tot['pph22'] += (float) $r['pph22'];
            $tot['bayar'] += (float) $r['total_bayar'];
        }
        $akumulasiPajak = $tot['pph22'] + $tot['ppn'] + $tot['pbbkb'];

        $perProduk = $this->db->table('pembelian_so')
            ->select('nama_produk, COUNT(id) AS jml_so, COALESCE(SUM(volume_liter),0) AS vol_liter, COALESCE(SUM(harga_dpp),0) AS sum_dpp, COALESCE(SUM(ppn),0) AS sum_ppn, COALESCE(SUM(pbbkb),0) AS sum_pbbkb, COALESCE(SUM(COALESCE(pph22,0)),0) AS sum_pph22')
            ->where('id_spbu', $spbuId)
            ->where('tanggal_tebus >=', $tglMulai)
            ->where('tanggal_tebus <=', $tglSelesai)
            ->groupBy('nama_produk')
            ->orderBy('vol_liter', 'DESC')
            ->get()
            ->getResultArray();

        return view('laporan/pajak', $this->viewData('Laporan Pajak Unit', 'pajak', [
            'tglMulai'       => $tglMulai,
            'tglSelesai'     => $tglSelesai,
            'prevMonth'      => $prevMonth,
            'fakturRows'     => $fakturRows,
            'perProduk'      => $perProduk,
            'tot'            => $tot,
            'akumulasiPajak' => $akumulasiPajak,
        ]));
    }

    public function konsolidasi(): string
    {
        $tglMulai   = valid_date($this->request->getGet('tgl_mulai'), date('Y-m-01'));
        $tglSelesai = valid_date($this->request->getGet('tgl_selesai'), date('Y-m-t'));
        $prevMonth  = prev_month_range();

        $units   = $this->spbu->getAllUnits();
        $unitIds = array_map(static fn ($u) => (int) $u['id'], $units);

        $rekapPajakUnit = [];
        $rekapLabaUnit  = [];
        $totPajakPt     = ['jml_so' => 0, 'liter' => 0.0, 'dpp' => 0.0, 'ppn' => 0.0, 'pbbkb' => 0.0, 'pph22' => 0.0, 'bayar' => 0.0];
        $totLabaPt      = ['vol_jual' => 0.0, 'omzet' => 0.0, 'margin' => 0.0, 'biaya' => 0.0, 'laba' => 0.0];
        $totSptPt       = [
            'shift' => 0.0, 'gaji_karyawan' => 0.0, 'gaji_direksi' => 0.0,
            'bpjs_kes' => 0.0, 'bpjs_tk' => 0.0, 'biaya_op' => 0.0,
            'bunga_bank' => 0.0, 'angsuran_pokok' => 0.0, 'dividen' => 0.0,
        ];

        foreach ($units as $u) {
            $uid = (int) $u['id'];

            $p = $this->db->table('pembelian_so')
                ->select('COUNT(id) AS jml_so, COALESCE(SUM(volume_liter),0) AS vol_liter, COALESCE(SUM(harga_dpp),0) AS dpp, COALESCE(SUM(ppn),0) AS ppn, COALESCE(SUM(pbbkb),0) AS pbbkb, COALESCE(SUM(COALESCE(pph22,0)),0) AS pph22, COALESCE(SUM(total_bayar),0) AS total_bayar')
                ->where('id_spbu', $uid)
                ->where('tanggal_tebus >=', $tglMulai)
                ->where('tanggal_tebus <=', $tglSelesai)
                ->get()
                ->getRowArray();

            $rekapPajakUnit[$uid] = [
                'kode'        => $u['kode_spbu'],
                'nama'        => $u['nama_spbu'],
                'jml_so'      => (int) ($p['jml_so'] ?? 0),
                'vol_liter'   => (float) ($p['vol_liter'] ?? 0),
                'dpp'         => (float) ($p['dpp'] ?? 0),
                'ppn'         => (float) ($p['ppn'] ?? 0),
                'pbbkb'       => (float) ($p['pbbkb'] ?? 0),
                'pph22'       => (float) ($p['pph22'] ?? 0),
                'total_bayar' => (float) ($p['total_bayar'] ?? 0),
            ];

            $totPajakPt['jml_so'] += $rekapPajakUnit[$uid]['jml_so'];
            $totPajakPt['liter']  += $rekapPajakUnit[$uid]['vol_liter'];
            $totPajakPt['dpp']    += $rekapPajakUnit[$uid]['dpp'];
            $totPajakPt['ppn']    += $rekapPajakUnit[$uid]['ppn'];
            $totPajakPt['pbbkb']  += $rekapPajakUnit[$uid]['pbbkb'];
            $totPajakPt['pph22']  += $rekapPajakUnit[$uid]['pph22'];
            $totPajakPt['bayar']  += $rekapPajakUnit[$uid]['total_bayar'];

            $s = $this->db->table('penjualan_nozzle')
                ->select('COALESCE(SUM(liter_terjual),0) AS vol_jual, COALESCE(SUM(total_rupiah),0) AS omzet_rp, COALESCE(SUM(margin_rupiah),0) AS margin_rp')
                ->where('id_spbu', $uid)
                ->where('tanggal >=', $tglMulai)
                ->where('tanggal <=', $tglSelesai)
                ->get()
                ->getRowArray();

            $biShift = (float) ($this->db->table('pengeluaran_shift')
                ->select('COALESCE(SUM(nominal),0) AS v')
                ->where('id_spbu', $uid)
                ->where('tanggal >=', $tglMulai)
                ->where('tanggal <=', $tglSelesai)
                ->get()
                ->getRowArray()['v'] ?? 0);

            $biKas = $this->db->query("
                SELECT
                    COALESCE(SUM(CASE WHEN kategori = 'gaji_karyawan' THEN nominal ELSE 0 END), 0) AS gk,
                    COALESCE(SUM(CASE WHEN kategori = 'gaji_direksi' THEN nominal ELSE 0 END), 0) AS gd,
                    COALESCE(SUM(CASE WHEN kategori = 'bpjs_kesehatan' THEN nominal ELSE 0 END), 0) AS bk,
                    COALESCE(SUM(CASE WHEN kategori = 'bpjs_ketenagakerjaan' THEN nominal ELSE 0 END), 0) AS bt,
                    COALESCE(SUM(CASE WHEN kategori = 'biaya_operasional' THEN nominal ELSE 0 END), 0) AS bo,
                    COALESCE(SUM(CASE WHEN kategori = 'bunga_biaya_bank' THEN nominal ELSE 0 END), 0) AS bb,
                    COALESCE(SUM(CASE WHEN kategori = 'angsuran_pokok_bank' THEN nominal ELSE 0 END), 0) AS ap,
                    COALESCE(SUM(CASE WHEN kategori = 'dividen_prive' THEN nominal ELSE 0 END), 0) AS dv
                FROM buku_kas_keuangan
                WHERE id_spbu = ? AND tanggal >= ? AND tanggal <= ?
            ", [$uid, $tglMulai, $tglSelesai])->getRowArray();

            $biGaji   = (float) ($biKas['gk'] ?? 0) + (float) ($biKas['gd'] ?? 0);
            $biBpjs   = (float) ($biKas['bk'] ?? 0) + (float) ($biKas['bt'] ?? 0);
            $biOp     = (float) ($biKas['bo'] ?? 0);
            $biBunga  = (float) ($biKas['bb'] ?? 0);

            $volJual  = (float) ($s['vol_jual'] ?? 0);
            $omzet    = (float) ($s['omzet_rp'] ?? 0);
            $margin   = (float) ($s['margin_rp'] ?? 0);
            $totBiaya = $biShift + $biGaji + $biBpjs + $biOp + $biBunga;
            $laba     = $margin - $totBiaya;

            $totSptPt['shift']          += $biShift;
            $totSptPt['gaji_karyawan']  += (float) ($biKas['gk'] ?? 0);
            $totSptPt['gaji_direksi']   += (float) ($biKas['gd'] ?? 0);
            $totSptPt['bpjs_kes']       += (float) ($biKas['bk'] ?? 0);
            $totSptPt['bpjs_tk']        += (float) ($biKas['bt'] ?? 0);
            $totSptPt['biaya_op']       += $biOp;
            $totSptPt['bunga_bank']     += $biBunga;
            $totSptPt['angsuran_pokok'] += (float) ($biKas['ap'] ?? 0);
            $totSptPt['dividen']        += (float) ($biKas['dv'] ?? 0);

            $rekapLabaUnit[$uid] = [
                'kode'     => $u['kode_spbu'],
                'nama'     => $u['nama_spbu'],
                'vol_jual' => $volJual,
                'omzet'    => $omzet,
                'margin'   => $margin,
                'biaya'    => $totBiaya,
                'laba'     => $laba,
            ];

            $totLabaPt['vol_jual'] += $volJual;
            $totLabaPt['omzet']    += $omzet;
            $totLabaPt['margin']   += $margin;
            $totLabaPt['biaya']    += $totBiaya;
            $totLabaPt['laba']     += $laba;
        }

        // Table II reconciled strictly to the same active unitIds
        $pajakPerProduk = $this->db->table('pembelian_so')
            ->select('nama_produk, COUNT(id) AS jml_so, COALESCE(SUM(volume_liter),0) AS vol_liter, COALESCE(SUM(harga_dpp),0) AS dpp, COALESCE(SUM(ppn),0) AS ppn, COALESCE(SUM(pbbkb),0) AS pbbkb, COALESCE(SUM(COALESCE(pph22,0)),0) AS pph22, COALESCE(SUM(total_bayar),0) AS total_bayar')
            ->whereIn('id_spbu', $unitIds)
            ->where('tanggal_tebus >=', $tglMulai)
            ->where('tanggal_tebus <=', $tglSelesai)
            ->groupBy('nama_produk')
            ->orderBy('vol_liter', 'DESC')
            ->get()
            ->getResultArray();

        $unitNamesText = implode(' + ', array_column($units, 'nama_spbu'));

        return view('laporan/konsolidasi', $this->viewData('Konsolidasi Pajak & PT', 'konsolidasi', [
            'tglMulai'       => $tglMulai,
            'tglSelesai'     => $tglSelesai,
            'prevMonth'      => $prevMonth,
            'unitNamesText'  => $unitNamesText,
            'rekapPajakUnit' => $rekapPajakUnit,
            'pajakPerProduk' => $pajakPerProduk,
            'rekapLabaUnit'  => $rekapLabaUnit,
            'totPajakPt'     => $totPajakPt,
            'totLabaPt'      => $totLabaPt,
            'totSptPt'       => $totSptPt,
        ]));
    }

    public function cetakNeraca(): string
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $tglMulai   = valid_date($this->request->getGet('tgl_mulai') ?? $this->request->getGet('tanggal'), date('Y-m-d'));
        $tglSelesai = valid_date($this->request->getGet('tgl_selesai'), $tglMulai);

        $snap = $this->buildFinancialSnapshot($spbuId, $tglMulai, $tglSelesai);
        $snap['pageOrientation'] = 'portrait';

        return view('laporan/cetak_neraca', $this->viewData('Buku Besar / Neraca (PDF)', 'cetak_laporan', $snap));
    }

    public function exportExcel(): ResponseInterface
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $spbuInfo   = $this->spbu->getActiveSpbuInfo();
        $tglMulai   = valid_date($this->request->getGet('tgl_mulai'), date('Y-m-d'));
        $tglSelesai = valid_date($this->request->getGet('tgl_selesai'), $tglMulai);

        $snap = $this->buildFinancialSnapshot($spbuId, $tglMulai, $tglSelesai);

        $safeUnit = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $spbuInfo['nama_spbu']) ?: 'SPBU';
        $filename = "Laporan_{$safeUnit}_{$snap['tglMulai']}_sd_{$snap['tglSelesai']}.xls";

        $this->audit->log('EXPORT_EXCEL', 'laporan/export-excel', "[Unit {$spbuId}] Export Excel periode {$snap['tglMulai']} s/d {$snap['tglSelesai']}");

        $html = "\xEF\xBB\xBF" . view('laporan/export_excel', [
            'spbuNama' => $spbuInfo['nama_lengkap'],
            'snap'     => $snap,
        ]);

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setBody($html);
    }
}

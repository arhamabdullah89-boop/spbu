<?= $this->extend('layouts/print') ?>

<?= $this->section('toolbar') ?>
<div class="no-print max-w-[1180px] mx-auto mb-3 bg-white border border-slate-300 rounded-lg p-3 shadow-sm space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="<?= site_url('dashboard') ?>" class="erp-btn erp-btn-ghost">Dashboard</a>
            <a href="<?= site_url('laporan/terpadu?tgl_mulai=' . urlencode($tglMulai) . '&tgl_selesai=' . urlencode($tglSelesai)) ?>" class="erp-btn erp-btn-ghost">← Laporan Terpadu</a>
            <a href="<?= site_url('laporan/export-excel?tgl_mulai=' . urlencode($tglMulai) . '&tgl_selesai=' . urlencode($tglSelesai)) ?>" class="erp-btn erp-btn-emerald">Export Excel (.xls)</a>
            <button type="button" onclick="window.print()" class="erp-btn erp-btn-primary">Cetak Neraca / PDF</button>
        </div>
        <form method="GET" action="<?= site_url('laporan/cetak-neraca') ?>" class="flex flex-wrap items-center gap-1.5">
            <input type="date" name="tgl_mulai" value="<?= esc($tglMulai) ?>" class="erp-input w-32">
            <span class="text-[10px] text-slate-400">s/d</span>
            <input type="date" name="tgl_selesai" value="<?= esc($tglSelesai) ?>" class="erp-input w-32">
            <button type="submit" class="erp-btn erp-btn-primary">Filter</button>
        </form>
    </div>
    <div class="flex flex-wrap gap-1 pt-1 border-t border-slate-100">
        <a href="<?= site_url('laporan/cetak-neraca?tgl_mulai=' . date('Y-m-d') . '&tgl_selesai=' . date('Y-m-d')) ?>" class="erp-btn erp-btn-ghost py-0.5 px-2 text-[10px]">1 Hari</a>
        <a href="<?= site_url('laporan/cetak-neraca?tgl_mulai=' . date('Y-m-d', strtotime('-1 days')) . '&tgl_selesai=' . date('Y-m-d')) ?>" class="erp-btn erp-btn-ghost py-0.5 px-2 text-[10px]">2 Hari</a>
        <a href="<?= site_url('laporan/cetak-neraca?tgl_mulai=' . date('Y-m-d', strtotime('-6 days')) . '&tgl_selesai=' . date('Y-m-d')) ?>" class="erp-btn erp-btn-ghost py-0.5 px-2 text-[10px]">1 Minggu</a>
        <a href="<?= site_url('laporan/cetak-neraca?tgl_mulai=' . date('Y-m-01') . '&tgl_selesai=' . date('Y-m-t')) ?>" class="erp-btn erp-btn-ghost py-0.5 px-2 text-[10px]">Bulan Ini</a>
        <a href="<?= site_url('laporan/cetak-neraca?tgl_mulai=' . date('Y-01-01') . '&tgl_selesai=' . date('Y-12-31')) ?>" class="erp-btn erp-btn-ghost py-0.5 px-2 text-[10px]">Tahun Ini</a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('kop_title') ?>
<h1 class="text-sm font-extrabold uppercase tracking-wide text-slate-900">BERITA ACARA &amp; LAPORAN PERPUTARAN DANA OPERASIONAL SPBU</h1>
<p class="text-[10.5px] text-slate-500 mt-0.5">Periode: <strong class="text-slate-800"><?= esc($labelPeriode) ?></strong> &bull; Dicetak Pada: <?= date('d/m/Y H:i') ?> WITA</p>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Section 1: Persediaan Tangki Pendam -->
<h3 class="text-[11px] font-extrabold uppercase text-slate-800 mb-1">I. Persediaan &amp; Valuasi Tangki Pendam</h3>
<table class="erp-table border border-slate-300 mb-4">
    <thead>
        <tr>
            <th class="border border-slate-300 text-left">Tangki</th>
            <th class="border border-slate-300 text-left">Produk</th>
            <th class="border border-slate-300 text-right">Stok Awal (L)</th>
            <th class="border border-slate-300 text-right">Terima LO (L)</th>
            <th class="border border-slate-300 text-right">Jual Nozzle (L)</th>
            <th class="border border-slate-300 text-right">Fisik Celup (L)</th>
            <th class="border border-slate-300 text-right">Susut (L)</th>
            <th class="border border-slate-300 text-right">Harga Modal</th>
            <th class="border border-slate-300 text-right">Valuasi Uang (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rekapTangki)): ?>
            <tr><td colspan="9" class="border border-slate-300 text-center text-slate-400 py-3">Belum ada data tangki pendam.</td></tr>
        <?php else: ?>
            <?php foreach ($rekapTangki as $tk): ?>
            <tr>
                <td class="border border-slate-300 font-mono font-bold"><?= esc($tk['kode_tangki']) ?></td>
                <td class="border border-slate-300"><?= esc($tk['nama_produk']) ?></td>
                <td class="border border-slate-300 text-right font-mono"><?= num($tk['stok_awal']) ?></td>
                <td class="border border-slate-300 text-right font-mono"><?= num($tk['penerimaan']) ?></td>
                <td class="border border-slate-300 text-right font-mono"><?= num($tk['penjualan']) ?></td>
                <td class="border border-slate-300 text-right font-mono font-bold"><?= num($tk['stok_fisik']) ?></td>
                <td class="border border-slate-300 text-right font-mono <?= $tk['susut'] < 0 ? 'text-rose-700' : 'text-emerald-700' ?>"><?= num($tk['susut'], 1) ?></td>
                <td class="border border-slate-300 text-right font-mono"><?= rp($tk['harga_modal']) ?></td>
                <td class="border border-slate-300 text-right font-mono font-bold"><?= rp($tk['nilai_rp']) ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
    <tfoot class="bg-slate-100">
        <tr>
            <td colspan="5" class="border border-slate-300 text-right uppercase text-[10px]">TOTAL PERSEDIAAN TANGKI PENDAM:</td>
            <td class="border border-slate-300 text-right font-mono"><?= num($totStokTangkiL) ?> L</td>
            <td class="border border-slate-300 text-right font-mono"><?= num($totSusutLiter, 1) ?> L</td>
            <td class="border border-slate-300"></td>
            <td class="border border-slate-300 text-right font-mono"><?= rp($totValuasiTangki) ?></td>
        </tr>
    </tfoot>
</table>

<!-- Section 2: Kuota Depot Aktif -->
<?php $soAktifList = array_values(array_filter($soRows, static fn ($s) => $s['sisa_liter'] > 0)); ?>
<h3 class="text-[11px] font-extrabold uppercase text-slate-800 mb-1">II. Saldo Kuota BBM di Depot Pertamina (SO Aktif)</h3>
<table class="erp-table border border-slate-300 mb-4">
    <thead>
        <tr>
            <th class="border border-slate-300 text-left">No. SO Penebusan</th>
            <th class="border border-slate-300 text-left">Tanggal Tebus</th>
            <th class="border border-slate-300 text-left">Produk</th>
            <th class="border border-slate-300 text-right">Ditebus (KL)</th>
            <th class="border border-slate-300 text-right">Sisa di Depot (L)</th>
            <th class="border border-slate-300 text-right">Harga Modal / L</th>
            <th class="border border-slate-300 text-right">Nilai Rupiah di Depot</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($soAktifList)): ?>
            <tr><td colspan="7" class="border border-slate-300 text-center text-slate-400 py-3">Tidak ada sisa kuota SO aktif di depot.</td></tr>
        <?php else: ?>
            <?php foreach ($soAktifList as $so): ?>
            <tr>
                <td class="border border-slate-300 font-mono font-bold"><?= esc($so['nomor_so']) ?></td>
                <td class="border border-slate-300 font-mono"><?= esc(tgl_id($so['tanggal_tebus'])) ?></td>
                <td class="border border-slate-300"><?= esc($so['nama_produk']) ?></td>
                <td class="border border-slate-300 text-right font-mono"><?= num($so['so_kl'], 2) ?></td>
                <td class="border border-slate-300 text-right font-mono font-bold"><?= num($so['sisa_liter']) ?></td>
                <td class="border border-slate-300 text-right font-mono"><?= rp($so['harga_modal']) ?></td>
                <td class="border border-slate-300 text-right font-mono font-bold"><?= rp($so['nilai_rp']) ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
    <tfoot class="bg-slate-100">
        <tr>
            <td colspan="4" class="border border-slate-300 text-right uppercase text-[10px]">TOTAL KUOTA DEPOT AKTIF:</td>
            <td class="border border-slate-300 text-right font-mono"><?= num($totSisaDepotL) ?> L</td>
            <td class="border border-slate-300"></td>
            <td class="border border-slate-300 text-right font-mono"><?= rp($totValuasiDepot) ?></td>
        </tr>
    </tfoot>
</table>

<!-- Section 3: Sales & Net Cash -->
<h3 class="text-[11px] font-extrabold uppercase text-slate-800 mb-1">III. Penjualan Nozzle &amp; Rekapitulasi Kas Operasional</h3>
<div class="grid grid-cols-1 md:grid-cols-2 print:grid-cols-2 gap-3 mb-4">
    <table class="erp-table border border-slate-300">
        <thead>
            <tr>
                <th class="border border-slate-300 text-left">Produk</th>
                <th class="border border-slate-300 text-right">Volume (L)</th>
                <th class="border border-slate-300 text-right">Omzet Kotor</th>
                <th class="border border-slate-300 text-right">Margin Bersih</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($salesByProduk)): ?>
                <tr><td colspan="4" class="border border-slate-300 text-center text-slate-400 py-3">Belum ada penjualan nozzle.</td></tr>
            <?php else: ?>
                <?php foreach ($salesByProduk as $sp): ?>
                <tr>
                    <td class="border border-slate-300 font-semibold"><?= esc($sp['nama_produk']) ?></td>
                    <td class="border border-slate-300 text-right font-mono"><?= num($sp['total_liter'], 2) ?></td>
                    <td class="border border-slate-300 text-right font-mono"><?= rp($sp['total_omzet']) ?></td>
                    <td class="border border-slate-300 text-right font-mono"><?= rp($sp['total_margin']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot class="bg-slate-100">
            <tr>
                <td class="border border-slate-300">TOTAL</td>
                <td class="border border-slate-300 text-right font-mono"><?= num($totalLiter, 2) ?></td>
                <td class="border border-slate-300 text-right font-mono"><?= rp($totalOmzet) ?></td>
                <td class="border border-slate-300 text-right font-mono"><?= rp($totalMargin) ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="border border-slate-300 rounded p-3 bg-slate-50 space-y-1 text-[10.5px]">
        <div class="flex justify-between"><span>Total Omzet Penjualan Nozzle</span><strong class="font-mono"><?= rp($totalOmzet) ?></strong></div>
        <div class="flex justify-between"><span>(-) Pengeluaran Kas Shift</span><strong class="font-mono text-rose-700"><?= rp($totalPengeluaran) ?></strong></div>
        <div class="flex justify-between"><span>(-) Kupon BBM (Masuk Piutang)</span><strong class="font-mono text-amber-700"><?= rp($totalKuponPeriode) ?></strong></div>
        <div class="flex justify-between border-b border-slate-300 pb-1"><span>(-) Non-Tunai Bank (TF/QRIS/EDC)</span><strong class="font-mono text-teal-700"><?= rp($totalNonTunaiBank) ?></strong></div>
        <div class="flex justify-between font-bold text-emerald-800"><span>(=) Kas Tunai Laci (Fisik)</span><span class="font-mono"><?= rp($kasTunaiLaci) ?></span></div>
        <div class="flex justify-between border-t border-slate-200 pt-1 font-extrabold text-sky-900">
            <span>Total Kas Masuk (Tunai + Bank)</span><span class="font-mono"><?= rp($kasBersihSetor) ?></span>
        </div>
    </div>
</div>

<!-- Section 4: Neraca Perputaran Dana & Ringkasan SPT -->
<h3 class="text-[11px] font-extrabold uppercase text-slate-800 mb-1">IV. Neraca Perputaran Dana, Valuasi Aset &amp; Beban SPT</h3>
<div class="grid grid-cols-1 md:grid-cols-2 print:grid-cols-2 gap-3 mb-6">
    <div class="border border-slate-300 rounded p-3 space-y-1 text-[10.5px]">
        <div class="p-1.5 rounded bg-sky-50 border border-sky-200 space-y-0.5 mb-1">
            <div class="flex justify-between font-bold text-sky-900">
                <span>A0. Saldo Rekening Bank Perusahaan (s/d <?= esc(tgl_id($tglSelesai)) ?>)</span>
                <strong class="font-mono"><?= rp($totSaldoBank) ?></strong>
            </div>
            <?php if (! empty($bankAccounts)): ?>
                <?php foreach ($bankAccounts as $ba): ?>
                <div class="flex justify-between text-[9.5px] text-sky-800 pl-3 font-mono">
                    <span>• <?= esc($ba['nama_bank'] . ' ' . $ba['nomor_rekening']) ?> (<?= esc($ba['atas_nama']) ?>)</span>
                    <span><?= rp($ba['saldo_akhir']) ?></span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-[9px] text-slate-500 pl-3">Belum ada rekening bank terdaftar (input di menu Keuangan → Rekening Bank).</p>
            <?php endif; ?>
        </div>
        <div class="flex justify-between"><span>A1. Kas Tunai Bersih Shift (Laci/Fisik)</span><strong class="font-mono"><?= rp($kasTunaiLaci) ?></strong></div>
        <div class="flex justify-between <?= $hasBankAccounts ? 'text-slate-400' : 'text-teal-800' ?>">
            <span>A2. Kas Non-Tunai Shift (TF/QRIS/EDC) <?= $hasBankAccounts ? '<em class="text-[9px]">(info, sdh masuk A0)</em>' : '' ?></span>
            <strong class="font-mono"><?= rp($totalNonTunaiBank) ?></strong>
        </div>
        <div class="flex justify-between"><span>B. Valuasi BBM Tangki Pendam</span><strong class="font-mono"><?= rp($totValuasiTangki) ?></strong></div>
        <div class="flex justify-between"><span>C. Valuasi Kuota BBM di Depot</span><strong class="font-mono"><?= rp($totValuasiDepot) ?></strong></div>
        <div class="flex justify-between text-amber-800"><span>D. (+) Saldo Piutang Pelanggan (incl. Kupon)</span><strong class="font-mono"><?= rp($saldoPiutang) ?></strong></div>
        <div class="flex justify-between text-rose-700"><span>E. (-) Saldo Utang / Kredit Bank</span><strong class="font-mono"><?= rp($saldoUtang) ?></strong></div>
        <div class="flex justify-between text-rose-700"><span>F. (-) Gaji Karyawan &amp; Operator</span><strong class="font-mono"><?= rp($totGajiKaryawan) ?></strong></div>
        <div class="flex justify-between text-rose-700"><span>G. (-) Gaji Direksi / Manager</span><strong class="font-mono"><?= rp($totGajiDireksi) ?></strong></div>
        <div class="flex justify-between text-lime-800"><span>H. (-) Iuran BPJS Kesehatan (Perusahaan)</span><strong class="font-mono"><?= rp($totBpjsKes) ?></strong></div>
        <div class="flex justify-between text-green-800"><span>I. (-) Iuran BPJS Ketenagakerjaan (Perusahaan)</span><strong class="font-mono"><?= rp($totBpjsTk) ?></strong></div>
        <div class="flex justify-between text-slate-700"><span>J. (-) Biaya Operasional Kantor (Non-Shift)</span><strong class="font-mono"><?= rp($totBiayaOp) ?></strong></div>
        <div class="flex justify-between text-fuchsia-800"><span>K. (-) Bunga &amp; Admin Kredit Bank</span><strong class="font-mono"><?= rp($totBungaBank) ?></strong></div>
        <div class="flex justify-between text-pink-800"><span>L. (-) Pembagian Dividen / Prive</span><strong class="font-mono"><?= rp($totDividen) ?></strong></div>
        <div class="flex justify-between text-cyan-800 border-t border-dashed border-slate-300 pt-1 text-[10px]">
            <span>Info: Angsuran Pokok Kredit Bank (mengurangi E)</span>
            <strong class="font-mono"><?= rp($totAngsuranPokok) ?></strong>
        </div>
    </div>

    <div class="border border-slate-300 rounded p-3 bg-slate-50 flex flex-col justify-between space-y-2 text-[11px]">
        <div class="space-y-1.5">
            <div class="flex justify-between"><span>Modal Awal Tercatat</span><strong class="font-mono"><?= rp($modalAwal) ?></strong></div>
            <div class="flex justify-between border-t border-slate-300 pt-1.5">
                <span class="font-bold">Total Kekayaan Operasional (<?= $hasBankAccounts ? 'A0+A1' : 'A1+A2' ?>+B+C+D − E..L)</span>
                <strong class="font-mono text-indigo-800"><?= rp($totAsetOp) ?></strong>
            </div>
            <div class="p-2 rounded bg-sky-50 border border-sky-200 text-[10.5px] space-y-0.5 mt-2">
                <span class="font-extrabold uppercase text-sky-900 block">Ikhtisar Laba Rugi Dasar SPT Badan:</span>
                <div class="flex justify-between"><span>Laba Kotor (Margin)</span><strong class="font-mono"><?= rp($totalMargin) ?></strong></div>
                <div class="flex justify-between text-rose-700"><span>(-) Total Beban SPT (Shift+Gaji+BPJS+Op+Bunga)</span><strong class="font-mono"><?= rp($totBebanSpt) ?></strong></div>
                <div class="flex justify-between border-t border-sky-200 pt-0.5 font-extrabold text-sky-950"><span>Laba Bersih Usaha (Dasar SPT)</span><span class="font-mono"><?= rp($labaBersihOp) ?></span></div>
            </div>
        </div>
        <div class="p-2.5 rounded border <?= $pertumbuhanModal >= 0 ? 'bg-emerald-50 border-emerald-300 text-emerald-900' : 'bg-rose-50 border-rose-300 text-rose-900' ?>">
            <span class="text-[10px] uppercase font-bold block">
                <?= $modalAwal > 0 ? 'Pertumbuhan / Selisih Terhadap Modal Awal' : 'Laba Bersih Operasional (Dasar SPT Badan)' ?>
            </span>
            <p class="text-base font-extrabold font-mono mt-0.5"><?= rp($pertumbuhanModal) ?></p>
        </div>
    </div>
</div>

<!-- Signature Block -->
<div class="grid grid-cols-3 gap-6 pt-4 text-center text-[10.5px]">
    <div>
        <p class="text-slate-600">Dibuat Oleh,</p>
        <p class="font-bold">Pengawas / Kasir Shift</p>
        <div class="h-14"></div>
        <p class="font-bold underline">( ................................. )</p>
    </div>
    <div>
        <p class="text-slate-600">Diperiksa Oleh,</p>
        <p class="font-bold">Supervisor SPBU</p>
        <div class="h-14"></div>
        <p class="font-bold underline">( ................................. )</p>
    </div>
    <div>
        <p class="text-slate-600">Disetujui Oleh,</p>
        <p class="font-bold">Manager / Pengelola</p>
        <div class="h-14"></div>
        <p class="font-bold underline">( ................................. )</p>
    </div>
</div>
<?= $this->endSection() ?>

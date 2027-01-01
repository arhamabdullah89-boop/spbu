<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- Header + Filter Bar -->
<div class="erp-card p-3 space-y-2.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-sm font-extrabold text-slate-900">Laporan Terpadu &amp; Perputaran Dana SPBU</h1>
            <p class="text-[10.5px] text-slate-500">Periode: <strong class="text-slate-800"><?= esc($labelPeriode) ?></strong></p>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="<?= site_url('laporan/cetak-neraca?tgl_mulai=' . urlencode($tglMulai) . '&tgl_selesai=' . urlencode($tglSelesai)) ?>" class="erp-btn erp-btn-primary">Cetak Neraca / PDF</a>
            <a href="<?= site_url('laporan/export-excel?tgl_mulai=' . urlencode($tglMulai) . '&tgl_selesai=' . urlencode($tglSelesai)) ?>" class="erp-btn erp-btn-emerald">Export Excel (.xls)</a>
            <a href="<?= site_url('tangki/stok?tanggal=' . urlencode($tglSelesai)) ?>" class="erp-btn erp-btn-ghost">Celup Tangki</a>
        </div>
    </div>

    <form method="GET" action="<?= site_url('laporan/terpadu') ?>" class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100">
        <input type="date" name="tgl_mulai" value="<?= esc($tglMulai) ?>" class="erp-input w-32">
        <span class="text-[10px] text-slate-400">s/d</span>
        <input type="date" name="tgl_selesai" value="<?= esc($tglSelesai) ?>" class="erp-input w-32">
        <button type="submit" class="erp-btn erp-btn-primary">Tampilkan Rekap</button>
        <div class="flex flex-wrap items-center gap-1 ml-auto">
            <a href="<?= site_url('laporan/terpadu?tgl_mulai=' . date('Y-m-d') . '&tgl_selesai=' . date('Y-m-d')) ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">Hari Ini</a>
            <a href="<?= site_url('laporan/terpadu?tgl_mulai=' . date('Y-m-d', strtotime('-1 days')) . '&tgl_selesai=' . date('Y-m-d')) ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">2 Hari</a>
            <a href="<?= site_url('laporan/terpadu?tgl_mulai=' . date('Y-m-d', strtotime('-6 days')) . '&tgl_selesai=' . date('Y-m-d')) ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">1 Minggu</a>
            <a href="<?= site_url('laporan/terpadu?tgl_mulai=' . date('Y-m-01') . '&tgl_selesai=' . date('Y-m-t')) ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">Bulan Ini</a>
            <a href="<?= site_url('laporan/terpadu?tgl_mulai=' . date('Y-01-01') . '&tgl_selesai=' . date('Y-12-31')) ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">Tahun Ini</a>
        </div>
    </form>
</div>

<!-- 5 High-Density Valuation KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-2.5">
    <a href="<?= site_url('keuangan/rekening') ?>" class="erp-card p-3 border-l-[3px] border-l-cyan-600 hover:bg-cyan-50/40 transition block">
        <span class="text-[9.5px] font-bold uppercase text-cyan-700">Saldo Rekening Bank</span>
        <p class="text-base font-extrabold font-mono text-cyan-900 mt-0.5"><?= rp($totSaldoBank) ?></p>
        <p class="text-[10px] text-slate-500"><?= count($bankAccounts) ?> rekening aktif (klik kelola →)</p>
    </a>
    <div class="erp-card p-3 border-l-[3px] border-l-amber-500">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Valuasi Tangki Pendam</span>
        <p class="text-base font-extrabold font-mono text-amber-700 mt-0.5"><?= rp($totValuasiTangki) ?></p>
        <p class="text-[10px] text-slate-500 font-mono">Fisik: <?= num($totStokTangkiL) ?> L</p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-sky-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Uang di Kuota Depot (SO)</span>
        <p class="text-base font-extrabold font-mono text-sky-700 mt-0.5"><?= rp($totValuasiDepot) ?></p>
        <p class="text-[10px] text-slate-500 font-mono">Sisa: <?= num($totSisaDepotL) ?> L</p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-emerald-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Kas Masuk Bersih (Periode)</span>
        <p class="text-base font-extrabold font-mono text-emerald-700 mt-0.5"><?= rp($kasBersihSetor) ?></p>
        <p class="text-[10px] text-slate-500 font-mono">Laba SPT: <?= rp($labaBersihOp) ?></p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-indigo-600 bg-indigo-50/30">
        <span class="text-[9.5px] font-bold uppercase text-indigo-700">Total Aset Operasional</span>
        <p class="text-base font-extrabold font-mono text-indigo-800 mt-0.5"><?= rp($totAsetOp) ?></p>
        <p class="text-[10px] text-slate-500 font-mono"><?= $hasBankAccounts ? 'Termasuk Saldo Bank A0' : 'Belum ada rekening A0' ?></p>
    </div>
</div>

<!-- Table 1: Rekonsiliasi Tangki Pendam -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">1. Rekonsiliasi &amp; Valuasi Stok Tangki Pendam</h2>
        <span class="erp-badge bg-amber-50 text-amber-800 border border-amber-200 font-mono">Susut: <?= num($totSusutLiter, 1) ?> L</span>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-left">Tangki</th>
                    <th class="text-left">Produk</th>
                    <th class="text-right">Stok Awal (L)</th>
                    <th class="text-right">Terima LO (L)</th>
                    <th class="text-right">Jual Nozzle (L)</th>
                    <th class="text-right">Stok Buku (L)</th>
                    <th class="text-right bg-amber-50">Stok Fisik (L)</th>
                    <th class="text-right">Susut Akumulatif</th>
                    <th class="text-right">Harga Modal</th>
                    <th class="text-right">Nilai Rupiah</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rekapTangki)): ?>
                    <tr><td colspan="10" class="text-center text-slate-400 py-5">Belum ada data tangki pendam.</td></tr>
                <?php else: ?>
                    <?php foreach ($rekapTangki as $tk): ?>
                    <tr>
                        <td class="font-mono font-bold text-slate-900"><?= esc($tk['kode_tangki']) ?></td>
                        <td class="font-semibold text-sky-700"><?= esc($tk['nama_produk']) ?></td>
                        <td class="text-right font-mono"><?= num($tk['stok_awal']) ?></td>
                        <td class="text-right font-mono text-emerald-700"><?= num($tk['penerimaan']) ?></td>
                        <td class="text-right font-mono text-sky-700"><?= num($tk['penjualan']) ?></td>
                        <td class="text-right font-mono"><?= num($tk['stok_buku']) ?></td>
                        <td class="text-right font-mono font-bold bg-amber-50/70"><?= num($tk['stok_fisik']) ?></td>
                        <td class="text-right font-mono font-bold <?= $tk['susut'] < 0 ? 'text-rose-600' : 'text-emerald-600' ?>"><?= num($tk['susut'], 1) ?> L (<?= num($tk['persen_susut'], 2) ?>%)</td>
                        <td class="text-right font-mono text-slate-500"><?= rp($tk['harga_modal']) ?></td>
                        <td class="text-right font-mono font-bold text-slate-900"><?= rp($tk['nilai_rp']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot class="bg-slate-50">
                <tr>
                    <td colspan="6" class="text-right uppercase text-[10px]">TOTAL VALUASI TANGKI PENDAM:</td>
                    <td class="text-right font-mono"><?= num($totStokTangkiL) ?> L</td>
                    <td class="text-right font-mono <?= $totSusutLiter < 0 ? 'text-rose-600' : 'text-emerald-600' ?>"><?= num($totSusutLiter, 1) ?> L</td>
                    <td></td>
                    <td class="text-right font-mono text-amber-800"><?= rp($totValuasiTangki) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Row 2: Sales Summary + Shift Expenses with Upload Nota Susulan -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-3">
    <div class="erp-card xl:col-span-6 flex flex-col">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">2. Penjualan Nozzle &amp; Margin Periode</h2>
        </div>
        <div class="overflow-x-auto flex-1">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th class="text-left">Produk</th>
                        <th class="text-right">Volume (L)</th>
                        <th class="text-right">Harga Jual</th>
                        <th class="text-right">Omzet</th>
                        <th class="text-right">Margin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($salesByProduk)): ?>
                        <tr><td colspan="5" class="text-center text-slate-400 py-5">Tidak ada transaksi penjualan nozzle pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($salesByProduk as $sp): ?>
                        <tr>
                            <td class="font-bold text-slate-800"><?= esc($sp['nama_produk']) ?></td>
                            <td class="text-right font-mono font-semibold text-sky-700"><?= num($sp['total_liter'], 2) ?></td>
                            <td class="text-right font-mono text-slate-500"><?= rp($sp['harga_satuan']) ?></td>
                            <td class="text-right font-mono font-bold"><?= rp($sp['total_omzet']) ?></td>
                            <td class="text-right font-mono font-bold text-emerald-700"><?= rp($sp['total_margin']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 bg-slate-900 text-white rounded-b-lg space-y-1 text-[10.5px]">
            <div class="flex justify-between"><span class="text-slate-300">Total Omzet Kotor (<?= num($totalLiter, 2) ?> L)</span><strong class="font-mono"><?= rp($totalOmzet) ?></strong></div>
            <div class="flex justify-between"><span class="text-rose-300">(-) Pengeluaran Kas Shift</span><strong class="font-mono text-rose-300"><?= rp($totalPengeluaran) ?></strong></div>
            <div class="flex justify-between"><span class="text-amber-300">(-) Kupon BBM (Piutang Instansi)</span><strong class="font-mono text-amber-300"><?= rp($totalKuponPeriode) ?></strong></div>
            <div class="flex justify-between"><span class="text-teal-300">(-) Non-Tunai Bank (TF/QRIS/EDC)</span><strong class="font-mono text-teal-300"><?= rp($totalNonTunaiBank) ?></strong></div>
            <div class="flex justify-between border-t border-slate-700 pt-1 text-[11px]"><span class="font-semibold text-emerald-300">(=) Kas Tunai Laci (Fisik)</span><strong class="font-mono text-emerald-300"><?= rp($kasTunaiLaci) ?></strong></div>
            <div class="flex justify-between text-xs"><span class="font-bold text-sky-300">Total Kas Masuk (Tunai + Bank)</span><strong class="font-mono text-sky-300"><?= rp($kasBersihSetor) ?></strong></div>
            <div class="pt-1 text-right"><a href="<?= site_url('kupon?tgl_mulai=' . urlencode($tglMulai) . '&tgl_selesai=' . urlencode($tglSelesai)) ?>" class="text-[10px] font-bold text-amber-300 hover:underline">Lihat Rincian Kupon &amp; Non-Tunai →</a></div>
        </div>
    </div>

    <!-- Table 3: Pengeluaran Shift & Upload Nota Susulan -->
    <div class="erp-card xl:col-span-6 flex flex-col">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">3. Rincian Pengeluaran Kas Shift &amp; Bukti Nota</h2>
            <span class="erp-badge bg-rose-50 text-rose-700 font-mono"><?= rp($totalPengeluaran) ?></span>
        </div>
        <div class="overflow-x-auto max-h-72 overflow-y-auto flex-1">
            <table class="erp-table">
                <thead class="sticky top-0">
                    <tr>
                        <th class="text-left">Tgl / Shift</th>
                        <th class="text-left">Keperluan Pengeluaran</th>
                        <th class="text-right">Nominal</th>
                        <th class="text-center">Bukti Nota</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pengeluaranList)): ?>
                        <tr><td colspan="4" class="text-center text-slate-400 py-5">Tidak ada pengeluaran kas shift pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pengeluaranList as $pk): ?>
                        <tr>
                            <td class="font-mono whitespace-nowrap text-[10px]"><?= esc(tgl_id($pk['tanggal'], 'd/m')) ?> <span class="text-slate-400"><?= esc($pk['shift']) ?></span></td>
                            <td class="font-medium text-slate-800"><?= esc($pk['keterangan']) ?></td>
                            <td class="text-right font-mono font-bold text-rose-700 whitespace-nowrap"><?= rp($pk['nominal']) ?></td>
                            <td class="text-center whitespace-nowrap">
                                <?php if (! empty($pk['bukti_nota'])): ?>
                                    <a href="<?= site_url('files/nota/' . rawurlencode($pk['bukti_nota'])) ?>" target="_blank" class="erp-badge bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100">Lihat</a>
                                    <button type="button" onclick='bukaModalNota("shift", <?= (int) $pk["id"] ?>, <?= json_encode($pk["keterangan"]) ?>)' class="text-[10px] text-slate-500 hover:text-sky-700 font-bold ml-1" title="Ganti Nota">✎</button>
                                <?php else: ?>
                                    <button type="button" onclick='bukaModalNota("shift", <?= (int) $pk["id"] ?>, <?= json_encode($pk["keterangan"]) ?>)' class="erp-badge bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100">+ Upload Nota</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Table 4: Saldo Kuota Depot -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">4. Saldo Kuota BBM di Depot Pertamina (s/d <?= esc(tgl_id($tglSelesai)) ?>)</h2>
        <span class="erp-badge bg-sky-50 text-sky-700 font-mono">Valuasi Sisa: <?= rp($totValuasiDepot) ?></span>
    </div>
    <div class="overflow-x-auto max-h-60 overflow-y-auto">
        <table class="erp-table">
            <thead class="sticky top-0">
                <tr>
                    <th class="text-left">No. SO</th>
                    <th class="text-left">Tgl Tebus</th>
                    <th class="text-left">Produk</th>
                    <th class="text-right">Ditebus (KL)</th>
                    <th class="text-right">Sisa Depot (L)</th>
                    <th class="text-right">Valuasi Rupiah</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($soRows)): ?>
                    <tr><td colspan="6" class="text-center text-slate-400 py-4">Belum ada data SO Pertamina.</td></tr>
                <?php else: ?>
                    <?php foreach ($soRows as $so): ?>
                        <?php $lunas = $so['sisa_liter'] <= 0; ?>
                    <tr class="<?= $lunas ? 'opacity-55 bg-slate-50/70' : '' ?>">
                        <td class="font-mono font-bold"><?= esc($so['nomor_so']) ?></td>
                        <td class="font-mono"><?= esc(tgl_id($so['tanggal_tebus'])) ?></td>
                        <td class="font-semibold text-sky-700"><?= esc($so['nama_produk']) ?></td>
                        <td class="text-right font-mono"><?= num($so['so_kl'], 2) ?> KL</td>
                        <td class="text-right font-mono font-bold <?= $lunas ? 'text-slate-400' : 'text-emerald-700' ?>">
                            <?= $lunas ? 'Habis (0 L)' : num($so['sisa_liter']) . ' L' ?>
                        </td>
                        <td class="text-right font-mono font-bold"><?= rp($so['nilai_rp']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Section 5: Buku Kas Keuangan (SPT-Ready) -->
<div class="erp-card">
    <div class="erp-card-header flex-wrap">
        <div>
            <h2 class="text-xs font-bold text-slate-800">5. Buku Kas Keuangan (SDM, BPJS, Kredit Bank, Modal, Piutang &amp; Dividen)</h2>
            <p class="text-[10px] text-slate-400">Tersusun rapi per pos SPT Tahunan Badan &amp; otomatis tersinkron ke Neraca, Konsolidasi PT, dan Excel.</p>
        </div>
        <div class="flex flex-wrap items-center gap-1.5 font-mono text-[10px]">
            <span class="erp-badge bg-sky-100 text-sky-800">Modal: <?= rp($modalAwal) ?></span>
            <span class="erp-badge bg-amber-100 text-amber-800">Piutang: <?= rp($saldoPiutang) ?></span>
            <span class="erp-badge bg-rose-100 text-rose-800">Sisa Utang/Bank: <?= rp($saldoUtang) ?></span>
        </div>
    </div>

    <!-- Compact SPT-Ready Summary Strip -->
    <div class="px-3 pt-2.5 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-1.5 text-[10px]">
        <div class="px-2 py-1.5 rounded bg-orange-50 border border-orange-200"><span class="text-orange-700 font-bold block">Gaji (Kry+Dir)</span><strong class="font-mono text-orange-900"><?= rp($totBebanGaji) ?></strong></div>
        <div class="px-2 py-1.5 rounded bg-lime-50 border border-lime-200"><span class="text-lime-700 font-bold block">BPJS Kesehatan</span><strong class="font-mono text-lime-900"><?= rp($totBpjsKes) ?></strong></div>
        <div class="px-2 py-1.5 rounded bg-green-50 border border-green-200"><span class="text-green-700 font-bold block">BPJS TK</span><strong class="font-mono text-green-900"><?= rp($totBpjsTk) ?></strong></div>
        <div class="px-2 py-1.5 rounded bg-slate-100 border border-slate-200"><span class="text-slate-600 font-bold block">Biaya Op. Kantor</span><strong class="font-mono text-slate-900"><?= rp($totBiayaOp) ?></strong></div>
        <div class="px-2 py-1.5 rounded bg-fuchsia-50 border border-fuchsia-200"><span class="text-fuchsia-700 font-bold block">Bunga/Admin Bank</span><strong class="font-mono text-fuchsia-900"><?= rp($totBungaBank) ?></strong></div>
        <div class="px-2 py-1.5 rounded bg-cyan-50 border border-cyan-200"><span class="text-cyan-700 font-bold block">Angs. Pokok Bank</span><strong class="font-mono text-cyan-900"><?= rp($totAngsuranPokok) ?></strong></div>
    </div>

    <div class="p-3 grid grid-cols-1 xl:grid-cols-12 gap-3">
        <!-- Input Buku Kas (4 cols) -->
        <form method="POST" action="<?= site_url('laporan/keuangan/simpan') ?>" enctype="multipart/form-data" class="xl:col-span-4 p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2 h-fit">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect_mulai" value="<?= esc($tglMulai) ?>">
            <input type="hidden" name="redirect_selesai" value="<?= esc($tglSelesai) ?>">
            <p class="text-[10.5px] font-extrabold uppercase text-slate-700">Catat Transaksi Buku Kas</p>
            <div>
                <label class="erp-label">Tanggal Transaksi</label>
                <input type="date" name="tgl_keuangan" value="<?= esc($tglSelesai) ?>" required class="erp-input bg-white">
            </div>
            <div>
                <label class="erp-label">Kategori Transaksi (Standar Pos SPT)</label>
                <?php
                $groupedKas = [];
                foreach ($kasCategories as $kKey => $kMeta) {
                    $groupedKas[$kMeta['grup'] ?? 'Lainnya'][$kKey] = $kMeta;
                }
                ?>
                <select name="kategori" required class="erp-select bg-white">
                    <?php foreach ($groupedKas as $gName => $items): ?>
                        <optgroup label="<?= esc($gName) ?>">
                            <?php foreach ($items as $kKey => $kMeta): ?>
                                <option value="<?= esc($kKey) ?>"><?= esc($kMeta['label']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="erp-label">Pihak Terkait (Pelanggan / Vendor / Karyawan)</label>
                <input type="text" name="pihak_terkait" placeholder="Nama pihak terkait..." class="erp-input bg-white">
            </div>
            <div>
                <label class="erp-label">Keterangan</label>
                <input type="text" name="keterangan" placeholder="Uraian singkat transaksi..." required class="erp-input bg-white">
            </div>
            <div>
                <label class="erp-label">Nominal (Rp)</label>
                <input type="number" step="0.01" min="1" name="nominal" placeholder="0" required class="erp-input bg-white font-mono font-bold">
            </div>
            <div>
                <label class="erp-label">Bukti Nota (Opsional, Maks 5MB)</label>
                <input type="file" name="file_nota_kas" accept=".jpg,.jpeg,.png,.webp,.pdf" class="block w-full text-[10px] text-slate-600">
            </div>
            <button type="submit" class="w-full erp-btn erp-btn-primary">Simpan ke Buku Kas</button>
        </form>

        <!-- Riwayat Buku Kas Table (8 cols) -->
        <div class="xl:col-span-8 overflow-x-auto">
            <table class="erp-table border border-slate-200">
                <thead>
                    <tr>
                        <th class="text-center w-8">No</th>
                        <th class="text-left">Tanggal</th>
                        <th class="text-left">Kategori</th>
                        <th class="text-left">Pihak Terkait</th>
                        <th class="text-left">Keterangan</th>
                        <th class="text-right">Nominal (Rp)</th>
                        <th class="text-center">Nota</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($riwayatKas)): ?>
                        <tr><td colspan="8" class="text-center text-slate-400 py-5">Belum ada catatan Buku Kas pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($riwayatKas as $i => $rk): ?>
                            <?php $meta = $kasCategories[$rk['kategori']] ?? ['label' => $rk['kategori'], 'badge' => 'bg-slate-100 text-slate-700']; ?>
                        <tr>
                            <td class="text-center font-mono text-slate-400"><?= $i + 1 ?></td>
                            <td class="font-mono whitespace-nowrap"><?= esc(tgl_id($rk['tanggal'])) ?></td>
                            <td><span class="erp-badge <?= esc($meta['badge']) ?>"><?= esc($meta['label']) ?></span></td>
                            <td class="font-semibold"><?= esc($rk['pihak_terkait'] ?: '-') ?></td>
                            <td class="text-slate-600"><?= esc($rk['keterangan']) ?></td>
                            <td class="text-right font-mono font-bold whitespace-nowrap"><?= rp($rk['nominal']) ?></td>
                            <td class="text-center whitespace-nowrap">
                                <?php if (! empty($rk['bukti_nota'])): ?>
                                    <a href="<?= site_url('files/nota/' . rawurlencode($rk['bukti_nota'])) ?>" target="_blank" class="erp-badge bg-sky-50 text-sky-700 border border-sky-200">Lihat</a>
                                    <button type="button" onclick='bukaModalNota("kas", <?= (int) $rk["id"] ?>, <?= json_encode($rk["keterangan"]) ?>)' class="text-[10px] text-slate-500 hover:text-sky-700 font-bold ml-1">✎</button>
                                <?php else: ?>
                                    <button type="button" onclick='bukaModalNota("kas", <?= (int) $rk["id"] ?>, <?= json_encode($rk["keterangan"]) ?>)' class="erp-badge bg-amber-50 text-amber-800 border border-amber-200">+ Nota</button>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
                                <form method="POST" action="<?= site_url('laporan/keuangan/hapus/' . (int) $rk['id']) ?>" onsubmit="return confirm('Hapus catatan buku kas ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[10px]">Hapus</button>
                                </form>
                                <?php else: ?>
                                    <span class="text-slate-300">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Upload Nota Susulan -->
<div id="modal-upload-nota" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-sm overflow-hidden">
        <div class="erp-card-header">
            <h3 class="text-xs font-bold text-slate-900">Upload / Ganti Bukti Nota Susulan</h3>
            <button type="button" onclick="tutupModalNota()" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
        </div>
        <form method="POST" action="<?= site_url('laporan/upload-nota') ?>" enctype="multipart/form-data" class="p-4 space-y-3">
            <?= csrf_field() ?>
            <input type="hidden" name="jenis_tabel" id="nota_jenis_tabel">
            <input type="hidden" name="id_row_nota" id="nota_id_row">
            <div class="p-2 rounded bg-slate-50 border border-slate-200 text-[11px] text-slate-700">
                <span class="text-[9.5px] uppercase font-bold text-slate-400 block">Transaksi:</span>
                <strong id="nota_label_ket">-</strong>
            </div>
            <div>
                <label class="erp-label">Pilih File Nota (JPG/PNG/WEBP/PDF, Maks 5MB)</label>
                <input type="file" name="file_nota_susulan" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="block w-full text-[11px] text-slate-700">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="tutupModalNota()" class="erp-btn erp-btn-ghost">Batal</button>
                <button type="submit" class="erp-btn erp-btn-primary">Unggah Nota</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function bukaModalNota(jenis, idRow, ket) {
    document.getElementById('nota_jenis_tabel').value = jenis;
    document.getElementById('nota_id_row').value = idRow;
    document.getElementById('nota_label_ket').textContent = ket || '-';
    const m = document.getElementById('modal-upload-nota');
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function tutupModalNota() {
    const m = document.getElementById('modal-upload-nota');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
</script>
<?= $this->endSection() ?>

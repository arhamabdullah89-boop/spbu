<?= $this->extend('layouts/admin') ?>

<?= $this->section('head') ?>
<style>@page { size: A4 landscape; margin: 8mm; }</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Screen-Only Filter Toolbar -->
<div class="no-print erp-card p-3 space-y-2.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-sm font-extrabold text-slate-900">Konsolidasi Pajak &amp; Keuangan Badan Usaha (PT. Suma Migas Mandiri)</h1>
            <p class="text-[10.5px] text-slate-500">Gabungan Multi-SPBU: <strong class="text-slate-800"><?= esc($unitNamesText) ?></strong></p>
        </div>
        <button type="button" onclick="window.print()" class="erp-btn erp-btn-primary">Cetak Konsolidasi PT (PDF)</button>
    </div>

    <form method="GET" action="<?= site_url('laporan/konsolidasi') ?>" class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100">
        <input type="date" name="tgl_mulai" value="<?= esc($tglMulai) ?>" class="erp-input w-32">
        <span class="text-[10px] text-slate-400">s/d</span>
        <input type="date" name="tgl_selesai" value="<?= esc($tglSelesai) ?>" class="erp-input w-32">
        <button type="submit" class="erp-btn erp-btn-emerald">Filter</button>
        <div class="flex flex-wrap items-center gap-1 ml-auto">
            <a href="<?= site_url('laporan/konsolidasi?tgl_mulai=' . date('Y-m-01') . '&tgl_selesai=' . date('Y-m-t')) ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">Bulan Ini</a>
            <a href="<?= site_url('laporan/konsolidasi?tgl_mulai=' . $prevMonth['start'] . '&tgl_selesai=' . $prevMonth['end']) ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">Bulan Lalu</a>
            <a href="<?= site_url('laporan/konsolidasi?tgl_mulai=' . date('Y-01-01') . '&tgl_selesai=' . date('Y-12-31')) ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">Konsolidasi 1 Tahun (<?= date('Y') ?>)</a>
        </div>
    </form>
</div>

<!-- 4 Executive PT KPI Cards (Screen-Only) -->
<div class="no-print grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-2.5">
    <div class="erp-card p-3 border-l-[3px] border-l-purple-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total PPh Pasal 22 Gabungan</span>
        <p class="text-base font-extrabold font-mono text-purple-700 mt-0.5"><?= rp($totPajakPt['pph22']) ?></p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-sky-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total PPN Gabungan</span>
        <p class="text-base font-extrabold font-mono text-sky-700 mt-0.5"><?= rp($totPajakPt['ppn']) ?></p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-amber-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total PBBKB Gabungan</span>
        <p class="text-base font-extrabold font-mono text-amber-700 mt-0.5"><?= rp($totPajakPt['pbbkb']) ?></p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-emerald-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total Omzet Penjualan PT</span>
        <p class="text-base font-extrabold font-mono text-emerald-700 mt-0.5"><?= rp($totLabaPt['omzet']) ?></p>
        <p class="text-[10px] text-slate-400">Dasar penghitungan omzet SPT Badan</p>
    </div>
</div>

<!-- Printable Consolidated Report -->
<div class="erp-card p-5 bg-white space-y-5">
    <div class="text-center">
        <img src="<?= base_url('assets/img/logo_suma_putih.png') ?>" alt="PT. Suma Migas Mandiri" class="logo-print-dark h-8 mx-auto object-contain mb-1">
        <p class="text-[10px] font-bold uppercase text-slate-600">Konsolidasi Seluruh Cabang: <?= esc($unitNamesText) ?></p>
        <div class="h-1 w-full bg-gradient-to-r from-rose-600 via-sky-600 to-emerald-600 my-2 rounded-full"></div>
        <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-900">LAPORAN KONSOLIDASI PAJAK &amp; LABA RUGI BADAN USAHA (PT)</h2>
        <p class="text-[10.5px] text-slate-500">Periode: <strong class="font-mono text-slate-800"><?= esc(tgl_id($tglMulai)) ?> s/d <?= esc(tgl_id($tglSelesai)) ?></strong> &bull; Dicetak: <?= date('d/m/Y H:i') ?> WITA</p>
    </div>

    <!-- Table I: Tax by SPBU Unit -->
    <div>
        <h3 class="text-[11px] font-extrabold uppercase text-slate-800 mb-1.5">I. Rekapitulasi Pajak Penebusan BBM Per Unit SPBU</h3>
        <div class="overflow-x-auto">
            <table class="erp-table border border-slate-300">
                <thead>
                    <tr>
                        <th class="border border-slate-300 text-left">Unit / Cabang SPBU</th>
                        <th class="border border-slate-300 text-center">Jml SO</th>
                        <th class="border border-slate-300 text-right">Volume Tebus (L)</th>
                        <th class="border border-slate-300 text-right">Harga Dasar (DPP)</th>
                        <th class="border border-slate-300 text-right">PPN (Rp)</th>
                        <th class="border border-slate-300 text-right">PBBKB (Rp)</th>
                        <th class="border border-slate-300 text-right bg-purple-50 text-purple-900">PPh Pasal 22 (Rp)</th>
                        <th class="border border-slate-300 text-right bg-emerald-50 text-emerald-900">Total Tebusan SO</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rekapPajakUnit as $ru): ?>
                    <tr>
                        <td class="border border-slate-300 font-bold"><?= esc($ru['nama']) ?> <span class="text-[10px] font-mono text-slate-400">(<?= esc($ru['kode']) ?>)</span></td>
                        <td class="border border-slate-300 text-center font-mono"><?= (int) $ru['jml_so'] ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= num($ru['vol_liter']) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= rp($ru['dpp']) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= rp($ru['ppn']) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= rp($ru['pbbkb']) ?></td>
                        <td class="border border-slate-300 text-right font-mono font-bold text-purple-800"><?= rp($ru['pph22']) ?></td>
                        <td class="border border-slate-300 text-right font-mono font-bold text-emerald-800"><?= rp($ru['total_bayar']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-900 text-white">
                    <tr>
                        <td class="border border-slate-700 uppercase text-[10px]">TOTAL KONSOLIDASI BADAN USAHA (PT)</td>
                        <td class="border border-slate-700 text-center font-mono"><?= (int) $totPajakPt['jml_so'] ?></td>
                        <td class="border border-slate-700 text-right font-mono"><?= num($totPajakPt['liter']) ?></td>
                        <td class="border border-slate-700 text-right font-mono"><?= rp($totPajakPt['dpp']) ?></td>
                        <td class="border border-slate-700 text-right font-mono"><?= rp($totPajakPt['ppn']) ?></td>
                        <td class="border border-slate-700 text-right font-mono"><?= rp($totPajakPt['pbbkb']) ?></td>
                        <td class="border border-slate-700 text-right font-mono text-purple-300"><?= rp($totPajakPt['pph22']) ?></td>
                        <td class="border border-slate-700 text-right font-mono text-emerald-300"><?= rp($totPajakPt['bayar']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Table II: Consolidated Tax by Fuel Product -->
    <div>
        <h3 class="text-[11px] font-extrabold uppercase text-slate-800 mb-1.5">II. Rekapitulasi Pajak Gabungan Berdasarkan Produk BBM</h3>
        <div class="overflow-x-auto">
            <table class="erp-table border border-slate-300">
                <thead>
                    <tr>
                        <th class="border border-slate-300 text-left">Produk BBM</th>
                        <th class="border border-slate-300 text-center">Total SO</th>
                        <th class="border border-slate-300 text-right">Volume Gabungan (L)</th>
                        <th class="border border-slate-300 text-right">DPP Gabungan</th>
                        <th class="border border-slate-300 text-right">PPN Gabungan</th>
                        <th class="border border-slate-300 text-right">PBBKB Gabungan</th>
                        <th class="border border-slate-300 text-right bg-purple-50 text-purple-900">PPh 22 Gabungan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pajakPerProduk)): ?>
                        <tr><td colspan="7" class="border border-slate-300 text-center text-slate-400 py-4">Tidak ada transaksi SO pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pajakPerProduk as $pp): ?>
                        <tr>
                            <td class="border border-slate-300 font-bold"><?= esc($pp['nama_produk']) ?></td>
                            <td class="border border-slate-300 text-center font-mono"><?= (int) $pp['jml_so'] ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= num($pp['vol_liter']) ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= rp($pp['dpp']) ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= rp($pp['ppn']) ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= rp($pp['pbbkb']) ?></td>
                            <td class="border border-slate-300 text-right font-mono font-bold text-purple-800"><?= rp($pp['pph22']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="bg-slate-100">
                    <tr>
                        <td class="border border-slate-300 uppercase text-[10px]">TOTAL GABUNGAN PRODUK</td>
                        <td class="border border-slate-300 text-center font-mono"><?= (int) $totPajakPt['jml_so'] ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= num($totPajakPt['liter']) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= rp($totPajakPt['dpp']) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= rp($totPajakPt['ppn']) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= rp($totPajakPt['pbbkb']) ?></td>
                        <td class="border border-slate-300 text-right font-mono text-purple-800"><?= rp($totPajakPt['pph22']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Table III: P&L per Unit -->
    <div>
        <h3 class="text-[11px] font-extrabold uppercase text-slate-800 mb-1.5">III. Ikhtisar Laba Kotor &amp; Laba Bersih Operasional Per Unit</h3>
        <div class="overflow-x-auto">
            <table class="erp-table border border-slate-300">
                <thead>
                    <tr>
                        <th class="border border-slate-300 text-left">Unit SPBU</th>
                        <th class="border border-slate-300 text-right">Volume Terjual (L)</th>
                        <th class="border border-slate-300 text-right">Omzet Penjualan Nozzle</th>
                        <th class="border border-slate-300 text-right">Laba Kotor (Margin)</th>
                        <th class="border border-slate-300 text-right">Biaya Shift, Gaji, BPJS &amp; Bank</th>
                        <th class="border border-slate-300 text-right bg-emerald-50 text-emerald-900">Laba Bersih Usaha (SPT)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rekapLabaUnit as $lu): ?>
                    <tr>
                        <td class="border border-slate-300 font-bold"><?= esc($lu['nama']) ?> <span class="text-[10px] font-mono text-slate-400">(<?= esc($lu['kode']) ?>)</span></td>
                        <td class="border border-slate-300 text-right font-mono"><?= num($lu['vol_jual'], 2) ?></td>
                        <td class="border border-slate-300 text-right font-mono font-semibold"><?= rp($lu['omzet']) ?></td>
                        <td class="border border-slate-300 text-right font-mono text-sky-700 font-semibold"><?= rp($lu['margin']) ?></td>
                        <td class="border border-slate-300 text-right font-mono text-rose-700"><?= rp($lu['biaya']) ?></td>
                        <td class="border border-slate-300 text-right font-mono font-extrabold <?= $lu['laba'] >= 0 ? 'text-emerald-700' : 'text-rose-700' ?>"><?= rp($lu['laba']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-900 text-white">
                    <tr>
                        <td class="border border-slate-700 uppercase text-[10px]">TOTAL KONSOLIDASI PERUSAHAAN</td>
                        <td class="border border-slate-700 text-right font-mono text-sky-300"><?= num($totLabaPt['vol_jual'], 2) ?> L</td>
                        <td class="border border-slate-700 text-right font-mono"><?= rp($totLabaPt['omzet']) ?></td>
                        <td class="border border-slate-700 text-right font-mono text-sky-300"><?= rp($totLabaPt['margin']) ?></td>
                        <td class="border border-slate-700 text-right font-mono text-rose-300"><?= rp($totLabaPt['biaya']) ?></td>
                        <td class="border border-slate-700 text-right font-mono text-emerald-300"><?= rp($totLabaPt['laba']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Table IV: SPT Badan Expense Breakdown -->
    <div>
        <h3 class="text-[11px] font-extrabold uppercase text-slate-800 mb-1.5">IV. Rincian Beban Usaha &amp; Pos Lampiran SPT Tahunan Badan (Gabungan PT)</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 print:grid-cols-2 gap-3">
            <table class="erp-table border border-slate-300">
                <thead>
                    <tr>
                        <th class="border border-slate-300 text-left">Komponen Beban Pengurang Laba SPT</th>
                        <th class="border border-slate-300 text-right">Jumlah (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td class="border border-slate-300">1. Biaya Pengeluaran Kas Shift</td><td class="border border-slate-300 text-right font-mono"><?= rp($totSptPt['shift']) ?></td></tr>
                    <tr><td class="border border-slate-300">2. Beban Gaji Karyawan &amp; Operator</td><td class="border border-slate-300 text-right font-mono"><?= rp($totSptPt['gaji_karyawan']) ?></td></tr>
                    <tr><td class="border border-slate-300">3. Beban Gaji Direksi / Manager</td><td class="border border-slate-300 text-right font-mono"><?= rp($totSptPt['gaji_direksi']) ?></td></tr>
                    <tr><td class="border border-slate-300">4. Iuran BPJS Kesehatan (Porsi Perusahaan)</td><td class="border border-slate-300 text-right font-mono"><?= rp($totSptPt['bpjs_kes']) ?></td></tr>
                    <tr><td class="border border-slate-300">5. Iuran BPJS Ketenagakerjaan (Porsi Perusahaan)</td><td class="border border-slate-300 text-right font-mono"><?= rp($totSptPt['bpjs_tk']) ?></td></tr>
                    <tr><td class="border border-slate-300">6. Biaya Operasional Kantor (Listrik/Internet/Servis)</td><td class="border border-slate-300 text-right font-mono"><?= rp($totSptPt['biaya_op']) ?></td></tr>
                    <tr><td class="border border-slate-300">7. Beban Bunga &amp; Biaya Admin Kredit Bank</td><td class="border border-slate-300 text-right font-mono"><?= rp($totSptPt['bunga_bank']) ?></td></tr>
                </tbody>
                <tfoot class="bg-slate-900 text-white">
                    <tr>
                        <td class="border border-slate-700 uppercase text-[10px]">TOTAL BEBAN USAHA (DASAR SPT)</td>
                        <td class="border border-slate-700 text-right font-mono text-rose-300"><?= rp($totLabaPt['biaya']) ?></td>
                    </tr>
                </tfoot>
            </table>

            <table class="erp-table border border-slate-300 h-fit">
                <thead>
                    <tr>
                        <th class="border border-slate-300 text-left">Pos Non-Beban &amp; Kredit Pajak (Info Lampiran SPT)</th>
                        <th class="border border-slate-300 text-right">Jumlah (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td class="border border-slate-300">Angsuran Pokok Kredit Bank <span class="text-[9.5px] text-slate-400">(mengurangi utang, bkn beban)</span></td><td class="border border-slate-300 text-right font-mono text-cyan-800 font-semibold"><?= rp($totSptPt['angsuran_pokok']) ?></td></tr>
                    <tr><td class="border border-slate-300">Pembagian Dividen / Prive <span class="text-[9.5px] text-slate-400">(mengurangi ekuitas, bkn beban)</span></td><td class="border border-slate-300 text-right font-mono text-pink-800 font-semibold"><?= rp($totSptPt['dividen']) ?></td></tr>
                    <tr><td class="border border-slate-300">Kredit Pajak PPh Pasal 22 (Tebusan Pertamina)</td><td class="border border-slate-300 text-right font-mono text-purple-800 font-bold"><?= rp($totPajakPt['pph22']) ?></td></tr>
                    <tr class="bg-emerald-50"><td class="border border-slate-300 font-extrabold text-emerald-900">Laba Bersih Sebelum Pajak (Margin − Total Beban SPT)</td><td class="border border-slate-300 text-right font-mono font-extrabold text-emerald-800"><?= rp($totLabaPt['laba']) ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

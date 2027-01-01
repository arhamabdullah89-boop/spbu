<?= $this->extend('layouts/admin') ?>

<?= $this->section('head') ?>
<style>@page { size: A4 landscape; margin: 8mm; }</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Screen-Only Filter Toolbar -->
<div class="no-print erp-card p-3 space-y-2.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-sm font-extrabold text-slate-900">Laporan Pajak Unit SPBU (PPh 22, PPN &amp; PBBKB)</h1>
            <p class="text-[10.5px] text-slate-500">Rekapitulasi pajak penebusan BBM Pertamina pada unit <strong class="text-slate-800"><?= esc($spbuLengkap) ?></strong>.</p>
        </div>
        <button type="button" onclick="window.print()" class="erp-btn erp-btn-primary">Cetak Laporan Pajak (PDF)</button>
    </div>

    <form method="GET" action="<?= site_url('laporan/pajak') ?>" class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100">
        <input type="date" name="tgl_mulai" value="<?= esc($tglMulai) ?>" class="erp-input w-32">
        <span class="text-[10px] text-slate-400">s/d</span>
        <input type="date" name="tgl_selesai" value="<?= esc($tglSelesai) ?>" class="erp-input w-32">
        <button type="submit" class="erp-btn erp-btn-emerald">Filter</button>
        <div class="flex flex-wrap items-center gap-1 ml-auto">
            <a href="<?= site_url('laporan/pajak?tgl_mulai=' . date('Y-m-01') . '&tgl_selesai=' . date('Y-m-t')) ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">Bulan Ini</a>
            <a href="<?= site_url('laporan/pajak?tgl_mulai=' . $prevMonth['start'] . '&tgl_selesai=' . $prevMonth['end']) ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">Bulan Lalu</a>
            <a href="<?= site_url('laporan/pajak?tgl_mulai=' . date('Y-01-01') . '&tgl_selesai=' . date('Y-12-31')) ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">1 Tahun (<?= date('Y') ?>)</a>
            <a href="<?= site_url('laporan/pajak?tgl_mulai=' . (date('Y') - 1) . '-01-01&tgl_selesai=' . (date('Y') - 1) . '-12-31') ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">Tahun Lalu</a>
        </div>
    </form>
</div>

<!-- 4 Screen KPI Cards (hidden on print so letterhead sits cleanly on top) -->
<div class="no-print grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-2.5">
    <div class="erp-card p-3 border-l-[3px] border-l-purple-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total PPh Pasal 22</span>
        <p class="text-base font-extrabold font-mono text-purple-700 mt-0.5"><?= rp($tot['pph22']) ?></p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-sky-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total PPN Tebusan</span>
        <p class="text-base font-extrabold font-mono text-sky-700 mt-0.5"><?= rp($tot['ppn']) ?></p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-amber-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total PBBKB Daerah</span>
        <p class="text-base font-extrabold font-mono text-amber-700 mt-0.5"><?= rp($tot['pbbkb']) ?></p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-emerald-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Akumulasi Seluruh Pajak</span>
        <p class="text-base font-extrabold font-mono text-emerald-700 mt-0.5"><?= rp($akumulasiPajak) ?></p>
        <p class="text-[10px] text-slate-500 font-mono">Total DPP: <?= rp($tot['dpp']) ?></p>
    </div>
</div>

<!-- Printable Tax Sheet -->
<div class="erp-card p-5 bg-white space-y-4">
    <div class="text-center">
        <img src="<?= base_url('assets/img/logo_suma_putih.png') ?>" alt="PT. Suma Migas Mandiri" class="logo-print-dark h-8 mx-auto object-contain mb-1">
        <p class="text-[10px] font-bold uppercase text-slate-600">Unit Operasional: <?= esc($spbuLengkap) ?></p>
        <div class="h-1 w-full bg-gradient-to-r from-rose-600 via-sky-600 to-emerald-600 my-2 rounded-full"></div>
        <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-900">REKAPITULASI PAJAK PENEBUSAN BBM SPBU (PPH 22, PPN &amp; PBBKB)</h2>
        <p class="text-[10.5px] text-slate-500">Periode: <strong class="font-mono text-slate-800"><?= esc(tgl_id($tglMulai)) ?> s/d <?= esc(tgl_id($tglSelesai)) ?></strong> &bull; Dicetak: <?= date('d/m/Y H:i') ?> WITA</p>
    </div>

    <!-- Table I: By Fuel Product -->
    <div>
        <h3 class="text-[11px] font-extrabold uppercase text-slate-800 mb-1.5">I. Ringkasan Pajak Berdasarkan Jenis Produk BBM</h3>
        <div class="overflow-x-auto">
            <table class="erp-table border border-slate-300">
                <thead>
                    <tr>
                        <th class="border border-slate-300 text-left">Produk BBM</th>
                        <th class="border border-slate-300 text-center">Frekuensi SO</th>
                        <th class="border border-slate-300 text-right">Volume (Liter)</th>
                        <th class="border border-slate-300 text-right">Harga Pokok (DPP)</th>
                        <th class="border border-slate-300 text-right">PPN</th>
                        <th class="border border-slate-300 text-right">PBBKB</th>
                        <th class="border border-slate-300 text-right bg-purple-50 text-purple-900">PPh Pasal 22</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($perProduk)): ?>
                        <tr><td colspan="7" class="border border-slate-300 text-center text-slate-400 py-4">Tidak ada transaksi SO pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($perProduk as $pp): ?>
                        <tr>
                            <td class="border border-slate-300 font-bold text-slate-900"><?= esc($pp['nama_produk']) ?></td>
                            <td class="border border-slate-300 text-center font-mono"><?= (int) $pp['jml_so'] ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= num($pp['vol_liter']) ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= rp($pp['sum_dpp']) ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= rp($pp['sum_ppn']) ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= rp($pp['sum_pbbkb']) ?></td>
                            <td class="border border-slate-300 text-right font-mono font-bold text-purple-800"><?= rp($pp['sum_pph22']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="bg-slate-100">
                    <tr>
                        <td class="border border-slate-300 uppercase text-[10px]">TOTAL PER PRODUK</td>
                        <td class="border border-slate-300 text-center font-mono"><?= count($fakturRows) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= num($tot['liter']) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= rp($tot['dpp']) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= rp($tot['ppn']) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= rp($tot['pbbkb']) ?></td>
                        <td class="border border-slate-300 text-right font-mono text-purple-800"><?= rp($tot['pph22']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Table II: Per SO Invoice -->
    <div>
        <h3 class="text-[11px] font-extrabold uppercase text-slate-800 mb-1.5">II. Rincian Per Faktur Penebusan / Sales Order (SO)</h3>
        <div class="overflow-x-auto">
            <table class="erp-table border border-slate-300">
                <thead>
                    <tr>
                        <th class="border border-slate-300 text-center">No</th>
                        <th class="border border-slate-300 text-left">Tanggal</th>
                        <th class="border border-slate-300 text-left">Nomor SO</th>
                        <th class="border border-slate-300 text-left">Produk</th>
                        <th class="border border-slate-300 text-right">Volume (L)</th>
                        <th class="border border-slate-300 text-right">DPP (Rp)</th>
                        <th class="border border-slate-300 text-right">PPN (Rp)</th>
                        <th class="border border-slate-300 text-right">PBBKB (Rp)</th>
                        <th class="border border-slate-300 text-right bg-purple-50 text-purple-900">PPh 22 (Rp)</th>
                        <th class="border border-slate-300 text-right bg-emerald-50 text-emerald-900">Total Bayar VA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fakturRows)): ?>
                        <tr><td colspan="10" class="border border-slate-300 text-center text-slate-400 py-4">Tidak ada faktur penebusan SO pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($fakturRows as $i => $fr): ?>
                        <tr>
                            <td class="border border-slate-300 text-center font-mono"><?= $i + 1 ?></td>
                            <td class="border border-slate-300 font-mono whitespace-nowrap"><?= esc(tgl_id($fr['tanggal_tebus'])) ?></td>
                            <td class="border border-slate-300 font-mono font-bold"><?= esc($fr['nomor_so']) ?></td>
                            <td class="border border-slate-300 font-semibold"><?= esc($fr['nama_produk']) ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= num($fr['volume_liter']) ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= rp($fr['harga_dpp']) ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= rp($fr['ppn']) ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= rp($fr['pbbkb']) ?></td>
                            <td class="border border-slate-300 text-right font-mono text-purple-800 font-semibold"><?= rp($fr['pph22']) ?></td>
                            <td class="border border-slate-300 text-right font-mono font-bold text-emerald-800"><?= rp($fr['total_bayar']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="bg-slate-900 text-white">
                    <tr>
                        <td colspan="4" class="border border-slate-700 text-right uppercase text-[10px]">TOTAL PAJAK UNIT INI:</td>
                        <td class="border border-slate-700 text-right font-mono"><?= num($tot['liter']) ?></td>
                        <td class="border border-slate-700 text-right font-mono"><?= rp($tot['dpp']) ?></td>
                        <td class="border border-slate-700 text-right font-mono"><?= rp($tot['ppn']) ?></td>
                        <td class="border border-slate-700 text-right font-mono"><?= rp($tot['pbbkb']) ?></td>
                        <td class="border border-slate-700 text-right font-mono text-purple-300"><?= rp($tot['pph22']) ?></td>
                        <td class="border border-slate-700 text-right font-mono text-emerald-300"><?= rp($tot['bayar']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/print') ?>

<?= $this->section('toolbar') ?>
<div class="no-print max-w-[1180px] mx-auto mb-3 bg-white border border-slate-300 rounded-lg p-3 shadow-sm flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-2">
        <a href="<?= site_url('logistik/pembelian') ?>" class="erp-btn erp-btn-ghost">← Kembali ke SO</a>
        <a href="<?= site_url('dashboard') ?>" class="erp-btn erp-btn-ghost">Dashboard</a>
        <button type="button" onclick="window.print()" class="erp-btn erp-btn-primary">Cetak / Simpan PDF</button>
    </div>
    <form method="GET" action="<?= site_url('logistik/cetak-so-pajak') ?>" class="flex flex-wrap items-center gap-1.5">
        <input type="date" name="tgl_mulai" value="<?= esc($tglMulai) ?>" class="erp-input w-32">
        <span class="text-[10px] text-slate-400">s/d</span>
        <input type="date" name="tgl_selesai" value="<?= esc($tglSelesai) ?>" class="erp-input w-32">
        <button type="submit" class="erp-btn erp-btn-emerald">Filter</button>
        <a href="<?= site_url('logistik/cetak-so-pajak?tgl_mulai=' . date('Y-m-01') . '&tgl_selesai=' . date('Y-m-t')) ?>" class="erp-btn erp-btn-ghost text-[10px]">Bulan Ini</a>
        <a href="<?= site_url('logistik/cetak-so-pajak?tgl_mulai=' . date('Y-01-01') . '&tgl_selesai=' . date('Y-12-31')) ?>" class="erp-btn erp-btn-ghost text-[10px]">1 Tahun (<?= date('Y') ?>)</a>
        <a href="<?= site_url('logistik/cetak-so-pajak?tgl_mulai=' . (date('Y') - 1) . '-01-01&tgl_selesai=' . (date('Y') - 1) . '-12-31') ?>" class="erp-btn erp-btn-ghost text-[10px]">Tahun Lalu</a>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('kop_title') ?>
<h1 class="text-sm font-extrabold uppercase tracking-wide text-slate-900">REKAPITULASI PENEBUSAN SO PERTAMINA &amp; RINCIAN PAJAK</h1>
<p class="text-[10.5px] text-slate-500 mt-0.5">Periode: <strong class="font-mono text-slate-800"><?= esc(tgl_id($tglMulai)) ?> s/d <?= esc(tgl_id($tglSelesai)) ?></strong> &bull; Dicetak: <?= date('d/m/Y H:i') ?> WITA</p>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="overflow-x-auto">
    <table class="erp-table border border-slate-300">
        <thead>
            <tr>
                <th class="border border-slate-300 text-center">No</th>
                <th class="border border-slate-300 text-left">Tanggal</th>
                <th class="border border-slate-300 text-left">Nomor SO</th>
                <th class="border border-slate-300 text-left">Produk</th>
                <th class="border border-slate-300 text-right">Volume (L)</th>
                <th class="border border-slate-300 text-right">Subtotal (DPP)</th>
                <th class="border border-slate-300 text-right">PPN</th>
                <th class="border border-slate-300 text-right">PBBKB</th>
                <th class="border border-slate-300 text-right bg-purple-50 text-purple-900">PPh 22</th>
                <th class="border border-slate-300 text-right bg-amber-50 text-amber-900">Pot. Margin</th>
                <th class="border border-slate-300 text-right bg-emerald-50 text-emerald-900">Total Bayar VA</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="11" class="border border-slate-300 text-center text-slate-400 py-5">Tidak ada data penebusan SO pada periode ini.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td class="border border-slate-300 text-center font-mono"><?= $i + 1 ?></td>
                    <td class="border border-slate-300 font-mono whitespace-nowrap"><?= esc(tgl_id($r['tanggal_tebus'])) ?></td>
                    <td class="border border-slate-300 font-mono font-bold"><?= esc($r['nomor_so']) ?></td>
                    <td class="border border-slate-300 font-semibold"><?= esc($r['nama_produk']) ?></td>
                    <td class="border border-slate-300 text-right font-mono"><?= num($r['volume_liter']) ?></td>
                    <td class="border border-slate-300 text-right font-mono"><?= rp($r['harga_dpp']) ?></td>
                    <td class="border border-slate-300 text-right font-mono"><?= rp($r['ppn']) ?></td>
                    <td class="border border-slate-300 text-right font-mono"><?= rp($r['pbbkb']) ?></td>
                    <td class="border border-slate-300 text-right font-mono text-purple-800 font-semibold"><?= rp($r['pph22'] ?? 0) ?></td>
                    <td class="border border-slate-300 text-right font-mono text-amber-800"><?= rp($r['potongan_margin'] ?? 0) ?></td>
                    <td class="border border-slate-300 text-right font-mono font-bold text-emerald-800"><?= rp($r['total_bayar']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot class="bg-slate-900 text-white">
            <tr>
                <td colspan="4" class="border border-slate-700 text-right uppercase text-[10px]">TOTAL KESELURUHAN UNIT INI:</td>
                <td class="border border-slate-700 text-right font-mono"><?= num($totals['liter']) ?></td>
                <td class="border border-slate-700 text-right font-mono"><?= rp($totals['dpp']) ?></td>
                <td class="border border-slate-700 text-right font-mono"><?= rp($totals['ppn']) ?></td>
                <td class="border border-slate-700 text-right font-mono"><?= rp($totals['pbbkb']) ?></td>
                <td class="border border-slate-700 text-right font-mono text-purple-300"><?= rp($totals['pph22']) ?></td>
                <td class="border border-slate-700 text-right font-mono text-amber-300"><?= rp($totals['pot']) ?></td>
                <td class="border border-slate-700 text-right font-mono text-emerald-300"><?= rp($totals['bayar']) ?></td>
            </tr>
        </tfoot>
    </table>
</div>
<?= $this->endSection() ?>

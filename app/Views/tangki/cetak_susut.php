<?= $this->extend('layouts/print') ?>

<?= $this->section('toolbar') ?>
<div class="no-print max-w-[1180px] mx-auto mb-3 bg-white border border-slate-300 rounded-lg p-3 shadow-sm flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-2">
        <a href="<?= site_url('tangki/stok') ?>" class="erp-btn erp-btn-ghost">← Kontrol Tangki</a>
        <a href="<?= site_url('dashboard') ?>" class="erp-btn erp-btn-ghost">Dashboard</a>
        <button type="button" onclick="window.print()" class="erp-btn erp-btn-primary">Cetak / Simpan PDF</button>
    </div>
    <form method="GET" action="<?= site_url('tangki/cetak-susut') ?>" class="flex flex-wrap items-center gap-1.5">
        <input type="date" name="tgl_mulai" value="<?= esc($tglMulai) ?>" class="erp-input w-32">
        <span class="text-[10px] text-slate-400">s/d</span>
        <input type="date" name="tgl_selesai" value="<?= esc($tglSelesai) ?>" class="erp-input w-32">
        <button type="submit" class="erp-btn erp-btn-emerald">Filter</button>
        <a href="<?= site_url('tangki/cetak-susut?tgl_mulai=' . date('Y-m-01') . '&tgl_selesai=' . date('Y-m-t')) ?>" class="erp-btn erp-btn-ghost text-[10px]">Bulan Ini</a>
        <a href="<?= site_url('tangki/cetak-susut?tgl_mulai=' . date('Y-01-01') . '&tgl_selesai=' . date('Y-12-31')) ?>" class="erp-btn erp-btn-ghost text-[10px]">1 Tahun (<?= date('Y') ?>)</a>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('kop_title') ?>
<h1 class="text-sm font-extrabold uppercase tracking-wide text-slate-900">REKAPITULASI KONTROL FISIK TANGKI PENDAM &amp; ANALISIS SUSUT</h1>
<p class="text-[10.5px] text-slate-500 mt-0.5">Periode: <strong class="font-mono text-slate-800"><?= esc(tgl_id($tglMulai)) ?> s/d <?= esc(tgl_id($tglSelesai)) ?></strong> &bull; Dicetak: <?= date('d/m/Y H:i') ?> WITA</p>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="overflow-x-auto">
    <table class="erp-table border border-slate-300">
        <thead>
            <tr>
                <th class="border border-slate-300 text-center">No</th>
                <th class="border border-slate-300 text-left">Tanggal</th>
                <th class="border border-slate-300 text-left">Tangki</th>
                <th class="border border-slate-300 text-left">Produk</th>
                <th class="border border-slate-300 text-right">Stok Awal (L)</th>
                <th class="border border-slate-300 text-right">Terima LO (L)</th>
                <th class="border border-slate-300 text-right">Jual Nozzle (L)</th>
                <th class="border border-slate-300 text-right">Stok Buku (L)</th>
                <th class="border border-slate-300 text-right bg-amber-50 text-amber-900">Fisik Celup (L)</th>
                <th class="border border-slate-300 text-right">Susut (L)</th>
                <th class="border border-slate-300 text-right">% Susut</th>
                <th class="border border-slate-300 text-left">Petugas</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="12" class="border border-slate-300 text-center text-slate-400 py-5">Tidak ada data celupan tangki pada periode ini.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $i => $r): ?>
                    <?php $s = (float) $r['selisih_susut']; ?>
                <tr>
                    <td class="border border-slate-300 text-center font-mono"><?= $i + 1 ?></td>
                    <td class="border border-slate-300 font-mono whitespace-nowrap"><?= esc(tgl_id($r['tanggal'])) ?></td>
                    <td class="border border-slate-300 font-mono font-bold"><?= esc($r['kode_tangki']) ?></td>
                    <td class="border border-slate-300 font-semibold"><?= esc($r['nama_produk']) ?></td>
                    <td class="border border-slate-300 text-right font-mono"><?= num($r['stok_awal']) ?></td>
                    <td class="border border-slate-300 text-right font-mono text-emerald-700"><?= num($r['penerimaan']) ?></td>
                    <td class="border border-slate-300 text-right font-mono text-sky-700"><?= num($r['penjualan']) ?></td>
                    <td class="border border-slate-300 text-right font-mono"><?= num($r['stok_buku']) ?></td>
                    <td class="border border-slate-300 text-right font-mono font-bold bg-amber-50/70"><?= num($r['stok_fisik']) ?></td>
                    <td class="border border-slate-300 text-right font-mono font-bold <?= $s < 0 ? 'text-rose-700' : 'text-emerald-700' ?>"><?= num($s, 1) ?></td>
                    <td class="border border-slate-300 text-right font-mono <?= abs((float) $r['persen_susut']) > 0.5 ? 'text-rose-700 font-bold' : '' ?>"><?= num($r['persen_susut'], 2) ?>%</td>
                    <td class="border border-slate-300"><?= esc($r['petugas']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot class="bg-slate-900 text-white">
            <tr>
                <td colspan="5" class="border border-slate-700 text-right uppercase text-[10px]">TOTAL AKUMULASI PERIODE INI:</td>
                <td class="border border-slate-700 text-right font-mono text-emerald-300"><?= num($totTerima) ?> L</td>
                <td class="border border-slate-700 text-right font-mono text-sky-300"><?= num($totJual) ?> L</td>
                <td colspan="2" class="border border-slate-700"></td>
                <td class="border border-slate-700 text-right font-mono <?= $totSusut < 0 ? 'text-rose-300' : 'text-emerald-300' ?>"><?= num($totSusut, 1) ?> L</td>
                <td class="border border-slate-700 text-right font-mono"><?= num($avgPersenSusut, 2) ?>%</td>
                <td class="border border-slate-700"></td>
            </tr>
        </tfoot>
    </table>
</div>
<?= $this->endSection() ?>

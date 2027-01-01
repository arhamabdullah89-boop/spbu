<?= $this->extend('layouts/print') ?>

<?= $this->section('toolbar') ?>
<div class="no-print max-w-[1180px] mx-auto mb-3 bg-white border border-slate-300 rounded-lg p-3 shadow-sm flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-2">
        <a href="<?= site_url('logistik/penerimaan') ?>" class="erp-btn erp-btn-ghost">← Kembali ke LO</a>
        <a href="<?= site_url('dashboard') ?>" class="erp-btn erp-btn-ghost">Dashboard</a>
        <button type="button" onclick="window.print()" class="erp-btn erp-btn-primary">Cetak / Simpan PDF</button>
    </div>
    <form method="GET" action="<?= site_url('logistik/cetak-lo-bulanan') ?>" class="flex flex-wrap items-center gap-1.5">
        <input type="date" name="tgl_mulai" value="<?= esc($tglMulai) ?>" class="erp-input w-32">
        <span class="text-[10px] text-slate-400">s/d</span>
        <input type="date" name="tgl_selesai" value="<?= esc($tglSelesai) ?>" class="erp-input w-32">
        <button type="submit" class="erp-btn erp-btn-emerald">Filter</button>
        <a href="<?= site_url('logistik/cetak-lo-bulanan?tgl_mulai=' . date('Y-m-01') . '&tgl_selesai=' . date('Y-m-t')) ?>" class="erp-btn erp-btn-ghost text-[10px]">Bulan Ini</a>
        <a href="<?= site_url('logistik/cetak-lo-bulanan?tgl_mulai=' . date('Y-01-01') . '&tgl_selesai=' . date('Y-12-31')) ?>" class="erp-btn erp-btn-ghost text-[10px]">1 Tahun (<?= date('Y') ?>)</a>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('kop_title') ?>
<h1 class="text-sm font-extrabold uppercase tracking-wide text-slate-900">REKAPITULASI PENERIMAAN BBM (LOADING ORDER / LO)</h1>
<p class="text-[10.5px] text-slate-500 mt-0.5">Periode: <strong class="font-mono text-slate-800"><?= esc(tgl_id($tglMulai)) ?> s/d <?= esc(tgl_id($tglSelesai)) ?></strong> &bull; Dicetak: <?= date('d/m/Y H:i') ?> WITA</p>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="overflow-x-auto">
    <table class="erp-table border border-slate-300">
        <thead>
            <tr>
                <th class="border border-slate-300 text-center">No</th>
                <th class="border border-slate-300 text-left">Tanggal</th>
                <th class="border border-slate-300 text-center">Jam</th>
                <th class="border border-slate-300 text-left">Nomor SO</th>
                <th class="border border-slate-300 text-left">Nomor LO</th>
                <th class="border border-slate-300 text-left">No. Polisi</th>
                <th class="border border-slate-300 text-left">Produk</th>
                <th class="border border-slate-300 text-right">Volume (KL)</th>
                <th class="border border-slate-300 text-right">Volume (Liter)</th>
                <th class="border border-slate-300 text-left">Tangki Tujuan</th>
                <th class="border border-slate-300 text-left">Penerima</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="11" class="border border-slate-300 text-center text-slate-400 py-5">Tidak ada data penerimaan LO pada periode ini.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td class="border border-slate-300 text-center font-mono"><?= $i + 1 ?></td>
                    <td class="border border-slate-300 font-mono whitespace-nowrap"><?= esc(tgl_id($r['tanggal_terima'])) ?></td>
                    <td class="border border-slate-300 font-mono text-center whitespace-nowrap"><?= ! empty($r['jam_terima']) ? esc(substr((string) $r['jam_terima'], 0, 5)) : '-' ?></td>
                    <td class="border border-slate-300 font-mono"><?= esc($r['nomor_so']) ?></td>
                    <td class="border border-slate-300 font-mono font-bold"><?= esc($r['nomor_lo']) ?></td>
                    <td class="border border-slate-300 font-mono"><?= esc($r['nomor_polisi']) ?></td>
                    <td class="border border-slate-300 font-semibold"><?= esc($r['nama_produk']) ?></td>
                    <td class="border border-slate-300 text-right font-mono"><?= num($r['volume_kl'], 2) ?></td>
                    <td class="border border-slate-300 text-right font-mono font-bold"><?= num($r['volume_liter']) ?></td>
                    <td class="border border-slate-300 font-mono"><?= esc($r['tangki_tujuan']) ?></td>
                    <td class="border border-slate-300"><?= esc($r['penerima']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot class="bg-slate-900 text-white">
            <tr>
                <td colspan="7" class="border border-slate-700 text-right uppercase text-[10px]">TOTAL PENERIMAAN BBM UNIT INI:</td>
                <td class="border border-slate-700 text-right font-mono text-sky-300"><?= num($totKl, 2) ?> KL</td>
                <td class="border border-slate-700 text-right font-mono text-emerald-300"><?= num($totLiter) ?> L</td>
                <td colspan="2" class="border border-slate-700"></td>
            </tr>
        </tfoot>
    </table>
</div>
<?= $this->endSection() ?>

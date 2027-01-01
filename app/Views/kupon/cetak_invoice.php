<?= $this->extend('layouts/print') ?>

<?= $this->section('toolbar') ?>
<div class="no-print max-w-[1180px] mx-auto mb-3 bg-white border border-slate-300 rounded-lg p-3 shadow-sm flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-2">
        <a href="<?= site_url('kupon') ?>" class="erp-btn erp-btn-ghost">← Daftar Kupon &amp; Instansi</a>
        <button type="button" onclick="window.print()" class="erp-btn erp-btn-primary">Cetak Invoice / PDF</button>
    </div>
    <form method="GET" action="<?= site_url('kupon/cetak-invoice/' . (int) $instansi['id']) ?>" class="flex flex-wrap items-center gap-1.5">
        <input type="date" name="tgl_mulai" value="<?= esc($tglMulai) ?>" class="erp-input w-32">
        <span class="text-[10px] text-slate-400">s/d</span>
        <input type="date" name="tgl_selesai" value="<?= esc($tglSelesai) ?>" class="erp-input w-32">
        <select name="status" class="erp-select w-36">
            <option value="belum" <?= $hanyaBelum ? 'selected' : '' ?>>Hanya Belum Lunas</option>
            <option value="semua" <?= ! $hanyaBelum ? 'selected' : '' ?>>Semua (Termasuk Lunas)</option>
        </select>
        <button type="submit" class="erp-btn erp-btn-emerald">Filter</button>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('kop_title') ?>
<h1 class="text-sm font-extrabold uppercase tracking-wide text-slate-900">INVOICE / REKAPITULASI TAGIHAN KUPON BBM</h1>
<p class="text-[10.5px] text-slate-500 mt-0.5">
    Nomor: <strong class="font-mono text-slate-800"><?= esc($noInvoice) ?></strong> &bull;
    Periode: <strong class="font-mono text-slate-800"><?= esc(tgl_id($tglMulai)) ?> s/d <?= esc(tgl_id($tglSelesai)) ?></strong>
</p>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-2 gap-4 p-3 rounded-md bg-slate-50 border border-slate-200 text-[11px] mb-4">
    <div>
        <span class="text-[9.5px] uppercase font-bold text-slate-400 block">Ditagihkan Kepada:</span>
        <p class="text-xs font-extrabold text-slate-900"><?= esc($instansi['nama_instansi']) ?></p>
        <?php if (! empty($instansi['pic_nama'])): ?><p class="text-slate-600">u.p. <?= esc($instansi['pic_nama']) ?></p><?php endif; ?>
        <?php if (! empty($instansi['alamat'])): ?><p class="text-slate-500 text-[10.5px]"><?= esc($instansi['alamat']) ?></p><?php endif; ?>
        <?php if (! empty($instansi['kontak'])): ?><p class="font-mono text-slate-500 text-[10.5px]">Telp/WA: <?= esc($instansi['kontak']) ?></p><?php endif; ?>
    </div>
    <div class="text-right">
        <span class="text-[9.5px] uppercase font-bold text-slate-400 block">Status Dokumen:</span>
        <p class="font-bold text-slate-800"><?= $hanyaBelum ? 'Tagihan Kupon Belum Lunas' : 'Rekap Lengkap Kupon BBM' ?></p>
        <p class="text-[10.5px] text-slate-500 mt-1">Dicetak: <?= date('d/m/Y H:i') ?> WITA</p>
    </div>
</div>

<table class="erp-table border border-slate-300 mb-5">
    <thead>
        <tr>
            <th class="border border-slate-300 text-center w-10">No</th>
            <th class="border border-slate-300 text-left">Tanggal</th>
            <th class="border border-slate-300 text-left">Shift</th>
            <th class="border border-slate-300 text-left">No. Seri Kupon</th>
            <th class="border border-slate-300 text-left">Produk / Keterangan</th>
            <th class="border border-slate-300 text-center">Status</th>
            <th class="border border-slate-300 text-right">Nominal (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="7" class="border border-slate-300 text-center text-slate-400 py-5">Tidak ada transaksi kupon BBM pada periode &amp; filter ini.</td></tr>
        <?php else: ?>
            <?php foreach ($rows as $i => $r): ?>
            <tr>
                <td class="border border-slate-300 text-center font-mono"><?= $i + 1 ?></td>
                <td class="border border-slate-300 font-mono whitespace-nowrap"><?= esc(tgl_id($r['tanggal'])) ?></td>
                <td class="border border-slate-300"><?= esc($r['shift']) ?></td>
                <td class="border border-slate-300 font-mono font-bold"><?= esc($r['nomor_referensi']) ?></td>
                <td class="border border-slate-300">
                    <?= esc($r['nama_produk'] ?: 'BBM') ?>
                    <?php if (! empty($r['keterangan'])): ?> — <span class="text-slate-600"><?= esc($r['keterangan']) ?></span><?php endif; ?>
                </td>
                <td class="border border-slate-300 text-center font-bold <?= $r['status_lunas'] === 'belum' ? 'text-rose-700' : 'text-emerald-700' ?>">
                    <?= $r['status_lunas'] === 'belum' ? 'Belum Lunas' : 'Lunas' ?>
                </td>
                <td class="border border-slate-300 text-right font-mono font-bold"><?= rp($r['nominal']) ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
    <tfoot class="bg-slate-900 text-white">
        <?php if (! $hanyaBelum && $totalLunas > 0): ?>
        <tr class="bg-slate-200 text-slate-900">
            <td colspan="6" class="border border-slate-300 text-right uppercase text-[10px]">SUDAH DILUNASI:</td>
            <td class="border border-slate-300 text-right font-mono text-emerald-800"><?= rp($totalLunas) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
            <td colspan="6" class="border border-slate-700 text-right uppercase text-[10px]">TOTAL TAGIHAN YANG HARUS DIBAYAR:</td>
            <td class="border border-slate-700 text-right font-mono text-amber-300 text-sm"><?= rp($totalTagihan) ?></td>
        </tr>
    </tfoot>
</table>

<div class="grid grid-cols-2 gap-8 pt-4 text-center text-[10.5px]">
    <div>
        <p class="text-slate-600">Diterima Oleh,</p>
        <p class="font-bold">Bendahara / Perwakilan <?= esc($instansi['nama_instansi']) ?></p>
        <div class="h-14"></div>
        <p class="font-bold underline">( <?= esc($instansi['pic_nama'] ?: '.................................') ?> )</p>
    </div>
    <div>
        <p class="text-slate-600">Hormat Kami,</p>
        <p class="font-bold">Admin / Manager <?= esc($spbuNama) ?></p>
        <div class="h-14"></div>
        <p class="font-bold underline">( ................................. )</p>
    </div>
</div>
<?= $this->endSection() ?>

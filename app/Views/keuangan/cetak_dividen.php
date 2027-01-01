<?= $this->extend('layouts/print') ?>

<?= $this->section('toolbar') ?>
<div class="no-print max-w-[1180px] mx-auto mb-3 bg-white border border-slate-300 rounded-lg p-3 shadow-sm flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-2">
        <a href="<?= site_url('keuangan/saham') ?>" class="erp-btn erp-btn-ghost">← Master Saham</a>
        <a href="<?= site_url('dashboard') ?>" class="erp-btn erp-btn-ghost">Dashboard</a>
        <button type="button" onclick="window.print()" class="erp-btn erp-btn-primary">Cetak / Simpan PDF</button>
    </div>
    <div class="flex flex-wrap items-center gap-1.5">
        <form method="GET" action="<?= site_url('keuangan/cetak-dividen') ?>" class="flex items-center gap-1.5">
            <input type="hidden" name="mode" value="bulan">
            <input type="month" name="bulan" value="<?= esc($bulanAktif) ?>" onchange="this.form.submit()" class="erp-input w-36">
        </form>
        <a href="<?= site_url('keuangan/cetak-dividen?mode=bulan&bulan=' . date('Y-m')) ?>" class="erp-btn <?= $mode === 'bulan' ? 'erp-btn-emerald' : 'erp-btn-ghost' ?> text-[10px]">Bulan Ini</a>
        <a href="<?= site_url('keuangan/cetak-dividen?mode=tahun&tahun=' . date('Y')) ?>" class="erp-btn <?= ($mode === 'tahun' && $tahunAktif === date('Y')) ? 'erp-btn-emerald' : 'erp-btn-ghost' ?> text-[10px]">1 Tahun (<?= date('Y') ?>)</a>
        <a href="<?= site_url('keuangan/cetak-dividen?mode=tahun&tahun=' . (date('Y') - 1)) ?>" class="erp-btn <?= ($mode === 'tahun' && $tahunAktif === (string) (date('Y') - 1)) ? 'erp-btn-emerald' : 'erp-btn-ghost' ?> text-[10px]">Tahun <?= date('Y') - 1 ?></a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('kop_title') ?>
<h1 class="text-sm font-extrabold uppercase tracking-wide text-slate-900">
    <?= $mode === 'tahun' ? 'REKAPITULASI PEMBAGIAN DIVIDEN 1 TAHUN PENUH' : 'BERITA ACARA &amp; REKAP PEMBAGIAN DIVIDEN BULANAN' ?>
</h1>
<p class="text-[10.5px] text-slate-500 mt-0.5">
    Periode: <strong class="font-mono text-slate-800"><?= esc($mode === 'tahun' ? 'Tahun Buku ' . $tahunAktif : bulan_id($bulanAktif)) ?></strong>
    &bull; Dicetak: <?= date('d/m/Y H:i') ?> WITA
</p>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if ($mode === 'tahun'): ?>
    <table class="erp-table border border-slate-300 mb-6">
        <thead>
            <tr>
                <th class="border border-slate-300 text-center w-10">No</th>
                <th class="border border-slate-300 text-left">Nama Pemegang Saham</th>
                <th class="border border-slate-300 text-right">Porsi Saham (%)</th>
                <th class="border border-slate-300 text-left">Rekening Bank Tujuan</th>
                <th class="border border-slate-300 text-center">Frekuensi Pencairan</th>
                <th class="border border-slate-300 text-right">Total Dividen Diterima (1 Tahun)</th>
                <th class="border border-slate-300 text-center w-36">Tanda Tangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rekapTahunan)): ?>
                <tr><td colspan="7" class="border border-slate-300 text-center text-slate-400 py-5">Belum ada data pemegang saham / dividen tahun buku <?= esc($tahunAktif) ?>.</td></tr>
            <?php else: ?>
                <?php $no = 1; foreach ($rekapTahunan as $rk): ?>
                <tr>
                    <td class="border border-slate-300 text-center font-mono"><?= $no++ ?></td>
                    <td class="border border-slate-300 font-bold"><?= esc($rk['nama']) ?></td>
                    <td class="border border-slate-300 text-right font-mono"><?= num($rk['persen'], 2) ?>%</td>
                    <td class="border border-slate-300 font-mono"><?= esc($rk['bank']) ?></td>
                    <td class="border border-slate-300 text-center font-mono"><?= (int) $rk['frekuensi'] ?> Kali</td>
                    <td class="border border-slate-300 text-right font-mono font-bold text-emerald-800"><?= rp($rk['total_diterima']) ?></td>
                    <td class="border border-slate-300 h-9"></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot class="bg-slate-900 text-white">
            <tr>
                <td colspan="5" class="border border-slate-700 text-right uppercase text-[10px]">GRAND TOTAL DIVIDEN TAHUN BUKU <?= esc($tahunAktif) ?>:</td>
                <td class="border border-slate-700 text-right font-mono text-emerald-300"><?= rp($totalDividenTahunan) ?></td>
                <td class="border border-slate-700"></td>
            </tr>
        </tfoot>
    </table>
<?php else: ?>
    <?php if (empty($listBulanan)): ?>
        <div class="p-6 text-center text-slate-400 border border-dashed border-slate-300 rounded mb-6">Tidak ada pembagian dividen tercatat pada bulan <?= esc(bulan_id($bulanAktif)) ?>.</div>
    <?php else: ?>
        <div class="space-y-4 mb-6">
            <?php foreach ($listBulanan as $dv): ?>
            <div class="border border-slate-300 rounded overflow-hidden">
                <div class="bg-slate-100 px-3 py-2 flex flex-wrap items-center justify-between gap-2 border-b border-slate-300 text-[11px]">
                    <div>
                        <strong>Tanggal Eksekusi:</strong> <span class="font-mono"><?= esc(tgl_id($dv['tanggal'])) ?></span> &bull;
                        <strong>Tahun Buku:</strong> <span class="font-mono"><?= esc($dv['tahun_buku']) ?></span> &bull;
                        <span><?= esc($dv['keterangan'] ?: 'Pembagian Dividen') ?></span>
                    </div>
                    <span class="erp-badge bg-emerald-700 text-white font-mono">Total: <?= rp($dv['total_dividen']) ?></span>
                </div>
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th class="border border-slate-300 text-center w-10">No</th>
                            <th class="border border-slate-300 text-left">Nama Pemegang Saham</th>
                            <th class="border border-slate-300 text-right">Porsi Saham (%)</th>
                            <th class="border border-slate-300 text-right">Nominal Diterima (Rp)</th>
                            <th class="border border-slate-300 text-center">Status</th>
                            <th class="border border-slate-300 text-center w-36">Tanda Tangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dv['details'] as $i => $dt): ?>
                        <tr>
                            <td class="border border-slate-300 text-center font-mono"><?= $i + 1 ?></td>
                            <td class="border border-slate-300 font-bold"><?= esc($dt['nama_pemilik']) ?></td>
                            <td class="border border-slate-300 text-right font-mono"><?= num($dt['persentase_saham'], 2) ?>%</td>
                            <td class="border border-slate-300 text-right font-mono font-bold text-emerald-800"><?= rp($dt['nominal_diterima']) ?></td>
                            <td class="border border-slate-300 text-center">
                                <?= ($dt['status_cair'] ?? 'lunas') === 'lunas' ? 'Lunas (Ditransfer)' : 'Belum Cair' ?>
                            </td>
                            <td class="border border-slate-300 h-8"></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="bg-slate-50">
                        <tr>
                            <td colspan="3" class="border border-slate-300 text-right uppercase text-[10px]">TOTAL EKSEKUSI DIVIDEN INI:</td>
                            <td class="border border-slate-300 text-right font-mono text-emerald-800"><?= rp($dv['total_dividen']) ?></td>
                            <td colspan="2" class="border border-slate-300"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <?php endforeach; ?>
            <div class="p-2.5 rounded bg-slate-900 text-white flex justify-between items-center text-xs font-bold">
                <span>TOTAL AKUMULASI DIVIDEN BULAN <?= esc(strtoupper(bulan_id($bulanAktif))) ?>:</span>
                <span class="font-mono text-emerald-300 text-sm"><?= rp($totalDividenBulan) ?></span>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- 3-Column Signature Block -->
<div class="grid grid-cols-3 gap-6 pt-4 text-center text-[10.5px]">
    <div>
        <p class="text-slate-600">Dibuat Oleh,</p>
        <p class="font-bold">Bagian Administrasi &amp; Keuangan</p>
        <div class="h-14"></div>
        <p class="font-bold underline">( ................................. )</p>
    </div>
    <div>
        <p class="text-slate-600">Diperiksa Oleh,</p>
        <p class="font-bold">Manager / Pengelola SPBU</p>
        <div class="h-14"></div>
        <p class="font-bold underline">( ................................. )</p>
    </div>
    <div>
        <p class="text-slate-600">Disetujui Oleh,</p>
        <p class="font-bold">Direktur / Perwakilan Pemegang Saham</p>
        <div class="h-14"></div>
        <p class="font-bold underline">( ................................. )</p>
    </div>
</div>
<?= $this->endSection() ?>

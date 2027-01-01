<?= $this->extend('layouts/admin') ?>

<?= $this->section('head') ?>
<style>
@page { size: A4 portrait; margin: 10mm; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Screen-Only Filter Toolbar -->
<div class="no-print erp-card p-3 space-y-2.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-sm font-extrabold text-slate-900">Buku Kecil — Berita Acara Tutup Shift</h1>
            <p class="text-[10.5px] text-slate-500">Pilih tanggal dan shift untuk mencetak berita acara setoran tunai operator.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= site_url('operasional/nozzle?tanggal=' . urlencode($tglFilter)) ?>" class="erp-btn erp-btn-ghost">← Input Nozzle</a>
            <button type="button" onclick="window.print()" class="erp-btn erp-btn-primary">Cetak Buku Kecil / PDF</button>
        </div>
    </div>

    <form method="GET" action="<?= site_url('operasional/cetak-shift') ?>" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 pt-2 border-t border-slate-100">
        <div>
            <label class="erp-label">Tanggal</label>
            <input type="date" name="tanggal" value="<?= esc($tglFilter) ?>" class="erp-input">
        </div>
        <div>
            <label class="erp-label">Shift</label>
            <select name="shift" class="erp-select">
                <?php foreach ($shiftNames as $sh): ?>
                    <option value="<?= esc($sh) ?>" <?= $sh === $shiftAktif ? 'selected' : '' ?>><?= esc($sh) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="erp-label">Nama Pengawas / Supervisor</label>
            <input type="text" name="pengawas" value="<?= esc($pengawas) ?>" placeholder="Nama pengawas shift..." class="erp-input">
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full erp-btn erp-btn-emerald">Tampilkan Laporan Shift</button>
        </div>
    </form>
</div>

<!-- Printable Formal Sheet -->
<div class="erp-card p-5 sm:p-7 max-w-4xl mx-auto bg-white">
    <!-- Corporate Letterhead -->
    <div class="text-center mb-4">
        <img src="<?= base_url('assets/img/logo_suma_putih.png') ?>" alt="PT. Suma Migas Mandiri" class="logo-print-dark h-9 mx-auto object-contain mb-1">
        <p class="text-[10.5px] font-bold text-slate-600 uppercase">Unit Operasional: <?= esc($spbuLengkap) ?></p>
        <div class="h-1 w-full bg-gradient-to-r from-rose-600 via-sky-600 to-emerald-600 my-2 rounded-full"></div>
        <h2 class="text-sm font-extrabold tracking-wide text-slate-900 uppercase">BERITA ACARA PENUTUPAN SHIFT (BUKU KECIL)</h2>
        <?php if ($shiftLock): ?>
            <span class="inline-block mt-1 erp-badge bg-rose-100 text-rose-800 border border-rose-200">TERKUNCI OLEH: <?= esc($shiftLock['dikunci_oleh']) ?> (<?= esc($shiftLock['waktu_kunci']) ?>)</span>
        <?php endif; ?>
    </div>

    <!-- 4-Col Metadata Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-4 print:grid-cols-4 gap-2 p-2.5 rounded-md bg-slate-50 border border-slate-200 text-[10.5px] mb-4">
        <div><span class="text-slate-400 block text-[9.5px] uppercase font-bold">Tanggal</span><strong class="font-mono"><?= esc(tgl_id($tglFilter)) ?></strong></div>
        <div><span class="text-slate-400 block text-[9.5px] uppercase font-bold">Shift</span><strong><?= esc($shiftAktif) ?></strong></div>
        <div><span class="text-slate-400 block text-[9.5px] uppercase font-bold">Operator</span><strong><?= esc($namaOperatorTampil) ?></strong></div>
        <div><span class="text-slate-400 block text-[9.5px] uppercase font-bold">Pengawas</span><strong><?= esc($pengawas !== '' ? $pengawas : '-') ?></strong></div>
    </div>

    <!-- Section I: Nozzle Sales -->
    <h3 class="text-[11px] font-extrabold uppercase tracking-wide text-slate-800 mb-1.5">I. Rincian Penjualan Dispenser / Nozzle</h3>
    <div class="overflow-x-auto mb-4">
        <table class="erp-table border border-slate-300">
            <thead>
                <tr>
                    <th class="border border-slate-300 text-center">No</th>
                    <th class="border border-slate-300 text-left">Nozzle</th>
                    <th class="border border-slate-300 text-left">Produk</th>
                    <th class="border border-slate-300 text-left">Operator</th>
                    <th class="border border-slate-300 text-right">Meter Awal</th>
                    <th class="border border-slate-300 text-right">Meter Akhir</th>
                    <th class="border border-slate-300 text-right">Tera (L)</th>
                    <th class="border border-slate-300 text-right">Terjual (L)</th>
                    <th class="border border-slate-300 text-right">Harga/L</th>
                    <th class="border border-slate-300 text-right">Total Rupiah</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($dataNozzle)): ?>
                    <tr><td colspan="10" class="border border-slate-300 text-center text-slate-400 py-4">Belum ada data penjualan nozzle pada tanggal &amp; shift ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($dataNozzle as $i => $r): ?>
                    <tr>
                        <td class="border border-slate-300 text-center font-mono"><?= $i + 1 ?></td>
                        <td class="border border-slate-300 font-mono font-bold"><?= esc($r['nozzle_id']) ?></td>
                        <td class="border border-slate-300"><?= esc($r['nama_produk']) ?></td>
                        <td class="border border-slate-300"><?= esc($r['operator']) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= num($r['meter_awal'], 2) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= num($r['meter_akhir'], 2) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= num($r['tera'], 2) ?></td>
                        <td class="border border-slate-300 text-right font-mono font-bold"><?= num($r['liter_terjual'], 2) ?></td>
                        <td class="border border-slate-300 text-right font-mono"><?= rp($r['harga_satuan']) ?></td>
                        <td class="border border-slate-300 text-right font-mono font-bold"><?= rp($r['total_rupiah']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot class="bg-slate-100">
                <tr>
                    <td colspan="6" class="border border-slate-300 text-right uppercase text-[10px]">TOTAL PENJUALAN SHIFT INI:</td>
                    <td class="border border-slate-300 text-right font-mono"><?= num($totalTera, 2) ?> L</td>
                    <td class="border border-slate-300 text-right font-mono"><?= num($totalLiter, 2) ?> L</td>
                    <td class="border border-slate-300 text-center">-</td>
                    <td class="border border-slate-300 text-right font-mono"><?= rp($totalOmzet) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Section II: Pengeluaran & Section III: Kupon/Non-Tunai -->
    <div class="grid grid-cols-1 md:grid-cols-2 print:grid-cols-2 gap-4 mb-4">
        <div>
            <h3 class="text-[11px] font-extrabold uppercase tracking-wide text-slate-800 mb-1.5">II. Rincian Pengeluaran Kas Shift</h3>
            <table class="erp-table border border-slate-300">
                <thead>
                    <tr>
                        <th class="border border-slate-300 text-center w-8">No</th>
                        <th class="border border-slate-300 text-left">Keperluan Pengeluaran</th>
                        <th class="border border-slate-300 text-right">Nominal (Rp)</th>
                        <th class="border border-slate-300 text-center no-print">Nota</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dataKeluar)): ?>
                        <tr><td colspan="3" class="border border-slate-300 text-center text-slate-400 py-3">Tidak ada pengeluaran kas pada shift ini.</td><td class="border border-slate-300 no-print"></td></tr>
                    <?php else: ?>
                        <?php foreach ($dataKeluar as $i => $k): ?>
                        <tr>
                            <td class="border border-slate-300 text-center font-mono"><?= $i + 1 ?></td>
                            <td class="border border-slate-300"><?= esc($k['keterangan']) ?></td>
                            <td class="border border-slate-300 text-right font-mono font-semibold text-rose-700"><?= rp($k['nominal']) ?></td>
                            <td class="border border-slate-300 text-center no-print">
                                <?php if (! empty($k['bukti_nota'])): ?>
                                    <a href="<?= site_url('files/nota/' . rawurlencode($k['bukti_nota'])) ?>" target="_blank" class="text-sky-700 font-bold hover:underline">Lihat</a>
                                <?php else: ?>
                                    <span class="text-slate-400">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="bg-slate-100">
                    <tr>
                        <td colspan="2" class="border border-slate-300 text-right uppercase text-[10px]">TOTAL PENGELUARAN:</td>
                        <td class="border border-slate-300 text-right font-mono text-rose-700"><?= rp($totalKeluar) ?></td>
                        <td class="border border-slate-300 no-print"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div>
            <h3 class="text-[11px] font-extrabold uppercase tracking-wide text-slate-800 mb-1.5">III. Rincian Kupon BBM &amp; Non-Tunai</h3>
            <table class="erp-table border border-slate-300">
                <thead>
                    <tr>
                        <th class="border border-slate-300 text-left">Metode</th>
                        <th class="border border-slate-300 text-left">Instansi / No. Ref</th>
                        <th class="border border-slate-300 text-right">Nominal (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dataNonTunai)): ?>
                        <tr><td colspan="3" class="border border-slate-300 text-center text-slate-400 py-3">Tidak ada kupon / transfer / non-tunai.</td></tr>
                    <?php else: ?>
                        <?php foreach ($dataNonTunai as $nt): ?>
                            <?php $meta = $metodeList[$nt['jenis']] ?? ['short' => $nt['jenis']]; ?>
                        <tr>
                            <td class="border border-slate-300 font-semibold whitespace-nowrap"><?= esc($meta['short']) ?></td>
                            <td class="border border-slate-300">
                                <?= esc($nt['nama_instansi'] ?: '-') ?>
                                <span class="font-mono text-[9.5px] text-slate-500 block"><?= esc($nt['nomor_referensi']) ?></span>
                            </td>
                            <td class="border border-slate-300 text-right font-mono font-semibold <?= $nt['jenis'] === 'kupon_bbm' ? 'text-amber-700' : 'text-teal-700' ?>"><?= rp($nt['nominal']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="bg-slate-100">
                    <tr>
                        <td colspan="2" class="border border-slate-300 text-right uppercase text-[10px]">TOTAL KUPON + NON-TUNAI:</td>
                        <td class="border border-slate-300 text-right font-mono text-amber-800"><?= rp($totalKupon + $totalNonTunai) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Section IV: Rekapitulasi Setoran Tunai Shift -->
    <div class="mb-6">
        <h3 class="text-[11px] font-extrabold uppercase tracking-wide text-slate-800 mb-1.5">IV. Rekapitulasi Setoran Tunai Shift</h3>
        <div class="border border-slate-300 rounded-md p-3 space-y-1.5 bg-slate-50/70">
            <div class="flex justify-between text-[11px]">
                <span class="text-slate-600">Total Penjualan Kotor (Omzet Nozzle)</span>
                <strong class="font-mono text-slate-900"><?= rp($totalOmzet) ?></strong>
            </div>
            <div class="flex justify-between text-[11px]">
                <span class="text-slate-600">(-) Pengeluaran Kas Shift</span>
                <strong class="font-mono text-rose-700"><?= rp($totalKeluar) ?></strong>
            </div>
            <div class="flex justify-between text-[11px]">
                <span class="text-slate-600">(-) Kupon BBM Instansi (Piutang)</span>
                <strong class="font-mono text-amber-700"><?= rp($totalKupon) ?></strong>
            </div>
            <div class="flex justify-between text-[11px] border-b border-slate-200 pb-2">
                <span class="text-slate-600">(-) Pembayaran Non-Tunai (Transfer / QRIS / EDC / MyPertamina)</span>
                <strong class="font-mono text-teal-700"><?= rp($totalNonTunai) ?></strong>
            </div>
            <div class="p-2.5 rounded bg-emerald-50 border border-emerald-300 flex items-center justify-between">
                <span class="text-[11px] font-extrabold text-emerald-900">(=) UANG TUNAI WAJIB SETOR (FISIK LACI)</span>
                <span class="text-base font-extrabold font-mono text-emerald-800"><?= rp($setoranBersih) ?></span>
            </div>
        </div>
    </div>

    <!-- 3-Column Signature Block -->
    <div class="grid grid-cols-3 gap-4 pt-4 text-center text-[10.5px]">
        <div>
            <p class="text-slate-600">Diserahkan Oleh,</p>
            <p class="font-bold text-slate-800">Operator</p>
            <div class="h-14"></div>
            <p class="font-bold underline">( <?= esc($namaOperatorTampil !== '-' ? $namaOperatorTampil : '.................................') ?> )</p>
        </div>
        <div>
            <p class="text-slate-600">Diperiksa Oleh,</p>
            <p class="font-bold text-slate-800">Pengawas / Supervisor</p>
            <div class="h-14"></div>
            <p class="font-bold underline">( <?= esc($pengawas !== '' ? $pengawas : '.................................') ?> )</p>
        </div>
        <div>
            <p class="text-slate-600">Diterima Oleh,</p>
            <p class="font-bold text-slate-800">Admin / Kasir Kantor</p>
            <div class="h-14"></div>
            <p class="font-bold underline">( ................................. )</p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

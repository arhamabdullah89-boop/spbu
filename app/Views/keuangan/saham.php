<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-sm font-extrabold text-slate-900">Pemilik Saham &amp; Pembagian Dividen</h1>
        <p class="text-[10.5px] text-slate-500">Kelola komposisi kepemilikan saham (maks 100%) serta eksekusi pembagian dividen yang otomatis tercatat ke Buku Kas.</p>
    </div>
    <div class="flex items-center gap-2">
        <span class="erp-badge border px-2.5 py-1 text-[10.5px] font-mono <?= abs($totalPersen - 100) < 0.01 ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'bg-amber-50 border-amber-300 text-amber-800' ?>">
            Saham Terisi: <?= num($totalPersen, 2) ?>% / 100%
        </span>
        <a href="<?= site_url('keuangan/cetak-dividen') ?>" class="erp-btn erp-btn-emerald">Cetak Rekap Dividen (PDF)</a>
    </div>
</div>

<!-- Dual Forms: Register Shareholder + Distribute Dividend -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-3">
    <div class="erp-card xl:col-span-6">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">1. Daftarkan Pemilik Saham Baru</h2>
            <span class="text-[10px] font-mono text-slate-500">Sisa porsi: <?= num(max(0, 100 - $totalPersen), 2) ?>%</span>
        </div>
        <form method="POST" action="<?= site_url('keuangan/saham/tambah') ?>" class="p-3 space-y-2.5">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div class="sm:col-span-2">
                    <label class="erp-label">Nama Pemilik Saham</label>
                    <input type="text" name="nama_pemilik" placeholder="Nama lengkap pemegang saham..." required class="erp-input">
                </div>
                <div>
                    <label class="erp-label">Porsi Saham (%)</label>
                    <input type="number" step="0.01" min="0.01" max="100" name="persentase_saham" placeholder="25.00" required class="erp-input font-mono font-bold">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div>
                    <label class="erp-label">Bank</label>
                    <input type="text" name="bank" placeholder="BRI / BCA / Mandiri" class="erp-input">
                </div>
                <div>
                    <label class="erp-label">Nomor Rekening</label>
                    <input type="text" name="nomor_rekening" placeholder="Nomor rekening..." class="erp-input font-mono">
                </div>
                <div>
                    <label class="erp-label">Kontak / HP</label>
                    <input type="text" name="kontak" placeholder="08..." class="erp-input font-mono">
                </div>
            </div>
            <button type="submit" class="w-full erp-btn erp-btn-primary">Simpan Pemilik Saham</button>
        </form>
    </div>

    <div class="erp-card xl:col-span-6">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">2. Eksekusi Pembagian Dividen &amp; Posting Kas</h2>
            <span class="erp-badge bg-pink-50 text-pink-700 border border-pink-200">AUTO BUKU KAS</span>
        </div>
        <form method="POST" action="<?= site_url('keuangan/saham/bagikan-dividen') ?>" class="p-3 space-y-2.5" onsubmit="return confirm('Eksekusi pembagian dividen ini? Sistem otomatis mencatat nominal ke Buku Kas Keuangan.');">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div>
                    <label class="erp-label">Tanggal Bagi</label>
                    <input type="date" name="tanggal_bagi" value="<?= date('Y-m-d') ?>" required class="erp-input">
                </div>
                <div>
                    <label class="erp-label">Tahun Buku</label>
                    <select name="tahun_buku" required class="erp-select font-mono">
                        <option value="<?= date('Y') ?>"><?= date('Y') ?></option>
                        <option value="<?= date('Y') - 1 ?>"><?= date('Y') - 1 ?></option>
                    </select>
                </div>
                <div>
                    <label class="erp-label">Total Dividen (Rp)</label>
                    <input type="number" step="0.01" min="1" name="total_nominal_dividen" placeholder="0" required class="erp-input font-mono font-bold text-emerald-700">
                </div>
            </div>
            <div>
                <label class="erp-label">Keterangan / Berita Acara Dividen</label>
                <input type="text" name="keterangan_dividen" placeholder="Contoh: Pembagian Dividen Laba Bulan Desember" class="erp-input">
            </div>
            <button type="submit" class="w-full erp-btn erp-btn-emerald" <?= empty($pemilikList) ? 'disabled' : '' ?>>Hitung &amp; Bagikan Dividen Sekarang</button>
        </form>
    </div>
</div>

<!-- Table 1: Komposisi Saham -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Komposisi Kepemilikan Saham Aktif</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-center w-10">No</th>
                    <th class="text-left">Nama Pemilik Saham</th>
                    <th class="text-right">Porsi Saham</th>
                    <th class="text-left">Rekening Bank Tujuan</th>
                    <th class="text-left">Kontak</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pemilikList)): ?>
                    <tr><td colspan="6" class="text-center text-slate-400 py-5">Belum ada pemilik saham terdaftar pada unit ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($pemilikList as $i => $p): ?>
                    <tr>
                        <td class="text-center font-mono text-slate-400"><?= $i + 1 ?></td>
                        <td>
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-full bg-sky-100 text-sky-800 font-bold text-[10px] flex items-center justify-center shrink-0">
                                    <?= esc(strtoupper(mb_substr($p['nama_pemilik'], 0, 1))) ?>
                                </span>
                                <span class="font-bold text-slate-800"><?= esc($p['nama_pemilik']) ?></span>
                            </div>
                        </td>
                        <td class="text-right font-mono font-extrabold text-sky-700"><?= num($p['persentase_saham'], 2) ?>%</td>
                        <td class="font-mono text-slate-600"><?= esc(trim(($p['bank'] ?? '') . ' - ' . ($p['nomor_rekening'] ?? ''), ' -') ?: '-') ?></td>
                        <td class="font-mono text-slate-600"><?= esc($p['kontak'] ?: '-') ?></td>
                        <td class="text-center">
                            <form method="POST" action="<?= site_url('keuangan/saham/hapus/' . (int) $p['id']) ?>" onsubmit="return confirm('Hapus pemilik saham ini?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[10px]">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot class="bg-slate-50">
                <tr>
                    <td colspan="2" class="text-right uppercase text-[10px]">Total Kepemilikan Saham:</td>
                    <td class="text-right font-mono text-sky-800"><?= num($totalPersen, 2) ?>%</td>
                    <td colspan="3" class="text-[10.5px] font-normal">
                        <?php if (abs($totalPersen - 100) < 0.01): ?>
                            <span class="text-emerald-700 font-semibold">✓ Komposisi saham lengkap (100%).</span>
                        <?php else: ?>
                            <span class="text-amber-700 font-semibold">⚠ Total saham belum genap 100% (kurang <?= num(max(0, 100 - $totalPersen), 2) ?>%).</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Table 2: Riwayat Dividen -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Riwayat Pembagian Dividen Terakhir</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-center w-10">No</th>
                    <th class="text-left">Tanggal</th>
                    <th class="text-center">Thn Buku</th>
                    <th class="text-right">Total Dividen</th>
                    <th class="text-left">Rincian Per Pemilik</th>
                    <th class="text-left">Keterangan</th>
                    <th class="text-left">Eksekutor</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatDividen)): ?>
                    <tr><td colspan="7" class="text-center text-slate-400 py-5">Belum ada riwayat pembagian dividen pada unit ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($riwayatDividen as $i => $d): ?>
                        <?php $dets = $detailMap[(int) $d['id']] ?? []; ?>
                    <tr>
                        <td class="text-center font-mono text-slate-400"><?= $i + 1 ?></td>
                        <td class="font-mono whitespace-nowrap"><?= esc(tgl_id($d['tanggal'])) ?></td>
                        <td class="text-center font-mono font-bold"><?= esc($d['tahun_buku']) ?></td>
                        <td class="text-right font-mono font-extrabold text-emerald-700 whitespace-nowrap"><?= rp($d['total_dividen']) ?></td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                <?php foreach ($dets as $dt): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px]">
                                        <strong><?= esc($dt['nama_pemilik']) ?></strong>
                                        (<?= num($dt['persentase_saham'], 2) ?>%):
                                        <span class="font-mono font-bold text-emerald-700"><?= rp($dt['nominal_diterima']) ?></span>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td class="text-slate-600"><?= esc($d['keterangan'] ?: '-') ?></td>
                        <td class="font-semibold text-slate-700"><?= esc($d['dibuat_oleh']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

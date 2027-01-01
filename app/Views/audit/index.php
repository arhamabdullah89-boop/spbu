<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-sm font-extrabold text-slate-900">Kontrol Kunci Shift &amp; Jejak Audit (Audit Trail)</h1>
        <p class="text-[10.5px] text-slate-500">Kunci shift yang telah disetor untuk mencegah perubahan kasir, dan pantau seluruh log aktivitas keamanan.</p>
    </div>
    <form method="GET" action="<?= site_url('audit') ?>" class="flex items-center gap-1.5">
        <label class="text-[10px] font-bold uppercase text-slate-500">Tanggal Shift:</label>
        <input type="date" name="tanggal" value="<?= esc($tglAudit) ?>" onchange="this.form.submit()" class="erp-input w-36">
    </form>
</div>

<!-- Shift Lock Cards -->
<div class="grid grid-cols-1 md:grid-cols-<?= count($shiftCards) === 2 ? '2' : '3' ?> gap-3">
    <?php foreach ($shiftCards as $sc): ?>
        <?php $locked = $sc['status'] === 'terkunci'; ?>
    <div class="erp-card p-3.5 border-t-[3px] <?= $locked ? 'border-t-rose-600 bg-rose-50/30' : 'border-t-emerald-600 bg-emerald-50/20' ?> flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xs font-extrabold text-slate-900"><?= esc($sc['shift']) ?></h2>
                <span class="text-[10px] font-mono text-slate-500"><?= esc(tgl_id($tglAudit)) ?></span>
            </div>
            <span class="erp-badge <?= $locked ? 'bg-rose-600 text-white' : 'bg-emerald-600 text-white' ?>">
                <?= $locked ? 'TERKUNCI' : 'TERBUKA' ?>
            </span>
        </div>

        <div class="space-y-1 text-[11px] bg-white p-2.5 rounded border border-slate-200">
            <div class="flex justify-between"><span class="text-slate-500">Volume Terjual</span><strong class="font-mono text-sky-700"><?= num($sc['liter'], 2) ?> L</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">Omzet Kotor</span><strong class="font-mono text-slate-900"><?= rp($sc['omzet']) ?></strong></div>
            <div class="flex justify-between"><span class="text-slate-500">Pengeluaran Shift</span><strong class="font-mono text-rose-700"><?= rp($sc['pengeluaran']) ?></strong></div>
            <div class="flex justify-between border-t border-slate-100 pt-1"><span class="font-bold text-slate-700">Net Setoran</span><strong class="font-mono text-emerald-700"><?= rp($sc['omzet'] - $sc['pengeluaran']) ?></strong></div>
        </div>

        <div class="space-y-2">
            <p class="text-[10px] text-slate-500">
                <?php if ($locked): ?>
                    Dikunci oleh: <strong class="text-slate-700"><?= esc($sc['dikunci_oleh']) ?></strong> (<?= esc($sc['waktu_kunci'] ?? '-') ?>)
                <?php else: ?>
                    Kasir masih dapat menginput transaksi pada shift ini.
                <?php endif; ?>
            </p>
            <form method="POST" action="<?= site_url('audit/ubah-status-shift') ?>" onsubmit="return confirm('Ubah status kunci <?= esc($sc['shift'], 'js') ?>?');">
                <?= csrf_field() ?>
                <input type="hidden" name="tanggal_shift" value="<?= esc($tglAudit) ?>">
                <input type="hidden" name="nama_shift" value="<?= esc($sc['shift']) ?>">
                <input type="hidden" name="aksi_status" value="<?= $locked ? 'terbuka' : 'terkunci' ?>">
                <button type="submit" class="w-full erp-btn <?= $locked ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-rose-600 hover:bg-rose-700 text-white' ?> font-bold">
                    <?= $locked ? 'Buka Kunci ' . esc($sc['shift']) : 'Kunci & Sahkan ' . esc($sc['shift']) ?>
                </button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Filterable Audit Trail Table -->
<div class="erp-card">
    <div class="erp-card-header flex-wrap">
        <div>
            <h2 class="text-xs font-bold text-slate-800">Log Jejak Audit Keamanan (100 Aktivitas Terakhir)</h2>
            <p class="text-[10px] text-slate-400">Setiap login, perubahan data, penghapusan, dan akses ditolak direkam beserta IP address.</p>
        </div>
        <form method="GET" action="<?= site_url('audit') ?>" class="flex flex-wrap items-center gap-1.5">
            <input type="hidden" name="tanggal" value="<?= esc($tglAudit) ?>">
            <select name="aksi" onchange="this.form.submit()" class="erp-select w-40">
                <option value="">Semua Jenis Aksi</option>
                <?php foreach ($distinctAksi as $ak): ?>
                    <option value="<?= esc($ak) ?>" <?= $ak === $aksiFilter ? 'selected' : '' ?>><?= esc($ak) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" value="<?= esc($searchLog) ?>" placeholder="Cari user / detail..." class="erp-input w-44">
            <button type="submit" class="erp-btn erp-btn-primary">Cari</button>
        </form>
    </div>
    <div class="overflow-x-auto max-h-[460px] overflow-y-auto">
        <table class="erp-table">
            <thead class="sticky top-0 z-10">
                <tr>
                    <th class="text-left">Waktu</th>
                    <th class="text-left">Pengguna</th>
                    <th class="text-left">Aksi</th>
                    <th class="text-left">Halaman / Modul</th>
                    <th class="text-left">Detail Aktivitas &amp; IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($auditLogs)): ?>
                    <tr><td colspan="5" class="text-center text-slate-400 py-6">Tidak ada log audit yang cocok.</td></tr>
                <?php else: ?>
                    <?php foreach ($auditLogs as $lg): ?>
                        <?php
                        $ak = (string) $lg['aksi'];
                        $akColor = str_contains($ak, 'HAPUS') || str_contains($ak, 'GAGAL') || str_contains($ak, 'DITOLAK')
                            ? 'bg-rose-100 text-rose-800'
                            : (str_contains($ak, 'LOGIN') || str_contains($ak, 'TERKUNCI') ? 'bg-amber-100 text-amber-800' : 'bg-sky-50 text-sky-700');
                        ?>
                    <tr>
                        <td class="font-mono text-slate-500 whitespace-nowrap"><?= esc($lg['waktu']) ?></td>
                        <td class="font-bold text-slate-800"><?= esc($lg['username']) ?></td>
                        <td><span class="erp-badge <?= $akColor ?>"><?= esc($ak) ?></span></td>
                        <td class="font-mono text-[10px] text-slate-500"><?= esc($lg['halaman']) ?></td>
                        <td class="text-slate-700"><?= esc($lg['detail_perubahan']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

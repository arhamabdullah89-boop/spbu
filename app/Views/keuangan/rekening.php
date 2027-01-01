<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-sm font-extrabold text-slate-900">Rekening Bank Perusahaan &amp; Rekonsiliasi Saldo</h1>
        <p class="text-[10.5px] text-slate-500">Catat seluruh saldo rekening perusahaan (operasional, giro, penampung VA Pertamina). Otomatis terhubung ke <strong>Neraca</strong> &amp; <strong>Laporan Terpadu</strong>.</p>
    </div>
    <div class="flex items-center gap-1.5">
        <a href="<?= site_url('laporan/cetak-neraca') ?>" class="erp-btn erp-btn-primary">Lihat di Neraca PDF →</a>
        <a href="<?= site_url('laporan/terpadu') ?>" class="erp-btn erp-btn-ghost">Laporan Terpadu</a>
    </div>
</div>

<!-- Total Bank Balance KPI Strip -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
    <div class="erp-card p-3 border-l-[3px] border-l-sky-600 bg-sky-50/30">
        <span class="text-[9.5px] font-bold uppercase text-sky-700">Total Saldo Rekening Bank Aktif (s/d <?= esc(tgl_id($tglSelesai)) ?>)</span>
        <p class="text-lg font-extrabold font-mono text-sky-900 mt-0.5"><?= rp($totalSaldo) ?></p>
        <p class="text-[10px] text-slate-500"><?= count(array_filter($allAccounts, static fn ($a) => $a['status_aktif'] === 'aktif')) ?> rekening aktif tercatat di Neraca (Pos A0)</p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-emerald-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total Mutasi Masuk (Periode Filter)</span>
        <p class="text-base font-extrabold font-mono text-emerald-700 mt-0.5"><?= rp($sumMasuk) ?></p>
        <p class="text-[10px] text-slate-400"><?= esc(tgl_id($tglMulai)) ?> s/d <?= esc(tgl_id($tglSelesai)) ?></p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-rose-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total Mutasi Keluar (Periode Filter)</span>
        <p class="text-base font-extrabold font-mono text-rose-700 mt-0.5"><?= rp($sumKeluar) ?></p>
        <p class="text-[10px] text-slate-400">Selisih bersih: <span class="font-mono font-bold"><?= rp($sumMasuk - $sumKeluar) ?></span></p>
    </div>
</div>

<!-- Bank Account Cards -->
<?php if (! empty($allAccounts)): ?>
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
    <?php foreach ($allAccounts as $acc): ?>
        <?php $isAktif = $acc['status_aktif'] === 'aktif'; ?>
    <div class="erp-card p-3.5 border-t-[3px] <?= $isAktif ? 'border-t-sky-600' : 'border-t-slate-400 opacity-60' ?> flex flex-col justify-between gap-2.5">
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="flex items-center gap-1.5">
                    <span class="erp-badge bg-slate-900 text-white font-mono"><?= esc($acc['nama_bank']) ?></span>
                    <span class="erp-badge bg-sky-50 text-sky-700 border border-sky-200"><?= esc($jenisList[$acc['jenis_rekening']] ?? $acc['jenis_rekening']) ?></span>
                </div>
                <p class="text-xs font-extrabold font-mono text-slate-900 mt-1.5"><?= esc($acc['nomor_rekening']) ?></p>
                <p class="text-[10.5px] text-slate-500">a/n <?= esc($acc['atas_nama']) ?></p>
            </div>
            <span class="erp-badge <?= $isAktif ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>"><?= $isAktif ? 'AKTIF' : 'NONAKTIF' ?></span>
        </div>

        <div class="p-2.5 rounded-lg bg-slate-900 text-white">
            <span class="text-[9px] uppercase text-slate-400 block">Saldo Tercatat (s/d <?= esc(tgl_id($tglSelesai)) ?>)</span>
            <p class="text-base font-extrabold font-mono text-emerald-400"><?= rp($acc['saldo_akhir']) ?></p>
            <div class="flex justify-between text-[9.5px] font-mono text-slate-400 mt-1 pt-1 border-t border-slate-700">
                <span>Awal: <?= rp($acc['saldo_awal']) ?></span>
                <span>+<?= rp($acc['total_masuk']) ?> / -<?= rp($acc['total_keluar']) ?></span>
            </div>
        </div>

        <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
        <div class="flex flex-wrap items-center gap-1">
            <?php if ($isAktif): ?>
            <button type="button" onclick='bukaModalKoran(<?= (int) $acc["id"] ?>, <?= json_encode($acc["nama_bank"] . " " . $acc["nomor_rekening"]) ?>, <?= (float) $acc["saldo_akhir"] ?>)' class="erp-btn erp-btn-emerald py-1 px-2 text-[10px] flex-1">Sesuaikan Saldo Koran</button>
            <?php endif; ?>
            <button type="button" onclick='bukaModalEditRek(<?= (int) $acc["id"] ?>, <?= json_encode($acc["nama_bank"]) ?>, <?= json_encode($acc["nomor_rekening"]) ?>, <?= json_encode($acc["atas_nama"]) ?>, <?= json_encode($acc["jenis_rekening"]) ?>, <?= (float) $acc["saldo_awal"] ?>, <?= json_encode($acc["tanggal_saldo_awal"]) ?>)' class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">Edit</button>
            <form method="POST" action="<?= site_url('keuangan/rekening/toggle/' . (int) $acc['id']) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]"><?= $isAktif ? 'Nonaktif' : 'Aktifkan' ?></button>
            </form>
            <form method="POST" action="<?= site_url('keuangan/rekening/hapus/' . (int) $acc['id']) ?>" onsubmit="return confirm('Hapus rekening ini?');">
                <?= csrf_field() ?>
                <button type="submit" class="erp-btn erp-btn-danger py-1 px-2 text-[10px]">Hapus</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Dual Forms: Add Bank Account + Log Mutation -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-3">
    <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
    <div class="erp-card xl:col-span-5 h-fit">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">1. Tambah Rekening Bank Perusahaan</h2>
        </div>
        <form method="POST" action="<?= site_url('keuangan/rekening/tambah') ?>" class="p-3 space-y-2">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="erp-label">Nama Bank</label>
                    <input type="text" name="nama_bank" placeholder="BRI / BCA / Mandiri / BNI" required class="erp-input uppercase">
                </div>
                <div>
                    <label class="erp-label">Jenis Rekening</label>
                    <select name="jenis_rekening" class="erp-select">
                        <?php foreach ($jenisList as $k => $v): ?>
                            <option value="<?= esc($k) ?>"><?= esc($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="erp-label">Nomor Rekening</label>
                    <input type="text" name="nomor_rekening" placeholder="0123-01-xxxxxx" required class="erp-input font-mono">
                </div>
                <div>
                    <label class="erp-label">Atas Nama</label>
                    <input type="text" name="atas_nama" placeholder="PT. Suma Migas Mandiri" required class="erp-input">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="erp-label">Saldo Awal (Rp)</label>
                    <input type="number" step="0.01" name="saldo_awal" value="0" required class="erp-input font-mono font-bold">
                </div>
                <div>
                    <label class="erp-label">Tanggal Saldo Awal</label>
                    <input type="date" name="tanggal_saldo_awal" value="<?= date('Y-m-d') ?>" required class="erp-input">
                </div>
            </div>
            <button type="submit" class="w-full erp-btn erp-btn-primary">+ Simpan Rekening Perusahaan</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="erp-card <?= in_array($userRole, ['admin', 'pusat'], true) ? 'xl:col-span-7' : 'xl:col-span-12' ?> h-fit">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">2. Catat Mutasi Rekening (Masuk / Keluar)</h2>
            <span class="erp-badge bg-emerald-50 text-emerald-700 border border-emerald-200">UPDATE SALDO OTOMATIS</span>
        </div>
        <form method="POST" action="<?= site_url('keuangan/rekening/mutasi') ?>" enctype="multipart/form-data" class="p-3 space-y-2">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div>
                    <label class="erp-label">Pilih Rekening</label>
                    <select name="id_rekening" required class="erp-select">
                        <option value="">-- Pilih Rekening --</option>
                        <?php foreach ($allAccounts as $acc): ?>
                            <?php if ($acc['status_aktif'] === 'aktif'): ?>
                                <option value="<?= (int) $acc['id'] ?>"><?= esc($acc['nama_bank']) ?> — <?= esc($acc['nomor_rekening']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="erp-label">Tanggal Mutasi</label>
                    <input type="date" name="tanggal_mutasi" value="<?= date('Y-m-d') ?>" required class="erp-input">
                </div>
                <div>
                    <label class="erp-label">Arus Dana</label>
                    <select name="jenis_mutasi" required class="erp-select font-bold">
                        <option value="masuk">+ Dana Masuk (Kredit Rekening)</option>
                        <option value="keluar">- Dana Keluar (Debet Rekening)</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label class="erp-label">Sumber / Keperluan</label>
                    <select name="sumber_mutasi" required class="erp-select">
                        <?php foreach ($sumberList as $k => $v): ?>
                            <option value="<?= esc($k) ?>"><?= esc($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="erp-label">Nominal (Rp)</label>
                    <input type="number" step="0.01" min="1" name="nominal_mutasi" placeholder="0" required class="erp-input font-mono font-bold">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                <div class="sm:col-span-6">
                    <label class="erp-label">Keterangan Mutasi</label>
                    <input type="text" name="keterangan_mutasi" placeholder="Contoh: Setoran tunai shift 1-3 / Tebus SO Pertalite..." required class="erp-input">
                </div>
                <div class="sm:col-span-4">
                    <label class="erp-label">Bukti / Slip (Opsional)</label>
                    <input type="file" name="bukti_mutasi" accept=".jpg,.jpeg,.png,.webp,.pdf" class="block w-full text-[10px] text-slate-600">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full erp-btn erp-btn-emerald">Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Mutation History Table -->
<div class="erp-card">
    <div class="erp-card-header flex-wrap">
        <h2 class="text-xs font-bold text-slate-800">Riwayat Mutasi Rekening Bank (<?= count($mutasiList) ?> Transaksi)</h2>
        <form method="GET" action="<?= site_url('keuangan/rekening') ?>" class="flex flex-wrap items-center gap-1.5">
            <input type="date" name="tgl_mulai" value="<?= esc($tglMulai) ?>" class="erp-input w-32">
            <span class="text-[10px] text-slate-400">s/d</span>
            <input type="date" name="tgl_selesai" value="<?= esc($tglSelesai) ?>" class="erp-input w-32">
            <select name="id_rekening" class="erp-select w-44">
                <option value="0">Semua Rekening</option>
                <?php foreach ($allAccounts as $acc): ?>
                    <option value="<?= (int) $acc['id'] ?>" <?= (int) $acc['id'] === $filterRek ? 'selected' : '' ?>><?= esc($acc['nama_bank']) ?> <?= esc($acc['nomor_rekening']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="erp-btn erp-btn-primary">Filter</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-left">Tanggal</th>
                    <th class="text-left">Rekening Bank</th>
                    <th class="text-center">Arus</th>
                    <th class="text-left">Sumber / Kategori</th>
                    <th class="text-left">Keterangan</th>
                    <th class="text-right">Nominal (Rp)</th>
                    <th class="text-center">Bukti</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($mutasiList)): ?>
                    <tr><td colspan="8" class="text-center text-slate-400 py-5">Belum ada mutasi rekening bank pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($mutasiList as $mt): ?>
                        <?php $in = $mt['jenis'] === 'masuk'; ?>
                    <tr>
                        <td class="font-mono whitespace-nowrap"><?= esc(tgl_id($mt['tanggal'])) ?></td>
                        <td class="font-mono font-semibold text-slate-800 whitespace-nowrap"><?= esc(($mt['nama_bank'] ?? '') . ' ' . ($mt['nomor_rekening'] ?? '')) ?></td>
                        <td class="text-center"><span class="erp-badge <?= $in ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>"><?= $in ? 'MASUK' : 'KELUAR' ?></span></td>
                        <td class="text-[10.5px] font-semibold text-slate-700"><?= esc($sumberList[$mt['sumber']] ?? $mt['sumber']) ?></td>
                        <td class="text-slate-600"><?= esc($mt['keterangan']) ?></td>
                        <td class="text-right font-mono font-extrabold <?= $in ? 'text-emerald-700' : 'text-rose-700' ?>"><?= $in ? '+' : '-' ?><?= rp($mt['nominal']) ?></td>
                        <td class="text-center">
                            <?php if (! empty($mt['bukti_file'])): ?>
                                <a href="<?= site_url('files/nota/' . rawurlencode($mt['bukti_file'])) ?>" target="_blank" class="erp-badge bg-sky-50 text-sky-700 border border-sky-200">Lihat</a>
                            <?php else: ?>
                                <span class="text-slate-300">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
                            <form method="POST" action="<?= site_url('keuangan/rekening/mutasi/hapus/' . (int) $mt['id']) ?>" onsubmit="return confirm('Hapus mutasi rekening ini?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[9.5px]">Hapus</button>
                            </form>
                            <?php else: ?>
                                <span class="text-slate-300">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Sesuaikan Saldo Rekening Koran -->
<div id="modal-koran" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-sm overflow-hidden">
        <div class="erp-card-header">
            <h3 class="text-xs font-bold text-slate-900">Sesuaikan Saldo Sesuai Rekening Koran</h3>
            <button type="button" onclick="tutupModalKoran()" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
        </div>
        <form method="POST" action="<?= site_url('keuangan/rekening/sesuaikan-saldo') ?>" class="p-4 space-y-2.5">
            <?= csrf_field() ?>
            <input type="hidden" name="id_rek_koran" id="mk_id">
            <div class="p-2 rounded bg-slate-50 border border-slate-200 text-[11px]">
                <strong id="mk_nama" class="font-mono text-slate-900">-</strong>
                <span class="block text-[10px] text-slate-500">Saldo sistem saat ini: <strong id="mk_cur" class="font-mono text-sky-800">-</strong></span>
            </div>
            <div>
                <label class="erp-label">Tanggal Rekening Koran</label>
                <input type="date" name="tanggal_koran" value="<?= date('Y-m-d') ?>" required class="erp-input">
            </div>
            <div>
                <label class="erp-label">Saldo Aktual di M-Banking / Rekening Koran (Rp)</label>
                <input type="number" step="0.01" name="saldo_aktual_koran" id="mk_saldo" required class="erp-input font-mono font-extrabold border-emerald-400">
            </div>
            <div>
                <label class="erp-label">Catatan Rekonsiliasi</label>
                <input type="text" name="catatan_koran" value="Penyesuaian saldo aktual rekening koran" class="erp-input">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalKoran()" class="erp-btn erp-btn-ghost">Batal</button>
                <button type="submit" class="erp-btn erp-btn-emerald">Sesuaikan Saldo</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Rekening -->
<div id="modal-edit-rek" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="erp-card-header">
            <h3 class="text-xs font-bold text-slate-900">Edit Rekening Bank Perusahaan</h3>
            <button type="button" onclick="tutupModalEditRek()" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
        </div>
        <form method="POST" action="<?= site_url('keuangan/rekening/edit') ?>" class="p-4 space-y-2.5">
            <?= csrf_field() ?>
            <input type="hidden" name="id_rek_edit" id="er_id">
            <div class="grid grid-cols-2 gap-2">
                <div><label class="erp-label">Nama Bank</label><input type="text" name="nama_bank_edit" id="er_bank" required class="erp-input uppercase"></div>
                <div><label class="erp-label">Jenis</label>
                    <select name="jenis_rekening_edit" id="er_jenis" class="erp-select">
                        <?php foreach ($jenisList as $k => $v): ?><option value="<?= esc($k) ?>"><?= esc($v) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="erp-label">Nomor Rekening</label><input type="text" name="nomor_rekening_edit" id="er_norek" required class="erp-input font-mono"></div>
                <div><label class="erp-label">Atas Nama</label><input type="text" name="atas_nama_edit" id="er_an" required class="erp-input"></div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="erp-label">Saldo Awal (Rp)</label><input type="number" step="0.01" name="saldo_awal_edit" id="er_saldo" required class="erp-input font-mono"></div>
                <div><label class="erp-label">Tgl Saldo Awal</label><input type="date" name="tanggal_saldo_awal_edit" id="er_tgl" required class="erp-input"></div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalEditRek()" class="erp-btn erp-btn-ghost">Batal</button>
                <button type="submit" class="erp-btn erp-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function bukaModalKoran(id, nama, cur) {
    document.getElementById('mk_id').value = id;
    document.getElementById('mk_nama').textContent = nama;
    document.getElementById('mk_cur').textContent = 'Rp ' + Math.round(cur).toLocaleString('id-ID');
    document.getElementById('mk_saldo').value = cur;
    const m = document.getElementById('modal-koran');
    m.classList.remove('hidden'); m.classList.add('flex');
}
function tutupModalKoran() {
    const m = document.getElementById('modal-koran');
    m.classList.add('hidden'); m.classList.remove('flex');
}
function bukaModalEditRek(id, bank, norek, an, jenis, saldo, tgl) {
    document.getElementById('er_id').value = id;
    document.getElementById('er_bank').value = bank;
    document.getElementById('er_norek').value = norek;
    document.getElementById('er_an').value = an;
    document.getElementById('er_jenis').value = jenis;
    document.getElementById('er_saldo').value = saldo;
    document.getElementById('er_tgl').value = tgl;
    const m = document.getElementById('modal-edit-rek');
    m.classList.remove('hidden'); m.classList.add('flex');
}
function tutupModalEditRek() {
    const m = document.getElementById('modal-edit-rek');
    m.classList.add('hidden'); m.classList.remove('flex');
}
</script>
<?= $this->endSection() ?>

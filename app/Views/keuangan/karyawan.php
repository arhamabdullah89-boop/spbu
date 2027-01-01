<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- Header & Month Filter -->
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-sm font-extrabold text-slate-900">Manajemen Karyawan, Panjar/Kasbon &amp; Payroll</h1>
        <p class="text-[10.5px] text-slate-500">Periode Gaji: <strong class="text-slate-800"><?= esc(bulan_id($bulanAktif)) ?></strong> &bull; Operator otomatis tersinkron ke form Input Nozzle.</p>
    </div>
    <div class="no-print flex flex-wrap items-center gap-2">
        <form method="GET" action="<?= site_url('keuangan/karyawan') ?>" class="flex items-center gap-1.5">
            <input type="month" name="bulan" value="<?= esc($bulanAktif) ?>" onchange="this.form.submit()" class="erp-input w-36">
        </form>
        <button type="button" onclick="window.print()" class="erp-btn erp-btn-primary">Cetak Daftar Gaji</button>
    </div>
</div>

<!-- 3 Payroll KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
    <div class="erp-card p-3 border-l-[3px] border-l-sky-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total Gaji Bruto (Semua Divisi)</span>
        <p class="text-base font-extrabold font-mono text-slate-900 mt-0.5"><?= rp($payroll['totKotorAll']) ?></p>
        <p class="text-[10px] text-slate-400"><?= count($payroll['employees']) ?> karyawan aktif</p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-amber-500">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total Panjar / Kasbon Terpotong</span>
        <p class="text-base font-extrabold font-mono text-amber-700 mt-0.5"><?= rp($payroll['totPanjarAll']) ?></p>
        <p class="text-[10px] text-slate-400"><?= count($panjarList) ?> transaksi kasbon periode ini</p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-emerald-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Sisa Gaji Bersih Siap Bayar</span>
        <p class="text-base font-extrabold font-mono text-emerald-700 mt-0.5"><?= rp($payroll['sisaKaryawan'] + $payroll['sisaDireksi']) ?></p>
        <p class="text-[10px] text-slate-500 font-mono">Staf: <?= rp($payroll['sisaKaryawan']) ?> | Direksi/Mgr: <?= rp($payroll['sisaDireksi']) ?></p>
    </div>
</div>

<!-- Payroll Sync Banner (Admin/Pusat) -->
<?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
<div class="no-print erp-card p-3 <?= $postingRow ? 'bg-emerald-50/70 border-emerald-300' : 'bg-sky-50/60 border-sky-200' ?>">
    <?php if ($postingRow): ?>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="text-[11px] text-emerald-900">
                <strong class="uppercase">✓ Gaji <?= esc(bulan_id($bulanAktif)) ?> Sudah Terposting ke Buku Kas</strong>
                <span class="block text-[10.5px] text-emerald-700 font-mono">
                    Tgl Posting: <?= esc(tgl_id($postingRow['tanggal_posting'])) ?> &bull;
                    Staf: <?= rp($postingRow['total_gaji_karyawan']) ?> | Direksi: <?= rp($postingRow['total_gaji_direksi']) ?> &bull;
                    Oleh: <?= esc($postingRow['diposting_oleh']) ?>
                </span>
            </div>
            <form method="POST" action="<?= site_url('keuangan/karyawan/batal-posting-gaji') ?>" onsubmit="return confirm('Batalkan posting gaji bulan ini? Entri Buku Kas terkait akan dihapus dan panjar dikembalikan ke status Belum.');">
                <?= csrf_field() ?>
                <input type="hidden" name="periode_batal" value="<?= esc($bulanAktif) ?>">
                <button type="submit" class="erp-btn erp-btn-danger">Batalkan / Reset Posting</button>
            </form>
        </div>
    <?php else: ?>
        <form method="POST" action="<?= site_url('keuangan/karyawan/posting-gaji') ?>" class="flex flex-wrap items-center justify-between gap-2" onsubmit="return confirm('Posting pelunasan sisa gaji bersih ke Buku Kas Keuangan? Nilai dihitung otomatis dari server.');">
            <?= csrf_field() ?>
            <input type="hidden" name="periode_posting" value="<?= esc($bulanAktif) ?>">
            <div class="text-[11px] text-sky-900">
                <strong class="uppercase">Posting Pelunasan Gaji ke Buku Kas Keuangan</strong>
                <span class="block text-[10px] text-sky-700">Nominal dihitung otomatis di server (anti-manipulasi) &amp; melunasi status panjar periode <?= esc($bulanAktif) ?>.</span>
            </div>
            <div class="flex items-center gap-2">
                <input type="date" name="tanggal_bayar_gaji" value="<?= date('Y-m-d') ?>" required class="erp-input w-36 bg-white">
                <button type="submit" class="erp-btn erp-btn-emerald" <?= ($payroll['sisaKaryawan'] + $payroll['sisaDireksi']) <= 0 ? 'disabled' : '' ?>>Posting Gaji ke Buku Kas</button>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Forms Row (Screen-Only) -->
<div class="no-print grid grid-cols-1 xl:grid-cols-12 gap-3">
    <!-- Add Employee -->
    <div class="erp-card xl:col-span-5">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">Tambah Karyawan Baru</h2>
        </div>
        <form method="POST" action="<?= site_url('keuangan/karyawan/tambah') ?>" class="p-3 space-y-2.5">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="erp-label">Nama Karyawan</label>
                    <input type="text" name="nama_karyawan" required class="erp-input" placeholder="Nama lengkap...">
                </div>
                <div>
                    <label class="erp-label">Jabatan / Divisi</label>
                    <select name="jabatan" required class="erp-select">
                        <?php foreach ($jabatanList as $jb): ?>
                            <option value="<?= esc($jb) ?>"><?= esc($jb) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="erp-label">Gaji Pokok (Rp)</label>
                    <input type="number" step="0.01" min="0" name="gaji_pokok" value="0" required class="erp-input font-mono">
                </div>
                <div>
                    <label class="erp-label">Tunjangan (Rp)</label>
                    <input type="number" step="0.01" min="0" name="tunjangan" value="0" required class="erp-input font-mono">
                </div>
            </div>
            <button type="submit" class="w-full erp-btn erp-btn-primary">Simpan Karyawan</button>
        </form>
    </div>

    <!-- Add Panjar & Recent Panjar List -->
    <div class="erp-card xl:col-span-7">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">Catat Panjar / Kasbon Karyawan</h2>
            <span class="erp-badge bg-amber-50 text-amber-800 border border-amber-200">AUTO BUKU KAS</span>
        </div>
        <form method="POST" action="<?= site_url('keuangan/karyawan/simpan-panjar') ?>" class="p-3 space-y-2 border-b border-slate-100">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <div>
                    <label class="erp-label">Tanggal</label>
                    <input type="date" name="tanggal_panjar" value="<?= date('Y-m-d') ?>" required class="erp-input">
                </div>
                <div>
                    <label class="erp-label">Karyawan</label>
                    <select name="id_karyawan" required class="erp-select">
                        <option value="">-- Pilih --</option>
                        <?php foreach ($payroll['employees'] as $emp): ?>
                            <option value="<?= (int) $emp['id'] ?>"><?= esc($emp['nama_karyawan']) ?> (<?= esc($emp['jabatan']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="erp-label">Periode Potong</label>
                    <input type="month" name="periode_potong" value="<?= esc($bulanAktif) ?>" required class="erp-input">
                </div>
                <div>
                    <label class="erp-label">Nominal (Rp)</label>
                    <input type="number" step="0.01" min="1" name="nominal_panjar" required placeholder="0" class="erp-input font-mono font-bold text-amber-800">
                </div>
            </div>
            <div class="flex gap-2">
                <input type="text" name="keterangan_panjar" placeholder="Keterangan keperluan panjar..." class="erp-input flex-1">
                <button type="submit" class="erp-btn bg-amber-600 hover:bg-amber-700 text-white font-bold" <?= $postingRow ? 'disabled' : '' ?>>Simpan Panjar</button>
            </div>
        </form>

        <div class="max-h-40 overflow-y-auto">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th class="text-left">Tgl</th>
                        <th class="text-left">Nama</th>
                        <th class="text-left">Keterangan</th>
                        <th class="text-right">Nominal</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($panjarList)): ?>
                        <tr><td colspan="6" class="text-center text-slate-400 py-3">Belum ada kasbon/panjar di bulan <?= esc(bulan_id($bulanAktif)) ?>.</td></tr>
                    <?php else: ?>
                        <?php foreach ($panjarList as $pj): ?>
                        <tr>
                            <td class="font-mono text-slate-500"><?= esc(tgl_id($pj['tanggal'], 'd/m')) ?></td>
                            <td class="font-semibold"><?= esc($pj['nama_karyawan']) ?></td>
                            <td class="text-slate-500 truncate max-w-[160px]"><?= esc($pj['keterangan'] ?: '-') ?></td>
                            <td class="text-right font-mono font-bold text-amber-700"><?= rp($pj['nominal']) ?></td>
                            <td class="text-center">
                                <span class="erp-badge <?= $pj['status_potong'] === 'lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                    <?= $pj['status_potong'] === 'lunas' ? 'Terpotong' : 'Belum' ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if (! $postingRow): ?>
                                <form method="POST" action="<?= site_url('keuangan/karyawan/hapus-panjar/' . (int) $pj['id']) ?>" onsubmit="return confirm('Hapus panjar ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 font-bold text-[11px] px-1">✕</button>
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
</div>

<!-- Main Payroll Table -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Rekapitulasi Gaji &amp; Potongan Panjar — <?= esc(bulan_id($bulanAktif)) ?></h2>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-center w-8">No</th>
                    <th class="text-left">Nama Karyawan</th>
                    <th class="text-left">Jabatan</th>
                    <th class="text-right">Gaji Pokok</th>
                    <th class="text-right">Tunjangan</th>
                    <th class="text-right">Total Bruto</th>
                    <th class="text-right text-amber-700">Total Panjar</th>
                    <th class="text-right text-emerald-700">Sisa Gaji Bersih</th>
                    <th class="text-center no-print">Kelola</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payroll['employees'])): ?>
                    <tr><td colspan="9" class="text-center text-slate-400 py-5">Belum ada data karyawan aktif pada unit ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($payroll['employees'] as $i => $emp): ?>
                        <?php
                        $badgeColor = match ($emp['jabatan']) {
                            'Direktur' => 'bg-purple-100 text-purple-800',
                            'Manager'  => 'bg-indigo-100 text-indigo-800',
                            'Pengawas' => 'bg-sky-100 text-sky-800',
                            'Admin'    => 'bg-teal-100 text-teal-800',
                            'Operator' => 'bg-emerald-100 text-emerald-800',
                            default    => 'bg-slate-100 text-slate-700',
                        };
                        ?>
                    <tr>
                        <td class="text-center font-mono text-slate-400"><?= $i + 1 ?></td>
                        <td class="font-bold text-slate-900"><?= esc($emp['nama_karyawan']) ?></td>
                        <td><span class="erp-badge <?= $badgeColor ?>"><?= esc($emp['jabatan']) ?></span></td>
                        <td class="text-right font-mono"><?= rp($emp['gaji_pokok']) ?></td>
                        <td class="text-right font-mono"><?= rp($emp['tunjangan']) ?></td>
                        <td class="text-right font-mono font-bold"><?= rp($emp['gaji_kotor']) ?></td>
                        <td class="text-right font-mono text-amber-700 font-semibold"><?= rp($emp['total_panjar']) ?></td>
                        <td class="text-right font-mono font-extrabold <?= $emp['gaji_bersih'] < 0 ? 'text-rose-600' : 'text-emerald-700' ?>"><?= rp($emp['gaji_bersih']) ?></td>
                        <td class="text-center no-print whitespace-nowrap">
                            <button type="button"
                                    onclick='bukaModalEdit(<?= (int) $emp["id"] ?>, <?= json_encode($emp["nama_karyawan"]) ?>, <?= json_encode($emp["jabatan"]) ?>, <?= (float) $emp["gaji_pokok"] ?>, <?= (float) $emp["tunjangan"] ?>)'
                                    class="erp-btn erp-btn-ghost py-0.5 px-2 text-[10px]">Edit</button>
                            <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
                            <form method="POST" action="<?= site_url('keuangan/karyawan/hapus/' . (int) $emp['id']) ?>" class="inline" onsubmit="return confirm('Hapus karyawan ini?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[10px]">Hapus</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot class="bg-slate-900 text-white">
                <tr>
                    <td colspan="5" class="text-right uppercase text-[10px]">TOTAL PAYROLL PERIODE INI:</td>
                    <td class="text-right font-mono text-sky-300"><?= rp($payroll['totKotorAll']) ?></td>
                    <td class="text-right font-mono text-amber-300"><?= rp($payroll['totPanjarAll']) ?></td>
                    <td class="text-right font-mono text-emerald-300"><?= rp($payroll['totBersihAll']) ?></td>
                    <td class="no-print"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Modal Edit Karyawan -->
<div id="modal-edit-karyawan" class="no-print fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="erp-card-header">
            <h3 class="text-xs font-bold text-slate-900">Edit Data Karyawan</h3>
            <button type="button" onclick="tutupModalEdit()" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
        </div>
        <form method="POST" action="<?= site_url('keuangan/karyawan/edit') ?>" class="p-4 space-y-2.5">
            <?= csrf_field() ?>
            <input type="hidden" name="id_karyawan_edit" id="edit_id">
            <div>
                <label class="erp-label">Nama Karyawan</label>
                <input type="text" name="nama_karyawan_edit" id="edit_nama" required class="erp-input">
            </div>
            <div>
                <label class="erp-label">Jabatan</label>
                <select name="jabatan_edit" id="edit_jabatan" required class="erp-select">
                    <?php foreach ($jabatanList as $jb): ?>
                        <option value="<?= esc($jb) ?>"><?= esc($jb) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="erp-label">Gaji Pokok (Rp)</label>
                    <input type="number" step="0.01" min="0" name="gaji_pokok_edit" id="edit_gapok" required class="erp-input font-mono">
                </div>
                <div>
                    <label class="erp-label">Tunjangan (Rp)</label>
                    <input type="number" step="0.01" min="0" name="tunjangan_edit" id="edit_tunj" required class="erp-input font-mono">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalEdit()" class="erp-btn erp-btn-ghost">Batal</button>
                <button type="submit" class="erp-btn erp-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function bukaModalEdit(id, nama, jabatan, gapok, tunj) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_jabatan').value = jabatan;
    document.getElementById('edit_gapok').value = gapok;
    document.getElementById('edit_tunj').value = tunj;
    const m = document.getElementById('modal-edit-karyawan');
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function tutupModalEdit() {
    const m = document.getElementById('modal-edit-karyawan');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
</script>
<?= $this->endSection() ?>

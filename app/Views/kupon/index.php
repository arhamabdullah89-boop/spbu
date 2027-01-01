<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- Header -->
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-sm font-extrabold text-slate-900">Kupon BBM, Non-Tunai &amp; Tagihan Piutang Instansi</h1>
        <p class="text-[10.5px] text-slate-500">Kelola instansi pemakai kupon, rekap Transfer/QRIS/EDC, cetak invoice tagihan, dan catat pelunasan otomatis ke Buku Kas.</p>
    </div>
    <div class="flex items-center gap-1.5">
        <a href="<?= site_url('operasional/nozzle') ?>" class="erp-btn erp-btn-primary">← Input Nozzle &amp; Kupon Shift</a>
        <a href="<?= site_url('laporan/terpadu') ?>" class="erp-btn erp-btn-ghost">Laporan Terpadu</a>
    </div>
</div>

<!-- 4 Summary KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-2.5">
    <div class="erp-card p-3 border-l-[3px] border-l-rose-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total Sisa Piutang Kupon (All Time)</span>
        <p class="text-base font-extrabold font-mono text-rose-700 mt-0.5"><?= rp($totalPiutangAll) ?></p>
        <p class="text-[10px] text-slate-500"><?= (int) $totalKuponBelum ?> lembar kupon belum lunas</p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-amber-500">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Kupon Belum Lunas (Periode Filter)</span>
        <p class="text-base font-extrabold font-mono text-amber-700 mt-0.5"><?= rp($sumKuponBelum) ?></p>
        <p class="text-[10px] text-slate-400"><?= esc(tgl_id($tglMulai)) ?> s/d <?= esc(tgl_id($tglSelesai)) ?></p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-emerald-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Kupon Sudah Lunas (Periode Filter)</span>
        <p class="text-base font-extrabold font-mono text-emerald-700 mt-0.5"><?= rp($sumKuponLunas) ?></p>
        <p class="text-[10px] text-slate-400">Tercatat sbg Pelunasan Piutang</p>
    </div>
    <div class="erp-card p-3 border-l-[3px] border-l-sky-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Non-Tunai Bank (TF/QRIS/EDC)</span>
        <p class="text-base font-extrabold font-mono text-sky-700 mt-0.5"><?= rp($sumNonTunai) ?></p>
        <p class="text-[10px] text-slate-400">Langsung masuk rekening bank</p>
    </div>
</div>

<!-- Master Instansi & Tagihan Per Instansi -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-3">
    <?php if (in_array($userRole, ['admin', 'spv', 'pusat'], true)): ?>
    <div class="erp-card xl:col-span-4 h-fit">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">Tambah Instansi / Pelanggan Kupon</h2>
        </div>
        <form method="POST" action="<?= site_url('kupon/instansi/tambah') ?>" class="p-3 space-y-2">
            <?= csrf_field() ?>
            <div>
                <label class="erp-label">Nama Instansi / Perusahaan</label>
                <input type="text" name="nama_instansi" placeholder="Contoh: Dinas PU, Polres, PT. Maju..." required class="erp-input">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="erp-label">Nama PIC / Bendahara</label>
                    <input type="text" name="pic_nama" placeholder="Nama PIC..." class="erp-input">
                </div>
                <div>
                    <label class="erp-label">No. HP / WA</label>
                    <input type="text" name="kontak" placeholder="08..." class="erp-input font-mono">
                </div>
            </div>
            <div>
                <label class="erp-label">Plafon Piutang Maks (Rp, 0 = Tanpa Batas)</label>
                <input type="number" step="0.01" min="0" name="plafon_piutang" value="0" class="erp-input font-mono">
            </div>
            <div>
                <label class="erp-label">Alamat</label>
                <input type="text" name="alamat" placeholder="Alamat instansi..." class="erp-input">
            </div>
            <button type="submit" class="w-full erp-btn erp-btn-primary">+ Simpan Instansi</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="erp-card <?= in_array($userRole, ['admin', 'spv', 'pusat'], true) ? 'xl:col-span-8' : 'xl:col-span-12' ?>">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">Daftar Instansi &amp; Saldo Piutang Kupon</h2>
            <span class="erp-badge bg-slate-100 text-slate-600 font-mono"><?= count($instansiList) ?> Instansi</span>
        </div>
        <div class="overflow-x-auto max-h-80 overflow-y-auto">
            <table class="erp-table">
                <thead class="sticky top-0">
                    <tr>
                        <th class="text-left">Instansi / Perusahaan</th>
                        <th class="text-left">PIC / Kontak</th>
                        <th class="text-right">Plafon</th>
                        <th class="text-right">Piutang Belum Lunas</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($instansiList)): ?>
                        <tr><td colspan="6" class="text-center text-slate-400 py-5">Belum ada instansi terdaftar. Tambahkan instansi di sebelah kiri.</td></tr>
                    <?php else: ?>
                        <?php foreach ($instansiList as $ins): ?>
                        <tr class="<?= $ins['status_aktif'] !== 'aktif' ? 'opacity-55 bg-slate-50' : '' ?>">
                            <td>
                                <a href="<?= site_url('kupon?id_instansi=' . (int) $ins['id'] . '&jenis=kupon_bbm&tgl_mulai=' . urlencode($tglMulai) . '&tgl_selesai=' . urlencode($tglSelesai)) ?>" class="font-bold text-slate-900 hover:text-sky-700 hover:underline"><?= esc($ins['nama_instansi']) ?></a>
                                <?php if (! empty($ins['alamat'])): ?><p class="text-[9.5px] text-slate-400 truncate max-w-[200px]"><?= esc($ins['alamat']) ?></p><?php endif; ?>
                            </td>
                            <td class="text-[10.5px]">
                                <span class="font-semibold text-slate-700"><?= esc($ins['pic_nama'] ?: '-') ?></span>
                                <?php if (! empty($ins['kontak'])): ?><span class="block font-mono text-[9.5px] text-slate-400"><?= esc($ins['kontak']) ?></span><?php endif; ?>
                            </td>
                            <td class="text-right font-mono text-slate-500">
                                <?= (float) $ins['plafon_piutang'] > 0 ? rp($ins['plafon_piutang']) : '∞' ?>
                            </td>
                            <td class="text-right font-mono whitespace-nowrap">
                                <?php if ($ins['total_belum'] > 0): ?>
                                    <span class="font-extrabold text-rose-700"><?= rp($ins['total_belum']) ?></span>
                                    <span class="block text-[9.5px] text-amber-700"><?= (int) $ins['jml_belum'] ?> kupon</span>
                                <?php else: ?>
                                    <span class="text-emerald-600 font-semibold">Rp 0 (Lunas)</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
                                <form method="POST" action="<?= site_url('kupon/instansi/toggle/' . (int) $ins['id']) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="erp-badge border cursor-pointer <?= $ins['status_aktif'] === 'aktif' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' ?>">
                                        <?= $ins['status_aktif'] === 'aktif' ? 'Aktif' : 'Nonaktif' ?>
                                    </button>
                                </form>
                                <?php else: ?>
                                    <span class="erp-badge bg-slate-100 text-slate-600"><?= esc(strtoupper($ins['status_aktif'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <?php if (in_array($userRole, ['admin', 'spv', 'pusat'], true)): ?>
                                        <a href="<?= site_url('kupon/cetak-invoice/' . (int) $ins['id'] . '?tgl_mulai=' . urlencode($tglMulai) . '&tgl_selesai=' . urlencode($tglSelesai) . '&status=belum') ?>" class="erp-btn erp-btn-emerald py-0.5 px-2 text-[9.5px]">Invoice PDF</a>
                                        <button type="button" onclick='bukaModalEditInst(<?= (int) $ins["id"] ?>, <?= json_encode($ins["nama_instansi"]) ?>, <?= json_encode($ins["pic_nama"] ?? "") ?>, <?= json_encode($ins["kontak"] ?? "") ?>, <?= json_encode($ins["alamat"] ?? "") ?>, <?= (float) $ins["plafon_piutang"] ?>)' class="erp-btn erp-btn-ghost py-0.5 px-2 text-[9.5px]">Edit</button>
                                    <?php endif; ?>
                                    <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
                                        <form method="POST" action="<?= site_url('kupon/instansi/hapus/' . (int) $ins['id']) ?>" onsubmit="return confirm('Hapus instansi ini?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-1.5 text-[9.5px]">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Filter & Pelunasan Massal Kupon BBM -->
<div class="erp-card">
    <div class="erp-card-header flex-wrap">
        <h2 class="text-xs font-bold text-slate-800">Rincian Transaksi Kupon BBM &amp; Non-Tunai (<?= count($transaksiList) ?> Data)</h2>
        <form method="GET" action="<?= site_url('kupon') ?>" class="flex flex-wrap items-center gap-1.5">
            <input type="date" name="tgl_mulai" value="<?= esc($tglMulai) ?>" class="erp-input w-32">
            <span class="text-[10px] text-slate-400">s/d</span>
            <input type="date" name="tgl_selesai" value="<?= esc($tglSelesai) ?>" class="erp-input w-32">
            <select name="jenis" class="erp-select w-36">
                <option value="">Semua Metode</option>
                <?php foreach ($metodeList as $k => $m): ?>
                    <option value="<?= esc($k) ?>" <?= $k === $filterJenis ? 'selected' : '' ?>><?= esc($m['short']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="erp-select w-32">
                <option value="">Semua Status</option>
                <option value="belum" <?= $filterStatus === 'belum' ? 'selected' : '' ?>>Belum Lunas</option>
                <option value="lunas" <?= $filterStatus === 'lunas' ? 'selected' : '' ?>>Lunas</option>
            </select>
            <select name="id_instansi" class="erp-select w-40">
                <option value="0">Semua Instansi</option>
                <?php foreach ($instansiList as $ins): ?>
                    <option value="<?= (int) $ins['id'] ?>" <?= (int) $ins['id'] === $filterInstansi ? 'selected' : '' ?>><?= esc($ins['nama_instansi']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="erp-btn erp-btn-primary">Filter</button>
        </form>
    </div>

    <form method="POST" action="<?= site_url('kupon/lunasi') ?>" enctype="multipart/form-data" id="form-lunasi">
        <?= csrf_field() ?>
        <?php if (in_array($userRole, ['admin', 'spv', 'pusat'], true)): ?>
        <div class="p-2.5 bg-emerald-50/70 border-b border-emerald-200 flex flex-wrap items-center gap-2 text-[10.5px]">
            <span class="font-extrabold text-emerald-900 uppercase">Pelunasan Kupon Terpilih:</span>
            <input type="date" name="tanggal_lunas" value="<?= date('Y-m-d') ?>" required class="erp-input w-32 bg-white h-7">
            <select name="metode_lunas" class="erp-select w-36 bg-white h-7">
                <option value="Transfer Bank">Transfer Bank</option>
                <option value="Tunai">Tunai</option>
            </select>
            <input type="text" name="catatan_lunas" placeholder="No. ref bank / keterangan..." class="erp-input w-44 bg-white h-7">
            <input type="file" name="bukti_lunas" accept=".jpg,.jpeg,.png,.webp,.pdf" class="text-[10px] text-slate-600 max-w-[170px]" title="Bukti transfer pelunasan (opsional)">
            <button type="submit" class="erp-btn erp-btn-emerald py-1 px-3 ml-auto" onclick="return cekPilihKupon()">✓ Tandai Lunas &amp; Masuk Buku Kas</button>
        </div>
        <?php endif; ?>

        <div class="overflow-x-auto">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th class="text-center w-8"><input type="checkbox" onclick="toggleAllKupon(this)" title="Pilih semua kupon belum lunas"></th>
                        <th class="text-left">Tgl / Shift</th>
                        <th class="text-left">Operator</th>
                        <th class="text-left">Metode</th>
                        <th class="text-left">Instansi / Keterangan</th>
                        <th class="text-left">No. Seri / Ref</th>
                        <th class="text-right">Nominal (Rp)</th>
                        <th class="text-center">Status Bayar</th>
                        <th class="text-center">Verif / Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transaksiList)): ?>
                        <tr><td colspan="9" class="text-center text-slate-400 py-6">Tidak ada transaksi kupon/non-tunai pada filter periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($transaksiList as $tr): ?>
                            <?php
                            $meta       = $metodeList[$tr['jenis']] ?? ['short' => $tr['jenis'], 'badge' => 'bg-slate-100 text-slate-700'];
                            $canPay     = ($tr['jenis'] === 'kupon_bbm' && $tr['status_lunas'] === 'belum');
                            $isPending  = ($tr['status_verifikasi'] === 'menunggu');
                            ?>
                        <tr class="<?= $canPay ? 'bg-amber-50/30' : '' ?>">
                            <td class="text-center">
                                <?php if ($canPay): ?>
                                    <input type="checkbox" name="kupon_ids[]" value="<?= (int) $tr['id'] ?>" class="chk-kupon rounded text-emerald-600">
                                <?php else: ?>
                                    <span class="text-slate-300">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="font-mono whitespace-nowrap text-[10px]"><?= esc(tgl_id($tr['tanggal'])) ?> <span class="text-slate-400"><?= esc($tr['shift']) ?></span></td>
                            <td class="font-semibold"><?= esc($tr['operator']) ?></td>
                            <td><span class="erp-badge border <?= esc($meta['badge']) ?>"><?= esc($meta['short']) ?></span></td>
                            <td>
                                <span class="font-bold text-slate-800"><?= esc($tr['nama_instansi'] ?: '-') ?></span>
                                <?php if (! empty($tr['nama_produk'])): ?><span class="text-[9.5px] text-sky-700 ml-1">(<?= esc($tr['nama_produk']) ?>)</span><?php endif; ?>
                                <?php if (! empty($tr['keterangan'])): ?><span class="block text-[9.5px] text-slate-500"><?= esc($tr['keterangan']) ?></span><?php endif; ?>
                            </td>
                            <td class="font-mono font-semibold text-slate-700"><?= esc($tr['nomor_referensi']) ?></td>
                            <td class="text-right font-mono font-extrabold <?= $canPay ? 'text-rose-700' : 'text-emerald-700' ?>"><?= rp($tr['nominal']) ?></td>
                            <td class="text-center whitespace-nowrap">
                                <?php if ($canPay): ?>
                                    <span class="erp-badge bg-rose-100 text-rose-800 border border-rose-200">Belum Lunas</span>
                                <?php elseif ($tr['jenis'] === 'kupon_bbm'): ?>
                                    <span class="erp-badge bg-emerald-100 text-emerald-800 border border-emerald-200" title="Tgl lunas: <?= esc(tgl_id($tr['tanggal_lunas'])) ?> (<?= esc($tr['metode_lunas'] ?? '-') ?>)">✓ Lunas</span>
                                <?php else: ?>
                                    <span class="erp-badge bg-sky-50 text-sky-700 border border-sky-200">Bank/Langsung</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <?php if ($isPending): ?>
                                    <span class="erp-badge bg-amber-100 text-amber-800">Menunggu Verif</span>
                                <?php endif; ?>
                                <?php if (! empty($tr['bukti_foto'])): ?>
                                    <a href="<?= site_url('files/bukti_nontunai/' . rawurlencode($tr['bukti_foto'])) ?>" target="_blank" class="erp-badge bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100">📷 Bukti</a>
                                <?php else: ?>
                                    <span class="text-[10px] text-slate-300">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>

<!-- Modal Edit Instansi -->
<div id="modal-edit-inst" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="erp-card-header">
            <h3 class="text-xs font-bold text-slate-900">Edit Data Instansi / Pelanggan Kupon</h3>
            <button type="button" onclick="tutupModalEditInst()" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
        </div>
        <form method="POST" action="<?= site_url('kupon/instansi/edit') ?>" class="p-4 space-y-2.5">
            <?= csrf_field() ?>
            <input type="hidden" name="id_instansi_edit" id="ei_id">
            <div>
                <label class="erp-label">Nama Instansi</label>
                <input type="text" name="nama_instansi_edit" id="ei_nama" required class="erp-input">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="erp-label">Nama PIC</label>
                    <input type="text" name="pic_nama_edit" id="ei_pic" class="erp-input">
                </div>
                <div>
                    <label class="erp-label">Kontak / HP</label>
                    <input type="text" name="kontak_edit" id="ei_kontak" class="erp-input font-mono">
                </div>
            </div>
            <div>
                <label class="erp-label">Plafon Piutang (Rp, 0 = Tanpa Batas)</label>
                <input type="number" step="0.01" min="0" name="plafon_piutang_edit" id="ei_plafon" class="erp-input font-mono">
            </div>
            <div>
                <label class="erp-label">Alamat</label>
                <input type="text" name="alamat_edit" id="ei_alamat" class="erp-input">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalEditInst()" class="erp-btn erp-btn-ghost">Batal</button>
                <button type="submit" class="erp-btn erp-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function toggleAllKupon(master) {
    document.querySelectorAll('.chk-kupon').forEach(c => { c.checked = master.checked; });
}
function cekPilihKupon() {
    const n = document.querySelectorAll('.chk-kupon:checked').length;
    if (n === 0) {
        alert('Centang minimal 1 Kupon BBM yang belum lunas terlebih dahulu.');
        return false;
    }
    return confirm(`Tandai ${n} kupon BBM terpilih sebagai LUNAS dan catat ke Buku Kas Keuangan?`);
}
function bukaModalEditInst(id, nama, pic, kontak, alamat, plafon) {
    document.getElementById('ei_id').value = id;
    document.getElementById('ei_nama').value = nama;
    document.getElementById('ei_pic').value = pic;
    document.getElementById('ei_kontak').value = kontak;
    document.getElementById('ei_alamat').value = alamat;
    document.getElementById('ei_plafon').value = plafon;
    const m = document.getElementById('modal-edit-inst');
    m.classList.remove('hidden'); m.classList.add('flex');
}
function tutupModalEditInst() {
    const m = document.getElementById('modal-edit-inst');
    m.classList.add('hidden'); m.classList.remove('flex');
}
</script>
<?= $this->endSection() ?>

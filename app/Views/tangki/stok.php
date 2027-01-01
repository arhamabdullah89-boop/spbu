<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-sm font-extrabold text-slate-900">Kontrol Fisik Tangki Pendam &amp; Analisis Susut (Dipping)</h1>
        <p class="text-[10.5px] text-slate-500">Auto-sinkron stok awal kemarin, penerimaan LO, dan penjualan nozzle dengan deteksi toleransi susut ±0,50%.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <form method="GET" action="<?= site_url('tangki/stok') ?>" class="flex items-center gap-1.5">
            <input type="date" name="tanggal" value="<?= esc($tgl) ?>" onchange="this.form.submit()" class="erp-input w-36">
        </form>
        <a href="<?= site_url('tangki/cetak-susut') ?>" class="erp-btn erp-btn-emerald">Cetak Rekap Susut (PDF)</a>
        <?php if (in_array($userRole, ['admin', 'spv', 'pusat'], true)): ?>
            <a href="<?= site_url('tangki/master') ?>" class="erp-btn erp-btn-ghost">Switching Tangki →</a>
        <?php endif; ?>
    </div>
</div>

<!-- Form Input Celupan Tangki -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Form Input Celupan Harian — <?= esc(tgl_id($tgl)) ?></h2>
        <span id="edit_badge" class="erp-badge bg-sky-50 text-sky-700 border border-sky-200">AUTO-SYNC AKTIF</span>
    </div>

    <?php if (empty($tanks)): ?>
        <div class="p-5 text-center text-xs text-slate-500">Belum ada Master Tangki untuk unit ini. Silakan daftarkan di menu Pengaturan / Master Tangki.</div>
    <?php else: ?>
    <form method="POST" action="<?= site_url('tangki/stok/simpan') ?>" class="p-3 space-y-2.5">
        <?= csrf_field() ?>
        <input type="hidden" name="tanggal" value="<?= esc($tgl) ?>">

        <div id="shared_prod_warn" class="hidden px-2.5 py-1.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[10.5px]">
            <strong>Catatan Multi-Tangki:</strong> Produk ini memiliki lebih dari 1 tangki pendam. Total penjualan nozzle ditarik per produk — sesuaikan porsi penjualan tangki ini bila perlu.
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <div>
                <label class="erp-label">Pilih Tangki Pendam</label>
                <select name="kode_tangki" id="select_tangki" required onchange="onTangkiSelect()" class="erp-select font-semibold">
                    <?php foreach ($tanks as $tk): ?>
                        <option value="<?= esc($tk['kode_tangki']) ?>"><?= esc($tk['kode_tangki']) ?> — <?= esc($tk['nama_produk']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="erp-label">Produk BBM (Otomatis)</label>
                <input type="text" id="input_produk" readonly class="erp-input font-semibold">
            </div>
            <div>
                <label class="erp-label">Petugas Pengukur / SPV</label>
                <input type="text" name="petugas" id="petugas" value="<?= esc($userNama) ?>" required class="erp-input">
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
            <div>
                <label class="erp-label">Stok Awal Kemarin (L)</label>
                <input type="number" step="0.01" min="0" name="stok_awal" id="stok_awal" required oninput="hitungSusut()" class="erp-input font-mono">
            </div>
            <div>
                <label class="erp-label text-emerald-700">(+) Penerimaan LO (L)</label>
                <input type="number" step="0.01" min="0" name="penerimaan" id="penerimaan" required oninput="hitungSusut()" class="erp-input font-mono bg-emerald-50/40 border-emerald-300">
            </div>
            <div>
                <label class="erp-label text-sky-700">(-) Penjualan Nozzle (L)</label>
                <input type="number" step="0.01" min="0" name="penjualan" id="penjualan" required oninput="hitungSusut()" class="erp-input font-mono bg-sky-50/40 border-sky-300">
            </div>
            <div>
                <label class="erp-label text-amber-800">Hasil Fisik Celup (L)</label>
                <input type="number" step="0.01" min="0" name="stok_fisik" id="stok_fisik" placeholder="Masukkan hasil celup..." required oninput="hitungSusut()" class="erp-input font-mono font-bold border-amber-400 bg-amber-50/60">
            </div>
        </div>

        <!-- Live Calculation & Tolerance Preview Bar -->
        <div class="p-2.5 rounded-lg bg-slate-900 text-white flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-4 text-[11px]">
                <div>
                    <span class="text-[9px] uppercase text-slate-400 block">Stok Buku Teoritis</span>
                    <span id="prev_buku" class="text-sm font-extrabold font-mono text-sky-400">0,00 L</span>
                </div>
                <div class="h-7 w-px bg-slate-700"></div>
                <div>
                    <span class="text-[9px] uppercase text-slate-400 block">Selisih Susut / Gain</span>
                    <span id="prev_susut" class="text-sm font-extrabold font-mono text-slate-300">-</span>
                </div>
                <div class="h-7 w-px bg-slate-700"></div>
                <div>
                    <span class="text-[9px] uppercase text-slate-400 block">Kapasitas / Dead Stock</span>
                    <span id="prev_kap" class="text-[11px] font-mono text-slate-300">-</span>
                </div>
            </div>
            <button type="submit" class="erp-btn erp-btn-primary px-4">Simpan Hasil Celupan</button>
        </div>
    </form>
    <?php endif; ?>
</div>

<!-- 11-Column Dense Table -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Hasil Rekonsiliasi Tangki Tanggal <?= esc(tgl_id($tgl)) ?></h2>
        <span class="erp-badge bg-slate-100 text-slate-600">Toleransi Pertamina: ±0,50%</span>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-left">Kode Tangki</th>
                    <th class="text-left">Produk BBM</th>
                    <th class="text-right">Stok Awal (L)</th>
                    <th class="text-right text-emerald-700">Terima LO (L)</th>
                    <th class="text-right text-sky-700">Jual Nozzle (L)</th>
                    <th class="text-right">Stok Buku (L)</th>
                    <th class="text-right bg-amber-50 text-amber-900">Fisik Celup (L)</th>
                    <th class="text-right">Selisih Susut</th>
                    <th class="text-right">% Susut</th>
                    <th class="text-center">Status</th>
                    <th class="text-left">Petugas</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($kontrolList)): ?>
                    <tr><td colspan="12" class="text-center text-slate-400 py-6">Belum ada data celupan tangki pada tanggal <?= esc(tgl_id($tgl)) ?>.</td></tr>
                <?php else: ?>
                    <?php foreach ($kontrolList as $r): ?>
                        <?php
                        $susut  = (float) $r['selisih_susut'];
                        $persen = (float) $r['persen_susut'];
                        $over   = abs($persen) > 0.5;
                        ?>
                    <tr>
                        <td class="font-mono font-bold text-slate-900"><?= esc($r['kode_tangki']) ?></td>
                        <td class="font-semibold text-sky-700"><?= esc($r['nama_produk']) ?></td>
                        <td class="text-right font-mono"><?= num($r['stok_awal']) ?></td>
                        <td class="text-right font-mono text-emerald-700 font-semibold"><?= num($r['penerimaan']) ?></td>
                        <td class="text-right font-mono text-sky-700 font-semibold"><?= num($r['penjualan']) ?></td>
                        <td class="text-right font-mono font-bold"><?= num($r['stok_buku']) ?></td>
                        <td class="text-right font-mono font-extrabold bg-amber-50/70 text-amber-900"><?= num($r['stok_fisik']) ?></td>
                        <td class="text-right font-mono font-bold <?= $susut < 0 ? 'text-rose-600' : 'text-emerald-600' ?>"><?= num($susut, 1) ?> L</td>
                        <td class="text-right font-mono font-bold <?= $susut < 0 ? 'text-rose-600' : 'text-emerald-600' ?>"><?= num($persen, 2) ?>%</td>
                        <td class="text-center">
                            <?php if ($over): ?>
                                <span class="erp-badge bg-rose-100 text-rose-800 border border-rose-200">LEWAT ±0,5%</span>
                            <?php else: ?>
                                <span class="erp-badge bg-emerald-100 text-emerald-800 border border-emerald-200">NORMAL</span>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($r['petugas']) ?></td>
                        <td class="text-center">
                            <?php if (in_array($userRole, ['admin', 'spv', 'pusat'], true)): ?>
                            <form method="POST" action="<?= site_url('tangki/stok/hapus/' . (int) $r['id']) ?>" onsubmit="return confirm('Hapus catatan celupan tangki ini?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[10px]">Hapus</button>
                            </form>
                            <?php else: ?>
                                <span class="text-[10px] text-slate-400">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const tangkiMap = <?= json_encode($tangkiMap) ?>;

function onTangkiSelect() {
    const kode = document.getElementById('select_tangki')?.value;
    const d = tangkiMap[kode];
    if (!d) return;

    document.getElementById('input_produk').value = d.nama_produk;
    document.getElementById('stok_awal').value = d.stok_awal;
    document.getElementById('penerimaan').value = d.penerimaan;
    document.getElementById('penjualan').value = d.penjualan;
    document.getElementById('stok_fisik').value = d.stok_fisik;
    document.getElementById('petugas').value = d.petugas || '<?= esc($userNama, 'js') ?>';
    document.getElementById('prev_kap').textContent =
        Math.round(d.kapasitas_maks).toLocaleString('id-ID') + ' L / Dead ' + Math.round(d.dead_stock).toLocaleString('id-ID') + ' L';

    const badge = document.getElementById('edit_badge');
    badge.textContent = d.is_edit ? 'MODE EDIT DATA TERCATAT' : 'AUTO-SYNC AKTIF';

    const warn = document.getElementById('shared_prod_warn');
    if (d.shared_product) warn.classList.remove('hidden');
    else warn.classList.add('hidden');

    hitungSusut();
}

function hitungSusut() {
    const awal  = parseFloat(document.getElementById('stok_awal')?.value) || 0;
    const lo    = parseFloat(document.getElementById('penerimaan')?.value) || 0;
    const jual  = parseFloat(document.getElementById('penjualan')?.value) || 0;
    const rawF  = document.getElementById('stok_fisik')?.value;
    const buku  = (awal + lo) - jual;

    document.getElementById('prev_buku').textContent = buku.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' L';

    const elSusut = document.getElementById('prev_susut');
    if (rawF !== '' && rawF !== null && !isNaN(parseFloat(rawF))) {
        const fisik  = parseFloat(rawF);
        const susut  = fisik - buku;
        const persen = buku > 0 ? (susut / buku) * 100 : 0;
        const tanda  = susut > 0 ? '+' : '';
        elSusut.textContent = `${tanda}${susut.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} L (${tanda}${persen.toFixed(2)}%)`;
        elSusut.className = 'text-sm font-extrabold font-mono ' + (Math.abs(persen) > 0.5 ? 'text-rose-400' : (susut < 0 ? 'text-amber-300' : 'text-emerald-400'));
    } else {
        elSusut.textContent = 'Isi Fisik Celup...';
        elSusut.className = 'text-sm font-extrabold font-mono text-slate-400';
    }
}

window.addEventListener('DOMContentLoaded', onTangkiSelect);
</script>
<?= $this->endSection() ?>

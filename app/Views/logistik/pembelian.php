<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-sm font-extrabold text-slate-900">Penebusan SO Pertamina &amp; Rincian Pajak</h1>
        <p class="text-[10.5px] text-slate-500">Catat Sales Order (SO), DPP, PPN, PBBKB, PPh Pasal 22, potongan margin, dan arsip bukti bayar VA.</p>
    </div>
    <div class="flex items-center gap-2">
        <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
            <a href="<?= site_url('logistik/cetak-so-pajak') ?>" class="erp-btn erp-btn-emerald">Cetak Rekap SO &amp; Pajak (PDF)</a>
        <?php endif; ?>
        <a href="<?= site_url('logistik/penerimaan') ?>" class="erp-btn erp-btn-ghost">Penerimaan LO →</a>
    </div>
</div>

<!-- Compact KPI Strip -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
    <div class="erp-card px-3 py-2 border-l-[3px] border-l-sky-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total Volume Ditebus (Unit Aktif)</span>
        <p class="text-sm font-extrabold font-mono text-slate-900"><?= num($totLiter) ?> L <span class="text-[10px] text-slate-400">(<?= num($totLiter / 1000, 2) ?> KL)</span></p>
    </div>
    <div class="erp-card px-3 py-2 border-l-[3px] border-l-purple-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Akumulasi Pajak (PPN + PBBKB + PPh 22)</span>
        <p class="text-sm font-extrabold font-mono text-purple-700"><?= rp($totPajak) ?></p>
    </div>
    <div class="erp-card px-3 py-2 border-l-[3px] border-l-emerald-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total Pembayaran VA Pertamina</span>
        <p class="text-sm font-extrabold font-mono text-emerald-700"><?= rp($totBayar) ?></p>
    </div>
</div>

<!-- Form Input SO -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Form Input Penebusan SO Baru</h2>
        <div class="flex items-center gap-1.5">
            <span class="erp-badge bg-sky-50 text-sky-700 border border-sky-200">1 SO BISA &gt;1 PRODUK</span>
            <span class="erp-badge bg-emerald-50 text-emerald-700 border border-emerald-200">SERVER-VERIFIED TOTAL</span>
        </div>
    </div>
    <form method="POST" action="<?= site_url('logistik/pembelian/simpan') ?>" enctype="multipart/form-data" class="p-3 space-y-3">
        <?= csrf_field() ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
            <div>
                <label class="erp-label">Nomor SO Pertamina <span class="text-[9px] text-slate-400 font-normal">(boleh sama jika beda produk)</span></label>
                <input type="text" name="nomor_so" value="<?= esc(old('nomor_so') ?? '') ?>" placeholder="SO-XXXX..." required class="erp-input font-mono">
            </div>
            <div>
                <label class="erp-label">Tanggal Tebus</label>
                <input type="date" name="tanggal_tebus" value="<?= esc(old('tanggal_tebus') ?? date('Y-m-d')) ?>" required class="erp-input">
            </div>
            <div>
                <label class="erp-label">Produk BBM</label>
                <select name="nama_produk" id="nama_produk" required onchange="onProdukChange()" class="erp-select">
                    <?php if (! empty($produkList)): ?>
                        <?php $selectedProduk = old('nama_produk') ?? ''; ?>
                        <?php foreach ($produkList as $p):
                            $pJual   = (float) ($p['harga_jual'] ?? 0);
                            $pBeli   = (float) ($p['harga_beli'] ?? 0);
                            $pMargin = ($pBeli > 0 && $pJual > $pBeli) ? round($pJual - $pBeli, 2) : 0;
                        ?>
                            <option value="<?= esc($p['nama_produk']) ?>"
                                data-margin="<?= esc((string) $pMargin) ?>"
                                data-beli="<?= esc((string) $pBeli) ?>"
                                data-jual="<?= esc((string) $pJual) ?>"
                                <?= strcasecmp($selectedProduk, (string) $p['nama_produk']) === 0 ? 'selected' : '' ?>>
                                <?= esc($p['nama_produk']) ?><?= $pMargin > 0 ? ' (Margin ' . num($pMargin) . '/L)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="Pertalite" data-margin="0">Pertalite</option>
                        <option value="Bio Solar" data-margin="0">Bio Solar</option>
                        <option value="Pertamax" data-margin="0">Pertamax</option>
                        <option value="Dexlite" data-margin="0">Dexlite</option>
                    <?php endif; ?>
                </select>
            </div>
            <div>
                <label class="erp-label">Volume (KL) <span id="vol_liter_hint" class="text-sky-600 font-mono">0 L</span></label>
                <input type="number" step="0.01" min="0.01" name="volume_kl" id="vol_kl" value="<?= esc(old('volume_kl') ?? '') ?>" placeholder="8 / 16 / 24" required oninput="hitungTotal()" class="erp-input font-mono font-bold">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
            <div>
                <label class="erp-label">Subtotal / DPP (Rp)</label>
                <input type="number" step="0.01" min="0" name="harga_dpp" id="dpp" value="<?= esc(old('harga_dpp') ?? '0') ?>" required oninput="hitungTotal()" class="erp-input font-mono">
            </div>
            <div>
                <label class="erp-label">PPN (Rp)</label>
                <input type="number" step="0.01" min="0" name="ppn" id="ppn" value="<?= esc(old('ppn') ?? '0') ?>" oninput="hitungTotal()" class="erp-input font-mono">
            </div>
            <div>
                <label class="erp-label">PBBKB (Rp)</label>
                <input type="number" step="0.01" min="0" name="pbbkb" id="pbbkb" value="<?= esc(old('pbbkb') ?? '0') ?>" oninput="hitungTotal()" class="erp-input font-mono">
            </div>
            <div>
                <label class="erp-label text-purple-700">PPh Pasal 22 (Rp)</label>
                <input type="number" step="0.01" min="0" name="pph22" id="pph22" value="<?= esc(old('pph22') ?? '0') ?>" oninput="hitungTotal()" class="erp-input font-mono border-purple-300 bg-purple-50/40">
            </div>
            <div>
                <div class="flex items-center justify-between mb-0.5">
                    <label class="erp-label mb-0 text-amber-700">Pot. Margin (Rp)</label>
                    <button type="button" id="btn_auto_margin" onclick="isiMarginOtomatis()" class="text-[9px] px-1.5 py-px rounded bg-amber-100 text-amber-800 border border-amber-300 font-bold hover:bg-amber-200">Auto/L</button>
                </div>
                <input type="number" step="0.01" min="0" name="potongan_margin" id="potongan_margin" value="<?= esc(old('potongan_margin') ?? '0') ?>" oninput="autoMarginActive = false; hitungTotal();" class="erp-input font-mono border-amber-300 bg-amber-50/40">
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-center pt-1">
            <div class="lg:col-span-5">
                <label class="erp-label">Upload Bukti SO / Transfer VA (PDF/JPG/PNG, Maks 5MB)</label>
                <input type="file" name="bukti_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="block w-full text-[10.5px] text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-[10px] file:font-bold file:bg-slate-200 file:text-slate-700 hover:file:bg-slate-300">
            </div>
            <div class="lg:col-span-7 p-2.5 rounded-lg bg-slate-900 text-white flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[9px] uppercase text-slate-400 block">Estimasi Total Bayar Virtual Account (VA)</span>
                    <span id="tampil_total_va" class="text-base font-extrabold font-mono text-emerald-400">Rp 0</span>
                </div>
                <button type="submit" class="erp-btn erp-btn-emerald px-4">Simpan Penebusan SO</button>
            </div>
        </div>
    </form>
</div>

<!-- 14-Column Dense SO History Table -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Riwayat Penebusan SO Pertamina (<?= count($soList) ?> Data)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-center">No</th>
                    <th class="text-left">Nomor SO</th>
                    <th class="text-left">Tanggal</th>
                    <th class="text-left">Produk</th>
                    <th class="text-right">Vol (KL)</th>
                    <th class="text-right">Vol (L)</th>
                    <th class="text-right">Subtotal (DPP)</th>
                    <th class="text-right">PPN</th>
                    <th class="text-right">PBBKB</th>
                    <th class="text-right bg-purple-50 text-purple-800">PPh 22</th>
                    <th class="text-right bg-amber-50 text-amber-800">Pot. Margin</th>
                    <th class="text-right bg-emerald-50 text-emerald-800">Total Bayar VA</th>
                    <th class="text-center">Berkas</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($soList)): ?>
                    <tr><td colspan="14" class="text-center text-slate-400 py-6">Belum ada data penebusan SO Pertamina pada unit ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($soList as $i => $row): ?>
                    <tr>
                        <td class="text-center font-mono text-slate-400"><?= $i + 1 ?></td>
                        <td class="font-mono font-bold text-slate-900 whitespace-nowrap">
                            <?= esc($row['nomor_so']) ?>
                            <?php
                                $terimaKl = ((float) ($row['terima_liter'] ?? 0)) / 1000;
                                $volKl    = (float) $row['volume_kl'];
                                $jmlLo    = (int) ($row['jml_lo'] ?? 0);
                            ?>
                            <div class="mt-0.5 font-sans font-semibold text-[9px]">
                                <?php if ($terimaKl <= 0): ?>
                                    <span class="text-slate-400">Belum bongkar</span>
                                <?php elseif ($terimaKl + 0.001 < $volKl): ?>
                                    <span class="text-amber-700">Bongkar <?= num($terimaKl, 2) ?>/<?= num($volKl, 2) ?> KL (<?= $jmlLo ?>x LO)</span>
                                <?php else: ?>
                                    <span class="text-emerald-700">Selesai (<?= $jmlLo ?>x LO)</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="font-mono whitespace-nowrap"><?= esc(tgl_id($row['tanggal_tebus'])) ?></td>
                        <td class="font-semibold text-sky-700"><?= esc($row['nama_produk']) ?></td>
                        <td class="text-right font-mono"><?= num($row['volume_kl'], 2) ?></td>
                        <td class="text-right font-mono"><?= num($row['volume_liter']) ?></td>
                        <td class="text-right font-mono"><?= rp($row['harga_dpp']) ?></td>
                        <td class="text-right font-mono"><?= rp($row['ppn']) ?></td>
                        <td class="text-right font-mono"><?= rp($row['pbbkb']) ?></td>
                        <td class="text-right font-mono bg-purple-50/50 text-purple-800 font-semibold"><?= rp($row['pph22'] ?? 0) ?></td>
                        <td class="text-right font-mono bg-amber-50/50 text-amber-800">
                            <?= (float) ($row['potongan_margin'] ?? 0) > 0 ? '(-) ' . rp($row['potongan_margin']) : '-' ?>
                        </td>
                        <td class="text-right font-mono bg-emerald-50/60 text-emerald-800 font-extrabold"><?= rp($row['total_bayar']) ?></td>
                        <td class="text-center whitespace-nowrap">
                            <?php if (! empty($row['bukti_file'])): ?>
                                <a href="<?= site_url('files/bukti_so/' . rawurlencode($row['bukti_file'])) ?>" target="_blank" class="erp-badge bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100">Buka Bukti</a>
                            <?php else: ?>
                                <span class="text-slate-400">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
                            <form method="POST" action="<?= site_url('logistik/pembelian/hapus/' . (int) $row['id']) ?>" onsubmit="return confirm('Hapus penebusan SO ini?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[10px]">Hapus</button>
                            </form>
                            <?php else: ?>
                                <span class="text-[10px] text-slate-400">Admin</span>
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
let autoMarginActive = false;

function getSelectedMargin() {
    const sel = document.getElementById('nama_produk');
    if (!sel || !sel.options.length) return { rate: 0, nama: '' };
    const opt = sel.options[sel.selectedIndex];
    return {
        rate: parseFloat(opt?.dataset?.margin || '0') || 0,
        nama: opt?.value || ''
    };
}

function updateAutoMarginButton() {
    const btn = document.getElementById('btn_auto_margin');
    if (!btn) return;
    const { rate, nama } = getSelectedMargin();
    if (rate > 0) {
        btn.textContent = 'Auto ' + rate.toLocaleString('id-ID', { maximumFractionDigits: 2 }) + '/L';
        btn.title = 'Hitung otomatis potongan margin ' + nama + ' (Rp ' + rate.toLocaleString('id-ID') + '/Liter) dari Master Produk';
        btn.className = 'text-[9px] px-1.5 py-px rounded bg-amber-100 text-amber-800 border border-amber-300 font-bold hover:bg-amber-200';
    } else {
        btn.textContent = 'Margin 0/L';
        btn.title = 'Harga Beli ' + nama + ' belum diset di Master Produk';
        btn.className = 'text-[9px] px-1.5 py-px rounded bg-slate-100 text-slate-500 border border-slate-300 font-bold hover:bg-slate-200';
    }
}

function onProdukChange() {
    updateAutoMarginButton();
    if (autoMarginActive) {
        const kl = parseFloat(document.getElementById('vol_kl').value) || 0;
        const { rate } = getSelectedMargin();
        if (kl > 0 && rate > 0) {
            document.getElementById('potongan_margin').value = Math.round(kl * 1000 * rate);
        } else {
            autoMarginActive = false;
        }
    }
    hitungTotal();
}

function hitungTotal() {
    const kl  = parseFloat(document.getElementById('vol_kl').value) || 0;
    const dpp = parseFloat(document.getElementById('dpp').value) || 0;
    const ppn = parseFloat(document.getElementById('ppn').value) || 0;
    const pbb = parseFloat(document.getElementById('pbbkb').value) || 0;
    const pph = parseFloat(document.getElementById('pph22').value) || 0;

    if (autoMarginActive) {
        const { rate } = getSelectedMargin();
        if (rate > 0) {
            document.getElementById('potongan_margin').value = Math.round(kl * 1000 * rate);
        }
    }

    const pot = parseFloat(document.getElementById('potongan_margin').value) || 0;
    const liter = Math.round(kl * 1000);
    document.getElementById('vol_liter_hint').textContent = liter.toLocaleString('id-ID') + ' L';

    const totalVa = Math.max(0, Math.round((dpp + ppn + pbb + pph) - pot));
    document.getElementById('tampil_total_va').textContent = 'Rp ' + totalVa.toLocaleString('id-ID');
}

function isiMarginOtomatis() {
    const kl = parseFloat(document.getElementById('vol_kl').value) || 0;
    const liter = kl * 1000;
    if (liter <= 0) {
        alert('Isi Volume (KL) terlebih dahulu!');
        return;
    }
    const { rate, nama } = getSelectedMargin();
    if (rate <= 0) {
        alert('Margin untuk produk ' + nama + ' belum diatur di Master Produk (Harga Beli masih Rp 0). Silakan isi manual atau lengkapi di Pengaturan → Master Produk.');
        return;
    }
    autoMarginActive = true;
    document.getElementById('potongan_margin').value = Math.round(liter * rate);
    hitungTotal();
}

window.addEventListener('DOMContentLoaded', () => {
    updateAutoMarginButton();
    hitungTotal();
});
</script>
<?= $this->endSection() ?>

<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-sm font-extrabold text-slate-900">Penerimaan BBM &amp; Arsip Berkas LO Mobil Tangki</h1>
        <p class="text-[10.5px] text-slate-500">Catat bongkar Loading Order (LO) dari mobil tangki Pertamina ke tangki pendam beserta validasi kecocokan produk.</p>
    </div>
    <div class="flex flex-wrap items-center gap-1.5">
        <a href="<?= site_url('logistik/cetak-lo-bulanan') ?>" class="erp-btn erp-btn-emerald">Cetak Rekap LO Bulanan</a>
        <a href="<?= site_url('tangki/stok') ?>" class="erp-btn erp-btn-ghost">Kontrol Tangki →</a>
    </div>
</div>

<!-- Compact Summary Strip -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
    <div class="erp-card px-3 py-2 border-l-[3px] border-l-sky-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Total Penerimaan LO (Unit Aktif)</span>
        <p class="text-sm font-extrabold font-mono text-slate-900"><?= num($totKl, 2) ?> KL <span class="text-[10.5px] text-sky-700">(<?= num($totLiter) ?> Liter)</span></p>
    </div>
    <div class="erp-card px-3 py-2 border-l-[3px] border-l-emerald-600">
        <span class="text-[9.5px] font-bold uppercase text-slate-400">Jumlah Pengiriman Tercatat</span>
        <p class="text-sm font-extrabold font-mono text-emerald-700"><?= count($loList) ?> Mobil Tangki / LO</p>
    </div>
</div>

<!-- Form Input LO -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Form Pencatatan Bongkar LO Mobil Tangki</h2>
        <span class="erp-badge bg-sky-50 text-sky-700 border border-sky-200">ANTI-KONTAMINASI TANGKI</span>
    </div>
    <form method="POST" action="<?= site_url('logistik/penerimaan/simpan') ?>" enctype="multipart/form-data" class="p-3 space-y-2.5">
        <?= csrf_field() ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
            <div>
                <label class="erp-label">Tanggal &amp; Jam Terima (WITA)</label>
                <div class="grid grid-cols-[1fr_92px] gap-1.5">
                    <input type="date" name="tanggal_terima" value="<?= esc(old('tanggal_terima') ?? date('Y-m-d')) ?>" required class="erp-input">
                    <input type="time" name="jam_terima" value="<?= esc(old('jam_terima') ?? date('H:i')) ?>" required class="erp-input font-mono" title="Jam tiba / bongkar mobil tangki">
                </div>
            </div>
            <div>
                <label class="erp-label">Nomor SO Referensi</label>
                <input type="text" name="nomor_so" id="input_nomor_so" list="so_datalist" value="<?= esc(old('nomor_so') ?? '') ?>" placeholder="Ketik / pilih No. SO..." required oninput="updateSoHint()" class="erp-input font-mono">
                <datalist id="so_datalist">
                    <?php foreach ($soList as $so): ?>
                        <option value="<?= esc($so['nomor_so']) ?>"><?= esc($so['nama_produk']) ?> — Order <?= num($so['volume_kl'], 2) ?> KL | Sisa <?= num($so['sisa_kl'], 2) ?> KL</option>
                    <?php endforeach; ?>
                </datalist>
                <div id="so_quota_hint" class="mt-0.5 text-[9.5px] text-slate-500"></div>
            </div>
            <div>
                <label class="erp-label">Nomor LO / Surat Jalan</label>
                <input type="text" name="nomor_lo" value="<?= esc(old('nomor_lo') ?? '') ?>" placeholder="LO-XXXX..." required class="erp-input font-mono">
            </div>
            <div>
                <label class="erp-label">Nomor Polisi Mobil Tangki</label>
                <input type="text" name="nomor_polisi" value="<?= esc(old('nomor_polisi') ?? '') ?>" placeholder="DD 1234 XX" required class="erp-input font-mono uppercase">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
            <div>
                <label class="erp-label">Produk BBM</label>
                <select name="nama_produk" required class="erp-select">
                    <?php if (! empty($produkList)): ?>
                        <?php foreach ($produkList as $p): ?>
                            <option value="<?= esc($p['nama_produk']) ?>"><?= esc($p['nama_produk']) ?></option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="Pertalite">Pertalite</option>
                        <option value="Bio Solar">Bio Solar</option>
                        <option value="Pertamax">Pertamax</option>
                        <option value="Dexlite">Dexlite</option>
                    <?php endif; ?>
                </select>
            </div>
            <div>
                <label class="erp-label">Volume (KL) <span id="vol_liter_preview" class="text-sky-600 font-mono">0 Liter</span></label>
                <input type="number" step="0.01" min="0.01" name="volume_kl" id="vol_kl" value="<?= esc(old('volume_kl') ?? '') ?>" placeholder="8 / 16" required oninput="updateLiter()" class="erp-input font-mono font-bold">
            </div>
            <div>
                <label class="erp-label">Tangki Pendam Tujuan</label>
                <select name="tangki_tujuan" required class="erp-select">
                    <option value="">-- Pilih Tangki --</option>
                    <?php foreach ($tangkiList as $tk): ?>
                        <option value="<?= esc($tk['kode_tangki']) ?>"><?= esc($tk['kode_tangki']) ?> (<?= esc($tk['nama_produk']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="erp-label">Petugas Penerima / Pengawas</label>
                <input type="text" name="penerima" value="<?= esc(old('penerima') ?? $userNama) ?>" required class="erp-input">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-100">
            <div>
                <label class="erp-label">Upload Scan / Foto Surat LO (PDF/JPG/PNG, Maks 5MB)</label>
                <input type="file" name="bukti_lo" accept=".pdf,.jpg,.jpeg,.png,.webp" class="block text-[10.5px] text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-[10px] file:font-bold file:bg-slate-200 file:text-slate-700 hover:file:bg-slate-300">
            </div>
            <button type="submit" class="erp-btn erp-btn-primary px-5">Simpan Penerimaan LO</button>
        </div>
    </form>
</div>

<!-- 12-Column Dense LO Table -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Riwayat Penerimaan BBM (Loading Order)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-center">No</th>
                    <th class="text-left">Tanggal / Jam</th>
                    <th class="text-left">Nomor SO</th>
                    <th class="text-left">Nomor LO</th>
                    <th class="text-left">No. Polisi</th>
                    <th class="text-left">Produk</th>
                    <th class="text-right">Vol (KL)</th>
                    <th class="text-right">Vol (Liter)</th>
                    <th class="text-left">Tangki Tujuan</th>
                    <th class="text-left">Penerima</th>
                    <th class="text-center">Berkas LO</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($loList)): ?>
                    <tr><td colspan="12" class="text-center text-slate-400 py-6">Belum ada data penerimaan BBM (LO) pada unit ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($loList as $i => $r): ?>
                    <tr>
                        <td class="text-center font-mono text-slate-400"><?= $i + 1 ?></td>
                        <td class="font-mono whitespace-nowrap">
                            <div><?= esc(tgl_id($r['tanggal_terima'])) ?></div>
                            <?php if (! empty($r['jam_terima'])): ?>
                                <div class="text-[9.5px] font-semibold text-sky-700"><?= esc(substr((string) $r['jam_terima'], 0, 5)) ?> WITA</div>
                            <?php else: ?>
                                <div class="text-[9.5px] text-slate-400">-</div>
                            <?php endif; ?>
                        </td>
                        <td class="font-mono text-slate-600"><?= esc($r['nomor_so']) ?></td>
                        <td class="font-mono font-bold text-slate-900"><?= esc($r['nomor_lo']) ?></td>
                        <td class="font-mono font-semibold"><?= esc($r['nomor_polisi']) ?></td>
                        <td class="font-semibold text-sky-700"><?= esc($r['nama_produk']) ?></td>
                        <td class="text-right font-mono"><?= num($r['volume_kl'], 2) ?></td>
                        <td class="text-right font-mono font-bold text-emerald-700"><?= num($r['volume_liter']) ?></td>
                        <td><span class="erp-badge bg-slate-100 text-slate-700 font-mono"><?= esc($r['tangki_tujuan']) ?></span></td>
                        <td><?= esc($r['penerima']) ?></td>
                        <td class="text-center">
                            <?php if (! empty($r['bukti_lo'])): ?>
                                <a href="<?= site_url('files/bukti_lo/' . rawurlencode($r['bukti_lo'])) ?>" target="_blank" class="erp-badge bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100">Lihat LO</a>
                            <?php else: ?>
                                <span class="text-[10px] text-slate-400">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if (in_array($userRole, ['admin', 'spv', 'pusat'], true)): ?>
                            <form method="POST" action="<?= site_url('logistik/penerimaan/hapus/' . (int) $r['id']) ?>" onsubmit="return confirm('Hapus penerimaan LO ini?');">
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
const SO_ITEMS = <?= json_encode(array_map(static fn ($s) => [
    'nomor_so'    => (string) $s['nomor_so'],
    'nama_produk' => (string) $s['nama_produk'],
    'volume_kl'   => (float) $s['volume_kl'],
    'sisa_kl'     => (float) $s['sisa_kl'],
], $soList), JSON_UNESCAPED_UNICODE) ?>;

function updateLiter() {
    const kl = parseFloat(document.getElementById('vol_kl')?.value) || 0;
    document.getElementById('vol_liter_preview').textContent = Math.round(kl * 1000).toLocaleString('id-ID') + ' Liter';
}

function updateSoHint() {
    const val = (document.getElementById('input_nomor_so')?.value || '').trim();
    const hint = document.getElementById('so_quota_hint');
    if (!hint) return;
    if (!val) {
        hint.textContent = '';
        return;
    }
    const matches = SO_ITEMS.filter(item => item.nomor_so.toLowerCase() === val.toLowerCase());
    if (matches.length === 0) {
        hint.textContent = 'No. SO belum tercatat di penebusan.';
        hint.className = 'mt-0.5 text-[9.5px] text-amber-600';
        return;
    }
    hint.textContent = matches.map(m => `${m.nama_produk}: sisa ${m.sisa_kl.toLocaleString('id-ID', { maximumFractionDigits: 2 })} / ${m.volume_kl.toLocaleString('id-ID', { maximumFractionDigits: 2 })} KL`).join(' • ');
    hint.className = 'mt-0.5 text-[9.5px] font-semibold text-sky-700';

    if (matches.length === 1) {
        const prodSelect = document.querySelector('select[name="nama_produk"]');
        if (prodSelect) {
            for (const opt of prodSelect.options) {
                if (opt.value.toLowerCase() === matches[0].nama_produk.toLowerCase()) {
                    prodSelect.value = opt.value;
                    break;
                }
            }
        }
    }
}

window.addEventListener('DOMContentLoaded', () => {
    updateLiter();
    updateSoHint();
});
</script>
<?= $this->endSection() ?>

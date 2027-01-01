<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-sm font-extrabold text-slate-900">Master Tangki Pendam &amp; Alih Fungsi (Switching BBM)</h1>
        <p class="text-[10.5px] text-slate-500">Kelola spesifikasi kapasitas tangki dan catat histori switching produk BBM secara transaksional per unit.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="<?= site_url('tangki/stok') ?>" class="erp-btn erp-btn-emerald">← Kontrol Celupan Tangki</a>
        <a href="<?= site_url('logistik/penerimaan') ?>" class="erp-btn erp-btn-ghost">Penerimaan LO →</a>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-12 gap-3">
    <!-- Add Tank Form (4 cols) -->
    <div class="erp-card xl:col-span-4 h-fit">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">Tambah Tangki Pendam Baru</h2>
        </div>
        <form method="POST" action="<?= site_url('tangki/master/tambah') ?>" class="p-3 space-y-2.5">
            <?= csrf_field() ?>
            <div>
                <label class="erp-label">Kode Tangki</label>
                <input type="text" name="kode_tangki" placeholder="Contoh: T1-PERTALITE" required class="erp-input font-mono">
            </div>
            <div>
                <label class="erp-label">Produk BBM Saat Ini</label>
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
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="erp-label">Kapasitas Maks (L)</label>
                    <input type="number" step="0.01" min="1" name="kapasitas_maks" value="30000" required class="erp-input font-mono">
                </div>
                <div>
                    <label class="erp-label">Dead Stock (L)</label>
                    <input type="number" step="0.01" min="0" name="dead_stock" value="1500" required class="erp-input font-mono">
                </div>
            </div>
            <div>
                <label class="erp-label">Keterangan Lokasi</label>
                <input type="text" name="keterangan" placeholder="Area tangki utara / selatan..." class="erp-input">
            </div>
            <button type="submit" class="w-full erp-btn erp-btn-primary">Simpan Tangki Pendam</button>
        </form>
    </div>

    <!-- Tank Cards with Inline Switching Form (8 cols) -->
    <div class="xl:col-span-8 grid grid-cols-1 md:grid-cols-2 gap-3">
        <?php if (empty($tangkiList)): ?>
            <div class="erp-card p-6 md:col-span-2 text-center text-slate-400">Belum ada tangki pendam terdaftar pada unit ini.</div>
        <?php else: ?>
            <?php foreach ($tangkiList as $tk): ?>
            <div class="erp-card flex flex-col">
                <div class="erp-card-header">
                    <div>
                        <span class="font-mono font-extrabold text-xs text-slate-900"><?= esc($tk['kode_tangki']) ?></span>
                        <span class="ml-1.5 erp-badge bg-sky-100 text-sky-800"><?= esc($tk['nama_produk']) ?></span>
                    </div>
                    <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
                    <form method="POST" action="<?= site_url('tangki/master/hapus/' . (int) $tk['id']) ?>" onsubmit="return confirm('Hapus tangki ini?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[10px]">Hapus</button>
                    </form>
                    <?php endif; ?>
                </div>
                <div class="p-3 space-y-2.5 flex-1">
                    <div class="grid grid-cols-2 gap-2 text-[10.5px] bg-slate-50 p-2 rounded border border-slate-200 font-mono">
                        <div><span class="text-slate-400 block text-[9px] font-sans uppercase font-bold">Kapasitas</span><strong><?= num($tk['kapasitas_maks']) ?> L</strong></div>
                        <div><span class="text-slate-400 block text-[9px] font-sans uppercase font-bold">Dead Stock</span><strong class="text-rose-700"><?= num($tk['dead_stock']) ?> L</strong></div>
                    </div>

                    <!-- Switching Form -->
                    <form method="POST" action="<?= site_url('tangki/master/switching') ?>" class="pt-2 border-t border-slate-100 space-y-2" onsubmit="return confirm('Yakin ingin mengalihfungsikan (switching) produk pada tangki ini?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_tangki" value="<?= (int) $tk['id'] ?>">
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700">Alih Fungsi / Switching Produk</p>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="erp-label">Produk Baru</label>
                                <select name="produk_baru" required class="erp-select">
                                    <?php foreach ($produkList as $p): ?>
                                        <option value="<?= esc($p['nama_produk']) ?>" <?= $p['nama_produk'] === $tk['nama_produk'] ? 'selected' : '' ?>><?= esc($p['nama_produk']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="erp-label">Sisa Stok Lama (L)</label>
                                <input type="number" step="0.01" min="0" name="sisa_stok_lama" value="0" required class="erp-input font-mono">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="erp-label">Alasan Switching</label>
                                <input type="text" name="alasan" placeholder="Kurang permintaan..." required class="erp-input">
                            </div>
                            <div>
                                <label class="erp-label">Petugas SPV</label>
                                <input type="text" name="petugas" value="<?= esc($userNama) ?>" required class="erp-input">
                            </div>
                        </div>
                        <button type="submit" class="w-full erp-btn bg-amber-600 hover:bg-amber-700 text-white font-bold">Proses Switching Produk</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Switching History Table -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Riwayat Alih Fungsi / Switching Tangki (25 Terakhir)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-center">No</th>
                    <th class="text-left">Tanggal</th>
                    <th class="text-left">Tangki</th>
                    <th class="text-left">Produk Asal</th>
                    <th class="text-left">Produk Baru</th>
                    <th class="text-right">Sisa Stok Lama</th>
                    <th class="text-left">Alasan Alih Fungsi</th>
                    <th class="text-left">Petugas SPV</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($switchingLogs)): ?>
                    <tr><td colspan="8" class="text-center text-slate-400 py-5">Belum ada riwayat switching tangki pada unit ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($switchingLogs as $i => $lg): ?>
                    <tr>
                        <td class="text-center font-mono text-slate-400"><?= $i + 1 ?></td>
                        <td class="font-mono"><?= esc(tgl_id($lg['tanggal'])) ?></td>
                        <td class="font-mono font-bold text-slate-900"><?= esc($lg['kode_tangki']) ?></td>
                        <td><span class="erp-badge bg-slate-100 text-slate-700"><?= esc($lg['produk_lama']) ?></span></td>
                        <td><span class="erp-badge bg-emerald-100 text-emerald-800"><?= esc($lg['produk_baru']) ?></span></td>
                        <td class="text-right font-mono"><?= num($lg['sisa_stok_lama'], 2) ?> L</td>
                        <td><?= esc($lg['alasan']) ?></td>
                        <td class="font-semibold"><?= esc($lg['petugas']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

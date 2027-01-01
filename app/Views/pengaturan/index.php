<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-sm font-extrabold text-slate-900">Pengaturan Master Data &amp; Manajemen Keamanan Akun</h1>
        <p class="text-[10.5px] text-slate-500">Unit Aktif: <strong class="text-slate-800"><?= esc($spbuLengkap) ?></strong> &bull; Konfigurasi profil SPBU, operator, tangki, nozzle, harga BBM, dan akun pengguna.</p>
    </div>
    <div class="flex flex-wrap items-center gap-1.5 text-[10.5px]">
        <a href="#operator" class="erp-btn erp-btn-ghost py-1 px-2">Operator</a>
        <a href="#tangki" class="erp-btn erp-btn-ghost py-1 px-2">Tangki</a>
        <a href="#nozzle" class="erp-btn erp-btn-ghost py-1 px-2">Nozzle</a>
        <a href="#produk" class="erp-btn erp-btn-ghost py-1 px-2">Produk &amp; Harga</a>
        <a href="#users" class="erp-btn erp-btn-ghost py-1 px-2">Akun User</a>
    </div>
</div>

<!-- 1. Profil SPBU & Skema Shift -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">1. Profil Identitas SPBU &amp; Skema Shift</h2>
    </div>
    <form method="POST" action="<?= site_url('pengaturan/spbu') ?>" class="p-3 grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-end">
        <?= csrf_field() ?>
        <div>
            <label class="erp-label">Nama / Nomor SPBU</label>
            <input type="text" name="nama_spbu" value="<?= esc($pengaturan['nama_spbu']) ?>" required class="erp-input font-semibold">
        </div>
        <div>
            <label class="erp-label">Skema Jumlah Shift per Hari</label>
            <select name="jumlah_shift" class="erp-select">
                <option value="2" <?= (int) $pengaturan['jumlah_shift'] === 2 ? 'selected' : '' ?>>2 Shift (Pagi &amp; Siang/Malam)</option>
                <option value="3" <?= (int) $pengaturan['jumlah_shift'] === 3 ? 'selected' : '' ?>>3 Shift (24 Jam: Pagi, Sore, Malam)</option>
            </select>
        </div>
        <div>
            <button type="submit" class="w-full erp-btn erp-btn-primary">Simpan Profil &amp; Shift</button>
        </div>
    </form>
</div>

<!-- 2 & 3: Master Operator + Master Tangki -->
<div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
    <!-- 2. Master Operator -->
    <div id="operator" class="erp-card">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">2. Master Data Operator Dispenser</h2>
            <span class="erp-badge bg-sky-50 text-sky-700 font-mono"><?= count($operatorList) ?> Orang</span>
        </div>
        <form method="POST" action="<?= site_url('pengaturan/operator/tambah') ?>" class="p-3 grid grid-cols-1 sm:grid-cols-3 gap-2 border-b border-slate-100">
            <?= csrf_field() ?>
            <input type="text" name="nama_operator" placeholder="Nama operator..." required class="erp-input">
            <input type="text" name="keterangan_operator" placeholder="Keterangan / posisi..." class="erp-input">
            <button type="submit" class="erp-btn erp-btn-primary">+ Tambah Operator</button>
        </form>
        <div class="overflow-x-auto max-h-60 overflow-y-auto">
            <table class="erp-table">
                <thead>
                    <tr><th class="text-center w-8">No</th><th class="text-left">Nama Operator</th><th class="text-left">Keterangan</th><th class="text-center">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($operatorList)): ?>
                        <tr><td colspan="4" class="text-center text-slate-400 py-4">Belum ada operator.</td></tr>
                    <?php else: ?>
                        <?php foreach ($operatorList as $i => $op): ?>
                        <tr>
                            <td class="text-center font-mono text-slate-400"><?= $i + 1 ?></td>
                            <td class="font-bold text-slate-800"><?= esc($op['nama_operator']) ?></td>
                            <td class="text-slate-500"><?= esc($op['keterangan'] ?: '-') ?></td>
                            <td class="text-center">
                                <form method="POST" action="<?= site_url('pengaturan/operator/hapus/' . (int) $op['id']) ?>" onsubmit="return confirm('Hapus operator ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[10px]">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. Master Tangki -->
    <div id="tangki" class="erp-card">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">3. Master Tangki Pendam</h2>
            <span class="erp-badge bg-emerald-50 text-emerald-700 font-mono"><?= count($tangkiList) ?> Unit</span>
        </div>
        <form method="POST" action="<?= site_url('pengaturan/tangki/tambah') ?>" class="p-3 grid grid-cols-2 sm:grid-cols-5 gap-1.5 border-b border-slate-100">
            <?= csrf_field() ?>
            <input type="text" name="kode_tangki" placeholder="Kode (T1)" required class="erp-input font-mono">
            <select name="nama_produk_tangki" required class="erp-select">
                <?php if (! empty($produkList)): ?>
                    <?php foreach ($produkList as $pr): ?>
                        <option value="<?= esc($pr['nama_produk']) ?>"><?= esc($pr['nama_produk']) ?></option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option value="Pertalite">Pertalite</option>
                    <option value="Bio Solar">Bio Solar</option>
                    <option value="Pertamax">Pertamax</option>
                    <option value="Dexlite">Dexlite</option>
                <?php endif; ?>
            </select>
            <input type="number" step="0.01" name="kapasitas_maks" value="30000" placeholder="Kap (L)" required class="erp-input font-mono">
            <input type="number" step="0.01" name="dead_stock" value="2000" placeholder="Dead (L)" required class="erp-input font-mono">
            <button type="submit" class="erp-btn erp-btn-primary col-span-2 sm:col-span-1">+ Tangki</button>
        </form>
        <div class="overflow-x-auto max-h-60 overflow-y-auto">
            <table class="erp-table">
                <thead>
                    <tr><th class="text-left">Kode</th><th class="text-left">Produk</th><th class="text-right">Kapasitas</th><th class="text-right">Dead Stock</th><th class="text-center">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($tangkiList)): ?>
                        <tr><td colspan="5" class="text-center text-slate-400 py-4">Belum ada tangki.</td></tr>
                    <?php else: ?>
                        <?php foreach ($tangkiList as $tk): ?>
                        <tr>
                            <td class="font-mono font-bold text-slate-900"><?= esc($tk['kode_tangki']) ?></td>
                            <td class="font-semibold text-sky-700"><?= esc($tk['nama_produk']) ?></td>
                            <td class="text-right font-mono"><?= num($tk['kapasitas_maks']) ?> L</td>
                            <td class="text-right font-mono text-rose-600"><?= num($tk['dead_stock']) ?> L</td>
                            <td class="text-center">
                                <form method="POST" action="<?= site_url('pengaturan/tangki/hapus/' . (int) $tk['id']) ?>" onsubmit="return confirm('Hapus tangki ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[10px]">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 4. Master Nozzle Dispenser -->
<div id="nozzle" class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">4. Master Nozzle Dispenser (<?= count($nozzleList) ?> Nozzle)</h2>
    </div>
    <form method="POST" action="<?= site_url('pengaturan/nozzle/tambah') ?>" class="p-3 grid grid-cols-1 sm:grid-cols-4 gap-2 border-b border-slate-100">
        <?= csrf_field() ?>
        <input type="text" name="kode_nozzle" placeholder="Kode Nozzle (N1-PLT)" required class="erp-input font-mono">
        <select name="nama_produk_nozzle" required class="erp-select">
            <?php if (! empty($produkList)): ?>
                <?php foreach ($produkList as $pr): ?>
                    <option value="<?= esc($pr['nama_produk']) ?>"><?= esc($pr['nama_produk']) ?></option>
                <?php endforeach; ?>
            <?php else: ?>
                <option value="Pertalite">Pertalite</option>
                <option value="Bio Solar">Bio Solar</option>
                <option value="Pertamax">Pertamax</option>
            <?php endif; ?>
        </select>
        <input type="text" name="keterangan_nozzle" placeholder="Pulau 1 / Dispenser A..." class="erp-input">
        <button type="submit" class="erp-btn erp-btn-primary">+ Tambah Nozzle</button>
    </form>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr><th class="text-center w-8">No</th><th class="text-left">Kode Nozzle</th><th class="text-left">Produk BBM</th><th class="text-left">Keterangan Lokasi</th><th class="text-center">Aksi</th></tr>
            </thead>
            <tbody>
                <?php if (empty($nozzleList)): ?>
                    <tr><td colspan="5" class="text-center text-slate-400 py-4">Belum ada nozzle dispenser terdaftar.</td></tr>
                <?php else: ?>
                    <?php foreach ($nozzleList as $i => $nz): ?>
                    <tr>
                        <td class="text-center font-mono text-slate-400"><?= $i + 1 ?></td>
                        <td class="font-mono font-bold text-sky-700"><?= esc($nz['kode_nozzle']) ?></td>
                        <td class="font-semibold"><?= esc($nz['nama_produk']) ?></td>
                        <td class="text-slate-500"><?= esc($nz['keterangan'] ?: '-') ?></td>
                        <td class="text-center">
                            <form method="POST" action="<?= site_url('pengaturan/nozzle/hapus/' . (int) $nz['id']) ?>" onsubmit="return confirm('Hapus nozzle ini?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[10px]">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 5. Master Produk BBM, Harga Jual & Margin (Valid HTML5 form="..." structure!) -->
<div id="produk" class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">5. Master Produk BBM, Harga Modal, Harga Jual &amp; Margin</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-center w-8">No</th>
                    <th class="text-left">Nama Produk BBM</th>
                    <th class="text-right">Harga Beli / Modal (Rp)</th>
                    <th class="text-right">Harga Jual (Rp)</th>
                    <th class="text-right">Margin / Liter</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($produkList)): ?>
                    <tr><td colspan="6" class="text-center text-slate-400 py-4">Belum ada produk BBM terdaftar.</td></tr>
                <?php else: ?>
                    <?php foreach ($produkList as $i => $pr): ?>
                        <?php $margin = (float) $pr['harga_jual'] - (float) $pr['harga_beli']; ?>
                    <tr>
                        <td class="text-center font-mono text-slate-400"><?= $i + 1 ?></td>
                        <td class="font-bold text-slate-900"><?= esc($pr['nama_produk']) ?></td>
                        <td class="text-right">
                            <input type="number" step="0.01" min="0" name="harga_beli" value="<?= (float) $pr['harga_beli'] ?>" form="form-prod-<?= (int) $pr['id'] ?>" class="erp-input w-32 ml-auto text-right font-mono">
                        </td>
                        <td class="text-right">
                            <input type="number" step="0.01" min="1" name="harga_jual" value="<?= (float) $pr['harga_jual'] ?>" form="form-prod-<?= (int) $pr['id'] ?>" class="erp-input w-32 ml-auto text-right font-mono font-bold text-sky-700">
                        </td>
                        <td class="text-right font-mono font-bold <?= $margin >= 0 ? 'text-emerald-700' : 'text-rose-600' ?>"><?= rp($margin) ?></td>
                        <td class="text-center whitespace-nowrap">
                            <form id="form-prod-<?= (int) $pr['id'] ?>" method="POST" action="<?= site_url('pengaturan/produk/update') ?>" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $pr['id'] ?>">
                                <button type="submit" class="erp-btn erp-btn-emerald py-0.5 px-2 text-[10px]">Update</button>
                            </form>
                            <form method="POST" action="<?= site_url('pengaturan/produk/hapus/' . (int) $pr['id']) ?>" class="inline" onsubmit="return confirm('Hapus produk BBM ini?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[10px]">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <form method="POST" action="<?= site_url('pengaturan/produk/tambah') ?>" class="p-3 bg-slate-50 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-4 gap-2">
        <?= csrf_field() ?>
        <input type="text" name="nama_produk_baru" placeholder="Nama Produk Baru (Pertamax Turbo...)" required class="erp-input bg-white">
        <input type="number" step="0.01" min="0" name="harga_beli_baru" placeholder="Harga Modal / Beli (Rp)" required class="erp-input bg-white font-mono">
        <input type="number" step="0.01" min="1" name="harga_jual_baru" placeholder="Harga Jual (Rp)" required class="erp-input bg-white font-mono">
        <button type="submit" class="erp-btn erp-btn-primary">+ Tambah / Update Produk</button>
    </form>
</div>

<!-- 6. Manajemen Akun Pengguna & Login HP Operator Nozzle -->
<div id="users" class="erp-card">
    <div class="erp-card-header flex-wrap">
        <div>
            <h2 class="text-xs font-bold text-slate-800">6. Manajemen Akun Pengguna &amp; Akun Login HP Operator Nozzle</h2>
            <p class="text-[10px] text-slate-400">Buat username &amp; password masing-masing operator nozzle agar mereka bisa input meter akhir langsung lewat HP.</p>
        </div>
        <div class="flex items-center gap-1.5">
            <span class="erp-badge bg-sky-50 text-sky-700 border border-sky-200 font-mono">URL Login HP: <?= esc(site_url('login')) ?></span>
            <span class="erp-badge bg-emerald-50 text-emerald-700 border border-emerald-200">BCRYPT SECURED</span>
        </div>
    </div>

    <form method="POST" action="<?= site_url('pengaturan/user/tambah') ?>" class="p-3 space-y-2.5 border-b border-slate-100 bg-slate-50/50">
        <?= csrf_field() ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2">
            <div>
                <label class="erp-label">Username Login</label>
                <input type="text" name="username_baru" id="usr_username_baru" placeholder="op_budi" required class="erp-input bg-white font-mono">
            </div>
            <div>
                <label class="erp-label">Nama Lengkap Operator / Staf</label>
                <input type="text" name="nama_user_baru" id="usr_nama_baru" placeholder="Budi Santoso" required class="erp-input bg-white">
            </div>
            <div>
                <label class="erp-label">Password (Min 6 Char)</label>
                <input type="password" name="password_baru" placeholder="••••••••" minlength="6" required class="erp-input bg-white">
            </div>
            <div>
                <label class="erp-label">Jabatan / Role Akses</label>
                <select name="role_baru" id="role_baru_sel" onchange="toggleNozzlePicker()" class="erp-select bg-white font-semibold">
                    <option value="operator">📱 Operator Nozzle (Login HP)</option>
                    <option value="kasir">Kasir Shift</option>
                    <option value="spv">Supervisor (SPV)</option>
                    <option value="admin">Admin / Manager</option>
                    <?php if ($isPusat): ?>
                        <option value="pusat">Direksi / Pusat (All Unit)</option>
                    <?php endif; ?>
                </select>
            </div>
            <div>
                <label class="erp-label">Unit SPBU</label>
                <?php if ($isPusat): ?>
                    <select name="spbu_user_baru" class="erp-select bg-white">
                        <?php foreach ($spbuUnits as $u): ?>
                            <option value="<?= (int) $u['id'] ?>" <?= (int) $u['id'] === (int) $spbuId ? 'selected' : '' ?>><?= esc($u['nama_spbu']) ?></option>
                        <?php endforeach; ?>
                        <option value="0">Pusat (Semua Unit)</option>
                    </select>
                <?php else: ?>
                    <input type="text" readonly value="<?= esc($spbuNama) ?>" class="erp-input">
                <?php endif; ?>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full erp-btn erp-btn-primary">+ Buat Akun</button>
            </div>
        </div>

        <!-- Optional Nozzle Assignment Checkboxes (Shown for Operator Role) -->
        <div id="box-assign-nozzle" class="p-2.5 rounded-lg bg-sky-50/70 border border-sky-200 space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-1">
                <span class="text-[10px] font-extrabold uppercase text-sky-900">Penugasan Nozzle Khusus untuk Operator Ini (Opsional)</span>
                <span class="text-[9.5px] text-sky-700">Kosongkan centang jika operator boleh memilih semua nozzle di unit <?= esc($spbuNama) ?>.</span>
            </div>
            <?php if (! empty($allNozzles)): ?>
            <div class="flex flex-wrap gap-1.5">
                <?php foreach ($allNozzles as $nz): ?>
                <label class="inline-flex items-center gap-1.5 px-2 py-1 rounded bg-white border border-sky-200 hover:border-sky-400 cursor-pointer text-[10.5px]">
                    <input type="checkbox" name="assigned_nozzles[]" value="<?= esc($nz['kode_nozzle']) ?>" class="rounded text-sky-600">
                    <span class="font-mono font-semibold text-slate-800"><?= esc($nz['kode_nozzle']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-left">Username</th>
                    <th class="text-left">Nama Lengkap</th>
                    <th class="text-center">Role</th>
                    <th class="text-center">Unit</th>
                    <th class="text-left">Nozzle Tugas (HP)</th>
                    <th class="text-center">Status</th>
                    <th class="text-left">Reset Password Baru</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($userList as $usr): ?>
                    <?php
                    $isOp       = ($usr['role'] === 'operator');
                    $isActive   = (($usr['status_aktif'] ?? 'aktif') === 'aktif');
                    $assigned   = ! empty($usr['assigned_nozzles']) ? (json_decode((string) $usr['assigned_nozzles'], true) ?: []) : [];
                    $roleBadge  = match ($usr['role']) {
                        'operator' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                        'pusat'    => 'bg-purple-100 text-purple-800 border-purple-300',
                        'admin'    => 'bg-sky-100 text-sky-800 border-sky-300',
                        'spv'      => 'bg-indigo-100 text-indigo-800 border-indigo-300',
                        default    => 'bg-slate-100 text-slate-700 border-slate-300',
                    };
                    ?>
                <tr class="<?= ! $isActive ? 'opacity-55 bg-slate-50' : '' ?>">
                    <td class="font-mono font-bold text-slate-900"><?= esc($usr['username']) ?></td>
                    <td class="font-semibold"><?= esc($usr['nama_lengkap']) ?></td>
                    <td class="text-center"><span class="erp-badge border uppercase <?= $roleBadge ?>"><?= $isOp ? '📱 OPERATOR' : esc($usr['role']) ?></span></td>
                    <td class="text-center font-mono"><?= (int) $usr['id_spbu'] === 0 ? 'PUSAT' : 'U' . (int) $usr['id_spbu'] ?></td>
                    <td>
                        <?php if ($isOp): ?>
                            <div class="flex flex-wrap items-center gap-1">
                                <?php if (empty($assigned)): ?>
                                    <span class="text-[10px] text-slate-500">Semua Nozzle Unit</span>
                                <?php else: ?>
                                    <?php foreach ($assigned as $an): ?>
                                        <span class="px-1.5 py-px rounded bg-sky-50 border border-sky-200 text-[9.5px] font-mono text-sky-800"><?= esc($an) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <button type="button" onclick='bukaModalNozzleUser(<?= (int) $usr["id"] ?>, <?= json_encode($usr["nama_lengkap"]) ?>, <?= json_encode($assigned) ?>)' class="text-[9.5px] font-bold text-sky-700 hover:underline ml-1">Atur</button>
                            </div>
                        <?php else: ?>
                            <span class="text-[10px] text-slate-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php if ((int) $usr['id'] !== (int) session()->get('user_id')): ?>
                        <form method="POST" action="<?= site_url('pengaturan/user/toggle-status/' . (int) $usr['id']) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="erp-badge border cursor-pointer <?= $isActive ? 'bg-emerald-50 text-emerald-700 border-emerald-300 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-300 hover:bg-rose-100' ?>">
                                <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                            </button>
                        </form>
                        <?php else: ?>
                            <span class="erp-badge bg-emerald-100 text-emerald-800">Aktif</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" action="<?= site_url('pengaturan/user/reset-password') ?>" class="flex items-center gap-1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_user_reset" value="<?= (int) $usr['id'] ?>">
                            <input type="password" name="password_reset" placeholder="Pass baru (min 6)" minlength="6" required class="erp-input w-32 h-7 text-[10px]">
                            <button type="submit" class="erp-btn erp-btn-ghost py-0.5 px-2 text-[10px]">Reset</button>
                        </form>
                    </td>
                    <td class="text-center">
                        <?php if ((int) $usr['id'] !== (int) session()->get('user_id')): ?>
                        <form method="POST" action="<?= site_url('pengaturan/user/hapus/' . (int) $usr['id']) ?>" onsubmit="return confirm('Hapus akun pengguna ini?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-2 text-[10px]">Hapus</button>
                        </form>
                        <?php else: ?>
                            <span class="text-[10px] text-slate-400">Anda</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Atur Penugasan Nozzle Operator -->
<div id="modal-nozzle-user" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="erp-card-header">
            <h3 class="text-xs font-bold text-slate-900">Atur Penugasan Nozzle Operator HP</h3>
            <button type="button" onclick="tutupModalNozzleUser()" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
        </div>
        <form method="POST" action="<?= site_url('pengaturan/user/update-nozzle') ?>" class="p-4 space-y-3">
            <?= csrf_field() ?>
            <input type="hidden" name="id_user_nozzle" id="mnu_id">
            <p class="text-[11px] text-slate-600">Operator: <strong id="mnu_nama" class="text-slate-900">-</strong><br><span class="text-[10px] text-slate-400">Centang nozzle khusus untuk operator ini, atau kosongkan semua agar bisa memilih seluruh nozzle unit.</span></p>
            <div class="max-h-56 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-1.5 p-2 rounded bg-slate-50 border border-slate-200">
                <?php foreach ($allNozzles as $nz): ?>
                <label class="flex items-center gap-1.5 p-1.5 rounded bg-white border border-slate-200 text-[10.5px] cursor-pointer">
                    <input type="checkbox" name="edit_assigned_nozzles[]" value="<?= esc($nz['kode_nozzle']) ?>" class="mnu-chk rounded text-sky-600">
                    <span class="font-mono font-semibold"><?= esc($nz['kode_nozzle']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="tutupModalNozzleUser()" class="erp-btn erp-btn-ghost">Batal</button>
                <button type="submit" class="erp-btn erp-btn-primary">Simpan Penugasan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function toggleNozzlePicker() {
    const role = document.getElementById('role_baru_sel')?.value;
    const box  = document.getElementById('box-assign-nozzle');
    if (!box) return;
    if (role === 'operator') box.classList.remove('hidden');
    else box.classList.add('hidden');
}

function bukaModalNozzleUser(id, nama, assignedList) {
    document.getElementById('mnu_id').value = id;
    document.getElementById('mnu_nama').textContent = nama;
    const set = new Set(assignedList || []);
    document.querySelectorAll('.mnu-chk').forEach(chk => {
        chk.checked = set.has(chk.value);
    });
    const m = document.getElementById('modal-nozzle-user');
    m.classList.remove('hidden');
    m.classList.add('flex');
}

function tutupModalNozzleUser() {
    const m = document.getElementById('modal-nozzle-user');
    m.classList.add('hidden');
    m.classList.remove('flex');
}

window.addEventListener('DOMContentLoaded', toggleNozzlePicker);
</script>
<?= $this->endSection() ?>

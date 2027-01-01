<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- Top Header Bar -->
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-sm font-extrabold text-slate-900">Input Totalisator Nozzle &amp; Kas Shift</h1>
        <p class="text-[10.5px] text-slate-500">Unit Aktif: <strong class="text-slate-700"><?= esc($spbuLengkap) ?></strong> &bull; Admin bisa input langsung atau verifikasi meter akhir yang dikirim operator lewat HP.</p>
    </div>
    <div class="flex flex-wrap items-center gap-1.5">
        <form method="GET" action="<?= site_url('operasional/nozzle') ?>" class="flex items-center gap-1.5">
            <input type="date" name="tanggal" value="<?= esc($tglFilter) ?>" onchange="this.form.submit()" class="erp-input w-36">
        </form>
        <a href="<?= site_url('operator/meter') ?>" class="erp-btn bg-sky-50 text-sky-800 border border-sky-300 hover:bg-sky-100" title="Buka tampilan Mobile Operator HP">
            📱 Mode HP Operator (<?= (int) $aktifAkunOp ?>)
        </a>
        <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
            <a href="<?= site_url('pengaturan#users') ?>" class="erp-btn erp-btn-ghost">+ Akun HP Operator</a>
        <?php endif; ?>
        <a href="<?= site_url('operasional/cetak-shift?tanggal=' . urlencode($tglFilter)) ?>" class="erp-btn erp-btn-emerald">
            Cetak Buku Kecil
        </a>
    </div>
</div>

<!-- Early Warning Tank Alerts -->
<?php if (! empty($tankAlerts)): ?>
<div class="space-y-1.5">
    <?php foreach ($tankAlerts as $al): ?>
    <div class="px-3 py-2 rounded-lg border flex flex-wrap items-center justify-between gap-2 <?= $al['level'] === 'bahaya' ? 'bg-rose-50 border-rose-300 text-rose-800' : 'bg-amber-50 border-amber-300 text-amber-900' ?>">
        <div class="text-[11px]">
            <span class="font-extrabold uppercase mr-1">[<?= $al['level'] === 'bahaya' ? 'KRITIS' : 'PERINGATAN' ?>]</span>
            <strong class="font-mono"><?= esc($al['kode']) ?></strong> (<?= esc($al['produk']) ?>) — Fisik: <strong class="font-mono"><?= num($al['fisik']) ?> L</strong>. <?= esc($al['pesan']) ?>
        </div>
        <?php if (in_array($userRole, ['admin', 'spv', 'pusat'], true)): ?>
            <a href="<?= site_url('logistik/pembelian') ?>" class="erp-btn py-1 px-2 text-[10px] <?= $al['level'] === 'bahaya' ? 'bg-rose-600 text-white' : 'bg-amber-600 text-white' ?>">Tebus SO →</a>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Pending HP Operator Verification Banner -->
<?php if ($pendingHpCount > 0 || $pendingNtCount > 0): ?>
<div class="erp-card p-2.5 bg-amber-50/90 border-amber-300 flex flex-wrap items-center justify-between gap-2">
    <div class="flex flex-wrap items-center gap-2 text-[11px] text-amber-900">
        <span class="w-5 h-5 rounded-full bg-amber-500 text-white flex items-center justify-center text-[10px] font-bold shrink-0">📱</span>
        <span>
            <?php if ($pendingHpCount > 0): ?><strong><?= (int) $pendingHpCount ?> meter nozzle HP</strong><?php endif; ?>
            <?php if ($pendingHpCount > 0 && $pendingNtCount > 0): ?> &amp; <?php endif; ?>
            <?php if ($pendingNtCount > 0): ?><strong><?= (int) $pendingNtCount ?> kupon/non-tunai HP</strong><?php endif; ?>
            menunggu verifikasi Admin/Kasir.
        </span>
    </div>
    <div class="flex items-center gap-1.5">
        <?php if ($pendingHpCount > 0): ?>
        <form method="POST" action="<?= site_url('operasional/verifikasi-semua') ?>" onsubmit="return confirm('Verifikasi seluruh <?= (int) $pendingHpCount ?> input meter HP operator hari ini?');">
            <?= csrf_field() ?>
            <input type="hidden" name="tanggal" value="<?= esc($tglFilter) ?>">
            <button type="submit" class="erp-btn erp-btn-emerald py-1 px-2.5 text-[10px]">✓ Verif Semua Meter (<?= (int) $pendingHpCount ?>)</button>
        </form>
        <?php endif; ?>
        <?php if ($pendingNtCount > 0): ?>
        <form method="POST" action="<?= site_url('operasional/verifikasi-semua-nontunai') ?>" onsubmit="return confirm('Verifikasi seluruh <?= (int) $pendingNtCount ?> kupon/non-tunai HP hari ini?');">
            <?= csrf_field() ?>
            <input type="hidden" name="tanggal" value="<?= esc($tglFilter) ?>">
            <button type="submit" class="erp-btn bg-sky-600 hover:bg-sky-700 text-white py-1 px-2.5 text-[10px]">✓ Verif Semua Kupon/NT (<?= (int) $pendingNtCount ?>)</button>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Compact Summary Strip for Selected Date -->
<div class="grid grid-cols-2 lg:grid-cols-6 gap-2">
    <div class="erp-card px-3 py-2 border-l-[3px] border-l-sky-600">
        <span class="text-[9px] font-bold uppercase text-slate-400">Volume <?= esc(tgl_id($tglFilter, 'd/m')) ?></span>
        <p class="text-[13px] font-extrabold font-mono text-slate-900"><?= num($sumLiter, 2) ?> L</p>
    </div>
    <div class="erp-card px-3 py-2 border-l-[3px] border-l-indigo-600">
        <span class="text-[9px] font-bold uppercase text-slate-400">Omzet Kotor</span>
        <p class="text-[13px] font-extrabold font-mono text-indigo-700"><?= rp($sumOmzet) ?></p>
    </div>
    <div class="erp-card px-3 py-2 border-l-[3px] border-l-rose-500">
        <span class="text-[9px] font-bold uppercase text-slate-400">Pengeluaran Shift</span>
        <p class="text-[13px] font-extrabold font-mono text-rose-600"><?= rp($sumKeluar) ?></p>
    </div>
    <div class="erp-card px-3 py-2 border-l-[3px] border-l-amber-500">
        <span class="text-[9px] font-bold uppercase text-slate-400">Kupon BBM (Piutang)</span>
        <p class="text-[13px] font-extrabold font-mono text-amber-700"><?= rp($sumKupon) ?></p>
    </div>
    <div class="erp-card px-3 py-2 border-l-[3px] border-l-teal-600">
        <span class="text-[9px] font-bold uppercase text-slate-400">Non-Tunai (Bank)</span>
        <p class="text-[13px] font-extrabold font-mono text-teal-700"><?= rp($sumNonTunai) ?></p>
    </div>
    <div class="erp-card px-3 py-2 border-l-[3px] border-l-emerald-600 bg-emerald-50/40">
        <span class="text-[9px] font-bold uppercase text-emerald-700">Tunai Wajib Setor</span>
        <p class="text-[13px] font-extrabold font-mono text-emerald-800"><?= rp($tunaiWajibSetor) ?></p>
    </div>
</div>

<!-- Rekap Setoran Per Operator (muncul otomatis bila sudah ada transaksi hari itu) -->
<?php if (! empty($rekapOperator)): ?>
<div class="erp-card p-2.5">
    <div class="flex items-center justify-between mb-2">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Rekap Setoran Tunai Per Operator — <?= esc(tgl_id($tglFilter)) ?></span>
        <span class="text-[10px] text-slate-400"><?= count($rekapOperator) ?> Operator bertugas</span>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
        <?php foreach ($rekapOperator as $ro): ?>
            <?php $opTunai = $ro['omzet'] - $ro['pot_kupon'] - $ro['pot_nt']; ?>
        <div class="p-2 rounded-md border <?= $ro['pending'] > 0 ? 'bg-amber-50/60 border-amber-300' : 'bg-slate-50 border-slate-200' ?> flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-slate-900 truncate">
                    <?= esc($ro['operator']) ?>
                    <?php if ($ro['hp_count'] > 0): ?><span class="text-[9.5px] text-sky-600" title="Input via HP">📱</span><?php endif; ?>
                </p>
                <p class="text-[9.5px] font-mono text-slate-500">
                    <?= (int) $ro['count'] ?> nzl &bull; <?= num($ro['liter'], 1) ?> L
                    <?php if ($ro['pot_kupon'] > 0 || $ro['pot_nt'] > 0): ?>
                        <span class="block text-amber-700">Pot. Kpn/NT: <?= rp($ro['pot_kupon'] + $ro['pot_nt']) ?></span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="text-right shrink-0">
                <p class="text-[11.5px] font-extrabold font-mono text-emerald-700"><?= rp($opTunai) ?></p>
                <?php if ($ro['pending'] > 0): ?>
                    <span class="text-[9px] font-bold text-amber-700"><?= (int) $ro['pending'] ?> menunggu</span>
                <?php else: ?>
                    <span class="text-[9px] font-bold text-emerald-600">Tunai bersih</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Dual Input Forms: Nozzle Sales (7 cols) + Shift Expense (5 cols) -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-3">
    <!-- Form 1: Input Totalisator Dispenser (Admin/Kasir Direct Input) -->
    <div class="erp-card xl:col-span-7">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">1. Form Input Totalisator Dispenser (Mode Admin/Kasir)</h2>
            <span class="erp-badge bg-sky-50 text-sky-700 border border-sky-200">AUTO HARGA &amp; METER</span>
        </div>

        <?php if (empty($nozzleList)): ?>
            <div class="p-5 text-center space-y-2">
                <p class="text-xs font-bold text-amber-800">Belum ada Master Nozzle untuk unit ini.</p>
                <p class="text-[11px] text-slate-500">Silakan tambahkan Master Produk dan Master Nozzle terlebih dahulu melalui menu Pengaturan.</p>
                <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
                    <a href="<?= site_url('pengaturan#nozzle') ?>" class="erp-btn erp-btn-primary">Buka Master Nozzle →</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
        <form method="POST" action="<?= site_url('operasional/simpan-nozzle') ?>" class="p-3 space-y-2.5">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <div>
                    <label class="erp-label">Tanggal</label>
                    <input type="date" name="tanggal" value="<?= esc($tglFilter) ?>" required class="erp-input">
                </div>
                <div>
                    <label class="erp-label">Shift Operasional</label>
                    <select name="shift" required class="erp-select">
                        <?php foreach ($shiftNames as $sh): ?>
                            <option value="<?= esc($sh) ?>"><?= esc($sh) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <div class="flex items-center justify-between">
                        <label class="erp-label">Operator Jaga</label>
                        <?php if (in_array($userRole, ['admin', 'pusat'], true)): ?>
                            <a href="<?= site_url('pengaturan#users') ?>" class="text-[9.5px] font-bold text-sky-600 hover:underline">+ Akun HP</a>
                        <?php endif; ?>
                    </div>
                    <?php if (! empty($operatorList)): ?>
                        <select name="operator" required class="erp-select">
                            <option value="">-- Pilih Operator --</option>
                            <?php foreach ($operatorList as $op): ?>
                                <option value="<?= esc($op) ?>"><?= esc($op) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="text" name="operator" placeholder="Nama operator..." required class="erp-input">
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <div>
                    <label class="erp-label">Pilih Nozzle Dispenser</label>
                    <select name="nozzle_id" id="pilih_nozzle" required onchange="pilihNozzleOtomatis()" class="erp-select font-semibold">
                        <?php foreach ($nozzleList as $nz): ?>
                            <option value="<?= esc($nz['kode_nozzle']) ?>"
                                    data-produk="<?= esc($nz['nama_produk']) ?>"
                                    data-harga="<?= (float) $nz['harga_jual'] ?>"
                                    data-meter="<?= (float) $nz['meter_akhir'] ?>">
                                <?= esc($nz['kode_nozzle']) ?> — <?= esc($nz['nama_produk']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="erp-label">Produk BBM (Otomatis)</label>
                    <input type="text" id="nama_produk_view" readonly class="erp-input font-semibold">
                </div>
                <div>
                    <label class="erp-label">Harga Jual / Liter</label>
                    <input type="text" id="tampil_harga" readonly class="erp-input font-mono font-bold text-sky-700">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <div>
                    <label class="erp-label">Meter Awal</label>
                    <input type="number" step="0.01" min="0" name="meter_awal" id="meter_awal" required oninput="hitungOtomatis()" class="erp-input font-mono">
                </div>
                <div>
                    <label class="erp-label">Meter Akhir</label>
                    <input type="number" step="0.01" min="0" name="meter_akhir" id="meter_akhir" placeholder="0.00" required oninput="hitungOtomatis()" class="erp-input font-mono font-bold border-sky-400 bg-white">
                </div>
                <div>
                    <label class="erp-label">Tera / Kalibrasi (L)</label>
                    <input type="number" step="0.01" min="0" name="tera" id="tera" value="0" oninput="hitungOtomatis()" class="erp-input font-mono">
                </div>
            </div>

            <!-- Live Calculation Strip -->
            <div class="p-2.5 rounded-lg bg-slate-900 text-white flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-4">
                    <div>
                        <span class="text-[9px] uppercase text-slate-400 block">Estimasi Volume Terjual</span>
                        <span id="tampil_liter" class="text-sm font-extrabold font-mono text-sky-400">0,00 L</span>
                    </div>
                    <div class="h-7 w-px bg-slate-700"></div>
                    <div>
                        <span class="text-[9px] uppercase text-slate-400 block">Estimasi Omzet Kotor</span>
                        <span id="tampil_rupiah" class="text-sm font-extrabold font-mono text-emerald-400">Rp 0</span>
                    </div>
                </div>
                <button type="submit" class="erp-btn erp-btn-primary px-4">Simpan Penjualan Nozzle</button>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <!-- Form 2: Pengeluaran Kas Shift -->
    <div class="erp-card xl:col-span-5">
        <div class="erp-card-header">
            <h2 class="text-xs font-bold text-slate-800">2. Pengeluaran Kas Shift &amp; Nota</h2>
            <span class="erp-badge bg-rose-50 text-rose-700 border border-rose-200">KAS KELUAR</span>
        </div>
        <form method="POST" action="<?= site_url('operasional/simpan-pengeluaran') ?>" enctype="multipart/form-data" class="p-3 space-y-2.5">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="erp-label">Tanggal</label>
                    <input type="date" name="tgl_pengeluaran" value="<?= esc($tglFilter) ?>" required class="erp-input">
                </div>
                <div>
                    <label class="erp-label">Shift</label>
                    <select name="shift_pengeluaran" required class="erp-select">
                        <?php foreach ($shiftNames as $sh): ?>
                            <option value="<?= esc($sh) ?>"><?= esc($sh) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="erp-label">Keperluan / Nama Pengeluaran</label>
                <input type="text" name="keterangan" placeholder="Contoh: Beli air mineral, token listrik, bensin genset..." required class="erp-input">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label class="erp-label">Nominal (Rp)</label>
                    <input type="number" step="0.01" min="1" name="nominal" placeholder="0" required class="erp-input font-mono font-bold text-rose-700">
                </div>
                <div>
                    <label class="erp-label">Upload Bukti Nota (Opsional, Maks 5MB)</label>
                    <input type="file" name="file_nota" accept=".jpg,.jpeg,.png,.webp,.pdf" class="block w-full text-[10.5px] text-slate-600 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[10px] file:font-bold file:bg-slate-200 file:text-slate-700 hover:file:bg-slate-300">
                </div>
            </div>
            <button type="submit" class="w-full erp-btn bg-rose-600 hover:bg-rose-700 text-white font-bold">Simpan Pengeluaran Kas Shift</button>
        </form>
    </div>
</div>

<!-- Form 3: Kupon BBM (Piutang Instansi) & Pembayaran Non-Tunai (Transfer/QRIS/EDC) -->
<div class="erp-card">
    <div class="erp-card-header flex-wrap">
        <div>
            <h2 class="text-xs font-bold text-slate-800">3. Kupon BBM (Piutang Instansi) &amp; Pembayaran Non-Tunai (Transfer / QRIS / EDC)</h2>
            <p class="text-[10px] text-slate-400">Otomatis memotong <strong>Tunai Wajib Setor</strong>. Khusus Kupon BBM otomatis tercatat sbg <strong>Piutang</strong> di Buku Kas.</p>
        </div>
        <div class="flex items-center gap-1.5">
            <a href="<?= site_url('kupon') ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">Kelola Instansi &amp; Tagihan →</a>
            <span class="erp-badge bg-amber-50 text-amber-800 border border-amber-200">ANTI-DUPLIKAT REF</span>
        </div>
    </div>
    <form method="POST" action="<?= site_url('operasional/simpan-nontunai') ?>" enctype="multipart/form-data" class="p-3 space-y-2.5">
        <?= csrf_field() ?>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2">
            <div>
                <label class="erp-label">Tanggal</label>
                <input type="date" name="tgl_nontunai" value="<?= esc($tglFilter) ?>" required class="erp-input">
            </div>
            <div>
                <label class="erp-label">Shift</label>
                <select name="shift_nontunai" required class="erp-select">
                    <?php foreach ($shiftNames as $sh): ?>
                        <option value="<?= esc($sh) ?>"><?= esc($sh) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="erp-label">Operator Jaga</label>
                <?php if (! empty($operatorList)): ?>
                    <select name="operator_nontunai" class="erp-select">
                        <?php foreach ($operatorList as $op): ?>
                            <option value="<?= esc($op) ?>"><?= esc($op) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input type="text" name="operator_nontunai" value="<?= esc($userNama) ?>" required class="erp-input">
                <?php endif; ?>
            </div>
            <div>
                <label class="erp-label">Metode Pembayaran</label>
                <select name="jenis_nontunai" id="jenis_nontunai_sel" onchange="toggleInstansiField()" required class="erp-select font-semibold">
                    <?php foreach ($metodeList as $k => $m): ?>
                        <option value="<?= esc($k) ?>"><?= esc($m['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="erp-label">No. Seri Kupon / Ref Bank</label>
                <input type="text" name="nomor_referensi" placeholder="KPN-001 / REF..." required class="erp-input font-mono">
            </div>
            <div>
                <label class="erp-label">Nominal (Rp)</label>
                <input type="number" step="0.01" min="1" name="nominal_nontunai" placeholder="0" required class="erp-input font-mono font-bold text-amber-800">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-end">
            <div class="lg:col-span-3" id="wrap-instansi-sel">
                <div class="flex items-center justify-between">
                    <label class="erp-label">Instansi / Perusahaan</label>
                    <a href="<?= site_url('kupon') ?>" class="text-[9.5px] font-bold text-sky-600 hover:underline">+ Master</a>
                </div>
                <select name="id_instansi" class="erp-select">
                    <option value="0">-- Pilih Instansi Terdaftar --</option>
                    <?php foreach ($instansiList as $ins): ?>
                        <option value="<?= (int) $ins['id'] ?>"><?= esc($ins['nama_instansi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="erp-label">Atau Nama Manual</label>
                <input type="text" name="nama_instansi_manual" placeholder="Opsional..." class="erp-input">
            </div>
            <div class="lg:col-span-2">
                <label class="erp-label">Produk BBM (Opsional)</label>
                <select name="produk_nontunai" class="erp-select">
                    <option value="">-- Umum --</option>
                    <?php foreach ($produkList as $pr): ?>
                        <option value="<?= esc($pr['nama_produk']) ?>"><?= esc($pr['nama_produk']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="erp-label">Keterangan</label>
                <input type="text" name="keterangan_nontunai" placeholder="Plat mobil / bank..." class="erp-input">
            </div>
            <div class="lg:col-span-2">
                <label class="erp-label">Foto Kupon / Bukti TF</label>
                <input type="file" name="bukti_nontunai" accept=".jpg,.jpeg,.png,.webp,.pdf" class="block w-full text-[10px] text-slate-600 file:mr-1.5 file:py-1 file:px-2 file:rounded file:border-0 file:text-[9.5px] file:font-bold file:bg-slate-200 file:text-slate-700">
            </div>
            <div class="lg:col-span-1">
                <button type="submit" class="w-full erp-btn bg-amber-600 hover:bg-amber-700 text-white font-bold">Simpan</button>
            </div>
        </div>
    </form>
</div>

<!-- Table 1: Log Transaksi Nozzle (with HP Source, Photo, & Verify/Edit actions) -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Log Transaksi Nozzle (Admin &amp; Kiriman HP Operator) — <?= esc(tgl_id($tglFilter)) ?></h2>
        <span class="erp-badge bg-slate-100 text-slate-600 font-mono"><?= count($penjualanList) ?> Transaksi</span>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-left">Shift</th>
                    <th class="text-left">Operator</th>
                    <th class="text-left">Sumber / Status</th>
                    <th class="text-left">Nozzle</th>
                    <th class="text-left">Produk</th>
                    <th class="text-right">Meter Awal</th>
                    <th class="text-right">Meter Akhir</th>
                    <th class="text-right">Tera (L)</th>
                    <th class="text-right">Terjual (L)</th>
                    <th class="text-right">Omzet Kotor</th>
                    <th class="text-right">Margin</th>
                    <th class="text-center">Foto</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($penjualanList)): ?>
                    <tr><td colspan="13" class="text-center text-slate-400 py-5">Belum ada transaksi nozzle pada tanggal <?= esc(tgl_id($tglFilter)) ?>.</td></tr>
                <?php else: ?>
                    <?php foreach ($penjualanList as $row): ?>
                        <?php
                        $isHp      = ($row['sumber_input'] ?? 'admin') === 'operator_hp';
                        $isPending = ($row['status_verifikasi'] ?? 'terverifikasi') === 'menunggu';
                        ?>
                    <tr class="<?= $isPending ? 'bg-amber-50/40' : '' ?>">
                        <td><span class="erp-badge bg-slate-100 text-slate-700"><?= esc($row['shift']) ?></span></td>
                        <td class="font-semibold text-slate-800 whitespace-nowrap"><?= esc($row['operator']) ?></td>
                        <td class="whitespace-nowrap">
                            <?php if ($isHp && $isPending): ?>
                                <span class="erp-badge bg-amber-100 text-amber-800 border border-amber-300">📱 HP • Menunggu</span>
                            <?php elseif ($isHp): ?>
                                <span class="erp-badge bg-emerald-100 text-emerald-800 border border-emerald-200" title="Diverifikasi oleh <?= esc($row['diverifikasi_oleh'] ?? '-') ?>">📱 HP • Verified</span>
                            <?php else: ?>
                                <span class="erp-badge bg-slate-100 text-slate-600 border border-slate-200">🖥️ Admin</span>
                            <?php endif; ?>
                        </td>
                        <td class="font-mono font-bold text-sky-700 whitespace-nowrap"><?= esc($row['nozzle_id']) ?></td>
                        <td class="whitespace-nowrap"><?= esc($row['nama_produk']) ?></td>
                        <td class="text-right font-mono text-slate-500"><?= num($row['meter_awal'], 2) ?></td>
                        <td class="text-right font-mono font-bold text-slate-900"><?= num($row['meter_akhir'], 2) ?></td>
                        <td class="text-right font-mono text-amber-700"><?= num($row['tera'], 2) ?></td>
                        <td class="text-right font-mono font-bold text-sky-800 whitespace-nowrap"><?= num($row['liter_terjual'], 2) ?> L</td>
                        <td class="text-right font-mono font-bold text-slate-900 whitespace-nowrap"><?= rp($row['total_rupiah']) ?></td>
                        <td class="text-right font-mono font-semibold text-emerald-700 whitespace-nowrap"><?= rp($row['margin_rupiah']) ?></td>
                        <td class="text-center whitespace-nowrap">
                            <?php if (! empty($row['foto_meter'])): ?>
                                <a href="<?= site_url('files/foto_meter/' . rawurlencode($row['foto_meter'])) ?>" target="_blank" class="erp-badge bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100">📷 Foto</a>
                            <?php else: ?>
                                <span class="text-slate-300">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <?php if ($isPending): ?>
                                <form method="POST" action="<?= site_url('operasional/verifikasi-nozzle/' . (int) $row['id']) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="erp-btn erp-btn-emerald py-0.5 px-1.5 text-[9.5px]" title="Verifikasi angka meter operator">✓ Verif</button>
                                </form>
                                <?php endif; ?>
                                <button type="button"
                                        onclick='bukaModalEditNozzle(<?= (int) $row["id"] ?>, <?= json_encode($row["nozzle_id"]) ?>, <?= json_encode($row["operator"]) ?>, <?= (float) $row["meter_awal"] ?>, <?= (float) $row["meter_akhir"] ?>, <?= (float) $row["tera"] ?>)'
                                        class="erp-btn erp-btn-ghost py-0.5 px-1.5 text-[9.5px]">Edit</button>
                                <form method="POST" action="<?= site_url('operasional/hapus-nozzle/' . (int) $row['id']) ?>" onsubmit="return confirm('Hapus transaksi nozzle ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-1.5 text-[9.5px]">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (! empty($penjualanList)): ?>
            <tfoot class="bg-slate-50">
                <tr>
                    <td colspan="8" class="text-right uppercase text-[10px] text-slate-600">Total Penjualan:</td>
                    <td class="text-right font-mono text-sky-800"><?= num($sumLiter, 2) ?> L</td>
                    <td class="text-right font-mono text-slate-900"><?= rp($sumOmzet) ?></td>
                    <td class="text-right font-mono text-emerald-700"><?= rp($sumMargin) ?></td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- Table 2: Log Pengeluaran Shift -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Log Pengeluaran Kas &amp; Arsip Nota — <?= esc(tgl_id($tglFilter)) ?></h2>
        <span class="erp-badge bg-rose-50 text-rose-700 border border-rose-200 font-mono">Total: <?= rp($sumKeluar) ?></span>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-left">Shift</th>
                    <th class="text-left">Keperluan / Nama Pengeluaran</th>
                    <th class="text-right">Nominal (Rp)</th>
                    <th class="text-center">Bukti Nota</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pengeluaranList)): ?>
                    <tr><td colspan="5" class="text-center text-slate-400 py-5">Belum ada pengeluaran kas shift pada tanggal <?= esc(tgl_id($tglFilter)) ?>.</td></tr>
                <?php else: ?>
                    <?php foreach ($pengeluaranList as $pk): ?>
                    <tr>
                        <td><span class="erp-badge bg-slate-100 text-slate-700"><?= esc($pk['shift']) ?></span></td>
                        <td class="font-medium text-slate-800"><?= esc($pk['keterangan']) ?></td>
                        <td class="text-right font-mono font-bold text-rose-700"><?= rp($pk['nominal']) ?></td>
                        <td class="text-center">
                            <?php if (! empty($pk['bukti_nota'])): ?>
                                <a href="<?= site_url('files/nota/' . rawurlencode($pk['bukti_nota'])) ?>" target="_blank" class="erp-badge bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100">Lihat Nota</a>
                            <?php else: ?>
                                <span class="text-[10px] text-slate-400">Tanpa nota</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <form method="POST" action="<?= site_url('operasional/hapus-pengeluaran/' . (int) $pk['id']) ?>" onsubmit="return confirm('Hapus pengeluaran kas shift ini?');">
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

<!-- Table 3: Log Kupon BBM & Non-Tunai Hari Ini -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="text-xs font-bold text-slate-800">Log Kupon BBM &amp; Pembayaran Non-Tunai — <?= esc(tgl_id($tglFilter)) ?></h2>
        <div class="flex items-center gap-1.5 font-mono text-[10px]">
            <span class="erp-badge bg-amber-50 text-amber-800 border border-amber-200">Kupon: <?= rp($sumKupon) ?></span>
            <span class="erp-badge bg-teal-50 text-teal-800 border border-teal-200">Bank/NT: <?= rp($sumNonTunai) ?></span>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-left">Shift</th>
                    <th class="text-left">Operator</th>
                    <th class="text-left">Metode</th>
                    <th class="text-left">Sumber / Verif</th>
                    <th class="text-left">Instansi / Keterangan</th>
                    <th class="text-left">No. Seri / Ref</th>
                    <th class="text-right">Nominal (Rp)</th>
                    <th class="text-center">Bukti</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($nonTunaiList)): ?>
                    <tr><td colspan="9" class="text-center text-slate-400 py-5">Belum ada transaksi Kupon BBM / Non-Tunai pada tanggal <?= esc(tgl_id($tglFilter)) ?>.</td></tr>
                <?php else: ?>
                    <?php foreach ($nonTunaiList as $nt): ?>
                        <?php
                        $meta      = $metodeList[$nt['jenis']] ?? ['short' => $nt['jenis'], 'badge' => 'bg-slate-100 text-slate-700'];
                        $isPending = ($nt['status_verifikasi'] === 'menunggu');
                        $isHp      = ($nt['sumber_input'] === 'operator_hp');
                        ?>
                    <tr class="<?= $isPending ? 'bg-amber-50/40' : '' ?>">
                        <td><span class="erp-badge bg-slate-100 text-slate-700"><?= esc($nt['shift']) ?></span></td>
                        <td class="font-semibold"><?= esc($nt['operator']) ?></td>
                        <td><span class="erp-badge border <?= esc($meta['badge']) ?>"><?= esc($meta['short']) ?></span></td>
                        <td class="whitespace-nowrap">
                            <?php if ($isHp && $isPending): ?>
                                <span class="erp-badge bg-amber-100 text-amber-800 border border-amber-300">📱 HP • Menunggu</span>
                            <?php elseif ($isHp): ?>
                                <span class="erp-badge bg-emerald-100 text-emerald-800 border border-emerald-200">📱 HP • Verified</span>
                            <?php else: ?>
                                <span class="erp-badge bg-slate-100 text-slate-600 border border-slate-200">🖥️ Admin</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="font-bold text-slate-800"><?= esc($nt['nama_instansi'] ?: '-') ?></span>
                            <?php if (! empty($nt['nama_produk'])): ?><span class="text-[9.5px] text-sky-700 ml-1">(<?= esc($nt['nama_produk']) ?>)</span><?php endif; ?>
                            <?php if (! empty($nt['keterangan'])): ?><span class="block text-[9.5px] text-slate-500"><?= esc($nt['keterangan']) ?></span><?php endif; ?>
                        </td>
                        <td class="font-mono font-semibold text-slate-700"><?= esc($nt['nomor_referensi']) ?></td>
                        <td class="text-right font-mono font-extrabold <?= $nt['jenis'] === 'kupon_bbm' ? 'text-amber-700' : 'text-teal-700' ?>"><?= rp($nt['nominal']) ?></td>
                        <td class="text-center">
                            <?php if (! empty($nt['bukti_foto'])): ?>
                                <a href="<?= site_url('files/bukti_nontunai/' . rawurlencode($nt['bukti_foto'])) ?>" target="_blank" class="erp-badge bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100">📷 Bukti</a>
                            <?php else: ?>
                                <span class="text-[10px] text-slate-300">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <?php if ($isPending): ?>
                                <form method="POST" action="<?= site_url('operasional/verifikasi-nontunai/' . (int) $nt['id']) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="erp-btn erp-btn-emerald py-0.5 px-1.5 text-[9.5px]">✓ Verif</button>
                                </form>
                                <?php endif; ?>
                                <?php if (! ($nt['jenis'] === 'kupon_bbm' && $nt['status_lunas'] === 'lunas')): ?>
                                <form method="POST" action="<?= site_url('operasional/hapus-nontunai/' . (int) $nt['id']) ?>" onsubmit="return confirm('Hapus transaksi kupon/non-tunai ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="erp-btn erp-btn-danger py-0.5 px-1.5 text-[9.5px]">Hapus</button>
                                </form>
                                <?php else: ?>
                                    <span class="erp-badge bg-emerald-100 text-emerald-800">Lunas</span>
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

<!-- Modal Koreksi Meter Nozzle -->
<div id="modal-edit-nozzle" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-sm overflow-hidden">
        <div class="erp-card-header">
            <h3 class="text-xs font-bold text-slate-900">Koreksi Angka Meter &amp; Verifikasi</h3>
            <button type="button" onclick="tutupModalEditNozzle()" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
        </div>
        <form method="POST" action="<?= site_url('operasional/edit-nozzle') ?>" class="p-4 space-y-2.5">
            <?= csrf_field() ?>
            <input type="hidden" name="id_edit" id="en_id">
            <div class="p-2 rounded bg-slate-50 border border-slate-200 text-[11px]">
                <strong id="en_label" class="text-sky-800 font-mono">-</strong>
                <span id="en_op" class="block text-[10px] text-slate-500">-</span>
            </div>
            <div>
                <label class="erp-label">Meter Awal</label>
                <input type="number" step="0.01" min="0" name="meter_awal_edit" id="en_awal" required class="erp-input font-mono">
            </div>
            <div>
                <label class="erp-label">Meter Akhir</label>
                <input type="number" step="0.01" min="0" name="meter_akhir_edit" id="en_akhir" required class="erp-input font-mono font-bold border-sky-400 bg-white">
            </div>
            <div>
                <label class="erp-label">Tera (L)</label>
                <input type="number" step="0.01" min="0" name="tera_edit" id="en_tera" required class="erp-input font-mono">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalEditNozzle()" class="erp-btn erp-btn-ghost">Batal</button>
                <button type="submit" class="erp-btn erp-btn-emerald">Simpan Koreksi &amp; Verif</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
let hargaAktif = 0;

function pilihNozzleOtomatis() {
    const sel = document.getElementById('pilih_nozzle');
    if (!sel || !sel.options.length) return;
    const opt = sel.options[sel.selectedIndex];
    const produk = opt.getAttribute('data-produk') || '';
    hargaAktif = parseFloat(opt.getAttribute('data-harga')) || 0;
    const meter = parseFloat(opt.getAttribute('data-meter')) || 0;

    document.getElementById('nama_produk_view').value = produk;
    document.getElementById('tampil_harga').value = 'Rp ' + Math.round(hargaAktif).toLocaleString('id-ID') + '/L';
    document.getElementById('meter_awal').value = meter.toFixed(2);
    document.getElementById('meter_akhir').value = '';
    document.getElementById('tera').value = '0';
    hitungOtomatis();
}

function hitungOtomatis() {
    const mAwal = parseFloat(document.getElementById('meter_awal')?.value) || 0;
    const mAkhir = parseFloat(document.getElementById('meter_akhir')?.value) || 0;
    const tera = parseFloat(document.getElementById('tera')?.value) || 0;
    const liter = Math.max(0, (mAkhir - mAwal) - tera);
    const rupiah = Math.round(liter * hargaAktif);

    document.getElementById('tampil_liter').textContent = liter.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' L';
    document.getElementById('tampil_rupiah').textContent = 'Rp ' + rupiah.toLocaleString('id-ID');
}

function bukaModalEditNozzle(id, nozzle, op, awal, akhir, tera) {
    document.getElementById('en_id').value = id;
    document.getElementById('en_label').textContent = nozzle;
    document.getElementById('en_op').textContent = 'Operator: ' + op;
    document.getElementById('en_awal').value = awal;
    document.getElementById('en_akhir').value = akhir;
    document.getElementById('en_tera').value = tera;
    const m = document.getElementById('modal-edit-nozzle');
    m.classList.remove('hidden');
    m.classList.add('flex');
}

function tutupModalEditNozzle() {
    const m = document.getElementById('modal-edit-nozzle');
    m.classList.add('hidden');
    m.classList.remove('flex');
}

function toggleInstansiField() {
    const val = document.getElementById('jenis_nontunai_sel')?.value;
    const box = document.getElementById('wrap-instansi-sel');
    if (!box) return;
    box.style.opacity = val === 'kupon_bbm' ? '1' : '0.55';
}

window.addEventListener('DOMContentLoaded', () => {
    pilihNozzleOtomatis();
    toggleInstansiField();
});
</script>
<?= $this->endSection() ?>

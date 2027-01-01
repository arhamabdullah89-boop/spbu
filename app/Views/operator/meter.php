<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Portal Operator Nozzle — <?= esc($spbuNama ?? 'SPBU') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= base_url('assets/css/spbu-admin.css') ?>">
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen pb-8">

<!-- Sticky Mobile App Header -->
<header class="sticky top-0 z-40 bg-gradient-to-r from-[#060f20] via-[#0b1d3d] to-[#07142b] text-white shadow-lg">
    <div class="h-1 w-full bg-gradient-to-r from-rose-500 via-sky-500 to-emerald-500"></div>
    <div class="max-w-lg mx-auto px-3.5 py-2.5 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <img src="<?= base_url('assets/img/logo_suma_putih.png') ?>" alt="Suma Migas" class="h-6 w-auto object-contain shrink-0">
            <div class="min-w-0 border-l border-slate-700 pl-2.5">
                <p class="text-[11px] font-extrabold text-white truncate leading-tight"><?= esc($userNama) ?></p>
                <p class="text-[9.5px] text-sky-300 font-semibold truncate"><?= esc($spbuLengkap) ?></p>
            </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <?php if (($userRole ?? 'operator') !== 'operator'): ?>
                <a href="<?= site_url('operasional/nozzle') ?>" class="px-2 py-1 rounded bg-white/10 hover:bg-white/20 text-[10px] font-bold text-sky-200">← Admin</a>
            <?php endif; ?>
            <form method="POST" action="<?= site_url('logout') ?>" onsubmit="return confirm('Keluar dari akun operator?');">
                <?= csrf_field() ?>
                <button type="submit" class="px-2.5 py-1 rounded-md bg-rose-600 hover:bg-rose-500 text-white text-[10px] font-bold shadow">Keluar</button>
            </form>
        </div>
    </div>
</header>

<main class="max-w-lg mx-auto px-3 pt-3 space-y-3">
    <!-- Flash Alerts -->
    <?php if (session()->getFlashdata('success')): ?>
    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-xs font-semibold shadow-sm flex items-start gap-2">
        <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">✓</span>
        <span><?= esc(session()->getFlashdata('success')) ?></span>
    </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
    <div class="p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-xs font-semibold shadow-sm flex items-start gap-2">
        <span class="w-5 h-5 rounded-full bg-rose-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">!</span>
        <span><?= esc(session()->getFlashdata('error')) ?></span>
    </div>
    <?php endif; ?>

    <!-- Personal Today KPI Strip (Volume & Cash to Deposit — NO confidential margin!) -->
    <div class="grid grid-cols-2 gap-2.5">
        <div class="bg-white rounded-xl p-3 border border-slate-200 shadow-xs border-l-4 border-l-sky-600">
            <span class="text-[9.5px] font-bold uppercase text-slate-400 block">Total Liter Saya (<?= esc(tgl_id($hariIni, 'd/m')) ?>)</span>
            <p class="text-base font-extrabold font-mono text-slate-900 mt-0.5"><?= num($myTotalLiter, 2) ?> <span class="text-[10px] text-slate-400">L</span></p>
            <span class="text-[9.5px] text-slate-500">Omzet: <?= rp($myTotalOmzet) ?></span>
        </div>
        <div class="bg-white rounded-xl p-3 border border-slate-200 shadow-xs border-l-4 border-l-emerald-600">
            <span class="text-[9.5px] font-bold uppercase text-slate-400 block">Uang Tunai Wajib Setor</span>
            <p class="text-base font-extrabold font-mono text-emerald-700 mt-0.5"><?= rp($myTotalSetor) ?></p>
            <span class="text-[9.5px] <?= ($myTotalKupon + $myTotalNonTunai) > 0 ? 'text-amber-700 font-semibold' : 'text-emerald-600' ?>">
                <?php if (($myTotalKupon + $myTotalNonTunai) > 0): ?>
                    Pot. Kpn/NT: <?= rp($myTotalKupon + $myTotalNonTunai) ?>
                <?php else: ?>
                    <?= $pendingCount > 0 ? "{$pendingCount} menunggu verifikasi admin" : 'Semua terverifikasi' ?>
                <?php endif; ?>
            </span>
        </div>
    </div>

    <!-- Main Mobile Input Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 bg-gradient-to-r from-slate-900 to-[#0d244a] text-white flex items-center justify-between">
            <div>
                <h1 class="text-xs font-extrabold tracking-wide uppercase">Input Meter Akhir Nozzle</h1>
                <p class="text-[10px] text-sky-300"><?= esc(tgl_id($hariIni, 'd F Y')) ?> &bull; <?= $assignedCount > 0 ? "{$assignedCount} Nozzle Ditugaskan" : 'Semua Nozzle Unit' ?></p>
            </div>
            <span class="px-2 py-0.5 rounded bg-sky-500/20 text-sky-300 border border-sky-400/30 text-[9.5px] font-bold">MODE HP</span>
        </div>

        <?php if (empty($nozzleList)): ?>
            <div class="p-6 text-center space-y-1.5">
                <p class="text-xs font-bold text-amber-800">Belum ada Nozzle ditugaskan untuk akun Anda.</p>
                <p class="text-[11px] text-slate-500">Hubungi Admin SPBU untuk mengatur nozzle pada unit <?= esc($spbuNama) ?>.</p>
            </div>
        <?php else: ?>
        <form method="POST" action="<?= site_url('operator/simpan-meter') ?>" enctype="multipart/form-data" class="p-4 space-y-3.5" onsubmit="return konfirmasiKirim();">
            <?= csrf_field() ?>

            <!-- 1. Big Touch Shift Pills -->
            <div>
                <label class="erp-label mb-1.5">1. Pilih Shift Kerja</label>
                <div class="grid grid-cols-<?= count($shiftNames) === 2 ? '2' : '3' ?> gap-2">
                    <?php foreach ($shiftNames as $idx => $sh): ?>
                        <?php $isLocked = isset($lockedShifts[$sh]); ?>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="shift" value="<?= esc($sh) ?>" <?= $idx === 0 && ! $isLocked ? 'checked' : '' ?> <?= $isLocked ? 'disabled' : '' ?> required class="peer sr-only">
                            <div class="text-center py-2.5 px-2 rounded-xl border-2 transition font-bold text-xs
                                <?= $isLocked
                                    ? 'bg-rose-50 border-rose-200 text-rose-400 cursor-not-allowed'
                                    : 'bg-slate-50 border-slate-200 text-slate-700 peer-checked:bg-sky-600 peer-checked:border-sky-600 peer-checked:text-white peer-checked:shadow-md' ?>">
                                <span><?= esc($sh) ?></span>
                                <?php if ($isLocked): ?>
                                    <span class="block text-[9px] font-semibold mt-0.5">🔒 Terkunci</span>
                                <?php endif; ?>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 2. Nozzle Selector -->
            <div>
                <label for="op_nozzle" class="erp-label mb-1">2. Pilih Nozzle Dispenser</label>
                <select name="nozzle_id" id="op_nozzle" required onchange="onPilihNozzleHp()" class="w-full h-11 px-3 rounded-xl border-2 border-slate-300 bg-slate-50 focus:bg-white focus:border-sky-600 text-xs font-bold text-slate-900">
                    <?php foreach ($nozzleList as $nz): ?>
                        <option value="<?= esc($nz['kode_nozzle']) ?>"
                                data-produk="<?= esc($nz['nama_produk']) ?>"
                                data-harga="<?= (float) $nz['harga_jual'] ?>"
                                data-meter="<?= (float) $nz['meter_akhir'] ?>">
                            <?= esc($nz['kode_nozzle']) ?> (<?= esc($nz['nama_produk']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="mt-1.5 flex items-center justify-between px-2.5 py-1.5 rounded-lg bg-sky-50 border border-sky-200 text-[11px]">
                    <span class="text-slate-600">Produk: <strong id="hp_produk" class="text-sky-800">-</strong></span>
                    <span class="font-mono font-bold text-sky-800" id="hp_harga">Rp 0/L</span>
                </div>
            </div>

            <!-- 3. Meter Awal & Meter Akhir (Big Mobile Numeric Inputs) -->
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="hp_meter_awal" class="erp-label">Meter Awal (Otomatis)</label>
                    <input type="number" inputmode="decimal" step="0.01" min="0" name="meter_awal" id="hp_meter_awal" required oninput="hitungHp()" class="w-full h-11 px-3 rounded-xl border border-slate-300 bg-slate-100 focus:bg-white font-mono text-sm font-bold text-slate-700">
                </div>
                <div>
                    <label for="hp_tera" class="erp-label">Tera / Kalibrasi (L)</label>
                    <input type="number" inputmode="decimal" step="0.01" min="0" name="tera" id="hp_tera" value="0" oninput="hitungHp()" class="w-full h-11 px-3 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white font-mono text-sm font-bold text-slate-700">
                </div>
            </div>

            <div>
                <label for="hp_meter_akhir" class="erp-label text-sky-800">3. Masukkan Angka Meter Akhir Dispenser</label>
                <input type="number" inputmode="decimal" step="0.01" min="0" name="meter_akhir" id="hp_meter_akhir" placeholder="Ketik angka meter akhir..." required oninput="hitungHp()" class="w-full h-12 px-3.5 rounded-xl border-2 border-sky-500 bg-white focus:ring-4 focus:ring-sky-500/20 font-mono text-lg font-extrabold text-slate-900">
            </div>

            <!-- 4. Optional Camera Photo of Dispenser Screen -->
            <div>
                <label class="erp-label">4. Foto Layar Totalisator Dispenser (Opsional — Memudahkan Verifikasi Admin)</label>
                <label class="flex items-center justify-center gap-2 w-full py-2.5 px-3 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 hover:bg-slate-100 cursor-pointer text-xs font-semibold text-slate-700 transition">
                    <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    <span id="foto_label">Ambil Foto / Pilih Gambar Meter</span>
                    <input type="file" name="foto_meter" id="hp_foto_meter" accept="image/*" capture="environment" onchange="previewFoto(this)" class="hidden">
                </label>
                <img id="foto_preview" class="hidden mt-2 w-full max-h-44 object-cover rounded-xl border border-slate-200" alt="Preview Foto Meter">
            </div>

            <!-- Live Calculation Result Card -->
            <div class="p-3.5 rounded-xl bg-slate-900 text-white space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Volume Terjual</span>
                    <span id="hp_liter" class="text-base font-extrabold font-mono text-sky-400">0,00 L</span>
                </div>
                <div class="flex items-center justify-between border-t border-slate-700/80 pt-2">
                    <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Uang Tunai Wajib Setor</span>
                    <span id="hp_rupiah" class="text-lg font-extrabold font-mono text-emerald-400">Rp 0</span>
                </div>
            </div>

            <button type="submit" class="w-full h-12 rounded-xl bg-gradient-to-r from-sky-600 to-blue-700 hover:from-sky-500 hover:to-blue-600 active:scale-[0.99] text-white font-extrabold text-sm shadow-lg transition">
                Kirim Meter Akhir ke Admin
            </button>
        </form>
        <?php endif; ?>
    </div>

    <!-- Card Kirim Kupon BBM / Non-Tunai dari HP -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-2.5 bg-gradient-to-r from-amber-700 to-amber-600 text-white flex items-center justify-between">
            <div>
                <h2 class="text-xs font-extrabold uppercase">Kirim Kupon BBM / Transfer / QRIS</h2>
                <p class="text-[9.5px] text-amber-100">Otomatis mengurangi uang tunai wajib setor Anda</p>
            </div>
            <span class="erp-badge bg-white/20 text-white">NON-TUNAI</span>
        </div>
        <form method="POST" action="<?= site_url('operator/simpan-nontunai') ?>" enctype="multipart/form-data" class="p-4 space-y-2.5">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="erp-label">Shift</label>
                    <select name="shift_nt" required class="w-full h-10 px-2.5 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">
                        <?php foreach ($shiftNames as $sh): ?>
                            <option value="<?= esc($sh) ?>" <?= isset($lockedShifts[$sh]) ? 'disabled' : '' ?>><?= esc($sh) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="erp-label">Metode Bayar</label>
                    <select name="jenis_nt" required class="w-full h-10 px-2.5 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">
                        <?php foreach ($metodeList as $k => $m): ?>
                            <option value="<?= esc($k) ?>"><?= esc($m['short']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="erp-label">Instansi (Wajib untuk Kupon BBM)</label>
                <select name="id_instansi_nt" class="w-full h-10 px-2.5 rounded-xl border border-slate-300 bg-slate-50 text-xs">
                    <option value="0">-- Pilih Instansi Terdaftar --</option>
                    <?php foreach ($instansiList as $ins): ?>
                        <option value="<?= (int) $ins['id'] ?>"><?= esc($ins['nama_instansi']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="nama_instansi_manual_nt" placeholder="Atau ketik nama instansi / pengirim..." class="mt-1.5 w-full h-9 px-2.5 rounded-lg border border-slate-300 bg-slate-50 text-[11px]">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="erp-label">No. Seri Kupon / Ref</label>
                    <input type="text" name="nomor_ref_nt" placeholder="KPN-001 / REF..." required class="w-full h-10 px-2.5 rounded-xl border border-slate-300 bg-white font-mono text-xs font-semibold">
                </div>
                <div>
                    <label class="erp-label">Nominal (Rp)</label>
                    <input type="number" inputmode="decimal" step="0.01" min="1" name="nominal_nt" placeholder="0" required class="w-full h-10 px-2.5 rounded-xl border border-amber-400 bg-amber-50/40 font-mono text-xs font-extrabold text-amber-900">
                </div>
            </div>
            <div>
                <label class="erp-label">Keterangan (Opsional)</label>
                <input type="text" name="keterangan_nt" placeholder="Plat mobil / bank tujuan..." class="w-full h-9 px-2.5 rounded-lg border border-slate-300 bg-slate-50 text-[11px]">
            </div>
            <label class="flex items-center justify-center gap-2 w-full py-2 px-3 rounded-xl border-2 border-dashed border-amber-300 bg-amber-50/50 cursor-pointer text-[11px] font-semibold text-amber-900">
                <span>📷 Foto Kupon / Struk Transfer / EDC</span>
                <input type="file" name="bukti_nt" accept="image/*" capture="environment" class="hidden">
            </label>
            <button type="submit" class="w-full h-10 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-extrabold text-xs shadow">
                Kirim Bukti Kupon / Non-Tunai
            </button>
        </form>

        <?php if (! empty($myNonTunai)): ?>
        <div class="border-t border-slate-200 divide-y divide-slate-100">
            <?php foreach ($myNonTunai as $nt): ?>
                <?php
                $meta    = $metodeList[$nt['jenis']] ?? ['short' => $nt['jenis'], 'badge' => 'bg-slate-100 text-slate-700'];
                $isVerif = ($nt['status_verifikasi'] === 'terverifikasi');
                ?>
            <div class="p-3 flex items-center justify-between gap-2 text-[11px]">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="erp-badge border <?= esc($meta['badge']) ?>"><?= esc($meta['short']) ?></span>
                        <span class="font-mono font-bold text-slate-700 truncate"><?= esc($nt['nomor_referensi']) ?></span>
                    </div>
                    <p class="text-[10px] text-slate-500 truncate mt-0.5"><?= esc($nt['nama_instansi'] ?: '-') ?> &bull; <?= esc($nt['shift']) ?></p>
                </div>
                <div class="text-right shrink-0">
                    <p class="font-mono font-extrabold text-amber-700"><?= rp($nt['nominal']) ?></p>
                    <div class="flex items-center justify-end gap-2 mt-0.5">
                        <span class="text-[9px] font-bold <?= $isVerif ? 'text-emerald-600' : 'text-amber-600' ?>"><?= $isVerif ? '✓ Verified' : '⏳ Menunggu' ?></span>
                        <?php if (! $isVerif): ?>
                        <form method="POST" action="<?= site_url('operator/hapus-nontunai/' . (int) $nt['id']) ?>" onsubmit="return confirm('Batalkan kiriman ini?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="text-[9.5px] font-bold text-rose-600">Batal</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Operator's Own Submissions Today -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-xs font-extrabold text-slate-800">Riwayat Setoran Saya Hari Ini</h2>
            <span class="text-[10px] font-mono font-bold text-slate-500"><?= count($myLogs) ?> Data</span>
        </div>

        <?php if (empty($myLogs)): ?>
            <div class="p-6 text-center text-xs text-slate-400">Belum ada meter akhir yang dikirim hari ini.</div>
        <?php else: ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($myLogs as $lg): ?>
                    <?php
                    $isVerif  = ($lg['status_verifikasi'] ?? 'terverifikasi') === 'terverifikasi';
                    $isLocked = isset($lockedShifts[$lg['shift']]);
                    ?>
                <div class="p-3.5 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <span class="erp-badge bg-slate-900 text-white"><?= esc($lg['shift']) ?></span>
                            <span class="font-mono font-extrabold text-xs text-sky-800"><?= esc($lg['nozzle_id']) ?></span>
                        </div>
                        <?php if ($isVerif): ?>
                            <span class="erp-badge bg-emerald-100 text-emerald-800 border border-emerald-200">✓ Terverifikasi</span>
                        <?php else: ?>
                            <span class="erp-badge bg-amber-100 text-amber-800 border border-amber-200">⏳ Menunggu Admin</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center justify-between text-[11px] font-mono text-slate-600">
                        <span>Meter: <?= num($lg['meter_awal'], 2) ?> → <strong class="text-slate-900"><?= num($lg['meter_akhir'], 2) ?></strong></span>
                        <span class="font-bold text-sky-700"><?= num($lg['liter_terjual'], 2) ?> L</span>
                    </div>
                    <div class="flex items-center justify-between pt-1">
                        <span class="text-xs font-extrabold font-mono text-emerald-700">Setor: <?= rp($lg['total_rupiah']) ?></span>
                        <div class="flex items-center gap-2">
                            <?php if (! empty($lg['foto_meter'])): ?>
                                <a href="<?= site_url('files/foto_meter/' . rawurlencode($lg['foto_meter'])) ?>" target="_blank" class="text-[10.5px] font-bold text-sky-700 underline">Lihat Foto</a>
                            <?php endif; ?>
                            <?php if (! $isVerif && ! $isLocked): ?>
                                <form method="POST" action="<?= site_url('operator/hapus-meter/' . (int) $lg['id']) ?>" onsubmit="return confirm('Batalkan input meter ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="text-[10.5px] font-bold text-rose-600 hover:text-rose-800">Batalkan</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
let hpHarga = 0;

function onPilihNozzleHp() {
    const sel = document.getElementById('op_nozzle');
    if (!sel || !sel.options.length) return;
    const opt = sel.options[sel.selectedIndex];
    const prod = opt.getAttribute('data-produk') || '-';
    hpHarga = parseFloat(opt.getAttribute('data-harga')) || 0;
    const meter = parseFloat(opt.getAttribute('data-meter')) || 0;

    document.getElementById('hp_produk').textContent = prod;
    document.getElementById('hp_harga').textContent = 'Rp ' + Math.round(hpHarga).toLocaleString('id-ID') + '/L';
    document.getElementById('hp_meter_awal').value = meter.toFixed(2);
    document.getElementById('hp_meter_akhir').value = '';
    document.getElementById('hp_tera').value = '0';
    hitungHp();
}

function hitungHp() {
    const awal  = parseFloat(document.getElementById('hp_meter_awal')?.value) || 0;
    const akhir = parseFloat(document.getElementById('hp_meter_akhir')?.value) || 0;
    const tera  = parseFloat(document.getElementById('hp_tera')?.value) || 0;
    const liter = Math.max(0, (akhir - awal) - tera);
    const rp    = Math.round(liter * hpHarga);

    document.getElementById('hp_liter').textContent = liter.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' L';
    document.getElementById('hp_rupiah').textContent = 'Rp ' + rp.toLocaleString('id-ID');
}

function previewFoto(inp) {
    const img = document.getElementById('foto_preview');
    const lbl = document.getElementById('foto_label');
    if (inp.files && inp.files[0]) {
        lbl.textContent = 'Foto dipilih: ' + inp.files[0].name;
        const reader = new FileReader();
        reader.onload = e => {
            img.src = e.target.result;
            img.classList.remove('hidden');
        };
        reader.readAsDataURL(inp.files[0]);
    }
}

function konfirmasiKirim() {
    const awal  = parseFloat(document.getElementById('hp_meter_awal')?.value) || 0;
    const akhir = parseFloat(document.getElementById('hp_meter_akhir')?.value) || 0;
    if (akhir < awal) {
        alert('Meter Akhir tidak boleh lebih kecil dari Meter Awal!');
        return false;
    }
    const liter = document.getElementById('hp_liter').textContent;
    const rp    = document.getElementById('hp_rupiah').textContent;
    return confirm(`Kirim meter akhir ini?\nVolume: ${liter}\nTunai Wajib Setor: ${rp}`);
}

window.addEventListener('DOMContentLoaded', onPilihNozzleHp);
</script>
</body>
</html>

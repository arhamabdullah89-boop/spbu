<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- Executive Compact Header -->
<div class="erp-card p-3 flex flex-wrap items-center justify-between gap-2 bg-gradient-to-r from-slate-900 via-[#0d2042] to-slate-900 text-white border-slate-800">
    <div>
        <div class="flex items-center gap-2">
            <span class="px-2 py-0.5 rounded text-[9.5px] font-bold uppercase tracking-wider bg-sky-500/20 text-sky-300 border border-sky-400/30"><?= esc($spbuLengkap) ?></span>
            <span class="text-[10px] font-mono text-slate-400"><?= esc($spbuKode) ?></span>
        </div>
        <h1 class="text-sm font-extrabold tracking-tight mt-1">Dashboard Manajemen &amp; Operasional Harian</h1>
        <p class="text-[10.5px] text-slate-300">Pemantauan real-time penjualan dispenser, arus kas bersih, stok fisik tangki pendam, dan saldo kuota depot.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="<?= site_url('operasional/nozzle') ?>" class="erp-btn bg-sky-500 hover:bg-sky-400 text-white font-bold shadow-sm">+ Input Nozzle</a>
        <a href="<?= site_url('tangki/stok') ?>" class="erp-btn bg-white/10 hover:bg-white/20 text-white border border-white/15">Celup Tangki</a>
        <span class="px-2.5 py-1 rounded-md bg-slate-950/70 border border-slate-700 text-[10.5px] font-mono text-sky-300"><?= esc(date('d F Y')) ?></span>
    </div>
</div>

<!-- 4 High-Density Financial KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
    <div class="erp-card p-3 border-l-[3px] border-l-sky-600">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Volume Terjual Hari Ini</span>
            <span class="erp-badge bg-sky-50 text-sky-700 border border-sky-200">NOZZLE</span>
        </div>
        <p class="text-lg font-extrabold font-mono text-slate-900 mt-1"><?= num($totalLiterToday, 2) ?> <span class="text-[11px] font-semibold text-slate-400">L</span></p>
        <p class="text-[10px] text-slate-400 mt-0.5">Akumulasi totalisator seluruh shift</p>
    </div>

    <div class="erp-card p-3 border-l-[3px] border-l-indigo-600">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Omzet Penjualan Kotor</span>
            <span class="erp-badge bg-indigo-50 text-indigo-700 border border-indigo-200">GROSS</span>
        </div>
        <p class="text-lg font-extrabold font-mono text-indigo-700 mt-1"><?= rp($totalOmzetToday) ?></p>
        <p class="text-[10px] text-slate-400 mt-0.5">Sebelum dikurangi pengeluaran kas shift</p>
    </div>

    <div class="erp-card p-3 border-l-[3px] border-l-emerald-600">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Kas Tunai Laci Hari Ini</span>
            <span class="erp-badge bg-emerald-50 text-emerald-700 border border-emerald-200">NET CASH</span>
        </div>
        <p class="text-lg font-extrabold font-mono text-emerald-700 mt-1"><?= rp($kasTunaiToday) ?></p>
        <p class="text-[9.5px] text-slate-500 mt-0.5 font-mono">
            Bank: <span class="text-teal-700 font-semibold"><?= rp($totalNonTunaiToday) ?></span> |
            Kpn: <span class="text-amber-700 font-semibold"><?= rp($totalKuponToday) ?></span> |
            Klr: <span class="text-rose-600 font-semibold"><?= rp($totalPengeluaranToday) ?></span>
        </p>
    </div>

    <div class="erp-card p-3 border-l-[3px] border-l-teal-600">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Keuntungan Margin Harian</span>
            <span class="erp-badge bg-teal-50 text-teal-700 border border-teal-200"><?= num($marginRatio, 2) ?>%</span>
        </div>
        <p class="text-lg font-extrabold font-mono text-teal-700 mt-1"><?= rp($totalMarginToday) ?></p>
        <p class="text-[10px] text-slate-400 mt-0.5">Estimasi laba kotor margin BBM hari ini</p>
    </div>
</div>

<!-- Row 2: 7-Day Dual-Axis Chart + Shift Lock Panel -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
    <div class="erp-card lg:col-span-2 flex flex-col">
        <div class="erp-card-header">
            <div>
                <h2 class="text-xs font-bold text-slate-800">Tren Penjualan 7 Hari Terakhir</h2>
                <p class="text-[10px] text-slate-400">Perbandingan Volume Liter (Bar) vs Omzet Rupiah (Garis)</p>
            </div>
            <span class="erp-badge bg-slate-100 text-slate-600 border border-slate-200 font-mono">7D WINDOW</span>
        </div>
        <div class="p-3 h-60">
            <canvas id="trenChart"></canvas>
        </div>
    </div>

    <div class="erp-card flex flex-col">
        <div class="erp-card-header">
            <div>
                <h2 class="text-xs font-bold text-slate-800">Status Kunci Shift Hari Ini</h2>
                <p class="text-[10px] text-slate-400"><?= esc(tgl_id($hariIni)) ?> &bull; Skema <?= (int) $jumlahShift ?> Shift</p>
            </div>
            <span class="erp-badge bg-sky-50 text-sky-700 border border-sky-200">LOCK CONTROL</span>
        </div>
        <div class="p-3 space-y-2 flex-1">
            <?php foreach ($shiftStatuses as $st): ?>
                <?php $locked = $st['status'] === 'terkunci'; ?>
                <div class="p-2.5 rounded-md border flex items-center justify-between gap-2 <?= $locked ? 'bg-rose-50/70 border-rose-200' : 'bg-emerald-50/60 border-emerald-200' ?>">
                    <div class="min-w-0">
                        <p class="text-[11.5px] font-bold text-slate-800"><?= esc($st['shift']) ?></p>
                        <p class="text-[10px] text-slate-500 truncate">
                            <?= $locked ? 'Dikunci oleh: ' . esc($st['dikunci_oleh']) : 'Terbuka untuk input kasir' ?>
                        </p>
                    </div>
                    <span class="erp-badge <?= $locked ? 'bg-rose-600 text-white' : 'bg-emerald-600 text-white' ?>">
                        <?= $locked ? 'TERKUNCI' : 'TERBUKA' ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (in_array($userRole, ['admin', 'spv', 'pusat'], true)): ?>
        <div class="px-3 py-2 border-t border-slate-100 bg-slate-50/70 rounded-b-lg">
            <a href="<?= site_url('audit') ?>" class="text-[11px] font-bold text-sky-700 hover:text-sky-900 flex items-center justify-between">
                <span>Kelola Kunci Shift &amp; Audit Trail</span>
                <span>→</span>
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Row 3: Tank Physical Monitoring + Active Depot SO Quotas -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
    <!-- Tanks -->
    <div class="erp-card flex flex-col">
        <div class="erp-card-header">
            <div>
                <h2 class="text-xs font-bold text-slate-800">Monitoring Fisik Tangki Pendam</h2>
                <p class="text-[10px] text-slate-400">Berdasarkan hasil celupan terakhir &amp; batas dead stock</p>
            </div>
            <a href="<?= site_url('tangki/stok') ?>" class="erp-btn erp-btn-ghost py-1 px-2 text-[10px]">+ Input Celup</a>
        </div>
        <div class="p-3 space-y-2.5 flex-1">
            <?php if (empty($tangkiStatus)): ?>
                <p class="text-center text-slate-400 py-6 text-[11px]">Belum ada master tangki terdaftar untuk unit ini.</p>
            <?php else: ?>
                <?php foreach ($tangkiStatus as $tk): ?>
                <div class="p-2.5 rounded-lg border border-slate-200 bg-slate-50/50 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="font-mono font-bold text-[11px] text-slate-900"><?= esc($tk['kode']) ?></span>
                            <span class="text-[10.5px] font-semibold text-sky-700 truncate"><?= esc($tk['produk']) ?></span>
                        </div>
                        <span class="erp-badge border <?= esc($tk['badge_class']) ?>"><?= esc($tk['status_label']) ?></span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                        <div class="h-full rounded-full transition-all <?= esc($tk['bar_class']) ?>" style="width: <?= (float) $tk['persen_isi'] ?>%"></div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between text-[10px] text-slate-500 font-mono">
                        <span>Fisik: <strong class="text-slate-800"><?= num($tk['stok_fisik']) ?> L</strong> (<?= num($tk['persen_isi'], 1) ?>%)</span>
                        <span>Kap: <?= num($tk['kapasitas']) ?> L</span>
                        <span>Dead: <?= num($tk['dead_stock']) ?> L</span>
                        <span class="text-slate-400"><?= esc($tk['tgl_update']) ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Depot SO Quota -->
    <div class="erp-card flex flex-col">
        <div class="erp-card-header">
            <div>
                <h2 class="text-xs font-bold text-slate-800">Saldo Kuota BBM di Depot (SO Aktif)</h2>
                <p class="text-[10px] text-slate-400">SO Pertamina yang belum habis dibongkar ke tangki</p>
            </div>
            <span class="erp-badge bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono">
                Total: <?= num($totalKuotaDepot) ?> L
            </span>
        </div>
        <div class="overflow-x-auto flex-1">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th class="text-left">No. SO</th>
                        <th class="text-left">Produk</th>
                        <th class="text-right">Ditebus (L)</th>
                        <th class="text-right">Diterima (L)</th>
                        <th class="text-right">Sisa Depot (L)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($soAktif)): ?>
                        <tr><td colspan="5" class="text-center text-slate-400 py-6">Tidak ada sisa kuota SO aktif di depot.</td></tr>
                    <?php else: ?>
                        <?php foreach ($soAktif as $so): ?>
                        <tr>
                            <td class="font-mono font-bold text-slate-800"><?= esc($so['nomor_so']) ?></td>
                            <td class="font-semibold text-sky-700"><?= esc($so['nama_produk']) ?></td>
                            <td class="text-right font-mono"><?= num($so['volume_liter']) ?></td>
                            <td class="text-right font-mono text-slate-500"><?= num($so['dibongkar']) ?></td>
                            <td class="text-right font-mono font-bold text-emerald-700"><?= num($so['sisa_liter']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if (in_array($userRole, ['admin', 'spv', 'pusat'], true)): ?>
        <div class="px-3 py-2 border-t border-slate-100 bg-slate-50/70 rounded-b-lg flex items-center justify-between">
            <a href="<?= site_url('logistik/pembelian') ?>" class="text-[11px] font-bold text-sky-700 hover:text-sky-900">+ Penebusan SO Baru →</a>
            <a href="<?= site_url('logistik/penerimaan') ?>" class="text-[11px] font-semibold text-slate-600 hover:text-slate-900">Input Bongkar LO →</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Row 4: Compact Recent Audit Activity Strip -->
<?php if (in_array($userRole, ['admin', 'spv', 'pusat'], true) && ! empty($recentLogs)): ?>
<div class="erp-card">
    <div class="erp-card-header">
        <div>
            <h2 class="text-xs font-bold text-slate-800">Aktivitas Keamanan &amp; Audit Terakhir</h2>
            <p class="text-[10px] text-slate-400">6 log perubahan terbaru pada unit aktif</p>
        </div>
        <a href="<?= site_url('audit') ?>" class="text-[10.5px] font-bold text-sky-700 hover:underline">Lihat Semua Log →</a>
    </div>
    <div class="overflow-x-auto">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="text-left">Waktu</th>
                    <th class="text-left">Pengguna</th>
                    <th class="text-left">Aksi</th>
                    <th class="text-left">Modul</th>
                    <th class="text-left">Detail Aktivitas</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentLogs as $lg): ?>
                <tr>
                    <td class="font-mono text-slate-500 whitespace-nowrap"><?= esc($lg['waktu']) ?></td>
                    <td class="font-semibold text-slate-800"><?= esc($lg['username']) ?></td>
                    <td><span class="erp-badge bg-sky-50 text-sky-700 border border-sky-200"><?= esc($lg['aksi']) ?></span></td>
                    <td class="font-mono text-[10px] text-slate-500"><?= esc($lg['halaman']) ?></td>
                    <td class="text-slate-600 max-w-md truncate" title="<?= esc($lg['detail_perubahan']) ?>"><?= esc($lg['detail_perubahan']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('trenChart');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($trendLabels) ?>,
            datasets: [
                {
                    type: 'bar',
                    label: 'Volume Terjual (Liter)',
                    data: <?= json_encode($trendLiter) ?>,
                    backgroundColor: 'rgba(2, 132, 199, 0.75)',
                    borderRadius: 4,
                    yAxisID: 'y',
                    maxBarThickness: 28
                },
                {
                    type: 'line',
                    label: 'Omzet Kotor (Rp)',
                    data: <?= json_encode($trendOmzet) ?>,
                    borderColor: 'rgb(5, 150, 105)',
                    backgroundColor: 'rgba(5, 150, 105, 0.1)',
                    borderWidth: 2,
                    pointRadius: 3,
                    tension: 0.3,
                    fill: false,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top', labels: { boxWidth: 10, font: { size: 10, family: 'Inter' } } }
            },
            scales: {
                x: { ticks: { font: { size: 10 } }, grid: { display: false } },
                y: {
                    type: 'linear', position: 'left',
                    title: { display: true, text: 'Liter', font: { size: 10 } },
                    ticks: { font: { size: 10 } }
                },
                y1: {
                    type: 'linear', position: 'right',
                    title: { display: true, text: 'Rupiah (Rp)', font: { size: 10 } },
                    ticks: { font: { size: 10 } },
                    grid: { drawOnChartArea: false }
                }
            }
        }
    });
}
</script>
<?= $this->endSection() ?>

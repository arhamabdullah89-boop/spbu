<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'Dashboard') ?> — Sistem SPBU PT. Suma Migas Mandiri</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= base_url('assets/css/spbu-admin.css') ?>">
    <?= $this->renderSection('head') ?>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen antialiased">

<?php
$activeMenu = $activeMenu ?? '';
$role       = $userRole ?? 'kasir';
$isPusat    = ! empty($isPusat);
$isAdmin    = in_array($role, ['admin', 'pusat'], true);
$isSpvUp    = in_array($role, ['admin', 'spv', 'pusat'], true);

$navLink = static function (string $key) use ($activeMenu): string {
    return $key === $activeMenu
        ? 'bg-gradient-to-r from-sky-500/90 to-blue-600 text-white font-semibold shadow-sm shadow-sky-950/60 ring-1 ring-sky-300/30'
        : 'text-slate-300/90 hover:bg-white/[0.07] hover:text-white';
};
?>

<!-- Mobile Backdrop -->
<div id="spbu-backdrop" onclick="toggleSpbuSidebar()" class="fixed inset-0 bg-slate-950/70 backdrop-blur-[2px] z-40 hidden lg:hidden"></div>

<!-- =================================================================
     FIXED EXECUTIVE OBSIDIAN-NAVY SIDEBAR (COMPACT 236px)
     ================================================================= -->
<aside id="spbu-sidebar" class="no-print fixed inset-y-0 left-0 w-[236px] bg-gradient-to-b from-[#060f20] via-[#0a1933] to-[#050c1a] text-slate-200 z-50 flex flex-col border-r border-slate-800/90 shadow-2xl transition-transform duration-200 -translate-x-full lg:translate-x-0">

    <!-- 1. Sticky Top Brand & Unit Switcher -->
    <div class="shrink-0 bg-[#060f20]">
        <!-- Signature 3-Color Suma Migas Accent Bar -->
        <div class="h-1 w-full bg-gradient-to-r from-rose-500 via-sky-500 to-emerald-500"></div>

        <!-- Brand Logo -->
        <div class="px-3.5 py-2.5 border-b border-slate-800/80 flex items-center justify-between">
            <a href="<?= site_url('dashboard') ?>" class="block min-w-0 group">
                <img src="<?= base_url('assets/img/logo_suma_putih.png') ?>" alt="PT. Suma Migas Mandiri" class="h-7 w-auto object-contain object-left transition-transform group-hover:scale-[1.01]">
                <div class="flex items-center gap-1.5 mt-1">
                    <span class="text-[9px] font-semibold uppercase tracking-wider text-sky-400/90">ERP SPBU CI4</span>
                    <span class="text-[8.5px] px-1 py-px rounded bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 font-mono">v4.7</span>
                </div>
            </a>
            <button type="button" onclick="toggleSpbuSidebar()" class="lg:hidden text-slate-400 hover:text-white p-1 text-xs">✕</button>
        </div>

        <!-- Compact User + Active Unit Badge -->
        <div class="px-3 py-2.5 bg-slate-950/50 border-b border-slate-800/80 space-y-2">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 rounded-md bg-gradient-to-br from-rose-500 via-sky-500 to-emerald-500 flex items-center justify-center font-extrabold text-white text-[11px] shadow ring-1 ring-white/20 shrink-0">
                    <?= esc(strtoupper(mb_substr($userNama ?? 'U', 0, 1))) ?>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-bold text-white truncate leading-tight"><?= esc($userNama ?? 'Petugas') ?></p>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="text-[9px] px-1.5 py-px rounded font-bold uppercase tracking-wide bg-sky-500/20 text-sky-300 border border-sky-400/25">
                            <?= esc($role) ?>
                        </span>
                        <span class="text-[9px] text-slate-400 font-mono truncate">@<?= esc($username ?? '') ?></span>
                    </div>
                </div>
            </div>

            <!-- Active SPBU Unit Pill -->
            <div class="px-2 py-1.5 rounded-md border <?= ($spbuId ?? 1) === 2 ? 'bg-amber-500/10 border-amber-400/35 text-amber-200' : 'bg-emerald-500/10 border-emerald-400/35 text-emerald-200' ?> flex items-center justify-between gap-1">
                <div class="flex items-center gap-1.5 min-w-0">
                    <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= ($spbuId ?? 1) === 2 ? 'bg-amber-400' : 'bg-emerald-400' ?> animate-pulse"></span>
                    <span class="text-[10px] font-bold truncate" title="<?= esc($spbuLengkap ?? '') ?>"><?= esc($spbuLengkap ?? 'SPBU') ?></span>
                </div>
                <span class="text-[8.5px] font-mono px-1 py-px rounded bg-slate-950/70 text-slate-300 border border-white/10 shrink-0">U<?= (int) ($spbuId ?? 1) ?></span>
            </div>

            <!-- Dynamic Pusat Unit Switcher -->
            <?php if ($isPusat && ! empty($allUnits)): ?>
            <div>
                <span class="text-[8.5px] uppercase tracking-wider text-slate-400 font-bold block mb-1">Switch Unit Pantauan:</span>
                <div class="grid grid-cols-2 gap-1">
                    <?php foreach ($allUnits as $u): ?>
                        <?php $isCur = ((int) $u['id'] === (int) ($spbuId ?? 1)); ?>
                        <form method="POST" action="<?= site_url('switch-spbu/' . (int) $u['id']) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="w-full text-center py-1 px-1 rounded text-[9.5px] font-bold border transition truncate <?= $isCur ? ((int) $u['id'] === 2 ? 'bg-amber-600 border-amber-400 text-white shadow-sm' : 'bg-emerald-600 border-emerald-400 text-white shadow-sm') : 'bg-slate-900/90 border-slate-700 text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                                <?= esc($u['nama_spbu']) ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 2. Scrollable Compact Navigation Menu -->
    <nav class="flex-1 overflow-y-auto px-2.5 py-2.5 space-y-3 text-[11px]">

        <?php if ($isAdmin): ?>
        <div>
            <p class="px-2 text-[9px] font-bold uppercase tracking-widest text-amber-400/90 mb-1">Kantor Pusat / PT</p>
            <a href="<?= site_url('laporan/konsolidasi') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('konsolidasi') ?>">
                <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/></svg>
                <span class="truncate">Konsolidasi Pajak &amp; PT</span>
            </a>
        </div>
        <?php endif; ?>

        <div>
            <p class="px-2 text-[9px] font-bold uppercase tracking-widest text-sky-400/80 mb-1">Ringkasan Unit</p>
            <a href="<?= site_url('dashboard') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('dashboard') ?>">
                <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                <span class="truncate">Dashboard Utama</span>
            </a>
        </div>

        <div>
            <p class="px-2 text-[9px] font-bold uppercase tracking-widest text-sky-400/80 mb-1">Operasional Penjualan</p>
            <div class="space-y-0.5">
                <a href="<?= site_url('operasional/nozzle') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('nozzle') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 22V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v17M3 22h12M15 9h2a2 2 0 0 1 2 2v6a2 2 0 0 0 2 2v-7l-3-3"/><rect x="6" y="6" width="6" height="5" rx="0.5"/></svg>
                    <span class="truncate">Input Nozzle &amp; Kas Shift</span>
                </a>
                <a href="<?= site_url('operator/meter') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('operator_meter') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                    <span class="truncate">Portal HP Operator</span>
                </a>
                <a href="<?= site_url('operasional/cetak-shift') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('cetak_shift') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    <span class="truncate">Buku Kecil (Tutup Shift)</span>
                </a>
                <a href="<?= site_url('kupon') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('kupon') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    <span class="truncate">Kupon BBM &amp; Non-Tunai</span>
                </a>
            </div>
        </div>

        <div>
            <p class="px-2 text-[9px] font-bold uppercase tracking-widest text-sky-400/80 mb-1">Logistik &amp; Tangki BBM</p>
            <div class="space-y-0.5">
                <?php if ($isSpvUp): ?>
                <a href="<?= site_url('logistik/pembelian') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('pembelian') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>
                    <span class="truncate">Penebusan SO Pertamina</span>
                </a>
                <?php endif; ?>
                <a href="<?= site_url('logistik/penerimaan') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('penerimaan') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    <span class="truncate">Penerimaan (LO)</span>
                </a>
                <a href="<?= site_url('tangki/stok') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('stok_tangki') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                    <span class="truncate">Kontrol Celupan &amp; Susut</span>
                </a>
                <?php if ($isSpvUp): ?>
                <a href="<?= site_url('tangki/master') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('master_tangki') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                    <span class="truncate">Tangki &amp; Switching BBM</span>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <p class="px-2 text-[9px] font-bold uppercase tracking-widest text-sky-400/80 mb-1">Keuangan &amp; Pelaporan</p>
            <div class="space-y-0.5">
                <?php if ($isAdmin): ?>
                <a href="<?= site_url('keuangan/saham') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('saham') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>
                    <span class="truncate">Pemilik Saham &amp; Dividen</span>
                </a>
                <?php endif; ?>
                <?php if ($isSpvUp): ?>
                <a href="<?= site_url('keuangan/rekening') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('rekening') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 21h18M3 10h18M5 6l7-3 7 3M4 10v11M20 10v11M8 14v3M12 14v3M16 14v3"/></svg>
                    <span class="truncate">Rekening Bank Perusahaan</span>
                </a>
                <a href="<?= site_url('keuangan/karyawan') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('karyawan') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span class="truncate">Karyawan, Panjar &amp; Gaji</span>
                </a>
                <a href="<?= site_url('laporan/terpadu') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('laporan') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    <span class="truncate">Laporan Terpadu &amp; Kas</span>
                </a>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                <a href="<?= site_url('laporan/pajak') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('pajak') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
                    <span class="truncate">Laporan Pajak Unit</span>
                </a>
                <?php endif; ?>
                <?php if ($isSpvUp): ?>
                <a href="<?= site_url('laporan/cetak-neraca') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('cetak_laporan') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    <span class="truncate">Buku Besar / Neraca (PDF)</span>
                </a>
                <a href="<?= site_url('audit') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('audit') ?>">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <span class="truncate">Kunci Shift &amp; Audit Trail</span>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isAdmin): ?>
        <div>
            <p class="px-2 text-[9px] font-bold uppercase tracking-widest text-sky-400/80 mb-1">Sistem &amp; Master</p>
            <a href="<?= site_url('pengaturan') ?>" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md transition <?= $navLink('pengaturan') ?>">
                <svg class="w-3.5 h-3.5 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                <span class="truncate">Master Produk, Nozzle &amp; User</span>
            </a>
        </div>
        <?php endif; ?>
    </nav>

    <!-- 3. Sticky Footer (Security Status + CSRF Logout) -->
    <div class="shrink-0 p-2.5 border-t border-slate-800/80 bg-[#040a16] space-y-2">
        <div class="flex items-center justify-between px-2 py-1 rounded bg-slate-900/90 border border-slate-800 text-[9.5px] text-slate-400">
            <span class="flex items-center gap-1.5 text-emerald-400 font-semibold">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                CSRF + RBAC Aktif
            </span>
            <span class="font-mono text-[9px] text-slate-500">WITA</span>
        </div>
        <form method="POST" action="<?= site_url('logout') ?>" onsubmit="return confirm('Yakin ingin keluar dari sesi sistem SPBU?');">
            <?= csrf_field() ?>
            <button type="submit" class="w-full flex items-center justify-center gap-1.5 bg-gradient-to-r from-rose-600 to-red-700 hover:from-rose-500 hover:to-red-600 text-white font-bold py-1.5 px-3 rounded-md text-[11px] transition shadow">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                <span>Keluar Sistem</span>
            </button>
        </form>
    </div>
</aside>

<!-- =================================================================
     MAIN CONTENT SHELL + STICKY GLASS TOPBAR
     ================================================================= -->
<div id="spbu-main-wrapper" class="lg:ml-[236px] min-h-screen flex flex-col">

    <!-- Sticky Glass Topbar -->
    <header id="spbu-topbar" class="no-print sticky top-0 z-30 h-11 bg-white/90 backdrop-blur-md border-b border-slate-200/90 px-3 sm:px-5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <button type="button" onclick="toggleSpbuSidebar()" class="lg:hidden p-1.5 rounded-md border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="min-w-0">
                <div class="flex items-center gap-1.5 text-[10px] text-slate-400">
                    <span class="font-semibold text-slate-600 truncate"><?= esc($spbuNama ?? 'SPBU') ?></span>
                    <span>/</span>
                    <span class="font-semibold text-sky-600 truncate"><?= esc($pageTitle ?? 'Dashboard') ?></span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <!-- Ctrl+K Quick Module Jump -->
            <button type="button" onclick="openCmdPalette()" class="hidden sm:inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-slate-100 hover:bg-slate-200/80 border border-slate-200 text-[10.5px] text-slate-500 transition">
                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <span>Cari modul...</span>
                <kbd class="px-1 py-px text-[9px] font-mono bg-white border border-slate-300 rounded text-slate-600">Ctrl K</kbd>
            </button>

            <!-- Live Clock -->
            <div class="hidden md:flex items-center gap-1.5 px-2 py-1 rounded-md bg-slate-900 text-slate-100 text-[10px] font-mono">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                <span id="live-clock"><?= date('d/m/Y H:i:s') ?></span>
                <span class="text-sky-400">WITA</span>
            </div>

            <!-- Role Chip -->
            <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold uppercase tracking-wide bg-sky-50 text-sky-700 border border-sky-200">
                <?= esc($role) ?>
            </span>
        </div>
    </header>

    <!-- Main Workspace Body -->
    <main class="flex-1 p-3 sm:p-4 max-w-[1600px] w-full mx-auto space-y-3">

        <!-- Flash Notifications -->
        <?php if (session()->getFlashdata('success')): ?>
        <div class="no-print flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11.5px] shadow-sm">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0">✓</span>
                <span class="font-medium"><?= esc(session()->getFlashdata('success')) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-xs font-bold px-1">✕</button>
        </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
        <div class="no-print flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-[11.5px] shadow-sm">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-rose-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0">!</span>
                <span class="font-medium"><?= esc(session()->getFlashdata('error')) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900 text-xs font-bold px-1">✕</button>
        </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('warning')): ?>
        <div class="no-print flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-[11.5px] shadow-sm">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-amber-500 text-white flex items-center justify-center text-[10px] font-bold shrink-0">⚠</span>
                <span class="font-medium"><?= esc(session()->getFlashdata('warning')) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-amber-700 hover:text-amber-950 text-xs font-bold px-1">✕</button>
        </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>

    <!-- Subtle Compact Footer -->
    <footer class="no-print px-4 py-2 border-t border-slate-200/80 bg-white/60 text-[10px] text-slate-400 flex flex-wrap items-center justify-between gap-2">
        <span>PT. Suma Migas Mandiri &bull; Sistem Manajemen &amp; Akuntansi SPBU (CodeIgniter 4)</span>
        <span class="font-mono">Unit Aktif: <?= esc($spbuKode ?? '') ?> &bull; <?= esc($spbuNama ?? '') ?></span>
    </footer>
</div>

<!-- =================================================================
     SMART COMMAND PALETTE (CTRL+K QUICK JUMP)
     ================================================================= -->
<div id="cmd-palette" class="no-print fixed inset-0 z-[100] hidden items-start justify-center pt-16 bg-slate-950/60 backdrop-blur-xs px-3" onclick="if(event.target===this) closeCmdPalette()">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="flex items-center gap-2 px-3 py-2.5 border-b border-slate-200 bg-slate-50">
            <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="cmd-input" placeholder="Ketik nama modul (nozzle, pajak, tangki, dividen, gaji...)" class="w-full bg-transparent text-xs focus:outline-none text-slate-800" autocomplete="off">
            <kbd class="px-1.5 py-0.5 text-[9px] font-mono bg-white border border-slate-300 rounded text-slate-500">ESC</kbd>
        </div>
        <div id="cmd-results" class="max-h-72 overflow-y-auto divide-y divide-slate-100 p-1"></div>
    </div>
</div>

<script>
function toggleSpbuSidebar() {
    document.getElementById('spbu-sidebar').classList.toggle('-translate-x-full');
    document.getElementById('spbu-backdrop').classList.toggle('hidden');
}

// Live WITA Clock
(function() {
    const el = document.getElementById('live-clock');
    if (!el) return;
    setInterval(() => {
        const now = new Date();
        const pad = n => String(n).padStart(2, '0');
        el.textContent = `${pad(now.getDate())}/${pad(now.getMonth()+1)}/${now.getFullYear()} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
    }, 1000);
})();

// Smart Command Palette (Ctrl+K)
const spbuModules = [
    { name: 'Dashboard Utama', cat: 'Beranda', url: '<?= site_url('dashboard') ?>' },
    { name: 'Input Nozzle & Kas Shift', cat: 'Operasional', url: '<?= site_url('operasional/nozzle') ?>' },
    { name: 'Portal HP Operator Nozzle', cat: 'Operasional', url: '<?= site_url('operator/meter') ?>' },
    { name: 'Kupon BBM, Non-Tunai & Tagihan Instansi', cat: 'Operasional', url: '<?= site_url('kupon') ?>' },
    { name: 'Buku Kecil / Cetak Tutup Shift', cat: 'Operasional', url: '<?= site_url('operasional/cetak-shift') ?>' },
    <?php if ($isSpvUp): ?>
    { name: 'Penebusan SO Pertamina & Pajak', cat: 'Logistik', url: '<?= site_url('logistik/pembelian') ?>' },
    <?php endif; ?>
    { name: 'Penerimaan BBM (LO Mobil Tangki)', cat: 'Logistik', url: '<?= site_url('logistik/penerimaan') ?>' },
    { name: 'Kontrol Celupan & Susut Tangki Pendam', cat: 'Tangki', url: '<?= site_url('tangki/stok') ?>' },
    <?php if ($isSpvUp): ?>
    { name: 'Master Tangki & Switching BBM', cat: 'Tangki', url: '<?= site_url('tangki/master') ?>' },
    { name: 'Rekening Bank Perusahaan & Saldo Koran', cat: 'Keuangan', url: '<?= site_url('keuangan/rekening') ?>' },
    { name: 'Karyawan, Panjar & Gaji (Payroll)', cat: 'Keuangan', url: '<?= site_url('keuangan/karyawan') ?>' },
    { name: 'Laporan Terpadu & Buku Kas Keuangan', cat: 'Pelaporan', url: '<?= site_url('laporan/terpadu') ?>' },
    { name: 'Buku Besar / Neraca Perputaran Dana (PDF)', cat: 'Pelaporan', url: '<?= site_url('laporan/cetak-neraca') ?>' },
    { name: 'Kunci Shift & Audit Trail', cat: 'Keamanan', url: '<?= site_url('audit') ?>' },
    <?php endif; ?>
    <?php if ($isAdmin): ?>
    { name: 'Pemilik Saham & Pembagian Dividen', cat: 'Keuangan', url: '<?= site_url('keuangan/saham') ?>' },
    { name: 'Laporan Pajak Unit (PPh 22, PPN, PBBKB)', cat: 'Pajak', url: '<?= site_url('laporan/pajak') ?>' },
    { name: 'Konsolidasi Pajak & Laba Rugi PT', cat: 'Kantor Pusat', url: '<?= site_url('laporan/konsolidasi') ?>' },
    { name: 'Pengaturan Master Produk, Nozzle & Akun User', cat: 'Master', url: '<?= site_url('pengaturan') ?>' },
    <?php endif; ?>
];

function renderCmd(q) {
    const box = document.getElementById('cmd-results');
    const term = (q || '').trim().toLowerCase();
    const list = spbuModules.filter(m => m.name.toLowerCase().includes(term) || m.cat.toLowerCase().includes(term));
    if (!list.length) {
        box.innerHTML = '<div class="p-4 text-center text-[11px] text-slate-400">Tidak ada modul yang cocok.</div>';
        return;
    }
    box.innerHTML = list.map(m => `
        <a href="${m.url}" class="flex items-center justify-between px-3 py-2 rounded-md hover:bg-sky-50 transition group">
            <span class="text-[11.5px] font-semibold text-slate-700 group-hover:text-sky-700">${m.name}</span>
            <span class="text-[9.5px] font-bold uppercase px-1.5 py-0.5 rounded bg-slate-100 text-slate-500">${m.cat}</span>
        </a>
    `).join('');
}

function openCmdPalette() {
    const el = document.getElementById('cmd-palette');
    el.classList.remove('hidden');
    el.classList.add('flex');
    const inp = document.getElementById('cmd-input');
    inp.value = '';
    renderCmd('');
    setTimeout(() => inp.focus(), 30);
}

function closeCmdPalette() {
    const el = document.getElementById('cmd-palette');
    el.classList.add('hidden');
    el.classList.remove('flex');
}

document.getElementById('cmd-input')?.addEventListener('input', e => renderCmd(e.target.value));
document.addEventListener('keydown', e => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        openCmdPalette();
    } else if (e.key === 'Escape') {
        closeCmdPalette();
    }
});
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>

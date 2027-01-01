<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Sistem — ERP SPBU PT. Suma Migas Mandiri</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= base_url('assets/css/spbu-admin.css') ?>">
</head>
<body class="min-h-screen bg-[#060f20] flex items-center justify-center p-4 relative overflow-hidden">
    <!-- Subtle Atmospheric Grid & Glow -->
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(14,165,233,0.16),transparent_42%),radial-gradient(circle_at_80%_80%,rgba(16,185,129,0.12),transparent_40%)]"></div>

    <div class="relative w-full max-w-sm">
        <div class="bg-white rounded-xl shadow-2xl border border-slate-700/60 overflow-hidden">
            <!-- Signature 3-Color Suma Migas Accent Bar -->
            <div class="h-1.5 w-full bg-gradient-to-r from-rose-600 via-sky-500 to-emerald-500"></div>

            <!-- Dark Brand Header -->
            <div class="bg-gradient-to-br from-[#071124] via-[#0d2042] to-[#08152b] px-6 py-5 text-center border-b border-slate-800">
                <img src="<?= base_url('assets/img/logo_suma_putih.png') ?>" alt="PT. Suma Migas Mandiri" class="h-9 mx-auto object-contain mb-2">
                <h1 class="text-sm font-extrabold text-white tracking-wide uppercase">Sistem Manajemen &amp; Akuntansi SPBU</h1>
                <p class="text-[10.5px] text-sky-300/85 mt-0.5">Multi-Unit Enterprise &bull; CodeIgniter 4 Secured</p>
            </div>

            <!-- Form Body -->
            <div class="p-6 space-y-4">
                <?php if (session()->getFlashdata('error')): ?>
                <div class="px-3 py-2 rounded-md bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-semibold flex items-center gap-2">
                    <span class="w-4 h-4 rounded-full bg-rose-600 text-white flex items-center justify-center text-[9px] shrink-0">!</span>
                    <span><?= esc(session()->getFlashdata('error')) ?></span>
                </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('success')): ?>
                <div class="px-3 py-2 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-semibold flex items-center gap-2">
                    <span class="w-4 h-4 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[9px] shrink-0">✓</span>
                    <span><?= esc(session()->getFlashdata('success')) ?></span>
                </div>
                <?php endif; ?>

                <form method="POST" action="<?= site_url('login') ?>" class="space-y-3.5" autocomplete="on">
                    <?= csrf_field() ?>

                    <div>
                        <label for="username" class="erp-label">Username Akun</label>
                        <input type="text" id="username" name="username" value="<?= esc(old('username') ?? '') ?>" placeholder="Masukkan username..." required autofocus class="erp-input h-9 text-xs">
                    </div>

                    <div>
                        <label for="password" class="erp-label">Kata Sandi</label>
                        <div class="relative">
                            <input type="password" id="password" name="password" placeholder="••••••••" required class="erp-input h-9 text-xs pr-9">
                            <button type="button" onclick="togglePass()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-[10px] font-semibold">
                                <span id="eye-label">Lihat</span>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="w-full h-9 erp-btn erp-btn-primary text-xs font-bold shadow-md">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                        <span>Masuk ke Dashboard</span>
                    </button>
                </form>

                <!-- Security Posture Indicators -->
                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-center gap-1.5 text-[9.5px] text-slate-500">
                    <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-semibold text-slate-600">Bcrypt Auth</span>
                    <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-semibold text-slate-600">CSRF Session</span>
                    <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-semibold text-slate-600">Rate Limit</span>
                    <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-semibold text-slate-600">Audit Trail</span>
                </div>
            </div>
        </div>
        <p class="text-center text-[10px] text-slate-500 mt-3">&copy; <?= date('Y') ?> PT. Suma Migas Mandiri &bull; Seluruh aktivitas dicatat dalam Audit Log.</p>
    </div>

    <script>
    function togglePass() {
        const inp = document.getElementById('password');
        const lbl = document.getElementById('eye-label');
        if (inp.type === 'password') {
            inp.type = 'text';
            lbl.textContent = 'Tutup';
        } else {
            inp.type = 'password';
            lbl.textContent = 'Lihat';
        }
    }
    </script>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'Cetak Dokumen') ?> — PT. Suma Migas Mandiri</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= base_url('assets/css/spbu-admin.css') ?>">
    <style>
        @page {
            size: A4 <?= esc($pageOrientation ?? 'landscape') ?>;
            margin: 8mm;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
            .print-sheet { box-shadow: none !important; border: none !important; padding: 0 !important; max-width: 100% !important; }
        }
    </style>
    <?= $this->renderSection('head') ?>
</head>
<body class="bg-slate-200/80 text-slate-900 p-3 sm:p-5 min-h-screen">
    <?= $this->renderSection('toolbar') ?>

    <div class="print-sheet bg-white max-w-[1180px] mx-auto rounded-lg shadow-lg border border-slate-300 p-5 sm:p-7">
        <!-- Corporate Letterhead (Kop Surat) -->
        <div class="text-center mb-4">
            <img src="<?= base_url('assets/img/logo_suma_putih.png') ?>" alt="PT. Suma Migas Mandiri" class="logo-print-dark h-9 mx-auto object-contain mb-1">
            <p class="text-[10.5px] font-bold text-slate-600 uppercase tracking-wide">
                Unit Operasional: <?= esc($spbuLengkap ?? 'PT. Suma Migas Mandiri') ?>
                <?php if (! empty($spbuKode)): ?>
                    <span class="font-mono text-slate-400">(<?= esc($spbuKode) ?>)</span>
                <?php endif; ?>
            </p>
            <div class="h-1 w-full bg-gradient-to-r from-rose-600 via-sky-600 to-emerald-600 my-2 rounded-full"></div>
            <?= $this->renderSection('kop_title') ?>
        </div>

        <?= $this->renderSection('content') ?>
    </div>
    <?= $this->renderSection('scripts') ?>
</body>
</html>

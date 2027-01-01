<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #94a3b8; padding: 5px 8px; }
        .num { text-align: right; mso-number-format:"\#\,\#\#0"; }
        .dec { text-align: right; mso-number-format:"\#\,\#\#0\.00"; }
    </style>
</head>
<body>
    <table>
        <tr>
            <th colspan="5" style="background:#0f172a; color:#ffffff; font-size:14px; text-align:left;">
                PT. SUMA MIGAS MANDIRI — <?= esc(safe_excel_cell($spbuNama)) ?>
            </th>
        </tr>
        <tr>
            <th colspan="5" style="background:#f1f5f9; text-align:left;">
                Laporan Penjualan, Pengeluaran Kas &amp; Valuasi Aset (<?= esc($snap['tglMulai']) ?> s/d <?= esc($snap['tglSelesai']) ?>)
            </th>
        </tr>
        <tr><td colspan="5" style="border:none;"></td></tr>

        <!-- Block 1: Penjualan Nozzle -->
        <tr style="background:#e2e8f0; font-weight:bold;">
            <th>Produk BBM</th>
            <th>Volume Terjual (L)</th>
            <th>Harga Jual (Rp)</th>
            <th>Total Omzet (Rp)</th>
            <th>Total Margin (Rp)</th>
        </tr>
        <?php foreach ($snap['salesByProduk'] as $sp): ?>
        <tr>
            <td><?= esc(safe_excel_cell($sp['nama_produk'])) ?></td>
            <td class="dec"><?= (float) $sp['total_liter'] ?></td>
            <td class="num"><?= (float) $sp['harga_satuan'] ?></td>
            <td class="num"><?= (float) $sp['total_omzet'] ?></td>
            <td class="num"><?= (float) $sp['total_margin'] ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#f1f5f9; font-weight:bold;">
            <td>TOTAL PENJUALAN</td>
            <td class="dec"><?= (float) $snap['totalLiter'] ?></td>
            <td></td>
            <td class="num"><?= (float) $snap['totalOmzet'] ?></td>
            <td class="num"><?= (float) $snap['totalMargin'] ?></td>
        </tr>

        <tr><td colspan="5" style="border:none;"></td></tr>

        <!-- Block 2: Pengeluaran Kas Shift -->
        <tr style="background:#ffe4e6; font-weight:bold;">
            <th>Tanggal</th>
            <th>Shift</th>
            <th colspan="2">Keperluan Pengeluaran Kas Shift</th>
            <th>Nominal (Rp)</th>
        </tr>
        <?php foreach ($snap['pengeluaranList'] as $pk): ?>
        <tr>
            <td><?= esc($pk['tanggal']) ?></td>
            <td><?= esc(safe_excel_cell($pk['shift'])) ?></td>
            <td colspan="2"><?= esc(safe_excel_cell($pk['keterangan'])) ?></td>
            <td class="num"><?= (float) $pk['nominal'] ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#f1f5f9; font-weight:bold;">
            <td colspan="4">TOTAL PENGELUARAN KAS SHIFT</td>
            <td class="num"><?= (float) $snap['totalPengeluaran'] ?></td>
        </tr>

        <tr><td colspan="5" style="border:none;"></td></tr>

        <!-- Block 2b: Kupon BBM & Non-Tunai -->
        <tr style="background:#fef3c7; font-weight:bold;">
            <th>Tanggal / Shift</th>
            <th>Metode</th>
            <th>Instansi / Pihak</th>
            <th>No. Seri / Ref</th>
            <th>Nominal (Rp)</th>
        </tr>
        <?php foreach (($snap['nonTunaiList'] ?? []) as $nt): ?>
        <tr>
            <td><?= esc($nt['tanggal'] . ' ' . $nt['shift']) ?></td>
            <td><?= esc(safe_excel_cell($nt['jenis'])) ?></td>
            <td><?= esc(safe_excel_cell($nt['nama_instansi'] ?? '-')) ?></td>
            <td><?= esc(safe_excel_cell($nt['nomor_referensi'])) ?></td>
            <td class="num"><?= (float) $nt['nominal'] ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#fef9c3; font-weight:bold;">
            <td colspan="4">TOTAL KUPON BBM (PIUTANG INSTANSI)</td>
            <td class="num"><?= (float) ($snap['totalKuponPeriode'] ?? 0) ?></td>
        </tr>
        <tr style="background:#ccfbf1; font-weight:bold;">
            <td colspan="4">TOTAL NON-TUNAI BANK (TF / QRIS / EDC)</td>
            <td class="num"><?= (float) ($snap['totalNonTunaiBank'] ?? 0) ?></td>
        </tr>
        <tr style="background:#d1fae5; font-weight:bold;">
            <td colspan="4">KAS TUNAI BERSIH (LACI / FISIK)</td>
            <td class="num"><?= (float) ($snap['kasTunaiLaci'] ?? $snap['kasBersihSetor']) ?></td>
        </tr>
        <tr style="background:#bae6fd; font-weight:bold;">
            <td colspan="4">TOTAL KAS MASUK (TUNAI + BANK)</td>
            <td class="num"><?= (float) $snap['kasBersihSetor'] ?></td>
        </tr>

        <tr><td colspan="5" style="border:none;"></td></tr>

        <!-- Block 3: Ringkasan Valuasi, Beban SPT & Neraca -->
        <tr style="background:#e0f2fe; font-weight:bold;">
            <th colspan="4">Ringkasan Valuasi Aset, Beban SPT Badan &amp; Neraca Operasional</th>
            <th>Nilai (Rp)</th>
        </tr>
        <tr style="background:#cffafe; font-weight:bold;">
            <td colspan="4">SALDO REKENING BANK PERUSAHAAN (POS A0 s/d <?= esc($snap['tglSelesai']) ?>)</td>
            <td class="num"><?= (float) ($snap['totSaldoBank'] ?? 0) ?></td>
        </tr>
        <?php foreach (($snap['bankAccounts'] ?? []) as $ba): ?>
        <tr>
            <td colspan="4">&nbsp;&nbsp;• <?= esc(safe_excel_cell($ba['nama_bank'] . ' ' . $ba['nomor_rekening'] . ' a/n ' . $ba['atas_nama'])) ?></td>
            <td class="num"><?= (float) $ba['saldo_akhir'] ?></td>
        </tr>
        <?php endforeach; ?>
        <tr><td colspan="4">Valuasi Persediaan BBM di Tangki Pendam (<?= num($snap['totStokTangkiL']) ?> L)</td><td class="num"><?= (float) $snap['totValuasiTangki'] ?></td></tr>
        <tr><td colspan="4">Valuasi Kuota BBM di Depot Pertamina (<?= num($snap['totSisaDepotL']) ?> L)</td><td class="num"><?= (float) $snap['totValuasiDepot'] ?></td></tr>
        <tr><td colspan="4">Saldo Piutang Pelanggan (incl. Kupon BBM)</td><td class="num"><?= (float) $snap['saldoPiutang'] ?></td></tr>
        <tr><td colspan="4">Saldo Utang / Kredit Bank</td><td class="num"><?= (float) $snap['saldoUtang'] ?></td></tr>
        <tr style="background:#fef9c3; font-weight:bold;"><td colspan="5">RINCIAN BEBAN USAHA &amp; PAJAK (DASAR SPT BADAN)</td></tr>
        <tr><td colspan="4">Biaya Pengeluaran Kas Shift</td><td class="num"><?= (float) $snap['totalPengeluaran'] ?></td></tr>
        <tr><td colspan="4">Beban Gaji Karyawan &amp; Operator</td><td class="num"><?= (float) ($snap['totGajiKaryawan'] ?? 0) ?></td></tr>
        <tr><td colspan="4">Beban Gaji Direksi / Manager</td><td class="num"><?= (float) ($snap['totGajiDireksi'] ?? 0) ?></td></tr>
        <tr><td colspan="4">Iuran BPJS Kesehatan (Porsi Perusahaan)</td><td class="num"><?= (float) ($snap['totBpjsKes'] ?? 0) ?></td></tr>
        <tr><td colspan="4">Iuran BPJS Ketenagakerjaan (Porsi Perusahaan)</td><td class="num"><?= (float) ($snap['totBpjsTk'] ?? 0) ?></td></tr>
        <tr><td colspan="4">Biaya Operasional Kantor (Listrik / Internet / Servis)</td><td class="num"><?= (float) ($snap['totBiayaOp'] ?? 0) ?></td></tr>
        <tr><td colspan="4">Beban Bunga &amp; Biaya Admin Kredit Bank</td><td class="num"><?= (float) ($snap['totBungaBank'] ?? 0) ?></td></tr>
        <tr style="background:#fee2e2; font-weight:bold;"><td colspan="4">TOTAL BEBAN USAHA SPT</td><td class="num"><?= (float) ($snap['totBebanSpt'] ?? 0) ?></td></tr>
        <tr style="background:#dcfce7; font-weight:bold;"><td colspan="4">LABA BERSIH USAHA (MARGIN − TOTAL BEBAN SPT)</td><td class="num"><?= (float) ($snap['labaBersihOp'] ?? 0) ?></td></tr>
        <tr><td colspan="4">Info: Angsuran Pokok Kredit Bank (mengurangi utang, bkn beban SPT)</td><td class="num"><?= (float) ($snap['totAngsuranPokok'] ?? 0) ?></td></tr>
        <tr><td colspan="4">Info: Pembagian Dividen / Prive (ekuitas, bkn beban SPT)</td><td class="num"><?= (float) $snap['totDividen'] ?></td></tr>
        <tr style="background:#e0e7ff; font-weight:bold;">
            <td colspan="4">TOTAL ASET OPERASIONAL SPBU</td>
            <td class="num"><?= (float) $snap['totAsetOp'] ?></td>
        </tr>
    </table>
</body>
</html>

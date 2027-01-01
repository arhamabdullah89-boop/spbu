<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $spbuId  = $this->spbu->getActiveSpbuId();
        $hariIni = date('Y-m-d');
        $tgl7    = date('Y-m-d', strtotime('-6 days'));

        // 1. Today's Sales KPI
        $sales = $this->db->table('penjualan_nozzle')
            ->select('COALESCE(SUM(liter_terjual), 0) AS total_liter, COALESCE(SUM(total_rupiah), 0) AS total_omzet, COALESCE(SUM(margin_rupiah), 0) AS total_margin')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $hariIni)
            ->get()
            ->getRowArray();

        $totalLiterToday  = (float) ($sales['total_liter'] ?? 0);
        $totalOmzetToday  = (float) ($sales['total_omzet'] ?? 0);
        $totalMarginToday = (float) ($sales['total_margin'] ?? 0);

        // 2. Today's Shift Expenses
        $exp = $this->db->table('pengeluaran_shift')
            ->select('COALESCE(SUM(nominal), 0) AS total_keluar')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $hariIni)
            ->get()
            ->getRowArray();

        $totalPengeluaranToday = (float) ($exp['total_keluar'] ?? 0);

        // 2b. Today's Kupon BBM & Non-Tunai
        $ntRows = $this->db->table('pembayaran_non_tunai')
            ->select("COALESCE(SUM(CASE WHEN jenis = 'kupon_bbm' THEN nominal ELSE 0 END), 0) AS total_kupon, COALESCE(SUM(CASE WHEN jenis != 'kupon_bbm' THEN nominal ELSE 0 END), 0) AS total_nontunai")
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $hariIni)
            ->get()
            ->getRowArray();

        $totalKuponToday    = (float) ($ntRows['total_kupon'] ?? 0);
        $totalNonTunaiToday = (float) ($ntRows['total_nontunai'] ?? 0);
        $kasTunaiToday      = $totalOmzetToday - $totalPengeluaranToday - $totalKuponToday - $totalNonTunaiToday;
        $kasBersihToday     = $kasTunaiToday + $totalNonTunaiToday;
        $marginRatio        = $totalOmzetToday > 0 ? round(($totalMarginToday / $totalOmzetToday) * 100, 2) : 0;

        // 3. 7-Day Trend (Zero-filled)
        $trendMap = [];
        for ($i = 6; $i >= 0; $i--) {
            $t = date('Y-m-d', strtotime("-{$i} days"));
            $trendMap[$t] = [
                'label' => date('d M', strtotime($t)),
                'liter' => 0.0,
                'omzet' => 0.0,
            ];
        }

        $trendRows = $this->db->table('penjualan_nozzle')
            ->select('tanggal, COALESCE(SUM(liter_terjual), 0) AS liter, COALESCE(SUM(total_rupiah), 0) AS omzet')
            ->where('id_spbu', $spbuId)
            ->where('tanggal >=', $tgl7)
            ->where('tanggal <=', $hariIni)
            ->groupBy('tanggal')
            ->orderBy('tanggal', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($trendRows as $r) {
            if (isset($trendMap[$r['tanggal']])) {
                $trendMap[$r['tanggal']]['liter'] = round((float) $r['liter'], 2);
                $trendMap[$r['tanggal']]['omzet'] = round((float) $r['omzet'], 0);
            }
        }

        // 4. Tank Monitoring (Batched latest physical stock per tank - zero N+1!)
        $tanks = $this->db->table('master_tangki')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $latestStockRows = $this->db->query("
            SELECT kt.kode_tangki, kt.stok_fisik, kt.selisih_susut, kt.persen_susut, kt.tanggal
            FROM kontrol_tangki kt
            INNER JOIN (
                SELECT kode_tangki, MAX(CONCAT(tanggal, '|', LPAD(id, 10, '0'))) AS max_key
                FROM kontrol_tangki
                WHERE id_spbu = ?
                GROUP BY kode_tangki
            ) latest ON kt.kode_tangki = latest.kode_tangki
                    AND CONCAT(kt.tanggal, '|', LPAD(kt.id, 10, '0')) = latest.max_key
            WHERE kt.id_spbu = ?
        ", [$spbuId, $spbuId])->getResultArray();

        $stockMap = [];
        foreach ($latestStockRows as $sr) {
            $stockMap[$sr['kode_tangki']] = $sr;
        }

        $tangkiStatus = [];
        foreach ($tanks as $t) {
            $kode       = (string) $t['kode_tangki'];
            $kapasitas  = (float) ($t['kapasitas_maks'] ?? 0);
            $deadStock  = (float) ($t['dead_stock'] ?? 0);
            $last       = $stockMap[$kode] ?? null;
            $stokFisik  = $last ? (float) $last['stok_fisik'] : 0.0;
            $persenIsi  = $kapasitas > 0 ? min(100, round(($stokFisik / $kapasitas) * 100, 1)) : 0.0;

            if ($deadStock > 0 && $stokFisik <= $deadStock) {
                $statusLabel = 'Kritis (Dead Stock)';
                $barClass    = 'bg-rose-600';
                $badgeClass  = 'bg-rose-100 text-rose-800 border-rose-200 animate-pulse';
            } elseif ($kapasitas > 0 && $persenIsi <= 20) {
                $statusLabel = 'Menipis';
                $barClass    = 'bg-amber-500';
                $badgeClass  = 'bg-amber-100 text-amber-800 border-amber-200';
            } else {
                $statusLabel = 'Aman';
                $barClass    = 'bg-sky-600';
                $badgeClass  = 'bg-emerald-100 text-emerald-800 border-emerald-200';
            }

            $tangkiStatus[] = [
                'kode'         => $kode,
                'produk'       => (string) $t['nama_produk'],
                'stok_fisik'   => $stokFisik,
                'kapasitas'    => $kapasitas,
                'dead_stock'   => $deadStock,
                'persen_isi'   => $persenIsi,
                'status_label' => $statusLabel,
                'bar_class'    => $barClass,
                'badge_class'  => $badgeClass,
                'tgl_update'   => $last ? tgl_id($last['tanggal']) : 'Belum celup',
                'susut'        => $last ? (float) $last['selisih_susut'] : 0.0,
            ];
        }

        // 5. Active Depot SO Quota (subquery aggregation to prevent join duplication)
        $soRows = $this->db->query("
            SELECT
                so.nomor_so, so.tanggal_tebus, so.nama_produk, so.volume_kl, so.volume_liter,
                COALESCE(pb.dibongkar, 0) AS dibongkar
            FROM pembelian_so so
            LEFT JOIN (
                SELECT nomor_so, nama_produk, SUM(volume_liter) AS dibongkar
                FROM penerimaan_bbm
                WHERE id_spbu = ?
                GROUP BY nomor_so, nama_produk
            ) pb ON so.nomor_so = pb.nomor_so AND so.nama_produk = pb.nama_produk
            WHERE so.id_spbu = ?
            HAVING (so.volume_liter - dibongkar) > 0
            ORDER BY so.tanggal_tebus DESC, so.id DESC
        ", [$spbuId, $spbuId])->getResultArray();

        $totalKuotaDepot = 0.0;
        foreach ($soRows as &$so) {
            $so['sisa_liter'] = (float) $so['volume_liter'] - (float) $so['dibongkar'];
            $totalKuotaDepot += $so['sisa_liter'];
        }
        unset($so);

        // 6. Today's Shift Statuses (batched)
        $jmlShift   = $this->spbu->getShiftCount($spbuId);
        $shiftNames = $this->spbu->getAllowedShiftNames($spbuId);

        $lockRows = $this->db->table('status_shift')
            ->where('id_spbu', $spbuId)
            ->where('tanggal', $hariIni)
            ->whereIn('shift', $shiftNames)
            ->get()
            ->getResultArray();

        $lockMap = [];
        foreach ($lockRows as $lr) {
            $lockMap[$lr['shift']] = $lr;
        }

        $shiftStatuses = [];
        foreach ($shiftNames as $sName) {
            $row = $lockMap[$sName] ?? null;
            $shiftStatuses[] = [
                'shift'        => $sName,
                'status'       => $row['status'] ?? 'terbuka',
                'dikunci_oleh' => $row['dikunci_oleh'] ?? '-',
                'waktu_kunci'  => $row['waktu_kunci'] ?? null,
            ];
        }

        // 7. Recent 6 Audit Activities for Executive Visibility
        $recentLogs = $this->db->table('audit_log')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'DESC')
            ->limit(6)
            ->get()
            ->getResultArray();

        return view('dashboard/index', $this->viewData('Dashboard Utama', 'dashboard', [
            'hariIni'               => $hariIni,
            'totalLiterToday'       => $totalLiterToday,
            'totalOmzetToday'       => $totalOmzetToday,
            'totalPengeluaranToday' => $totalPengeluaranToday,
            'totalKuponToday'       => $totalKuponToday,
            'totalNonTunaiToday'    => $totalNonTunaiToday,
            'kasTunaiToday'         => $kasTunaiToday,
            'kasBersihToday'        => $kasBersihToday,
            'totalMarginToday'      => $totalMarginToday,
            'marginRatio'           => $marginRatio,
            'trendLabels'           => array_column($trendMap, 'label'),
            'trendLiter'            => array_column($trendMap, 'liter'),
            'trendOmzet'            => array_column($trendMap, 'omzet'),
            'tangkiStatus'          => $tangkiStatus,
            'soAktif'               => $soRows,
            'totalKuotaDepot'       => $totalKuotaDepot,
            'shiftStatuses'         => $shiftStatuses,
            'recentLogs'            => $recentLogs,
        ]));
    }
}

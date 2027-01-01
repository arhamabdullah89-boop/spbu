<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class HardeningMultiSpbuSchema extends Migration
{
    public function up()
    {
        $db = \Config\Database::connect();

        // 1. Ensure log_switching_tangki has id_spbu for true multi-SPBU isolation
        if ($db->tableExists('log_switching_tangki') && ! $db->fieldExists('id_spbu', 'log_switching_tangki')) {
            $db->query("ALTER TABLE log_switching_tangki ADD COLUMN id_spbu INT NOT NULL DEFAULT 1 AFTER id");
            $db->query("ALTER TABLE log_switching_tangki ADD INDEX idx_spbu_log_switching (id_spbu)");
        }

        // 2. Ensure bukti_nota exists on pengeluaran_shift and buku_kas_keuangan
        if ($db->tableExists('pengeluaran_shift') && ! $db->fieldExists('bukti_nota', 'pengeluaran_shift')) {
            $db->query("ALTER TABLE pengeluaran_shift ADD COLUMN bukti_nota VARCHAR(255) NULL AFTER nominal");
        }
        if ($db->tableExists('buku_kas_keuangan') && ! $db->fieldExists('bukti_nota', 'buku_kas_keuangan')) {
            $db->query("ALTER TABLE buku_kas_keuangan ADD COLUMN bukti_nota VARCHAR(255) NULL AFTER nominal");
        }

        // 3. Fix riwayat_posting_gaji unique constraint from global (periode_bulan) to per-unit (id_spbu, periode_bulan)
        if ($db->tableExists('riwayat_posting_gaji')) {
            $idx = $db->query("SHOW INDEX FROM riwayat_posting_gaji WHERE Key_name = 'periode_bulan'")->getResultArray();
            if (! empty($idx)) {
                $db->query("ALTER TABLE riwayat_posting_gaji DROP INDEX periode_bulan");
            }
            $idxComp = $db->query("SHOW INDEX FROM riwayat_posting_gaji WHERE Key_name = 'uq_spbu_periode_gaji'")->getResultArray();
            if (empty($idxComp)) {
                $db->query("ALTER TABLE riwayat_posting_gaji ADD UNIQUE KEY uq_spbu_periode_gaji (id_spbu, periode_bulan)");
            }
        }

        // 4. Add helpful index on kontrol_tangki for fast (id_spbu, tanggal, kode_tangki) lookups
        if ($db->tableExists('kontrol_tangki')) {
            $idxKt = $db->query("SHOW INDEX FROM kontrol_tangki WHERE Key_name = 'idx_kt_spbu_tgl_kode'")->getResultArray();
            if (empty($idxKt)) {
                $db->query("ALTER TABLE kontrol_tangki ADD INDEX idx_kt_spbu_tgl_kode (id_spbu, tanggal, kode_tangki)");
            }
        }
    }

    public function down()
    {
        // Non-destructive rollback intentionally left minimal to protect live operational SPBU data
    }
}

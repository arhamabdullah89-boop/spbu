<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOperatorPortalColumns extends Migration
{
    public function up()
    {
        $db = \Config\Database::connect();

        // 1. Extend users table for operator nozzle assignment & active toggle
        if ($db->tableExists('users')) {
            if (! $db->fieldExists('assigned_nozzles', 'users')) {
                $db->query("ALTER TABLE users ADD COLUMN assigned_nozzles TEXT NULL AFTER id_spbu");
            }
            if (! $db->fieldExists('status_aktif', 'users')) {
                $db->query("ALTER TABLE users ADD COLUMN status_aktif ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif' AFTER assigned_nozzles");
            }
        }

        // 2. Extend penjualan_nozzle for operator HP submissions, dispenser photo & admin verification
        if ($db->tableExists('penjualan_nozzle')) {
            if (! $db->fieldExists('user_id', 'penjualan_nozzle')) {
                $db->query("ALTER TABLE penjualan_nozzle ADD COLUMN user_id INT NULL AFTER id_spbu");
                $db->query("ALTER TABLE penjualan_nozzle ADD INDEX idx_pn_user_id (user_id)");
            }
            if (! $db->fieldExists('sumber_input', 'penjualan_nozzle')) {
                $db->query("ALTER TABLE penjualan_nozzle ADD COLUMN sumber_input ENUM('admin','operator_hp') NOT NULL DEFAULT 'admin' AFTER margin_rupiah");
            }
            if (! $db->fieldExists('foto_meter', 'penjualan_nozzle')) {
                $db->query("ALTER TABLE penjualan_nozzle ADD COLUMN foto_meter VARCHAR(255) NULL AFTER sumber_input");
            }
            if (! $db->fieldExists('status_verifikasi', 'penjualan_nozzle')) {
                $db->query("ALTER TABLE penjualan_nozzle ADD COLUMN status_verifikasi ENUM('terverifikasi','menunggu') NOT NULL DEFAULT 'terverifikasi' AFTER foto_meter");
            }
            if (! $db->fieldExists('diverifikasi_oleh', 'penjualan_nozzle')) {
                $db->query("ALTER TABLE penjualan_nozzle ADD COLUMN diverifikasi_oleh VARCHAR(100) NULL AFTER status_verifikasi");
            }
            if (! $db->fieldExists('waktu_verifikasi', 'penjualan_nozzle')) {
                $db->query("ALTER TABLE penjualan_nozzle ADD COLUMN waktu_verifikasi DATETIME NULL AFTER diverifikasi_oleh");
            }
        }
    }

    public function down()
    {
        // Keep data non-destructive
    }
}

<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKuponAndNonTunaiTables extends Migration
{
    public function up()
    {
        $db = \Config\Database::connect();

        // 1. Master Instansi / Pelanggan Kupon BBM
        if (! $db->tableExists('master_instansi')) {
            $db->query("
                CREATE TABLE master_instansi (
                    id INT NOT NULL AUTO_INCREMENT,
                    id_spbu INT NOT NULL DEFAULT 1,
                    nama_instansi VARCHAR(120) NOT NULL,
                    pic_nama VARCHAR(100) NULL,
                    kontak VARCHAR(40) NULL,
                    alamat VARCHAR(255) NULL,
                    plafon_piutang DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    status_aktif ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_instansi_spbu (id_spbu)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
        }

        // 2. Transaksi Kupon BBM & Pembayaran Non-Tunai Shift
        if (! $db->tableExists('pembayaran_non_tunai')) {
            $db->query("
                CREATE TABLE pembayaran_non_tunai (
                    id INT NOT NULL AUTO_INCREMENT,
                    id_spbu INT NOT NULL DEFAULT 1,
                    user_id INT NULL,
                    tanggal DATE NOT NULL,
                    shift VARCHAR(20) NOT NULL,
                    operator VARCHAR(60) NOT NULL,
                    jenis ENUM('kupon_bbm','transfer_bank','qris','edc','mypertamina') NOT NULL,
                    id_instansi INT NULL,
                    nama_instansi VARCHAR(120) NULL,
                    nama_produk VARCHAR(50) NULL,
                    nomor_referensi VARCHAR(80) NOT NULL,
                    nominal DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    keterangan VARCHAR(255) NULL,
                    bukti_foto VARCHAR(255) NULL,
                    sumber_input ENUM('admin','operator_hp') NOT NULL DEFAULT 'admin',
                    status_verifikasi ENUM('terverifikasi','menunggu') NOT NULL DEFAULT 'terverifikasi',
                    diverifikasi_oleh VARCHAR(100) NULL,
                    waktu_verifikasi DATETIME NULL,
                    id_buku_kas INT NULL,
                    status_lunas ENUM('lunas','belum') NOT NULL DEFAULT 'lunas',
                    tanggal_lunas DATE NULL,
                    metode_lunas VARCHAR(40) NULL,
                    id_buku_kas_lunas INT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_pnt_spbu_tgl_shift (id_spbu, tanggal, shift),
                    KEY idx_pnt_spbu_jenis_lunas (id_spbu, jenis, status_lunas),
                    KEY idx_pnt_spbu_instansi (id_spbu, id_instansi),
                    KEY idx_pnt_spbu_ref (id_spbu, nomor_referensi)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
        }
    }

    public function down()
    {
        // Keep data non-destructive
    }
}

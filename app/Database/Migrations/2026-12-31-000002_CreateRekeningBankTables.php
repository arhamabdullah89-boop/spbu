<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRekeningBankTables extends Migration
{
    public function up()
    {
        $db = \Config\Database::connect();

        // 1. Master Rekening Bank Perusahaan (per SPBU)
        if (! $db->tableExists('master_rekening_bank')) {
            $db->query("
                CREATE TABLE master_rekening_bank (
                    id INT NOT NULL AUTO_INCREMENT,
                    id_spbu INT NOT NULL DEFAULT 1,
                    nama_bank VARCHAR(50) NOT NULL,
                    nomor_rekening VARCHAR(50) NOT NULL,
                    atas_nama VARCHAR(100) NOT NULL,
                    jenis_rekening ENUM('operasional','penampung_va','giro','tabungan') NOT NULL DEFAULT 'operasional',
                    saldo_awal DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    tanggal_saldo_awal DATE NOT NULL,
                    status_aktif ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_rek_spbu (id_spbu)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
        }

        // 2. Riwayat Mutasi & Rekonsiliasi Saldo Rekening Koran Bank
        if (! $db->tableExists('mutasi_rekening_bank')) {
            $db->query("
                CREATE TABLE mutasi_rekening_bank (
                    id INT NOT NULL AUTO_INCREMENT,
                    id_spbu INT NOT NULL DEFAULT 1,
                    id_rekening INT NOT NULL,
                    tanggal DATE NOT NULL,
                    jenis ENUM('masuk','keluar') NOT NULL,
                    sumber VARCHAR(50) NOT NULL DEFAULT 'lainnya',
                    keterangan VARCHAR(255) NOT NULL,
                    nominal DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    bukti_file VARCHAR(255) NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_mutasi_spbu_rek_tgl (id_spbu, id_rekening, tanggal)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
        }
    }

    public function down()
    {
        // Keep data non-destructive
    }
}

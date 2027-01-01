<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSoMultiProdukAndLoJam extends Migration
{
    public function up()
    {
        $db = \Config\Database::connect();

        // 1. pembelian_so: allow same nomor_so across different products (unique per id_spbu + nomor_so + nama_produk)
        if ($db->tableExists('pembelian_so')) {
            $indexes = $db->query('SHOW INDEX FROM pembelian_so')->getResultArray();
            $indexNames = array_unique(array_column($indexes, 'Key_name'));

            if (in_array('nomor_so', $indexNames, true)) {
                $db->query('ALTER TABLE pembelian_so DROP INDEX `nomor_so`');
            }

            if (! in_array('uq_spbu_so_produk', $indexNames, true)) {
                $db->query('ALTER TABLE pembelian_so ADD UNIQUE KEY `uq_spbu_so_produk` (`id_spbu`, `nomor_so`, `nama_produk`)');
            }
        }

        // 2. penerimaan_bbm: add jam_terima TIME NULL for staggered deliveries (e.g., 8 KL morning & 8 KL evening)
        if ($db->tableExists('penerimaan_bbm')) {
            if (! $db->fieldExists('jam_terima', 'penerimaan_bbm')) {
                $db->query('ALTER TABLE penerimaan_bbm ADD COLUMN `jam_terima` TIME NULL AFTER `tanggal_terima`');
            }

            $loIndexes = $db->query('SHOW INDEX FROM penerimaan_bbm')->getResultArray();
            $loIndexNames = array_unique(array_column($loIndexes, 'Key_name'));

            if (! in_array('idx_penerimaan_so_produk', $loIndexNames, true)) {
                $db->query('ALTER TABLE penerimaan_bbm ADD KEY `idx_penerimaan_so_produk` (`id_spbu`, `nomor_so`, `nama_produk`)');
            }
        }
    }

    public function down()
    {
        // Keep data non-destructive; do not re-apply restrictive single-column unique index if multi-product SO rows exist.
    }
}

<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Public Auth Routes
$routes->get('login', 'AuthController::loginForm');
$routes->post('login', 'AuthController::attemptLogin', ['filter' => 'throttle']);

// Authenticated Routes
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes) {
    $routes->post('logout', 'AuthController::logout');
    $routes->post('switch-spbu/(:num)', 'AuthController::switchSpbu/$1');

    // Secure Authenticated File Vault (SPBU & owner-scoped)
    $routes->get('files/(:segment)/(:segment)', 'FileController::show/$1/$2');

    // Dedicated Mobile-First Portal for Operator Nozzle (also previewable by admin/spv/pusat)
    $routes->group('operator', ['filter' => 'role:operator,admin,spv,kasir,pusat'], static function (RouteCollection $routes) {
        $routes->get('meter', 'OperatorController::meter');
        $routes->post('simpan-meter', 'OperatorController::simpanMeter');
        $routes->post('hapus-meter/(:num)', 'OperatorController::hapusMeter/$1');
        $routes->post('simpan-nontunai', 'OperatorController::simpanNonTunai');
        $routes->post('hapus-nontunai/(:num)', 'OperatorController::hapusNonTunai/$1');
    });

    // Office / Management Routes (blocked for 'operator' role)
    $routes->group('', ['filter' => 'role:admin,spv,kasir,pusat'], static function (RouteCollection $routes) {
        $routes->get('/', 'DashboardController::index');
        $routes->get('dashboard', 'DashboardController::index');

        // Operasional Penjualan
        $routes->group('operasional', static function (RouteCollection $routes) {
            $routes->get('nozzle', 'OperasionalController::index');
            $routes->post('simpan-nozzle', 'OperasionalController::simpanNozzle');
            $routes->post('edit-nozzle', 'OperasionalController::editNozzle');
            $routes->post('verifikasi-nozzle/(:num)', 'OperasionalController::verifikasiNozzle/$1');
            $routes->post('verifikasi-semua', 'OperasionalController::verifikasiSemua');
            $routes->post('hapus-nozzle/(:num)', 'OperasionalController::hapusNozzle/$1');
            $routes->post('simpan-pengeluaran', 'OperasionalController::simpanPengeluaran');
            $routes->post('hapus-pengeluaran/(:num)', 'OperasionalController::hapusPengeluaran/$1');
            $routes->post('simpan-nontunai', 'NonTunaiController::simpanShift');
            $routes->post('verifikasi-nontunai/(:num)', 'NonTunaiController::verifikasi/$1');
            $routes->post('verifikasi-semua-nontunai', 'NonTunaiController::verifikasiSemua');
            $routes->post('hapus-nontunai/(:num)', 'NonTunaiController::hapusShift/$1');
            $routes->get('cetak-shift', 'OperasionalController::cetakShift');
        });

        // Kupon BBM, Non-Tunai & Tagihan Piutang Instansi
        $routes->group('kupon', ['filter' => 'role:admin,spv,kasir,pusat'], static function (RouteCollection $routes) {
            $routes->get('', 'NonTunaiController::index');
            $routes->post('instansi/tambah', 'NonTunaiController::tambahInstansi', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('instansi/edit', 'NonTunaiController::editInstansi', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('instansi/toggle/(:num)', 'NonTunaiController::toggleInstansi/$1', ['filter' => 'role:admin,pusat']);
            $routes->post('instansi/hapus/(:num)', 'NonTunaiController::hapusInstansi/$1', ['filter' => 'role:admin,pusat']);
            $routes->post('lunasi', 'NonTunaiController::lunasiKupon', ['filter' => 'role:admin,spv,pusat']);
            $routes->get('cetak-invoice/(:num)', 'NonTunaiController::cetakInvoice/$1', ['filter' => 'role:admin,spv,pusat']);
        });

        // Logistik BBM
        $routes->group('logistik', static function (RouteCollection $routes) {
            $routes->get('pembelian', 'PembelianController::index', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('pembelian/simpan', 'PembelianController::simpan', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('pembelian/hapus/(:num)', 'PembelianController::hapus/$1', ['filter' => 'role:admin,pusat']);
            $routes->get('cetak-so-pajak', 'PembelianController::cetakSoPajak', ['filter' => 'role:admin,pusat']);

            $routes->get('penerimaan', 'PenerimaanController::index');
            $routes->post('penerimaan/simpan', 'PenerimaanController::simpan');
            $routes->post('penerimaan/hapus/(:num)', 'PenerimaanController::hapus/$1', ['filter' => 'role:admin,spv,pusat']);
            $routes->get('cetak-lo-bulanan', 'PenerimaanController::cetakLoBulanan');
        });

        // Sarpras & Tangki Pendam
        $routes->group('tangki', static function (RouteCollection $routes) {
            $routes->get('stok', 'TangkiController::stok');
            $routes->post('stok/simpan', 'TangkiController::simpanStok');
            $routes->post('stok/hapus/(:num)', 'TangkiController::hapusStok/$1', ['filter' => 'role:admin,spv,pusat']);
            $routes->get('cetak-susut', 'TangkiController::cetakSusut');

            $routes->get('master', 'TangkiController::master', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('master/tambah', 'TangkiController::tambahTangki', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('master/switching', 'TangkiController::switching', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('master/hapus/(:num)', 'TangkiController::hapusTangki/$1', ['filter' => 'role:admin,pusat']);
        });

        // Keuangan: Saham & Karyawan
        $routes->group('keuangan', static function (RouteCollection $routes) {
            $routes->get('saham', 'SahamController::index', ['filter' => 'role:admin,pusat']);
            $routes->post('saham/tambah', 'SahamController::tambahPemilik', ['filter' => 'role:admin,pusat']);
            $routes->post('saham/hapus/(:num)', 'SahamController::hapusPemilik/$1', ['filter' => 'role:admin,pusat']);
            $routes->post('saham/bagikan-dividen', 'SahamController::bagikanDividen', ['filter' => 'role:admin,pusat']);
            $routes->get('cetak-dividen', 'SahamController::cetakDividen', ['filter' => 'role:admin,pusat']);

            $routes->get('karyawan', 'KaryawanController::index', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('karyawan/tambah', 'KaryawanController::tambahKaryawan', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('karyawan/edit', 'KaryawanController::editKaryawan', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('karyawan/hapus/(:num)', 'KaryawanController::hapusKaryawan/$1', ['filter' => 'role:admin,pusat']);
            $routes->post('karyawan/simpan-panjar', 'KaryawanController::simpanPanjar', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('karyawan/hapus-panjar/(:num)', 'KaryawanController::hapusPanjar/$1', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('karyawan/posting-gaji', 'KaryawanController::postingGaji', ['filter' => 'role:admin,pusat']);
            $routes->post('karyawan/batal-posting-gaji', 'KaryawanController::batalPostingGaji', ['filter' => 'role:admin,pusat']);

            // Rekening Bank Perusahaan & Mutasi Saldo
            $routes->get('rekening', 'RekeningController::index', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('rekening/tambah', 'RekeningController::tambahRekening', ['filter' => 'role:admin,pusat']);
            $routes->post('rekening/edit', 'RekeningController::editRekening', ['filter' => 'role:admin,pusat']);
            $routes->post('rekening/toggle/(:num)', 'RekeningController::toggleRekening/$1', ['filter' => 'role:admin,pusat']);
            $routes->post('rekening/hapus/(:num)', 'RekeningController::hapusRekening/$1', ['filter' => 'role:admin,pusat']);
            $routes->post('rekening/mutasi', 'RekeningController::simpanMutasi', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('rekening/sesuaikan-saldo', 'RekeningController::sesuaikanSaldo', ['filter' => 'role:admin,pusat']);
            $routes->post('rekening/mutasi/hapus/(:num)', 'RekeningController::hapusMutasi/$1', ['filter' => 'role:admin,pusat']);
        });

        // Laporan, Pajak, Konsolidasi & Export
        $routes->group('laporan', static function (RouteCollection $routes) {
            $routes->get('terpadu', 'LaporanController::terpadu', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('keuangan/simpan', 'LaporanController::simpanKeuangan', ['filter' => 'role:admin,spv,pusat']);
            $routes->post('keuangan/hapus/(:num)', 'LaporanController::hapusKeuangan/$1', ['filter' => 'role:admin,pusat']);
            $routes->post('upload-nota', 'LaporanController::uploadNotaSusulan', ['filter' => 'role:admin,spv,pusat']);
            $routes->get('pajak', 'LaporanController::pajak', ['filter' => 'role:admin,pusat']);
            $routes->get('konsolidasi', 'LaporanController::konsolidasi', ['filter' => 'role:admin,pusat']);
            $routes->get('cetak-neraca', 'LaporanController::cetakNeraca', ['filter' => 'role:admin,spv,pusat']);
            $routes->get('export-excel', 'LaporanController::exportExcel', ['filter' => 'role:admin,spv,pusat']);
        });

        // Audit & Shift Lock
        $routes->get('audit', 'AuditController::index', ['filter' => 'role:admin,spv,pusat']);
        $routes->post('audit/ubah-status-shift', 'AuditController::ubahStatusShift', ['filter' => 'role:admin,spv,pusat']);

        // Pengaturan Master & User Management
        $routes->group('pengaturan', ['filter' => 'role:admin,pusat'], static function (RouteCollection $routes) {
            $routes->get('', 'PengaturanController::index');
            $routes->post('spbu', 'PengaturanController::simpanSpbu');
            $routes->post('operator/tambah', 'PengaturanController::tambahOperator');
            $routes->post('operator/hapus/(:num)', 'PengaturanController::hapusOperator/$1');
            $routes->post('tangki/tambah', 'PengaturanController::tambahTangki');
            $routes->post('tangki/hapus/(:num)', 'PengaturanController::hapusTangki/$1');
            $routes->post('nozzle/tambah', 'PengaturanController::tambahNozzle');
            $routes->post('nozzle/hapus/(:num)', 'PengaturanController::hapusNozzle/$1');
            $routes->post('produk/tambah', 'PengaturanController::tambahProduk');
            $routes->post('produk/update', 'PengaturanController::updateProduk');
            $routes->post('produk/hapus/(:num)', 'PengaturanController::hapusProduk/$1');
            $routes->post('user/tambah', 'PengaturanController::tambahUser');
            $routes->post('user/reset-password', 'PengaturanController::resetPasswordUser');
            $routes->post('user/toggle-status/(:num)', 'PengaturanController::toggleStatusUser/$1');
            $routes->post('user/update-nozzle', 'PengaturanController::updateNozzleUser');
            $routes->post('user/hapus/(:num)', 'PengaturanController::hapusUser/$1');
        });
    });
});

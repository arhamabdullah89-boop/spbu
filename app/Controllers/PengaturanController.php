<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class PengaturanController extends BaseController
{
    public function index(): string
    {
        $spbuId = $this->spbu->getActiveSpbuId();

        $pengaturan = $this->db->table('pengaturan_spbu')
            ->where('id_spbu', $spbuId)
            ->get()
            ->getRowArray();

        if (! $pengaturan) {
            $info = $this->spbu->getActiveSpbuInfo();
            $pengaturan = [
                'id_spbu'      => $spbuId,
                'nama_spbu'    => $info['nama_spbu'],
                'jumlah_shift' => $info['jumlah_shift'],
            ];
        }

        $operatorList = $this->db->table('master_operator')
            ->where('id_spbu', $spbuId)
            ->orderBy('nama_operator', 'ASC')
            ->get()
            ->getResultArray();

        $tangkiList = $this->db->table('master_tangki')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $nozzleList = $this->db->table('master_nozzle')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $produkList = $this->db->table('master_produk')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        // User Management (Pusat sees all users; Unit Admin sees users of active SPBU)
        $userBuilder = $this->db->table('users')
            ->select('id, username, nama_lengkap, role, id_spbu, assigned_nozzles, status_aktif');
        if (! $this->spbu->isPusat()) {
            $userBuilder->where('id_spbu', $spbuId);
        }
        $userList = $userBuilder->orderBy('id', 'ASC')->get()->getResultArray();
        $spbuUnits = $this->spbu->getAllUnits();

        // All nozzles grouped by SPBU for Pusat/Admin operator assignment
        $allNozzles = $this->db->table('master_nozzle')
            ->where('id_spbu', $spbuId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return view('pengaturan/index', $this->viewData('Master Produk, Nozzle & User', 'pengaturan', [
            'pengaturan'   => $pengaturan,
            'operatorList' => $operatorList,
            'tangkiList'   => $tangkiList,
            'nozzleList'   => $nozzleList,
            'produkList'   => $produkList,
            'userList'     => $userList,
            'spbuUnits'    => $spbuUnits,
            'allNozzles'   => $allNozzles,
        ]));
    }

    public function simpanSpbu(): RedirectResponse
    {
        $spbuId      = $this->spbu->getActiveSpbuId();
        $namaSpbu    = trim((string) $this->request->getPost('nama_spbu'));
        $jumlahShift = (int) $this->request->getPost('jumlah_shift');

        if ($namaSpbu === '' || ! in_array($jumlahShift, [2, 3], true)) {
            return redirect()->back()->with('error', 'Nama SPBU wajib diisi dan jumlah shift harus 2 atau 3.');
        }

        $this->db->transStart();
        $exists = $this->db->table('pengaturan_spbu')->where('id_spbu', $spbuId)->countAllResults();
        if ($exists > 0) {
            $this->db->table('pengaturan_spbu')
                ->where('id_spbu', $spbuId)
                ->update(['nama_spbu' => mb_substr($namaSpbu, 0, 100), 'jumlah_shift' => $jumlahShift]);
        } else {
            $this->db->table('pengaturan_spbu')->insert([
                'id_spbu'      => $spbuId,
                'nama_spbu'    => mb_substr($namaSpbu, 0, 100),
                'jumlah_shift' => $jumlahShift,
            ]);
        }

        $this->db->table('master_spbu')
            ->where('id', $spbuId)
            ->update(['nama_spbu' => mb_substr($namaSpbu, 0, 100), 'jumlah_shift' => $jumlahShift]);
        $this->db->transComplete();

        $this->audit->log('UPDATE_PENGATURAN', 'pengaturan', "[Unit {$spbuId}] Ubah profil SPBU menjadi '{$namaSpbu}' ({$jumlahShift} Shift)");

        return redirect()->to('/pengaturan')->with('success', "Profil unit diperbarui: {$namaSpbu} ({$jumlahShift} Shift).");
    }

    public function tambahOperator(): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $nama   = trim((string) $this->request->getPost('nama_operator'));
        $ket    = trim((string) $this->request->getPost('keterangan_operator'));

        if ($nama === '') {
            return redirect()->to('/pengaturan#operator')->with('error', 'Nama operator wajib diisi.');
        }

        $dup = $this->db->table('master_operator')
            ->where('id_spbu', $spbuId)
            ->where('nama_operator', $nama)
            ->countAllResults();

        if ($dup > 0) {
            return redirect()->to('/pengaturan#operator')->with('warning', "Operator '{$nama}' sudah terdaftar.");
        }

        $this->db->table('master_operator')->insert([
            'id_spbu'       => $spbuId,
            'nama_operator' => mb_substr($nama, 0, 100),
            'keterangan'    => mb_substr($ket, 0, 100),
        ]);

        $this->audit->log('TAMBAH_OPERATOR', 'pengaturan', "[Unit {$spbuId}] Tambah operator: {$nama}");

        return redirect()->to('/pengaturan#operator')->with('success', "Operator {$nama} berhasil ditambahkan.");
    }

    public function hapusOperator(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('master_operator')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if ($row) {
            $this->db->table('master_operator')->where('id', $id)->where('id_spbu', $spbuId)->delete();
            $this->audit->log('HAPUS_OPERATOR', 'pengaturan', "[Unit {$spbuId}] Hapus operator: {$row['nama_operator']}");
        }
        return redirect()->to('/pengaturan#operator')->with('success', 'Data operator berhasil dihapus.');
    }

    public function tambahTangki(): RedirectResponse
    {
        $spbuId    = $this->spbu->getActiveSpbuId();
        $kode      = trim((string) $this->request->getPost('kode_tangki'));
        $produk    = trim((string) $this->request->getPost('nama_produk_tangki'));
        $kapasitas = (float) $this->request->getPost('kapasitas_maks');
        $dead      = max(0.0, (float) $this->request->getPost('dead_stock'));

        if ($kode === '' || $produk === '' || $kapasitas <= 0 || $dead >= $kapasitas) {
            return redirect()->to('/pengaturan#tangki')->with('error', 'Kode tangki, produk, kapasitas (> 0), dan dead stock (< kapasitas) harus valid.');
        }

        $dup = $this->db->table('master_tangki')->where('id_spbu', $spbuId)->where('kode_tangki', $kode)->countAllResults();
        if ($dup > 0) {
            return redirect()->to('/pengaturan#tangki')->with('error', "Kode tangki '{$kode}' sudah ada pada unit ini.");
        }

        $this->db->table('master_tangki')->insert([
            'id_spbu'        => $spbuId,
            'kode_tangki'    => mb_substr($kode, 0, 30),
            'nama_produk'    => mb_substr($produk, 0, 50),
            'kapasitas_maks' => $kapasitas,
            'dead_stock'     => $dead,
        ]);

        $this->audit->log('TAMBAH_TANGKI', 'pengaturan', "[Unit {$spbuId}] Tambah tangki {$kode} ({$produk})");

        return redirect()->to('/pengaturan#tangki')->with('success', "Tangki {$kode} berhasil ditambahkan.");
    }

    public function hapusTangki(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('master_tangki')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if ($row) {
            $this->db->table('master_tangki')->where('id', $id)->where('id_spbu', $spbuId)->delete();
            $this->audit->log('HAPUS_TANGKI', 'pengaturan', "[Unit {$spbuId}] Hapus tangki {$row['kode_tangki']}");
        }
        return redirect()->to('/pengaturan#tangki')->with('success', 'Master tangki berhasil dihapus.');
    }

    public function tambahNozzle(): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $kode   = trim((string) $this->request->getPost('kode_nozzle'));
        $produk = trim((string) $this->request->getPost('nama_produk_nozzle'));
        $ket    = trim((string) $this->request->getPost('keterangan_nozzle'));

        if ($kode === '' || $produk === '') {
            return redirect()->to('/pengaturan#nozzle')->with('error', 'Kode nozzle dan produk BBM wajib diisi.');
        }

        $dup = $this->db->table('master_nozzle')->where('id_spbu', $spbuId)->where('kode_nozzle', $kode)->countAllResults();
        if ($dup > 0) {
            return redirect()->to('/pengaturan#nozzle')->with('error', "Kode nozzle '{$kode}' sudah terdaftar pada unit ini.");
        }

        $this->db->table('master_nozzle')->insert([
            'id_spbu'     => $spbuId,
            'kode_nozzle' => mb_substr($kode, 0, 30),
            'nama_produk' => mb_substr($produk, 0, 50),
            'keterangan'  => mb_substr($ket, 0, 100),
        ]);

        $this->audit->log('TAMBAH_NOZZLE', 'pengaturan', "[Unit {$spbuId}] Tambah nozzle {$kode} ({$produk})");

        return redirect()->to('/pengaturan#nozzle')->with('success', "Nozzle {$kode} ({$produk}) berhasil ditambahkan.");
    }

    public function hapusNozzle(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('master_nozzle')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if ($row) {
            $this->db->table('master_nozzle')->where('id', $id)->where('id_spbu', $spbuId)->delete();
            $this->audit->log('HAPUS_NOZZLE', 'pengaturan', "[Unit {$spbuId}] Hapus nozzle {$row['kode_nozzle']}");
        }
        return redirect()->to('/pengaturan#nozzle')->with('success', 'Master nozzle berhasil dihapus.');
    }

    public function tambahProduk(): RedirectResponse
    {
        $spbuId    = $this->spbu->getActiveSpbuId();
        $nama      = trim((string) $this->request->getPost('nama_produk_baru'));
        $hargaBeli = max(0.0, (float) $this->request->getPost('harga_beli_baru'));
        $hargaJual = (float) $this->request->getPost('harga_jual_baru');

        if ($nama === '' || $hargaJual <= 0) {
            return redirect()->to('/pengaturan#produk')->with('error', 'Nama produk BBM dan harga jual (> 0) wajib diisi.');
        }

        $exist = $this->db->table('master_produk')
            ->where('id_spbu', $spbuId)
            ->where('nama_produk', $nama)
            ->get()
            ->getRowArray();

        if ($exist) {
            $this->db->table('master_produk')->where('id', (int) $exist['id'])->update([
                'harga_jual' => $hargaJual,
                'harga_beli' => $hargaBeli,
            ]);
            $this->audit->log('UPDATE_HARGA_BBM', 'pengaturan', "[Unit {$spbuId}] Update {$nama}: Beli " . rp($hargaBeli) . ' / Jual ' . rp($hargaJual));
        } else {
            $this->db->table('master_produk')->insert([
                'id_spbu'     => $spbuId,
                'nama_produk' => mb_substr($nama, 0, 50),
                'harga_jual'  => $hargaJual,
                'harga_beli'  => $hargaBeli,
            ]);
            $this->audit->log('TAMBAH_PRODUK_BBM', 'pengaturan', "[Unit {$spbuId}] Tambah produk {$nama}: Beli " . rp($hargaBeli) . ' / Jual ' . rp($hargaJual));
        }

        return redirect()->to('/pengaturan#produk')->with('success', "Produk {$nama} berhasil disimpan.");
    }

    public function updateProduk(): RedirectResponse
    {
        $spbuId    = $this->spbu->getActiveSpbuId();
        $id        = (int) $this->request->getPost('id');
        $hargaBeli = max(0.0, (float) $this->request->getPost('harga_beli'));
        $hargaJual = (float) $this->request->getPost('harga_jual');

        $old = $this->db->table('master_produk')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if (! $old || $hargaJual <= 0) {
            return redirect()->to('/pengaturan#produk')->with('error', 'Produk tidak ditemukan atau harga jual tidak valid.');
        }

        $this->db->table('master_produk')
            ->where('id', $id)
            ->where('id_spbu', $spbuId)
            ->update([
                'harga_beli' => $hargaBeli,
                'harga_jual' => $hargaJual,
            ]);

        $this->audit->log(
            'UPDATE_HARGA_BBM',
            'pengaturan',
            "[Unit {$spbuId}] Ubah harga {$old['nama_produk']}: Beli " . rp($old['harga_beli']) . ' → ' . rp($hargaBeli) . ' | Jual ' . rp($old['harga_jual']) . ' → ' . rp($hargaJual)
        );

        return redirect()->to('/pengaturan#produk')->with('success', "Harga produk {$old['nama_produk']} berhasil diperbarui.");
    }

    public function hapusProduk(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        $row    = $this->db->table('master_produk')->where('id', $id)->where('id_spbu', $spbuId)->get()->getRowArray();
        if ($row) {
            $this->db->table('master_produk')->where('id', $id)->where('id_spbu', $spbuId)->delete();
            $this->audit->log('HAPUS_PRODUK_BBM', 'pengaturan', "[Unit {$spbuId}] Hapus produk {$row['nama_produk']}");
        }
        return redirect()->to('/pengaturan#produk')->with('success', 'Master produk berhasil dihapus.');
    }

    public function tambahUser(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $username   = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', trim((string) $this->request->getPost('username_baru')));
        $nama       = trim((string) $this->request->getPost('nama_user_baru'));
        $password   = (string) $this->request->getPost('password_baru');
        $role       = trim((string) $this->request->getPost('role_baru'));
        $targetSpbu = $this->spbu->isPusat() ? (int) $this->request->getPost('spbu_user_baru') : $spbuId;
        $nozzlesRaw = $this->request->getPost('assigned_nozzles');

        $allowedRoles = $this->spbu->isPusat()
            ? ['operator', 'kasir', 'spv', 'admin', 'pusat']
            : ['operator', 'kasir', 'spv', 'admin'];

        if ($username === '' || $nama === '' || strlen($password) < 6 || ! in_array($role, $allowedRoles, true)) {
            return redirect()->to('/pengaturan#users')->with('error', 'Username, nama lengkap, role valid, dan password minimal 6 karakter wajib diisi.');
        }

        if ($role === 'pusat') {
            $targetSpbu = 0;
        } elseif ($targetSpbu <= 0) {
            $targetSpbu = $spbuId;
        }

        $dup = $this->db->table('users')->where('username', $username)->countAllResults();
        if ($dup > 0) {
            return redirect()->to('/pengaturan#users')->with('error', "Username '{$username}' sudah digunakan.");
        }

        $assignedJson = null;
        if ($role === 'operator' && is_array($nozzlesRaw) && ! empty($nozzlesRaw)) {
            $cleanNozzles = array_values(array_filter(array_map('trim', $nozzlesRaw)));
            if (! empty($cleanNozzles)) {
                $assignedJson = json_encode($cleanNozzles);
            }
        }

        $this->db->transStart();
        $this->db->table('users')->insert([
            'username'         => mb_substr($username, 0, 50),
            'password'         => password_hash($password, PASSWORD_BCRYPT),
            'nama_lengkap'     => mb_substr($nama, 0, 100),
            'role'             => $role,
            'id_spbu'          => $targetSpbu,
            'assigned_nozzles' => $assignedJson,
            'status_aktif'     => 'aktif',
        ]);

        // Auto-sync new operator account into master_operator so Admin dropdown also stays in sync
        if ($role === 'operator' && $targetSpbu > 0) {
            $existOp = $this->db->table('master_operator')
                ->where('id_spbu', $targetSpbu)
                ->where('nama_operator', $nama)
                ->countAllResults();
            if ($existOp === 0) {
                $this->db->table('master_operator')->insert([
                    'id_spbu'       => $targetSpbu,
                    'nama_operator' => mb_substr($nama, 0, 100),
                    'keterangan'    => "Akun HP: @{$username}",
                ]);
            }
        }
        $this->db->transComplete();

        $this->audit->log('TAMBAH_USER', 'pengaturan', "[Unit {$spbuId}] Tambah akun '{$username}' (role: {$role}, unit: {$targetSpbu})");

        return redirect()->to('/pengaturan#users')->with('success', "Akun '{$username}' ({$role}) berhasil dibuat! Operator kini bisa login lewat HP.");
    }

    public function toggleStatusUser(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        if ($id === (int) session()->get('user_id')) {
            return redirect()->to('/pengaturan#users')->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang dipakai.');
        }

        $q = $this->db->table('users')->where('id', $id);
        if (! $this->spbu->isPusat()) {
            $q->where('id_spbu', $spbuId);
        }
        $user = $q->get()->getRowArray();

        if (! $user) {
            return redirect()->to('/pengaturan#users')->with('error', 'Akun pengguna tidak ditemukan.');
        }

        $nextStatus = (($user['status_aktif'] ?? 'aktif') === 'aktif') ? 'nonaktif' : 'aktif';
        $this->db->table('users')->where('id', $id)->update(['status_aktif' => $nextStatus]);
        $this->audit->log('STATUS_USER', 'pengaturan', "[Unit {$spbuId}] Ubah status akun '{$user['username']}' menjadi {$nextStatus}");

        return redirect()->to('/pengaturan#users')->with('success', "Status akun '{$user['username']}' diubah menjadi " . strtoupper($nextStatus) . '.');
    }

    public function updateNozzleUser(): RedirectResponse
    {
        $spbuId     = $this->spbu->getActiveSpbuId();
        $idUser     = (int) $this->request->getPost('id_user_nozzle');
        $nozzlesRaw = $this->request->getPost('edit_assigned_nozzles');

        $q = $this->db->table('users')->where('id', $idUser);
        if (! $this->spbu->isPusat()) {
            $q->where('id_spbu', $spbuId);
        }
        $user = $q->get()->getRowArray();

        if (! $user) {
            return redirect()->to('/pengaturan#users')->with('error', 'Akun operator tidak ditemukan.');
        }

        $assignedJson = null;
        if (is_array($nozzlesRaw) && ! empty($nozzlesRaw)) {
            $clean = array_values(array_filter(array_map('trim', $nozzlesRaw)));
            if (! empty($clean)) {
                $assignedJson = json_encode($clean);
            }
        }

        $this->db->table('users')->where('id', $idUser)->update(['assigned_nozzles' => $assignedJson]);
        $this->audit->log('ASSIGN_NOZZLE_USER', 'pengaturan', "[Unit {$spbuId}] Update penugasan nozzle akun '{$user['username']}': " . ($assignedJson ?: 'Semua Nozzle'));

        return redirect()->to('/pengaturan#users')->with('success', "Penugasan nozzle untuk '{$user['username']}' berhasil diperbarui.");
    }

    public function resetPasswordUser(): RedirectResponse
    {
        $spbuId  = $this->spbu->getActiveSpbuId();
        $idUser  = (int) $this->request->getPost('id_user_reset');
        $newPass = (string) $this->request->getPost('password_reset');

        if (strlen($newPass) < 6) {
            return redirect()->to('/pengaturan#users')->with('error', 'Password baru minimal 6 karakter.');
        }

        $q = $this->db->table('users')->where('id', $idUser);
        if (! $this->spbu->isPusat()) {
            $q->where('id_spbu', $spbuId);
        }
        $user = $q->get()->getRowArray();

        if (! $user) {
            return redirect()->to('/pengaturan#users')->with('error', 'Akun pengguna tidak ditemukan atau di luar cakupan unit Anda.');
        }

        $this->db->table('users')->where('id', $idUser)->update([
            'password' => password_hash($newPass, PASSWORD_BCRYPT),
        ]);

        $this->audit->log('RESET_PASSWORD', 'pengaturan', "[Unit {$spbuId}] Reset password untuk akun '{$user['username']}'");

        return redirect()->to('/pengaturan#users')->with('success', "Password akun '{$user['username']}' berhasil diperbarui.");
    }

    public function hapusUser(int $id): RedirectResponse
    {
        $spbuId = $this->spbu->getActiveSpbuId();
        if ($id === (int) session()->get('user_id')) {
            return redirect()->to('/pengaturan#users')->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.');
        }

        $q = $this->db->table('users')->where('id', $id);
        if (! $this->spbu->isPusat()) {
            $q->where('id_spbu', $spbuId);
        }
        $user = $q->get()->getRowArray();

        if (! $user) {
            return redirect()->to('/pengaturan#users')->with('error', 'Akun pengguna tidak ditemukan.');
        }

        $this->db->table('users')->where('id', $id)->delete();
        $this->audit->log('HAPUS_USER', 'pengaturan', "[Unit {$spbuId}] Hapus akun '{$user['username']}'");

        return redirect()->to('/pengaturan#users')->with('success', "Akun '{$user['username']}' berhasil dihapus.");
    }
}

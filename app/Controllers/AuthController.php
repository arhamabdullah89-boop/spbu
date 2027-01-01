<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseController
{
    public function loginForm()
    {
        if (session()->get('user_id')) {
            $role = (string) session()->get('role');
            return redirect()->to($role === 'operator' ? '/operator/meter' : '/dashboard');
        }

        return view('auth/login', [
            'pageTitle' => 'Login Sistem',
        ]);
    }

    public function attemptLogin(): RedirectResponse
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if ($username === '' || $password === '') {
            return redirect()->to('/login')->withInput()->with('error', 'Username dan password wajib diisi.');
        }

        $user = $this->db->table('users')
            ->select('id, username, password, nama_lengkap, role, id_spbu, status_aktif')
            ->where('username', $username)
            ->get()
            ->getRowArray();

        // Strict bcrypt password verification
        if (! $user || ! password_verify($password, (string) $user['password'])) {
            $this->audit->log('LOGIN_GAGAL', 'login', "Percobaan login gagal untuk username '{$username}'.", 1);
            return redirect()->to('/login')->withInput()->with('error', 'Username atau password salah. Pastikan akun dan kata sandi valid.');
        }

        if (($user['status_aktif'] ?? 'aktif') === 'nonaktif') {
            $this->audit->log('LOGIN_NONAKTIF', 'login', "Akun nonaktif '{$username}' mencoba login.", (int) ($user['id_spbu'] ?: 1));
            return redirect()->to('/login')->withInput()->with('error', 'Akun Anda sedang dinonaktifkan oleh Admin SPBU. Hubungi pengelola.');
        }

        // Regenerate session ID to prevent session fixation
        session()->regenerate(true);

        $idSpbu = isset($user['id_spbu']) ? (int) $user['id_spbu'] : 1;
        session()->set([
            'user_id'            => (int) $user['id'],
            'username'           => (string) $user['username'],
            'nama_lengkap'       => (string) $user['nama_lengkap'],
            'role'               => (string) $user['role'],
            'id_spbu'            => $idSpbu,
            'spbu_pilihan_pusat' => $idSpbu > 0 ? $idSpbu : 1,
            'last_activity'      => time(),
        ]);

        $this->audit->log(
            'LOGIN',
            'login',
            "Login berhasil ({$user['nama_lengkap']} | role: {$user['role']}).",
            $idSpbu > 0 ? $idSpbu : 1
        );

        // Route operator directly to Mobile-First Operator Portal
        if ($user['role'] === 'operator') {
            return redirect()->to('/operator/meter')->with('success', 'Halo ' . $user['nama_lengkap'] . '! Silakan input meter akhir nozzle Anda.');
        }

        return redirect()->to('/dashboard')->with('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');
    }

    public function logout(): RedirectResponse
    {
        $username = (string) (session()->get('username') ?? '');
        if ($username !== '') {
            $this->audit->log('LOGOUT', 'logout', "Pengguna '{$username}' keluar dari sistem.");
        }

        session()->destroy();

        return redirect()->to('/login')->with('success', 'Anda telah keluar dari sistem dengan aman.');
    }

    public function switchSpbu(int $targetId): RedirectResponse
    {
        if (! $this->spbu->isPusat()) {
            return redirect()->back()->with('error', 'Hanya akun Direksi / Pusat yang dapat berpindah unit SPBU.');
        }

        if ($this->spbu->switchSpbu($targetId)) {
            $info = $this->spbu->getActiveSpbuInfo();
            $this->audit->log('SWITCH_SPBU', 'switch-spbu', "Pindah pantauan unit ke {$info['nama_lengkap']}.", $targetId);
            return redirect()->back()->with('success', 'Unit pantauan beralih ke ' . $info['nama_lengkap'] . '.');
        }

        return redirect()->back()->with('error', 'Unit SPBU yang dipilih tidak valid atau tidak aktif.');
    }
}

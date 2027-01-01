<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class SpbuContext
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function isPusat(): bool
    {
        $session = session();
        $role    = (string) ($session->get('role') ?? 'kasir');
        $spbuAsli = (int) ($session->get('id_spbu') ?? 1);

        return $role === 'pusat' || $spbuAsli === 0;
    }

    public function getActiveSpbuId(): int
    {
        $session = session();

        if ($this->isPusat()) {
            $selected = (int) ($session->get('spbu_pilihan_pusat') ?? 1);
            return $selected > 0 ? $selected : 1;
        }

        $asli = (int) ($session->get('id_spbu') ?? 1);
        return $asli > 0 ? $asli : 1;
    }

    public function switchSpbu(int $targetId): bool
    {
        if (! $this->isPusat()) {
            return false;
        }

        $unit = $this->db->table('master_spbu')
            ->where('id', $targetId)
            ->where('status_aktif', 'aktif')
            ->get()
            ->getRowArray();

        if (! $unit) {
            return false;
        }

        session()->set('spbu_pilihan_pusat', (int) $unit['id']);
        return true;
    }

    public function getAllUnits(): array
    {
        $rows = $this->db->table('master_spbu m')
            ->select("m.id, m.kode_spbu, COALESCE(NULLIF(p.nama_spbu, ''), m.nama_spbu) AS nama_spbu, m.alamat, COALESCE(p.jumlah_shift, m.jumlah_shift) AS jumlah_shift, m.status_aktif")
            ->join('pengaturan_spbu p', 'm.id = p.id_spbu', 'left')
            ->where('m.status_aktif', 'aktif')
            ->orderBy('m.id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return [
                ['id' => 1, 'kode_spbu' => '74.913.49', 'nama_spbu' => 'SPBU 7491349', 'jumlah_shift' => 3, 'alamat' => '', 'status_aktif' => 'aktif'],
            ];
        }

        return $rows;
    }

    public function getActiveSpbuInfo(): array
    {
        $id  = $this->getActiveSpbuId();
        $row = $this->db->table('master_spbu m')
            ->select("m.id, m.kode_spbu, COALESCE(NULLIF(p.nama_spbu, ''), m.nama_spbu) AS nama_spbu, m.alamat, COALESCE(p.jumlah_shift, m.jumlah_shift) AS jumlah_shift")
            ->join('pengaturan_spbu p', 'm.id = p.id_spbu', 'left')
            ->where('m.id', $id)
            ->get()
            ->getRowArray();

        if (! $row) {
            return [
                'id'           => $id,
                'kode_spbu'    => $id === 2 ? '74.913.99' : '74.913.49',
                'nama_spbu'    => $id === 2 ? 'SPBU 7491399' : 'SPBU 7491349',
                'nama_lengkap' => $id === 2 ? 'SPBU 7491399 (2 Shift)' : 'SPBU 7491349 (3 Shift)',
                'jumlah_shift' => $id === 2 ? 2 : 3,
                'alamat'       => '',
            ];
        }

        $jmlShift = max(1, min(4, (int) ($row['jumlah_shift'] ?? 3)));
        $row['jumlah_shift'] = $jmlShift;
        $row['nama_lengkap'] = $row['nama_spbu'] . ' (' . $jmlShift . ' Shift)';

        return $row;
    }

    public function getShiftCount(?int $spbuId = null): int
    {
        $id = $spbuId ?? $this->getActiveSpbuId();

        $p = $this->db->table('pengaturan_spbu')
            ->select('jumlah_shift')
            ->where('id_spbu', $id)
            ->get()
            ->getRowArray();

        if ($p && (int) $p['jumlah_shift'] > 0) {
            return max(1, min(4, (int) $p['jumlah_shift']));
        }

        $m = $this->db->table('master_spbu')
            ->select('jumlah_shift')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        return ($m && (int) $m['jumlah_shift'] > 0) ? max(1, min(4, (int) $m['jumlah_shift'])) : 3;
    }

    public function getAllowedShiftNames(?int $spbuId = null): array
    {
        $count = $this->getShiftCount($spbuId);
        $list  = [];
        for ($i = 1; $i <= $count; $i++) {
            $list[] = 'Shift ' . $i;
        }
        return $list;
    }

    public function getShiftLock(string $tanggal, string $shift, ?int $spbuId = null): ?array
    {
        $id = $spbuId ?? $this->getActiveSpbuId();

        return $this->db->table('status_shift')
            ->where('id_spbu', $id)
            ->where('tanggal', $tanggal)
            ->where('shift', $shift)
            ->where('status', 'terkunci')
            ->get()
            ->getRowArray();
    }
}

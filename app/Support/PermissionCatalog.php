<?php

namespace App\Support;

class PermissionCatalog
{
    /**
     * @return array<string, array<string, string>>
     */
    public static function grouped(): array
    {
        return [
            'Dashboard' => [
                'dashboard.view' => 'Lihat dashboard',
            ],
            'Master Guru' => self::crud('guru', 'guru'),
            'Master Peserta' => self::crud('peserta', 'peserta'),
            'Master Halaqoh' => self::crud('halaqoh', 'halaqoh'),
            'Keanggotaan Halaqoh' => self::crud('keanggotaan', 'keanggotaan halaqoh'),
            'Jadwal Halaqoh' => self::crud('jadwal', 'jadwal halaqoh'),
            'Absensi' => self::crud('absensi', 'absensi'),
            'Jurnal Pembinaan' => [
                'jurnal.view' => 'Lihat jurnal pembinaan',
                'jurnal.create' => 'Tambah jurnal pembinaan',
                'jurnal.update' => 'Ubah jurnal pembinaan',
                'jurnal.delete' => 'Hapus jurnal pembinaan',
            ],
            'Timeline Peserta' => [
                'timeline.view' => 'Lihat timeline peserta',
            ],
            'Laporan' => [
                'laporan.view' => 'Lihat laporan',
            ],
            'User Management' => [
                'user.view' => 'Lihat user',
                'user.create' => 'Tambah user',
                'user.update' => 'Ubah user',
                'user.delete' => 'Nonaktifkan user',
                'user.activate' => 'Aktifkan user',
                'user.reset-password' => 'Reset password user',
            ],
            'Role Management' => self::crud('role', 'role'),
            'FAQ' => self::crud('faq', 'FAQ'),
            'Profile' => [
                'profile.view' => 'Lihat profile',
                'profile.update' => 'Ubah profile',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return collect(self::grouped())
            ->flatMap(fn (array $permissions) => array_keys($permissions))
            ->values()
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private static function crud(string $prefix, string $label): array
    {
        return [
            "{$prefix}.view" => "Lihat {$label}",
            "{$prefix}.create" => "Tambah {$label}",
            "{$prefix}.update" => "Ubah {$label}",
            "{$prefix}.delete" => "Hapus {$label}",
        ];
    }
}

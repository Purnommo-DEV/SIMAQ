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
            'Master Halaqoh' => self::crud('halaqoh', 'halaqoh'),
            'Keanggotaan Halaqoh' => self::crud('keanggotaan', 'keanggotaan halaqoh'),
            'Kutipan Islami' => self::crud('quote', 'kutipan islami'),
            'Jadwal Halaqoh' => self::crud('jadwal', 'jadwal halaqoh'),
            'Absensi' => self::crud('absensi', 'absensi'),
            'Catatan Belajar' => [
                'jurnal.view' => 'Lihat catatan belajar',
                'jurnal.create' => 'Tambah catatan belajar',
                'jurnal.update' => 'Ubah catatan belajar',
                'jurnal.delete' => 'Hapus catatan belajar',
            ],
            'Riwayat Belajar' => [
                'timeline.view' => 'Lihat riwayat belajar anggota',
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

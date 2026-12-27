<?php

namespace Database\Seeders;

use App\Models\Core\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;

class RoleAccountSeeder extends Seeder
{
    private const PASSWORD = 'Sintesa-Local-Only-2026!';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Role account seeding is only allowed in local and testing environments.');
        }

        $accounts = [
            [
                'role' => 'Administrator',
                'description' => 'Pengelola utama aplikasi.',
                'name' => 'Administrator SintesaDigital',
                'email' => 'administrator@sintesadigital.test',
            ],
            [
                'role' => 'Teacher',
                'description' => 'Pengguna dengan peran guru.',
                'name' => 'Akun Guru',
                'email' => 'teacher@sintesadigital.test',
            ],
            [
                'role' => 'Counselor',
                'description' => 'Konselor dan Guru BK Kesiswaan.',
                'name' => 'Akun Konselor',
                'email' => 'counselor@sintesadigital.test',
            ],
            [
                'role' => 'Student',
                'description' => 'Pengguna dengan peran siswa.',
                'name' => 'Akun Siswa',
                'email' => 'student@sintesadigital.test',
            ],
            [
                'role' => 'Staff',
                'description' => 'Pengguna dengan peran staf sekolah.',
                'name' => 'Akun Staf',
                'email' => 'staff@sintesadigital.test',
            ],
            [
                'role' => 'Guardian',
                'description' => 'Pengguna dengan peran orang tua atau wali.',
                'name' => 'Akun Orang Tua',
                'email' => 'guardian@sintesadigital.test',
            ],
            [
                'role' => 'PklMentor',
                'description' => 'Pembimbing industri pada modul PKL.',
                'name' => 'Pembimbing Industri Demo',
                'email' => 'industry-mentor@sintesadigital.test',
            ],
            [
                'role' => 'PklCoordinator',
                'description' => 'Koordinator operasional modul PKL.',
                'name' => 'Koordinator PKL Demo',
                'email' => 'pkl-coordinator@sintesadigital.test',
            ],
        ];

        foreach ($accounts as $account) {
            $role = Role::updateOrCreate(
                ['name' => $account['role']],
                ['description' => $account['description'], 'is_active' => true],
            );

            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => self::PASSWORD,
                    'is_active' => true,
                ],
            );

            $user->roles()->sync([$role->id]);
        }
    }
}

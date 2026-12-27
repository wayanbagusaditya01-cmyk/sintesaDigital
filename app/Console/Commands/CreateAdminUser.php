<?php

namespace App\Console\Commands;

use App\Models\Core\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Buat akun administrator untuk aplikasi';

    public function handle(): int
    {
        $name = $this->ask('Nama administrator');
        $email = $this->ask('Email administrator');
        $password = $this->secret('Kata sandi (minimal 12 karakter)');
        $passwordConfirmation = $this->secret('Ulangi kata sandi');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:255', 'confirmed'],
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'email' => 'Masukkan alamat email yang valid.',
            'unique' => 'Email tersebut sudah digunakan.',
            'min' => 'Kata sandi minimal 12 karakter.',
            'max' => 'Nilai :attribute terlalu panjang.',
            'confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $role = Role::firstOrCreate(
            ['name' => 'Administrator'],
            ['description' => 'Pengelola utama aplikasi.', 'is_active' => true],
        );
        if (! $role->is_active) {
            $role->update(['is_active' => true]);
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $this->info("Akun administrator {$email} berhasil dibuat.");

        return self::SUCCESS;
    }
}

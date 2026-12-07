<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class BuatOwner extends Command
{
    protected $signature = 'owner:buat {email} {--name=Owner}';

    protected $description = 'Buat atau perbarui akun pemilik (kata sandi ditanyakan)';

    public function handle(): int
    {
        $password = $this->secret('Kata sandi (minimal 8 karakter)');

        if (strlen((string) $password) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');

            return self::FAILURE;
        }

        User::updateOrCreate(
            ['email' => $this->argument('email')],
            [
                'name' => $this->option('name'),
                'password' => Hash::make($password),
                'is_active' => true,
                'role_id' => Role::firstOrCreate(['name' => 'Owner'], ['is_owner' => true, 'description' => 'Pemilik usaha, akses penuh'])->id,
            ],
        );

        $this->info('Akun pemilik siap dipakai.');

        return self::SUCCESS;
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! $this->command || $this->command->option('no-interaction')) {
            throw new \RuntimeException('Run AdminSeeder interactively to provide admin credentials.');
        }

        $data = Validator::make([
            'name' => $this->command->ask('Nama admin'),
            'email' => strtolower(trim((string) $this->command->ask('Email admin'))),
            'password' => $this->command->secret('Kata sandi admin (minimal 8 karakter)'),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
        ])->validate();

        $user = new User;
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password = $data['password'];
        $user->role = 'admin';
        $user->save();

        $this->command->info('Akun admin berhasil dibuat.');
    }
}

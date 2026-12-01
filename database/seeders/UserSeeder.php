<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Primer usuario administrador. Correo y contraseña salen de ADMIN_EMAIL y
 * ADMIN_PASSWORD; si no hay contraseña se genera una y se muestra una sola vez.
 * Si ya existe un usuario con ese correo no se toca.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('app.admin.email');

        if (User::where('email', $email)->exists()) {
            return;
        }

        $password = config('app.admin.password') ?: Str::password(16, symbols: false);

        $user = User::create([
            'name' => 'Administrador',
            'email' => $email,
            'password' => Hash::make($password),
            'estado' => 1,
        ]);
        $user->assignRole('Administrador');

        if (! config('app.admin.password')) {
            $this->command->warn("Administrador creado: {$email} / {$password} (cámbiela al entrar).");
        }
    }
}

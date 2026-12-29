<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateAdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = trim((string) $this->command->ask('Admin name'));
        if ($name === '' || mb_strlen($name) > 255) {
            throw ValidationException::withMessages(['name' => 'Name is required and must be no more than 255 characters.']);
        }

        $email = Str::lower(trim((string) $this->command->ask('Admin email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
            throw ValidationException::withMessages(['email' => 'Enter a valid email address (up to 255 characters).']);
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->command->error('An account already uses that email. No account was created or changed.');

            return;
        }

        $password = (string) $this->command->secret('Admin password');
        if (mb_strlen($password) < 8) {
            throw ValidationException::withMessages(['password' => 'Password must contain at least 8 characters.']);
        }

        $confirmation = (string) $this->command->secret('Confirm admin password');
        if (! hash_equals($password, $confirmation)) {
            throw ValidationException::withMessages(['password' => 'The password confirmation did not match.']);
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);

        $this->command->info('Admin account created successfully.');
    }
}

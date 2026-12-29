<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CreatePortaAdmin extends Command
{
    protected $signature = 'porta:create-admin';

    protected $description = 'Create the first Portable Creative Studio admin account interactively';

    public function handle(): int
    {
        if (User::query()->where('role', 'admin')->exists()) {
            $this->error('An admin account already exists. No account was created or changed.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Admin name'));
        $email = mb_strtolower(trim((string) $this->ask('Admin email')));

        $identity = Validator::make(compact('name', 'email'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);
        if ($identity->fails()) {
            foreach ($identity->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->error('An account already uses that email. No account was created or changed.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Admin password');
        $confirmation = (string) $this->secret('Confirm admin password');

        if (mb_strlen($password) < 12) {
            $this->error('Password must contain at least 12 characters. No account was created.');

            return self::FAILURE;
        }

        if (! hash_equals($password, $confirmation)) {
            $this->error('Password confirmation did not match. No account was created.');

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($name, $email, $password): void {
                if (User::query()->where('role', 'admin')->exists()) {
                    throw new RuntimeException('An admin account already exists. No account was created or changed.');
                }

                if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                    throw new RuntimeException('An account already uses that email. No account was created or changed.');
                }

                User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'role' => 'admin',
                ]);
            });
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Admin account created successfully.');

        return self::SUCCESS;
    }
}

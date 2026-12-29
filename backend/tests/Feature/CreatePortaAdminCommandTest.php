<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreatePortaAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_first_admin_with_a_hashed_password(): void
    {
        $password = 'a-long-private-admin-password';

        $this->artisan('porta:create-admin')
            ->expectsQuestion('Admin name', 'Studio Admin')
            ->expectsQuestion('Admin email', 'ADMIN@PORTABLECREATIVE.TEST')
            ->expectsQuestion('Admin password', $password)
            ->expectsQuestion('Confirm admin password', $password)
            ->expectsOutputToContain('Admin account created successfully.')
            ->doesntExpectOutputToContain($password)
            ->assertExitCode(0);

        $admin = User::query()->where('email', 'admin@portablecreative.test')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check($password, $admin->password));
        $this->assertNotSame($password, $admin->password);
        $this->assertSame(1, User::query()->where('role', 'admin')->count());
    }

    public function test_command_refuses_duplicate_email_without_modifying_existing_customer(): void
    {
        $customer = User::factory()->create([
            'name' => 'Existing Customer',
            'email' => 'already-used@example.test',
            'role' => 'user',
            'password' => 'CustomerPassword123!',
        ]);
        $originalHash = $customer->password;

        $this->artisan('porta:create-admin')
            ->expectsQuestion('Admin name', 'Studio Admin')
            ->expectsQuestion('Admin email', 'ALREADY-USED@EXAMPLE.TEST')
            ->expectsOutputToContain('An account already uses that email. No account was created or changed.')
            ->assertExitCode(1);

        $this->assertSame(0, User::query()->where('role', 'admin')->count());
        $this->assertSame($originalHash, $customer->fresh()->password);
        $this->assertSame('user', $customer->fresh()->role);
    }

    public function test_command_refuses_to_create_an_additional_admin(): void
    {
        User::factory()->create(['role' => 'admin']);

        $this->artisan('porta:create-admin')
            ->expectsOutputToContain('An admin account already exists. No account was created or changed.')
            ->assertExitCode(1);

        $this->assertSame(1, User::query()->where('role', 'admin')->count());
    }
}

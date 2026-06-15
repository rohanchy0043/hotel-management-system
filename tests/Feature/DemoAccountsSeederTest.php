<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DemoAccountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeding_is_disabled_by_default(): void
    {
        config(['demo.accounts_enabled' => false]);

        app(DemoAccountsSeeder::class)->run();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_local_demo_seeding_creates_stakeholder_accounts_without_sample_business_records(): void
    {
        $this->app['env'] = 'local';
        config([
            'app.env' => 'local',
            'demo.accounts_enabled' => true,
            'demo.accounts' => $this->demoAccounts(),
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('reviews', 0);

        $this->assertSame('admin', User::where('email', 'owner@stayease.test')->firstOrFail()->role->slug);
        $this->assertSame('admin', User::where('email', 'admin@stayease.test')->firstOrFail()->role->slug);
        $this->assertSame('manager', User::where('email', 'manager@stayease.test')->firstOrFail()->role->slug);
        $this->assertSame('receptionist', User::where('email', 'receptionist@stayease.test')->firstOrFail()->role->slug);
        $this->assertSame('housekeeping', User::where('email', 'housekeeping@stayease.test')->firstOrFail()->role->slug);
        $this->assertSame('guest', User::where('email', 'guest@stayease.test')->firstOrFail()->role->slug);
    }

    public function test_demo_seeding_requires_configured_passwords(): void
    {
        $this->app['env'] = 'local';
        config([
            'demo.accounts_enabled' => true,
            'demo.accounts' => [
                'admin' => ['name' => 'Admin Demo', 'email' => 'admin@stayease.test', 'password' => '', 'role' => 'admin'],
            ],
        ]);
        $this->expectException(RuntimeException::class);

        app(DemoAccountsSeeder::class)->run();
    }

    public function test_demo_accounts_cannot_be_seeded_outside_local_environment(): void
    {
        $this->app['env'] = 'production';
        config(['demo.accounts_enabled' => true]);
        $this->expectException(RuntimeException::class);

        app(DemoAccountsSeeder::class)->run();
    }

    /**
     * @return array<string, array{name: string, email: string, password: string, role: string}>
     */
    private function demoAccounts(): array
    {
        return [
            'owner' => ['name' => 'Hotel Owner Demo', 'email' => 'owner@stayease.test', 'password' => 'owner-demo-password-2026', 'role' => 'admin'],
            'admin' => ['name' => 'System Administrator Demo', 'email' => 'admin@stayease.test', 'password' => 'admin-demo-password-2026', 'role' => 'admin'],
            'manager' => ['name' => 'Hotel Manager Demo', 'email' => 'manager@stayease.test', 'password' => 'manager-demo-password-2026', 'role' => 'manager'],
            'receptionist' => ['name' => 'Receptionist Demo', 'email' => 'receptionist@stayease.test', 'password' => 'reception-demo-password-2026', 'role' => 'receptionist'],
            'housekeeping' => ['name' => 'Housekeeping Demo', 'email' => 'housekeeping@stayease.test', 'password' => 'housekeeping-demo-password-2026', 'role' => 'housekeeping'],
            'guest' => ['name' => 'Guest Demo', 'email' => 'guest@stayease.test', 'password' => 'guest-demo-password-2026', 'role' => 'guest'],
        ];
    }
}

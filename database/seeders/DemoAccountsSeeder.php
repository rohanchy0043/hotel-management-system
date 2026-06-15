<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use RuntimeException;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('demo.accounts_enabled')) {
            return;
        }

        if (! App::environment('local')) {
            throw new RuntimeException('Stakeholder demo accounts may only be seeded when APP_ENV=local.');
        }

        $accounts = config('demo.accounts');
        if (! is_array($accounts) || $accounts === []) {
            throw new RuntimeException('Configure stakeholder demo accounts before enabling them.');
        }

        $emails = [];
        foreach ($accounts as $account) {
            if (! is_array($account)) {
                throw new RuntimeException('Each stakeholder demo account must be configured as an account definition.');
            }

            $name = $account['name'] ?? null;
            $email = $account['email'] ?? null;
            $password = $account['password'] ?? null;
            $role = $account['role'] ?? null;

            if (! is_string($name)
                || trim($name) === ''
                || ! is_string($email)
                || ! filter_var($email, FILTER_VALIDATE_EMAIL)
                || ! is_string($password)
                || Str::length($password) < 16
                || ! is_string($role)
                || trim($role) === '') {
                throw new RuntimeException('Each demo account needs a valid email, role, name, and password of at least 16 characters.');
            }

            $emails[] = strtolower(trim($email));
        }

        if (count(array_unique($emails)) !== count($emails)) {
            throw new RuntimeException('Each stakeholder demo account must use a unique email address.');
        }

        foreach ($accounts as $account) {
            $email = strtolower(trim($account['email']));
            $user = User::query()->firstOrNew(['email' => $email]);
            $user->name = $account['name'];
            $user->password = $account['password'];
            $user->email_verified_at = now();
            $user->role()->associate(Role::query()->where('slug', $account['role'])->firstOrFail());
            $user->save();
        }
    }
}

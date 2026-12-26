<?php

namespace Database\Seeders\Admin;

use App\Enums\RecordStatus;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * One account per seeded role, for local development and quick login.
 *
 * Run only outside production (see `DatabaseSeeder`). Every password is
 * `password`, which the password policy would never accept through the UI —
 * that is the point: these accounts must never exist anywhere real.
 */
class DemoUserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Username → account. Public because Quick Login offers these accounts.
     *
     * @var array<string, array{name: string, email: string, role: string}>
     */
    public const array ACCOUNTS = [
        'admin' => ['name' => 'Demo Admin', 'email' => 'admin@example.com', 'role' => 'admin'],
        'viewer' => ['name' => 'Demo Viewer', 'email' => 'viewer@example.com', 'role' => 'viewer'],
        'pm' => ['name' => 'Demo Project Manager', 'email' => 'pm@example.com', 'role' => 'project-manager'],
        'accountant' => ['name' => 'Demo Accountant', 'email' => 'accountant@example.com', 'role' => 'accountant'],
        'hr' => ['name' => 'Demo HR Officer', 'email' => 'hr@example.com', 'role' => 'hr-officer'],
        // Not linked to an Employee (owner, 2026-12-26): in practice `project-member` is granted to an
        // HRM employee's own account, so this demo account can sign in and see the role's permissions
        // exist, but every team-lock guard refuses it — there is no employee to match.
        'member' => ['name' => 'Demo Project Member', 'email' => 'member@example.com', 'role' => 'project-member'],
    ];

    public function run(): void
    {
        foreach (self::ACCOUNTS as $username => $account) {
            User::withTrashed()->firstOrCreate(
                ['username' => $username],
                [
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'password' => 'password',
                    'status' => RecordStatus::Active,
                ],
            )->syncRoles([$account['role']]);
        }
    }
}

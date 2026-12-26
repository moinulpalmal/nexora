<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Gives `project-member` the tender document upload (owner, 2026-12-26) on a
 * database that already has its roles: a member could be made responsible for a
 * document and told so, with no way to upload it.
 *
 * Only this one grant is added. Running `RolePermissionSeeder` would re-sync
 * every seeded role and undo changes made to them on Admin → Roles. A fresh
 * database has no roles yet — `DatabaseSeeder` seeds them — so this does
 * nothing there.
 */
return new class extends Migration
{
    private const string PERMISSION = 'projects.management.tender-documents.upload';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $role = Role::query()->where('name', 'project-member')->first();

        if ($role === null || ! Permission::query()->where('name', self::PERMISSION)->exists()) {
            return;
        }

        $role->givePermissionTo(self::PERMISSION);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Role::query()->where('name', 'project-member')->first()?->revokePermissionTo(self::PERMISSION);
    }
};

<?php

use Database\Seeders\Admin\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;

/**
 * Brings `projects.management.tasks.*`, `projects.management.projects.view-all`
 * and the `project-member` role (owner, 2026-12-26) to a database that already
 * has its permissions (ARCHITECTURE.md §9.1). `projects.management.members.delete`
 * is retired the same day — a member is deactivated, never removed — so it is
 * dropped outright rather than left as a permission nothing checks.
 *
 * A fresh database has no permissions yet — `DatabaseSeeder` seeds them — so
 * this does nothing there.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Permission::query()->exists()) {
            return;
        }

        Permission::query()->where('name', 'projects.management.members.delete')->delete();

        Artisan::call('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);
    }

    /**
     * Reverse the migrations. A permission nobody uses is harmless, and removing
     * one a role was granted would lose that grant, so nothing is undone.
     */
    public function down(): void
    {
        //
    }
};

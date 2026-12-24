<?php

use Database\Seeders\Admin\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;

/**
 * Brings `projects.management.tender-documents.*` (owner, 2026-12-23) to a database that
 * already has its permissions: the catalogue is code, and on a deployed database
 * the way a new entry arrives is a migration that runs the seeder
 * (ARCHITECTURE.md §9.1). The seeder only adds and re-applies the role rules, so
 * what a custom role was granted is kept.
 *
 * A fresh database has no permissions yet — `DatabaseSeeder` seeds them — so this
 * does nothing there, which also keeps every test that migrates an empty database
 * free of seeded roles.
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

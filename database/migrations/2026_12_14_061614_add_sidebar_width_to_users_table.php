<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The width the user dragged the sidebar to (owner, 2026-12-14), in pixels,
 * between 192 and 384. It lives on the user row rather than in a cookie —
 * like the theme — so the choice follows the person across devices.
 * `null` means the 16rem default (ARCHITECTURE.md §8.3).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('sidebar_width')->nullable()->after('theme');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('sidebar_width');
        });
    }
};

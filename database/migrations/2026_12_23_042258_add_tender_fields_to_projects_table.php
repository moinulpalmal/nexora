<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The tender fields of a project (owner, 2026-12-23): the security deposited
 * with the bid, in the project's currency; the date and time the tender was
 * submitted, a wall-clock value with no time zone; and its description. All
 * three are required by the form when a tender type is chosen, and nullable
 * here because a project need not come from a tender and earlier rows have none.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->decimal('tender_security_amount', 15, 2)->nullable()->after('tender_type_id');
            $table->dateTime('tender_submission_at')->nullable()->after('tender_security_amount');
            $table->text('tender_description')->nullable()->after('tender_submission_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['tender_security_amount', 'tender_submission_at', 'tender_description']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add columns to distinguish normal slow queries from detected N+1
     * problems, and to record how many times an N+1 query repeated.
     */
    public function up(): void
    {
        Schema::table('query_spy_entries', function (Blueprint $table) {
            // 'slow' for a regular slow query, 'n_plus_one' for a detected N+1.
            $table->string('type')->default('slow')->after('time_ms');

            // How many times the query shape repeated in one request.
            // Null for normal slow-query entries.
            $table->unsignedInteger('occurrences')->nullable()->after('type');

            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::table('query_spy_entries', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'occurrences']);
        });
    }
};

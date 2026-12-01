<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('query_spy_entries', function (Blueprint $table) {
            $table->text('route')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep the text column to avoid truncating stored request paths.
    }
};

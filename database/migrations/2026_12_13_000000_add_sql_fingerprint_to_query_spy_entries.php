<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('query_spy_entries', function (Blueprint $table) {
            $table->string('sql_fingerprint', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('query_spy_entries', function (Blueprint $table) {
            $table->dropColumn('sql_fingerprint');
        });
    }
};

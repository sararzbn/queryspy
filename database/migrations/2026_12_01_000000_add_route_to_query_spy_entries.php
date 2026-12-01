<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('query_spy_entries', function (Blueprint $table) {
            $table->string('route')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('query_spy_entries', function (Blueprint $table) {
            $table->dropColumn('route');
        });
    }
};

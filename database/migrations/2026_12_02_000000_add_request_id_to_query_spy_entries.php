<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('query_spy_entries', function (Blueprint $table) {
            $table->uuid('request_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('query_spy_entries', function (Blueprint $table) {
            $table->dropIndex(['request_id']);
            $table->dropColumn('request_id');
        });
    }
};

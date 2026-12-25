<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // When the members were told about it.
            $table->timestamp('announced_at')->nullable();
        });

        // Those that already exist are not news.
        DB::table('events')->update(['announced_at' => now()]);

        // Members are no longer reminded when the registration closes soon.
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropColumn('reminded_of_deadline');
        });
    }

    public function down(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->date('reminded_of_deadline')->nullable();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('announced_at');
        });
    }
};

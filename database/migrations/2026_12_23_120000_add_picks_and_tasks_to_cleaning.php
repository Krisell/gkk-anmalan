<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cleaning_periods', function (Blueprint $table) {
            // The last day for members to pick this period. Empty once the rest of the groups are randomized.
            $table->date('pick_until')->nullable();
        });

        Schema::table('cleaning_period_user', function (Blueprint $table) {
            $table->boolean('picked')->default(false);
        });

        // One row per task that a group has done.
        Schema::create('cleaning_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cleaning_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('task');
            $table->timestamps();
            $table->unique(['cleaning_period_id', 'task']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaning_tasks');

        Schema::table('cleaning_period_user', function (Blueprint $table) {
            $table->dropColumn('picked');
        });

        Schema::table('cleaning_periods', function (Blueprint $table) {
            $table->dropColumn('pick_until');
        });
    }
};

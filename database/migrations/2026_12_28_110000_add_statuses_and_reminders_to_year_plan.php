<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('year_plan_items', function (Blueprint $table) {
            // Empty for what isn't an important deadline.
            $table->unsignedSmallInteger('remind_days_before')->nullable();
        });

        // What has happened with an item one year. There is no row until something has.
        Schema::create('year_plan_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('year_plan_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->unique(['year_plan_item_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('year_plan_statuses');
        Schema::table('year_plan_items', fn (Blueprint $table) => $table->dropColumn('remind_days_before'));
    }
};

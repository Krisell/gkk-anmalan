<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('year_plan_items', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category');
            $table->text('description')->nullable();
            // For an item that repeats every year, only the month and day matter.
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('repeats_yearly')->default(true);
            // Somewhere within the range, rather than all of it.
            $table->boolean('approximate')->default(true);
            $table->timestamps();
        });

        // The date decided for one year of an item that repeats every year.
        Schema::create('year_plan_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('year_plan_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();
            $table->unique(['year_plan_item_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('year_plan_dates');
        Schema::dropIfExists('year_plan_items');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The admins are reminded on the same days before every important deadline, so there is nothing to choose. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('year_plan_items', fn (Blueprint $table) => $table->boolean('important')->default(false));
        DB::table('year_plan_items')->whereNotNull('remind_days_before')->update(['important' => true]);
        Schema::table('year_plan_items', fn (Blueprint $table) => $table->dropColumn('remind_days_before'));
    }

    public function down(): void
    {
        Schema::table('year_plan_items', fn (Blueprint $table) => $table->unsignedSmallInteger('remind_days_before')->nullable());
        DB::table('year_plan_items')->where('important', true)->update(['remind_days_before' => 7]);
        Schema::table('year_plan_items', fn (Blueprint $table) => $table->dropColumn('important'));
    }
};

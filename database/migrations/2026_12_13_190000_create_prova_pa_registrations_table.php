<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Registrations for the prova på competition, from people who usually have no account.
        Schema::create('prova_pa_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->date('birth_date');
            // 'styrkelyft' or 'bankpress'
            $table->string('event');
            // Approximate first attempts in kilos
            $table->decimal('squat', 5, 2)->nullable();
            $table->decimal('bench', 5, 2)->nullable();
            $table->decimal('deadlift', 5, 2)->nullable();
            $table->boolean('member')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prova_pa_registrations');
    }
};

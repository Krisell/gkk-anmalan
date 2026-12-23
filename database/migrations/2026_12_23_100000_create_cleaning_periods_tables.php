<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cleaning_periods', function (Blueprint $table) {
            $table->id();
            $table->date('starts_on')->index();
            $table->date('ends_on');
            // Empty for a draft, which only the admins see.
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cleaning_period_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cleaning_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->unique(['cleaning_period_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaning_period_user');
        Schema::dropIfExists('cleaning_periods');
    }
};

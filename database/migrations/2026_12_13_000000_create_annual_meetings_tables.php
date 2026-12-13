<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annual_meetings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            // Empty until the board has decided on a date. Tasks can be checked off before that.
            $table->date('date')->nullable();
            $table->timestamps();
        });

        // One row per checked off task. What the tasks are is defined in resources/js/modules/AnnualMeeting.js.
        Schema::create('annual_meeting_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annual_meeting_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->unsignedInteger('completed_by')->nullable();
            $table->timestamps();

            $table->unique(['annual_meeting_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annual_meeting_tasks');
        Schema::dropIfExists('annual_meetings');
    }
};

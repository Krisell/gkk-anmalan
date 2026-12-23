<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Laravel's own table for notifications. The number of devices is ours.
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->jsonb('data');
            $table->unsignedSmallInteger('devices')->default(0);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        // Only had the address of what was sent the last week, to find out which notification was tapped.
        Schema::dropIfExists('sent_push_messages');
    }

    public function down(): void
    {
        Schema::create('sent_push_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('tag');
            $table->string('url');
            $table->timestamp('created_at');
            $table->index(['user_id', 'created_at']);
        });

        Schema::dropIfExists('notifications');
    }
};

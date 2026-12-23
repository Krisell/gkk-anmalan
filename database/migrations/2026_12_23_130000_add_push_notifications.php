<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use NotificationChannels\WebPush\PushSubscription;

return new class extends Migration
{
    public function up(): void
    {
        // The devices to send to, as the package laravel-notification-channels/webpush expects them.
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->morphs('subscribable', 'push_subscriptions_subscribable_morph_idx');
            $table->string('endpoint', PushSubscription::ENDPOINT_MAX_LENGTH)->unique();
            $table->string('public_key')->nullable();
            $table->string('auth_token')->nullable();
            $table->string('content_encoding')->nullable();
            $table->timestamps();
        });

        Schema::table('competitions', function (Blueprint $table) {
            // When the members were told about it.
            $table->timestamp('announced_at')->nullable();
            // The last registration day they were reminded of. If it is moved, they are reminded of the new one.
            $table->date('reminded_of_deadline')->nullable();
        });

        // Those that already exist are not news.
        DB::table('competitions')->update(['announced_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropColumn(['announced_at', 'reminded_of_deadline']);
        });

        Schema::dropIfExists('push_subscriptions');
    }
};

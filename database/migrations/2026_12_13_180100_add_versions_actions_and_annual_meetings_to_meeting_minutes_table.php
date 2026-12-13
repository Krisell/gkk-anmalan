<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meeting_minutes', function (Blueprint $table) {
            // Goes up with every save, so that someone with an older version open can't overwrite a newer one unknowingly.
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('updated_by')->nullable();
            // [{text, responsible, due, done, from}] — open actions are carried over to the next board meeting.
            $table->json('actions')->nullable();
            // "board" or "annual". The annual meeting has other standard items, two adjusters and vote counters.
            $table->string('kind')->default('board');
            $table->string('second_adjuster')->nullable();
            $table->string('vote_counters')->nullable();
            $table->unsignedInteger('voter_count')->nullable();
            // Which adjusters have approved so far, by their place: {"1": "2027-02-20", "2": null}.
            $table->json('approvals')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('meeting_minutes', function (Blueprint $table) {
            $table->dropColumn(['version', 'updated_by', 'actions', 'kind', 'second_adjuster', 'vote_counters', 'voter_count', 'approvals']);
        });
    }
};

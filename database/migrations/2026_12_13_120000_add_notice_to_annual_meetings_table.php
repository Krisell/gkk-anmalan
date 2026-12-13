<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The formal notice (kallelse) to the meeting. Its agenda and deadlines come from the statutes.
        Schema::table('annual_meetings', function (Blueprint $table) {
            $table->string('time', 5)->nullable();
            $table->string('location')->nullable();
            // Where members find the documents for the meeting, e.g. "på hemsidan under Dokument och på Discord".
            $table->string('documents_location')->nullable();
            // Matters that have to be mentioned in the notice, such as changes to the statutes.
            $table->json('matters')->nullable();
            $table->timestamp('notice_published_at')->nullable();
            $table->foreignId('notice_document_id')->nullable()->constrained('documents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('annual_meetings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('notice_document_id');
            $table->dropColumn(['time', 'location', 'documents_location', 'matters', 'notice_published_at']);
        });
    }
};

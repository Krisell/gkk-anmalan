<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The documents for an annual meeting (handlingar). The files are ordinary documents under Dokument, so one
        // that is removed there disappears from the meeting too.
        Schema::create('annual_meeting_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annual_meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_id')->unique()->constrained()->cascadeOnDelete();
            // The task the document was uploaded for, from resources/js/modules/AnnualMeeting.js.
            $table->string('task_key');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annual_meeting_documents');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A teacher's decision on one piece of daily practice content. What has no row here, or was
        // changed since (another fingerprint), is waiting for review and never reaches a student.
        Schema::create('daily_reviews', function (Blueprint $table) {
            $table->id();
            // Empty for the sounds, which every unit shares.
            $table->foreignId('curriculum_unit_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('subject', 32);
            $table->string('fingerprint', 32);
            $table->string('status', 20);
            $table->json('content');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['curriculum_unit_id', 'kind', 'subject']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_reviews');
    }
};

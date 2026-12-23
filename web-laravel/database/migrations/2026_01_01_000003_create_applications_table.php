<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('candidate_id')->nullable()->constrained('candidates')->nullOnDelete();
            $table->string('original_filename');
            $table->string('cv_file_path');
            $table->string('cv_language', 10)->nullable();
            $table->longText('raw_text')->nullable();
            $table->json('parsed_json')->nullable();
            $table->decimal('skill_score', 5, 2)->nullable();
            $table->decimal('semantic_score', 5, 2)->nullable();
            $table->decimal('exp_score', 5, 2)->nullable();
            $table->decimal('match_score', 5, 2)->nullable()->index();
            $table->text('ai_summary')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('review_status', 20)->default('new');
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};

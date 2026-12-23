<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->longText('description');
            $table->json('required_skills')->nullable();
            $table->decimal('min_years', 4, 1)->default(0);
            $table->string('jd_language', 10)->default('vi');
            $table->decimal('weight_skills', 3, 2)->default(0.45);
            $table->decimal('weight_semantic', 3, 2)->default(0.35);
            $table->decimal('weight_experience', 3, 2)->default(0.20);
            $table->string('status', 20)->default('open');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jobs');
    }
};

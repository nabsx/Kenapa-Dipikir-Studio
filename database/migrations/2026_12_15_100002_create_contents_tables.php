<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->string('content_code', 20)->unique();
            $table->foreignId('content_idea_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->text('hook')->nullable();
            $table->text('description')->nullable();
            $table->string('target_platform', 20)->default('both');
            $table->unsignedSmallInteger('target_duration')->nullable();
            $table->string('status', 30)->default('planning');
            $table->unsignedTinyInteger('priority')->default(2);
            $table->dateTime('deadline_at')->nullable();
            $table->unsignedInteger('board_position')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'board_position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contents');
        Schema::dropIfExists('content_sequences');
    }
};

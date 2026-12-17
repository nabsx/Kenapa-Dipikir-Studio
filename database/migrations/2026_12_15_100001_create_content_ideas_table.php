<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_ideas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->text('hook')->nullable();
            $table->string('character_name', 100)->nullable();
            $table->text('conflict')->nullable();
            $table->text('key_fact')->nullable();
            $table->text('punchline')->nullable();
            $table->unsignedSmallInteger('estimated_duration')->nullable();
            $table->unsignedTinyInteger('priority')->default(2);
            $table->string('status', 20)->default('new');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'category_id']);
            $table->index(['priority', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_ideas');
    }
};

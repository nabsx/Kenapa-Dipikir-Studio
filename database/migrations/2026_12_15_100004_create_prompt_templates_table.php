<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prompt_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('prompt_templates')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('category', 40);
            $table->text('description')->nullable();
            $table->mediumText('prompt_content');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_latest')->default(true);
            $table->boolean('is_favorite')->default(false);
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category', 'status']);
            $table->index(['is_latest', 'is_favorite']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prompt_templates');
    }
};

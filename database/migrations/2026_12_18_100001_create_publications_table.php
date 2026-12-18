<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20);
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->string('publication_status', 20)->default('draft');
            $table->string('platform_video_url', 500)->nullable();
            $table->text('caption')->nullable();
            $table->string('hashtags', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['content_id', 'platform']);
            $table->index('scheduled_at');
            $table->index('publication_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publications');
    }
};

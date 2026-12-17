<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storyboards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('scene_number');
            $table->string('scene_title', 200);
            $table->text('narration')->nullable();
            $table->text('visual_description')->nullable();
            $table->text('image_prompt')->nullable();
            $table->text('animation_prompt')->nullable();
            $table->text('camera_direction')->nullable();
            $table->unsignedSmallInteger('duration')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->index(['content_id', 'scene_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storyboards');
    }
};

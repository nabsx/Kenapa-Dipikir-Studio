<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qc_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained('content_assets')->nullOnDelete();
            $table->unsignedInteger('round');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('result', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            // Terisi bila video final diganti sebelum review ini berakhir atau setelah lulus.
            $table->timestamp('invalidated_at')->nullable();
            $table->timestamps();
            $table->unique(['content_id', 'round']);
            $table->index(['content_id', 'result']);
        });

        Schema::create('qc_checklist_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qc_review_id')->constrained('qc_reviews')->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('qc_checklist_templates')->nullOnDelete();
            $table->string('type', 20);
            // Salinan teks saat review dibuat, agar riwayat tidak berubah bila template diedit.
            $table->string('checklist_item', 255);
            $table->unsignedInteger('sort_order')->default(0);
            // NULL = belum diperiksa. Tidak pernah dianggap lulus.
            $table->boolean('is_passed')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index('qc_review_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qc_checklist_results');
        Schema::dropIfExists('qc_reviews');
    }
};

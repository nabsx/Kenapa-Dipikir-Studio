<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            $table->foreignId('final_asset_id')->nullable()->constrained('content_assets')->nullOnDelete();
            $table->foreignId('thumbnail_asset_id')->nullable()->constrained('content_assets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('final_asset_id');
            $table->dropConstrainedForeignId('thumbnail_asset_id');
        });
    }
};

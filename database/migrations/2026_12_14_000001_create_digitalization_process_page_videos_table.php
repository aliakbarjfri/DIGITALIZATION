<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('DIGITALIZATION_process_page_videos')) {
            return;
        }

        Schema::create('DIGITALIZATION_process_page_videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('DIGITALIZATION_process_documents')->cascadeOnDelete();
            $table->unsignedInteger('page_number');
            $table->string('process_name', 255)->nullable();
            $table->string('video_path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 100)->default('video/mp4');
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
            $table->unique(['document_id', 'page_number'], 'dig_page_video_doc_page_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('DIGITALIZATION_process_page_videos');
    }
};

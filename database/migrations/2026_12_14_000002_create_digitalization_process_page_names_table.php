<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('DIGITALIZATION_process_page_names')) {
            return;
        }

        Schema::create('DIGITALIZATION_process_page_names', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')
                ->constrained('DIGITALIZATION_process_documents')
                ->cascadeOnDelete();
            $table->unsignedInteger('page_number');
            $table->string('process_name', 255)->nullable();
            $table->string('detection_status', 20)->default('pending');
            $table->timestamps();
            $table->unique(['document_id', 'page_number'], 'dig_page_name_doc_page_uq');
            $table->index('process_name', 'dig_page_name_process_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('DIGITALIZATION_process_page_names');
    }
};

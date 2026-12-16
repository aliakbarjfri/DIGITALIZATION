<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('DIGITALIZATION_models', function (Blueprint $table) {
            $table->id();
            $table->string('brand', 100);
            $table->string('model_name', 255);
            $table->string('cover_path', 500)->nullable();
            $table->timestamps();
            $table->unique(['brand', 'model_name'], 'dig_models_brand_name_uq');
        });

        Schema::create('DIGITALIZATION_media', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique('dig_media_code_uq');
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('DIGITALIZATION_model_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_id')->constrained('DIGITALIZATION_models');
            $table->foreignId('media_id')->constrained('DIGITALIZATION_media');
            $table->timestamps();
            $table->unique(['model_id', 'media_id'], 'dig_model_media_uq');
        });

        Schema::create('DIGITALIZATION_processes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->constrained('DIGITALIZATION_media');
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['media_id', 'name'], 'dig_media_process_uq');
        });

        Schema::create('DIGITALIZATION_model_processes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_id')->constrained('DIGITALIZATION_models');
            $table->foreignId('process_id')->constrained('DIGITALIZATION_processes');
            $table->timestamps();
            $table->unique(['model_id', 'process_id'], 'dig_model_process_uq');
        });

        Schema::create('DIGITALIZATION_process_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_process_id')->constrained('DIGITALIZATION_model_processes');
            $table->string('name', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('image_path', 500)->nullable();
            $table->timestamps();
            $table->unique(['model_process_id', 'sort_order'], 'dig_process_step_order_uq');
        });

        Schema::create('DIGITALIZATION_process_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_process_id')->constrained('DIGITALIZATION_model_processes');
            $table->string('original_name', 255);
            $table->string('file_path', 500);
            $table->string('mime_type', 100)->default('application/pdf');
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
            $table->index('model_process_id', 'dig_document_process_idx');
        });

        $now = now();
        $media = [
            ['code' => 'SOP', 'name' => 'SOP', 'sort_order' => 1],
            ['code' => 'OIB', 'name' => 'OIB', 'sort_order' => 2],
            ['code' => 'SWCS', 'name' => 'SWCS', 'sort_order' => 3],
            ['code' => 'VIDEO', 'name' => 'Video', 'sort_order' => 4],
            ['code' => 'CCQP', 'name' => 'CCQP', 'sort_order' => 5],
            ['code' => 'BPFC', 'name' => 'BPFC', 'sort_order' => 6],
        ];
        foreach ($media as &$item) {
            $item['is_active'] = true;
            $item['created_at'] = $now;
            $item['updated_at'] = $now;
        }
        unset($item);
        DB::table('DIGITALIZATION_media')->insert($media);

        $mediaIds = DB::table('DIGITALIZATION_media')->pluck('id', 'code');
        $processes = [];
        foreach (['Assembly', 'Sewing', 'Cutting', 'Preparation'] as $index => $name) {
            $processes[] = [
                'media_id' => $mediaIds['SOP'],
                'name' => $name,
                'is_active' => true,
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('DIGITALIZATION_processes')->insert($processes);
    }

    public function down(): void
    {
        Schema::dropIfExists('DIGITALIZATION_process_documents');
        Schema::dropIfExists('DIGITALIZATION_process_steps');
        Schema::dropIfExists('DIGITALIZATION_model_processes');
        Schema::dropIfExists('DIGITALIZATION_processes');
        Schema::dropIfExists('DIGITALIZATION_model_media');
        Schema::dropIfExists('DIGITALIZATION_media');
        Schema::dropIfExists('DIGITALIZATION_models');
    }
};

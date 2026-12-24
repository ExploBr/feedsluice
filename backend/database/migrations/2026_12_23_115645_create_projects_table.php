<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('source_type'); // upload, url, google_sheet
            $table->text('source_url')->nullable();
            $table->string('output_format'); //yml, avito, csv
            $table->integer('sync_interval_minutes')->default(0); //0 (вручную), 60, 360, 1440
            $table->timestamp('next_sync_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->status('status'); //ready, queued, processing, failed
            $table->string('output_file_path')->nullable();
            $table->integer('items_count')->default(0);
            
            $table->index(['status', 'next_sync_at']);
            $table->index('user_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};

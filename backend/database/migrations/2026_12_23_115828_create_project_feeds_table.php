<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('project_feeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->uuid('uuid')->unique();

            $table->string('name');
            $table->string('platform'); // yml, avito, csv, ozon, kufar
            $table->boolean('is_active')->default(true);

            $table->jsonb('filter_rules')->nullable();     // выгружать только stock > 0 и нужные бренды
            $table->jsonb('pricing_rules')->nullable();    // наценка +15% для Ozon, округление до 90
            $table->jsonb('category_mapping')->nullable(); // сопоставление category_name -> ID категории площадки
            $table->jsonb('platform_settings')->nullable();// доп. настройки (город для Авито, название магазина для YML)

            
            $table->string('status')->default('ready'); // ready, queued, processing, failed
            $table->string('output_file_path')->nullable();
            $table->integer('exported_items_count')->default(0);
            $table->timestamp('last_generated_at')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamps();

            $table->index(['project_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_feeds');
    }
};

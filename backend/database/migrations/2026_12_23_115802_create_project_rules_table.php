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
        Schema::create('project_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->unique()->constrained()->cascadeOnDelete();
            $table->jsonb('column_mapping'); //{"sku": "A", "name": "B", "price": "E", "stock": "F", "category": "C"}
            $table->jsonb('filter_rules'); //[{"field": "stock", "op": "<", "value": 1}]
            $table->jsonb('pricing_rules');
            $table->jsonb('category_mapping');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_rules');
    }
};

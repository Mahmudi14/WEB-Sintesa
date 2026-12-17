<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_dashboard_charts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dataset_id')
                ->constrained('dashboard_datasets')
                ->cascadeOnDelete();

            $table->foreignId('region_id')
                ->constrained('stat_regions')
                ->cascadeOnDelete();

            $table->string('dimension_key', 64);

            $table->string('label')->nullable();

            $table->unsignedTinyInteger('chart_years')
                ->default(5);

            $table->unsignedTinyInteger('sort_order');

            $table->unique('sort_order');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_dashboard_charts');
    }
};

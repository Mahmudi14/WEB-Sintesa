<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('indicators', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('short', 30)->unique();
            $table->string('category', 100);
            $table->string('unit', 50);
            $table->string('source');
            $table->text('description')->nullable();
            $table->text('spreadsheet_url')->nullable();
            $table->string('period', 50)->default('Tahunan');
            $table->boolean('archived')->default(false);
            $table->unsignedBigInteger('revision')->default(0);
            $table->timestamps();
        });
        Schema::create('stat_regions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('sort_order')->unique();
            $table->boolean('is_province')->default(false);
        });
        Schema::create('indicator_series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('name_key', 100);
            $table->char('color', 7);
            $table->unsignedSmallInteger('sort_order');
            $table->unique(['indicator_id', 'name_key']);
            $table->unique(['indicator_id', 'sort_order']);
        });
        Schema::create('indicator_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_series_id')->constrained('indicator_series')->cascadeOnDelete();
            $table->foreignId('region_id')->constrained('stat_regions')->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('value', 20, 6)->nullable();
            $table->timestamps();
            $table->unique(['indicator_series_id', 'region_id', 'year'], 'indicator_cell_unique');
            $table->index('year');
        });
        Schema::create('indicator_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->json('snapshot');
            $table->timestamp('published_at');
            $table->unique(['indicator_id', 'year']);
        });
        foreach (['Provinsi Sulawesi Barat', 'Majene', 'Polewali Mandar', 'Mamasa', 'Mamuju', 'Pasangkayu', 'Mamuju Tengah'] as $i => $name) {
            DB::table('stat_regions')->insert(['name' => $name, 'sort_order' => $i, 'is_province' => $i === 0]);
        }
    }
    public function down(): void
    {
        Schema::dropIfExists('indicator_publications');
        Schema::dropIfExists('indicator_values');
        Schema::dropIfExists('indicator_series');
        Schema::dropIfExists('stat_regions');
        Schema::dropIfExists('indicators');
    }
};

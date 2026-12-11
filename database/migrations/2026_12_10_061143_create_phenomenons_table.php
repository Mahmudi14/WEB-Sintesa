<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phenomena', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->unsignedSmallInteger('year')->index();
            $table->char('identity_key', 64)->unique();
            $table->timestamps();
        });

        Schema::create('phenomenon_regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phenomenon_id')
                ->constrained('phenomena')
                ->cascadeOnDelete();

            $table->foreignId('region_id')
                ->constrained('stat_regions')
                ->restrictOnDelete();

            $table->unique(['phenomenon_id', 'region_id']);
        });

        Schema::create('phenomenon_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phenomenon_id')
                ->constrained('phenomena')
                ->cascadeOnDelete();

            $table->string('category', 100);
            $table->unique(['phenomenon_id', 'category']);
        });

        Schema::create('phenomenon_months', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phenomenon_id')
                ->constrained('phenomena')
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('month');
            $table->unique(['phenomenon_id', 'month']);
        });

        Schema::create('phenomenon_relevances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phenomenon_id')
                ->constrained('phenomena')
                ->cascadeOnDelete();

            $table->string('indicator_name');
            $table->string('direction', 10);
        });

        Schema::create('phenomenon_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phenomenon_id')
                ->constrained('phenomena')
                ->cascadeOnDelete();

            $table->string('name');
            $table->text('url');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phenomenon_sources');
        Schema::dropIfExists('phenomenon_relevances');
        Schema::dropIfExists('phenomenon_months');
        Schema::dropIfExists('phenomenon_categories');
        Schema::dropIfExists('phenomenon_regions');
        Schema::dropIfExists('phenomena');
    }
};

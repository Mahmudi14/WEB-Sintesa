
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Metadata dataset
        Schema::create('dashboard_datasets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 100);
            $table->string('unit', 50);

            $table->string('source')->nullable();
            $table->text('description')->nullable();
            $table->text('spreadsheet_url')->nullable();

            $table->json('dimensions')->nullable();
            $table->string('measure_type', 30)->nullable();
            $table->json('composition_axes')->nullable();

            $table->json('allowed_charts')->nullable();
            $table->string('default_chart', 30)->nullable();

            $table->timestamp('published_at')->nullable();
            $table->boolean('archived')->default(false);
            $table->unsignedBigInteger('revision')->default(0);

            $table->timestamps();

            $table->unique(['category', 'name']);
            $table->index(['archived', 'published_at']);
        });

        // Master periode setiap dataset
        Schema::create('dashboard_periods', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dataset_id')
                ->constrained('dashboard_datasets')
                ->cascadeOnDelete();

            $table->string('name', 100);
            $table->string('name_key', 100);
            $table->unsignedSmallInteger('sort_order');

            $table->unique(['dataset_id', 'name_key']);
            $table->unique(['dataset_id', 'sort_order']);
        });

        // Master seri statistik
        Schema::create('dashboard_series', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dataset_id')
                ->constrained('dashboard_datasets')
                ->cascadeOnDelete();

            $table->string('name', 100);
            $table->string('name_key', 100);
            $table->char('color', 7);
            $table->unsignedSmallInteger('sort_order');

            $table->unique(['dataset_id', 'name_key']);
            $table->unique(['dataset_id', 'sort_order']);
        });

        // Identitas setiap baris dataset
        Schema::create('dashboard_observations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dataset_id')
                ->constrained('dashboard_datasets')
                ->cascadeOnDelete();

            $table->foreignId('region_id')
                ->constrained('stat_regions')
                ->restrictOnDelete();

            $table->foreignId('period_id')
                ->constrained('dashboard_periods')
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('year');
            $table->json('dimension_values')->nullable();
            $table->char('dimension_key', 64);

            $table->timestamps();

            $table->unique(
                [
                    'dataset_id',
                    'region_id',
                    'year',
                    'period_id',
                    'dimension_key',
                ],
                'dashboard_observation_unique'
            );

            $table->index(
                ['dataset_id', 'year', 'period_id'],
                'dashboard_observation_period_index'
            );
        });

        // Nilai statistik setiap seri
        Schema::create('dashboard_values', function (Blueprint $table) {
            $table->id();

            $table->foreignId('observation_id')
                ->constrained('dashboard_observations')
                ->cascadeOnDelete();

            $table->foreignId('series_id')
                ->constrained('dashboard_series')
                ->cascadeOnDelete();

            $table->decimal('value', 20, 6)->nullable();
            $table->timestamps();

            $table->unique(
                ['observation_id', 'series_id'],
                'dashboard_value_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_values');
        Schema::dropIfExists('dashboard_observations');
        Schema::dropIfExists('dashboard_series');
        Schema::dropIfExists('dashboard_periods');
        Schema::dropIfExists('dashboard_datasets');
    }
};

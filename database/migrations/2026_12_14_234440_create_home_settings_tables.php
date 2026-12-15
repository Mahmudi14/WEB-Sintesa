<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_settings', function (Blueprint $table) {
            $table->id();

            $table->boolean('show_featured')->default(true);
            $table->boolean('show_chart')->default(true);
            $table->boolean('show_modules')->default(true);
            $table->boolean('show_calendar')->default(true);
            $table->boolean('show_phenomena')->default(true);
            $table->boolean('show_resources')->default(true);

            $table->unsignedTinyInteger('chart_years')->default(5);

            $table->timestamps();
        });

        Schema::create('home_indicators', function (Blueprint $table) {
            $table->id();

            $table->foreignId('indicator_series_id')
                ->constrained('indicator_series')
                ->cascadeOnDelete();

            $table->string('type', 20);
            $table->string('label')->nullable();
            $table->unsignedSmallInteger('sort_order');
            $table->boolean('is_default')->default(false);

            $table->timestamps();

            $table->unique(['type', 'indicator_series_id']);
            $table->unique(['type', 'sort_order']);
        });

        DB::table('home_settings')->insert([
            'id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('home_indicators');
        Schema::dropIfExists('home_settings');
    }
};

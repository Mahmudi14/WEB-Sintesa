<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('home_dashboard_charts', function (Blueprint $table) {
            $table->unsignedSmallInteger('start_year')
                ->nullable()
                ->after('chart_years');

            $table->unsignedSmallInteger('end_year')
                ->nullable()
                ->after('start_year');
        });
    }

    public function down(): void
    {
        Schema::table('home_dashboard_charts', function (Blueprint $table) {
            $table->dropColumn([
                'start_year',
                'end_year',
            ]);
        });
    }
};

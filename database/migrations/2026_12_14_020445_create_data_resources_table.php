
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_resources', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('category', 100);
            $table->unsignedSmallInteger('year');
            $table->string('source_name');
            $table->string('url', 2048);
            $table->timestamps();

            $table->index(['year', 'id']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_resources');
    }
};

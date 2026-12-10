<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_run_languages', function (Blueprint $table) {
            $table->foreignId('analysis_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('language_id')->constrained('programming_languages')->cascadeOnDelete();
            $table->unsignedInteger('file_count')->default(0);
            $table->unsignedBigInteger('lines_of_code')->default(0);
            $table->timestamps();

            $table->primary(['analysis_run_id', 'language_id']);
            $table->index('language_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_run_languages');
    }
};

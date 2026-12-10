<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('language_tools', function (Blueprint $table) {
            $table->foreignId('language_id')->constrained('programming_languages')->cascadeOnDelete();
            $table->foreignId('tool_id')->constrained('analysis_tools')->cascadeOnDelete();

            $table->primary(['language_id', 'tool_id']);
            $table->index('tool_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('language_tools');
    }
};

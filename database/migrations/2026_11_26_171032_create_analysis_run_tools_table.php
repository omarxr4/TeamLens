<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_run_tools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('language_id')->constrained('programming_languages')->cascadeOnDelete();
            $table->foreignId('tool_id')->constrained('analysis_tools')->cascadeOnDelete();
            $table->string('status', 32);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['analysis_run_id', 'status']);
            $table->index(['language_id', 'tool_id']);
            $table->index('tool_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_run_tools');
    }
};

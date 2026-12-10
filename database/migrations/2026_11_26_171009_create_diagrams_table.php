<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagrams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('diagram_type', 64);
            $table->text('description')->nullable();
            $table->text('file_path');
            $table->string('original_file_name');
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();

            $table->index(['project_id', 'diagram_type']);
            $table->index('uploaded_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagrams');
    }
};

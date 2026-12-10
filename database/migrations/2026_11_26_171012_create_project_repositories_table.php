<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_repositories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('linked_by')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('github_repo_id');
            $table->string('owner');
            $table->string('name');
            $table->string('html_url');
            $table->string('default_branch');
            $table->boolean('is_private')->default(false);
            $table->text('access_token')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'github_repo_id']);
            $table->index('linked_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_repositories');
    }
};

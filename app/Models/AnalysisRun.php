<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['project_id', 'repository_id', 'triggered_by', 'branch', 'commit_sha', 'status', 'error_message', 'started_at', 'finished_at'])]
class AnalysisRun extends Model
{
    /**
     * Get the run's project.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the analyzed repository.
     *
     * @return BelongsTo<ProjectRepository, $this>
     */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(ProjectRepository::class, 'repository_id');
    }

    /**
     * Get the user who triggered the run.
     *
     * @return BelongsTo<User, $this>
     */
    public function triggerer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    /**
     * Get reports produced by the run.
     *
     * @return HasMany<AnalysisReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(AnalysisReport::class);
    }

    /**
     * Get languages detected by the run.
     *
     * @return BelongsToMany<ProgrammingLanguage, $this, AnalysisRunLanguage>
     */
    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(ProgrammingLanguage::class, 'analysis_run_languages', 'analysis_run_id', 'language_id')
            ->using(AnalysisRunLanguage::class)
            ->withPivot(['file_count', 'lines_of_code'])
            ->withTimestamps();
    }

    /**
     * Get tool executions for the run.
     *
     * @return HasMany<AnalysisRunTool, $this>
     */
    public function toolRuns(): HasMany
    {
        return $this->hasMany(AnalysisRunTool::class);
    }

    /**
     * Get tools executed in this run.
     *
     * @return BelongsToMany<AnalysisTool, $this>
     */
    public function tools(): BelongsToMany
    {
        return $this->belongsToMany(AnalysisTool::class, 'analysis_run_tools', 'analysis_run_id', 'tool_id')
            ->withPivot(['language_id', 'status', 'error_message', 'started_at', 'finished_at'])
            ->withTimestamps();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}

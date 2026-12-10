<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'tool_version', 'categories', 'execution_mode', 'execution_config', 'is_active'])]
class AnalysisTool extends Model
{
    /**
     * Get languages supported by this tool.
     *
     * @return BelongsToMany<ProgrammingLanguage, $this, LanguageTool>
     */
    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(ProgrammingLanguage::class, 'language_tools', 'tool_id', 'language_id')
            ->using(LanguageTool::class);
    }

    /**
     * Get tool execution records.
     *
     * @return HasMany<AnalysisRunTool, $this>
     */
    public function runTools(): HasMany
    {
        return $this->hasMany(AnalysisRunTool::class, 'tool_id');
    }

    /**
     * Get analysis runs that used this tool.
     *
     * @return BelongsToMany<AnalysisRun, $this>
     */
    public function analysisRuns(): BelongsToMany
    {
        return $this->belongsToMany(AnalysisRun::class, 'analysis_run_tools', 'tool_id', 'analysis_run_id')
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
            'categories' => 'array',
            'execution_config' => 'array',
            'is_active' => 'boolean',
        ];
    }
}

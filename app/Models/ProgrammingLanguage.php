<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'file_extensions', 'is_active'])]
class ProgrammingLanguage extends Model
{
    /**
     * Get tools that support this language.
     *
     * @return BelongsToMany<AnalysisTool, $this, LanguageTool>
     */
    public function tools(): BelongsToMany
    {
        return $this->belongsToMany(AnalysisTool::class, 'language_tools', 'language_id', 'tool_id')
            ->using(LanguageTool::class);
    }

    /**
     * Get run-language records for this language.
     *
     * @return HasMany<AnalysisRunLanguage, $this>
     */
    public function analysisRunLanguages(): HasMany
    {
        return $this->hasMany(AnalysisRunLanguage::class, 'language_id');
    }

    /**
     * Get analysis runs that include this language.
     *
     * @return BelongsToMany<AnalysisRun, $this, AnalysisRunLanguage>
     */
    public function analysisRuns(): BelongsToMany
    {
        return $this->belongsToMany(AnalysisRun::class, 'analysis_run_languages', 'language_id', 'analysis_run_id')
            ->using(AnalysisRunLanguage::class)
            ->withPivot(['file_count', 'lines_of_code'])
            ->withTimestamps();
    }

    /**
     * Get tool executions using this language.
     *
     * @return HasMany<AnalysisRunTool, $this>
     */
    public function toolRuns(): HasMany
    {
        return $this->hasMany(AnalysisRunTool::class, 'language_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_extensions' => 'array',
            'is_active' => 'boolean',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['analysis_run_id', 'language_id', 'tool_id', 'status', 'error_message', 'started_at', 'finished_at'])]
class AnalysisRunTool extends Model
{
    /**
     * Get the analysis run.
     *
     * @return BelongsTo<AnalysisRun, $this>
     */
    public function analysisRun(): BelongsTo
    {
        return $this->belongsTo(AnalysisRun::class);
    }

    /**
     * Get the programming language.
     *
     * @return BelongsTo<ProgrammingLanguage, $this>
     */
    public function language(): BelongsTo
    {
        return $this->belongsTo(ProgrammingLanguage::class, 'language_id');
    }

    /**
     * Get the analysis tool.
     *
     * @return BelongsTo<AnalysisTool, $this>
     */
    public function tool(): BelongsTo
    {
        return $this->belongsTo(AnalysisTool::class);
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

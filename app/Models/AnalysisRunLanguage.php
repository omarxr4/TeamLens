<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Fillable(['analysis_run_id', 'language_id', 'file_count', 'lines_of_code'])]
class AnalysisRunLanguage extends Pivot
{
    protected $table = 'analysis_run_languages';

    public $incrementing = false;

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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_count' => 'integer',
            'lines_of_code' => 'integer',
        ];
    }
}

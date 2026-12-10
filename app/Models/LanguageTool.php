<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class LanguageTool extends Pivot
{
    protected $table = 'language_tools';

    public $incrementing = false;

    public $timestamps = false;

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
        return $this->belongsTo(AnalysisTool::class, 'tool_id');
    }
}

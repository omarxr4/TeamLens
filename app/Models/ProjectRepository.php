<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['project_id', 'linked_by', 'github_repo_id', 'owner', 'name', 'html_url', 'default_branch', 'is_private', 'access_token'])]
#[Hidden(['access_token'])]
class ProjectRepository extends Model
{
    /**
     * Get the repository's project.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the user who linked the repository.
     *
     * @return BelongsTo<User, $this>
     */
    public function linker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_by');
    }

    /**
     * Get analysis runs for the repository.
     *
     * @return HasMany<AnalysisRun, $this>
     */
    public function analysisRuns(): HasMany
    {
        return $this->hasMany(AnalysisRun::class, 'repository_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'github_repo_id' => 'integer',
            'is_private' => 'boolean',
            'access_token' => 'encrypted',
        ];
    }
}

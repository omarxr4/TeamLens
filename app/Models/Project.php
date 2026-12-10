<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['leader_id', 'name', 'description', 'goals', 'status', 'join_code'])]
class Project extends Model
{
    /**
     * Get the project leader.
     *
     * @return BelongsTo<User, $this>
     */
    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    /**
     * Get the project's users.
     *
     * @return BelongsToMany<User, $this, ProjectMember>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members', 'project_id', 'user_id')
            ->using(ProjectMember::class)
            ->withPivot(['id', 'status', 'joined_at', 'removed_at'])
            ->withTimestamps();
    }

    /**
     * Get membership records for the project.
     *
     * @return HasMany<ProjectMember, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    /**
     * Get join requests for the project.
     *
     * @return HasMany<JoinRequest, $this>
     */
    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class);
    }

    /**
     * Get the project's sprints.
     *
     * @return HasMany<Sprint, $this>
     */
    public function sprints(): HasMany
    {
        return $this->hasMany(Sprint::class);
    }

    /**
     * Get the project's tasks.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Get diagrams stored for the project.
     *
     * @return HasMany<Diagram, $this>
     */
    public function diagrams(): HasMany
    {
        return $this->hasMany(Diagram::class);
    }

    /**
     * Get repositories linked to the project.
     *
     * @return HasMany<ProjectRepository, $this>
     */
    public function repositories(): HasMany
    {
        return $this->hasMany(ProjectRepository::class);
    }

    /**
     * Get analysis runs for the project.
     *
     * @return HasMany<AnalysisRun, $this>
     */
    public function analysisRuns(): HasMany
    {
        return $this->hasMany(AnalysisRun::class);
    }

    /**
     * Get analysis reports for the project.
     *
     * @return HasMany<AnalysisReport, $this>
     */
    public function analysisReports(): HasMany
    {
        return $this->hasMany(AnalysisReport::class);
    }
}

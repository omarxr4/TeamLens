<?php

namespace App\Models;

use App\Concerns\HasTeams;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $full_name
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string|null $remember_token
 * @property-read Carbon|null $created_at
 * @property-read Carbon|null $updated_at
 */
#[Fillable(['full_name', 'name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasTeams, Notifiable;

    /**
     * Keep existing authentication forms compatible with the full_name column.
     */
    public function getNameAttribute(): string
    {
        return $this->full_name;
    }

    /**
     * Map the legacy name input to the schema's full_name column.
     */
    public function setNameAttribute(string $value): void
    {
        $this->attributes['full_name'] = $value;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Get projects led by the user.
     *
     * @return HasMany<Project, $this>
     */
    public function ledProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'leader_id');
    }

    /**
     * Get project membership records for the user.
     *
     * @return HasMany<ProjectMember, $this>
     */
    public function projectMemberships(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    /**
     * Get projects the user belongs to.
     *
     * @return BelongsToMany<Project, $this, ProjectMember>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members', 'user_id', 'project_id')
            ->using(ProjectMember::class)
            ->withPivot(['id', 'status', 'joined_at', 'removed_at'])
            ->withTimestamps();
    }

    /**
     * Get join requests made by the user.
     *
     * @return HasMany<JoinRequest, $this>
     */
    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class);
    }

    /**
     * Get join requests reviewed by the user.
     *
     * @return HasMany<JoinRequest, $this>
     */
    public function reviewedJoinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class, 'reviewed_by');
    }

    /**
     * Get tasks assigned to the user.
     *
     * @return HasMany<Task, $this>
     */
    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    /**
     * Get comments written by the user.
     *
     * @return HasMany<TaskComment, $this>
     */
    public function taskComments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    /**
     * Get diagrams uploaded by the user.
     *
     * @return HasMany<Diagram, $this>
     */
    public function uploadedDiagrams(): HasMany
    {
        return $this->hasMany(Diagram::class, 'uploaded_by');
    }

    /**
     * Get repositories linked by the user.
     *
     * @return HasMany<ProjectRepository, $this>
     */
    public function linkedRepositories(): HasMany
    {
        return $this->hasMany(ProjectRepository::class, 'linked_by');
    }

    /**
     * Get analysis runs triggered by the user.
     *
     * @return HasMany<AnalysisRun, $this>
     */
    public function analysisRuns(): HasMany
    {
        return $this->hasMany(AnalysisRun::class, 'triggered_by');
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->full_name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}

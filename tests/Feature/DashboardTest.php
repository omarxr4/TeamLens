<?php

use App\Enums\TeamRole;
use App\Livewire\DashboardActions;
use App\Models\AnalysisReport;
use App\Models\AnalysisRun;
use App\Models\Project;
use App\Models\ProjectRepository;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Livewire\Livewire;

test('guests are redirected to the login page', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard'));

    $response->assertOk();
});

test('dashboard renders project task and team counts for the authenticated user', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($user, ['role' => TeamRole::Owner->value]);
    $user->switchTeam($team);

    $ownedProject = Project::create([
        'leader_id' => $user->id,
        'name' => 'Owned project',
        'status' => 'active',
        'join_code' => 'owned-project-code',
    ]);

    $memberProject = Project::create([
        'leader_id' => User::factory()->create()->id,
        'name' => 'Member project',
        'status' => 'active',
        'join_code' => 'member-project-code',
    ]);
    $memberProject->members()->attach($user, [
        'status' => 'active',
        'joined_at' => now(),
        'removed_at' => null,
    ]);

    Task::create([
        'project_id' => $ownedProject->id,
        'assignee_id' => $user->id,
        'title' => 'Active task',
        'priority' => 'high',
        'status' => 'in_progress',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('projectsCount', 2)
        ->assertViewHas('activeTasksCount', 1)
        ->assertViewHas('activeProjectsCount', 2)
        ->assertViewHas('completedTasksCount', 0)
        ->assertViewHas('taskCompletionPercent', 0)
        ->assertViewHas('teamMembersCount', 1)
        ->assertSee('Owned project')
        ->assertSee('Member project');
});

test('team dashboard renders the current team member count', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach([
        $owner->id => ['role' => TeamRole::Owner->value],
        $member->id => ['role' => TeamRole::Member->value],
    ]);
    $owner->switchTeam($team);

    $this->actingAs($owner)
        ->get(route('team.dashboard', $team))
        ->assertOk()
        ->assertViewHas('teamMembersCount', 2)
        ->assertSee($team->name);
});

test('team dashboard rejects users outside the team', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $this->actingAs($outsider)
        ->get(route('team.dashboard', $team))
        ->assertForbidden();
});

test('dashboard reports recent ai analysis reports for the authenticated user', function () {
    $user = User::factory()->create();
    $project = Project::create([
        'leader_id' => $user->id,
        'name' => 'Security project',
        'status' => 'active',
        'join_code' => 'security-project-code',
    ]);

    $repository = ProjectRepository::create([
        'project_id' => $project->id,
        'linked_by' => $user->id,
        'github_repo_id' => 123,
        'owner' => 'teamlens',
        'name' => 'security-service',
        'html_url' => 'https://github.com/teamlens/security-service',
        'default_branch' => 'main',
        'is_private' => false,
    ]);

    $run = AnalysisRun::create([
        'project_id' => $project->id,
        'repository_id' => $repository->id,
        'triggered_by' => $user->id,
        'branch' => 'main',
        'commit_sha' => 'abc123def456',
        'status' => 'completed',
    ]);

    AnalysisReport::create([
        'analysis_run_id' => $run->id,
        'project_id' => $project->id,
        'schema_version' => '1',
        'report_json' => ['summary' => 'test'],
        'ai_model' => 'test-model',
        'ai_status' => 'completed',
        'total_issues' => 3,
        'critical_count' => 1,
        'high_count' => 2,
        'medium_count' => 0,
        'low_count' => 0,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('recentReports', fn ($reports) => $reports->contains(
            fn ($report) => $report->project_id === $project->id
        ))
        ->assertSee('Security project')
        ->assertSee('تقارير التحليل الذكي');
});

test('authenticated user can create a project from dashboard actions', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(DashboardActions::class)
        ->set('projectName', 'Dashboard project')
        ->set('projectDescription', 'Created from dashboard')
        ->set('projectStatus', 'active')
        ->call('createProject')
        ->assertRedirect(route('dashboard'));

    $this->assertDatabaseHas('projects', [
        'leader_id' => $user->id,
        'name' => 'Dashboard project',
        'description' => 'Created from dashboard',
        'status' => 'active',
    ]);

    $this->assertDatabaseHas('project_members', [
        'user_id' => $user->id,
        'status' => 'active',
    ]);
});

test('dashboard renders working project creation and join code dialogs', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response
        ->assertOk()
        ->assertSee('data-flux-modal-trigger', escape: false)
        ->assertSee('data-modal="create-project"', escape: false)
        ->assertSee('data-modal="join-project"', escape: false)
        ->assertSee('إنشاء مشروع جديد')
        ->assertSee('ضع الرمز هنا');
});

test('new project has an 8 character alphanumeric join code', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(DashboardActions::class)
        ->set('projectName', 'Coded project')
        ->set('projectStatus', 'active')
        ->call('createProject');

    $project = Project::where('name', 'Coded project')->firstOrFail();

    expect($project->join_code)
        ->toBeString()
        ->toHaveLength(8);

    expect(preg_match('/^[A-Z0-9]+$/', $project->join_code))->toBe(1);
});

test('created project join code is shown to its leader', function () {
    $leader = User::factory()->create();

    $this->actingAs($leader);

    Livewire::test(DashboardActions::class)
        ->set('projectName', 'New project')
        ->set('projectStatus', 'active')
        ->call('createProject')
        ->assertRedirect(route('dashboard'));

    $project = Project::where('name', 'New project')->firstOrFail();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee($project->join_code)
        ->assertSee('شارك رمز الانضمام الخاص بمشروع');
});

test('dashboard only shows project join codes to project leaders', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $otherLeader = User::factory()->create();

    Project::create([
        'leader_id' => $leader->id,
        'name' => 'Owned project',
        'status' => 'active',
        'join_code' => 'LEADER12',
    ]);

    $memberProject = Project::create([
        'leader_id' => $otherLeader->id,
        'name' => 'Member project',
        'status' => 'active',
        'join_code' => 'MEMBER34',
    ]);
    $memberProject->members()->attach($member, [
        'status' => 'active',
        'joined_at' => now(),
        'removed_at' => null,
    ]);

    $this->actingAs($leader)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('LEADER12');

    $this->actingAs($member)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('MEMBER34');
});

test('user can request project membership with the join code', function () {
    $leader = User::factory()->create();
    $requester = User::factory()->create();
    $project = Project::create([
        'leader_id' => $leader->id,
        'name' => 'Joinable project',
        'status' => 'active',
        'join_code' => 'AB12CD34',
    ]);

    $this->actingAs($requester);

    Livewire::test(DashboardActions::class)
        ->set('joinCode', 'AB12CD34')
        ->call('submitJoinRequest');

    $this->assertDatabaseHas('join_requests', [
        'project_id' => $project->id,
        'user_id' => $requester->id,
        'status' => 'pending',
        'pending_flag' => true,
    ]);
});

test('project leader sees and can reject a pending join request', function () {
    $leader = User::factory()->create();
    $requester = User::factory()->create();
    $project = Project::create([
        'leader_id' => $leader->id,
        'name' => 'Reviewable project',
        'status' => 'active',
        'join_code' => 'REQ12345',
    ]);
    $joinRequest = $project->joinRequests()->create([
        'user_id' => $requester->id,
        'status' => 'pending',
        'pending_flag' => true,
    ]);

    $this->actingAs($leader)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($requester->email)
        ->assertSee($project->name);

    Livewire::test(DashboardActions::class)
        ->call('rejectJoinRequest', $joinRequest->id)
        ->assertHasNoErrors();

    $this->assertDatabaseHas('join_requests', [
        'id' => $joinRequest->id,
        'status' => 'rejected',
        'pending_flag' => false,
        'reviewed_by' => $leader->id,
    ]);

    $this->assertDatabaseMissing('project_members', [
        'project_id' => $project->id,
        'user_id' => $requester->id,
    ]);
});

test('project leader approves a join request and adds the requester', function () {
    $leader = User::factory()->create();
    $requester = User::factory()->create();
    $project = Project::create([
        'leader_id' => $leader->id,
        'name' => 'Approved project',
        'status' => 'active',
        'join_code' => 'EF56GH78',
    ]);
    $joinRequest = $project->joinRequests()->create([
        'user_id' => $requester->id,
        'status' => 'pending',
        'pending_flag' => true,
    ]);

    $this->actingAs($leader);

    Livewire::test(DashboardActions::class)
        ->call('approveJoinRequest', $joinRequest->id);

    $this->assertDatabaseHas('join_requests', [
        'id' => $joinRequest->id,
        'status' => 'approved',
        'reviewed_by' => $leader->id,
        'pending_flag' => false,
    ]);
    $this->assertDatabaseHas('project_members', [
        'project_id' => $project->id,
        'user_id' => $requester->id,
        'status' => 'active',
    ]);
});

test('non leader cannot approve another user join request', function () {
    $leader = User::factory()->create();
    $requester = User::factory()->create();
    $outsider = User::factory()->create();
    $project = Project::create([
        'leader_id' => $leader->id,
        'name' => 'Protected project',
        'status' => 'active',
        'join_code' => 'IJ90KL12',
    ]);
    $joinRequest = $project->joinRequests()->create([
        'user_id' => $requester->id,
        'status' => 'pending',
        'pending_flag' => true,
    ]);

    $this->actingAs($outsider);

    Livewire::test(DashboardActions::class)
        ->call('approveJoinRequest', $joinRequest->id)
        ->assertForbidden();

    $this->assertDatabaseHas('join_requests', [
        'id' => $joinRequest->id,
        'status' => 'pending',
    ]);
});

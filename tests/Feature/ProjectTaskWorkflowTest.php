<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->leader = User::factory()->create();
    $this->member = User::factory()->create();
    $this->outsider = User::factory()->create();

    $this->project = Project::create([
        'leader_id' => $this->leader->id,
        'name' => 'CodeGuard project',
        'description' => 'Project for workflow tests',
        'status' => 'active',
        'join_code' => 'CG123456',
    ]);

    $this->project->members()->attach($this->member, [
        'status' => 'active',
        'joined_at' => now(),
        'removed_at' => null,
    ]);
});

test('project list includes owned and active member projects only', function () {
    $inactiveProject = Project::create([
        'leader_id' => User::factory()->create()->id,
        'name' => 'Inactive membership project',
        'status' => 'active',
        'join_code' => 'IN123456',
    ]);
    $inactiveProject->members()->attach($this->member, [
        'status' => 'removed',
        'joined_at' => now()->subDay(),
        'removed_at' => now(),
    ]);

    $this->actingAs($this->member)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee($this->project->name)
        ->assertDontSee($inactiveProject->name);

    $this->actingAs($this->leader)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee($this->project->name);
});

test('project policy distinguishes leaders active members and outsiders', function () {
    expect($this->leader->can('view', $this->project))->toBeTrue()
        ->and($this->leader->can('update', $this->project))->toBeTrue()
        ->and($this->member->can('view', $this->project))->toBeTrue()
        ->and($this->member->can('update', $this->project))->toBeFalse()
        ->and($this->outsider->can('view', $this->project))->toBeFalse();
});

test('only project members can open its task board', function () {
    $this->get(route('projects.tasks.index', $this->project))
        ->assertRedirect(route('login'));

    $this->actingAs($this->member)
        ->get(route('projects.tasks.index', $this->project))
        ->assertOk()
        ->assertSee('لوحة كانبان')
        ->assertSee('CodeGuard project')
        ->assertSee('بانتظار البدء')
        ->assertSee('قيد التنفيذ')
        ->assertSee('مكتملة');

    $this->actingAs($this->outsider)
        ->get(route('projects.tasks.index', $this->project))
        ->assertForbidden();
});

test('project leader can create a task and members cannot', function () {
    Livewire::actingAs($this->leader)
        ->test('tasks.⚡index', ['project' => $this->project])
        ->set('taskTitle', 'Review authentication')
        ->set('taskDescription', 'Review the sign-in flow')
        ->set('taskPriority', 'high')
        ->set('taskAssigneeId', (string) $this->member->id)
        ->call('createTask')
        ->assertHasNoErrors();

    $task = Task::query()->where('title', 'Review authentication')->firstOrFail();

    expect($task->project_id)->toBe($this->project->id)
        ->and($task->assignee_id)->toBe($this->member->id)
        ->and($task->status)->toBe('todo')
        ->and($task->progress_percent)->toBe(0);

    Livewire::actingAs($this->member)
        ->test('tasks.⚡index', ['project' => $this->project])
        ->call('createTask')
        ->assertForbidden();
});

test('project leader cannot assign tasks to someone outside the project', function () {
    Livewire::actingAs($this->leader)
        ->test('tasks.⚡index', ['project' => $this->project])
        ->set('taskTitle', 'Restricted assignment')
        ->set('taskAssigneeId', (string) $this->outsider->id)
        ->call('createTask')
        ->assertHasErrors(['taskAssigneeId']);

    $this->assertDatabaseMissing('tasks', [
        'project_id' => $this->project->id,
        'title' => 'Restricted assignment',
    ]);
});

test('assigned member can move tasks through kanban statuses while outsiders cannot', function () {
    $task = $this->project->tasks()->create([
        'assignee_id' => $this->member->id,
        'title' => 'Implement dashboard',
        'priority' => 'medium',
        'status' => 'todo',
    ]);

    Livewire::actingAs($this->member)
        ->test('tasks.⚡index', ['project' => $this->project])
        ->call('moveTask', $task->id, 'in_progress')
        ->assertHasNoErrors();

    $task->refresh();
    expect($task->status)->toBe('in_progress')
        ->and($task->progress_percent)->toBe(50)
        ->and($task->completed_at)->toBeNull();

    Livewire::actingAs($this->member)
        ->test('tasks.⚡index', ['project' => $this->project])
        ->call('moveTask', $task->id, 'done')
        ->assertHasNoErrors();

    $task->refresh();
    expect($task->status)->toBe('done')
        ->and($task->progress_percent)->toBe(100)
        ->and($task->completed_at)->not->toBeNull();

    Livewire::actingAs($this->outsider)
        ->test('tasks.⚡index', ['project' => $this->project])
        ->call('moveTask', $task->id, 'todo')
        ->assertStatus(404);

    expect($task->fresh()->status)->toBe('done');
});

test('active project members can comment on tasks but outsiders cannot', function () {
    $task = $this->project->tasks()->create([
        'title' => 'Review pull request',
        'priority' => 'low',
        'status' => 'todo',
    ]);

    Livewire::actingAs($this->member)
        ->test('tasks.⚡index', ['project' => $this->project])
        ->set('activeTaskId', $task->id)
        ->set('commentBody', 'The edge cases look good.')
        ->call('addComment')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('task_comments', [
        'task_id' => $task->id,
        'user_id' => $this->member->id,
        'body' => 'The edge cases look good.',
    ]);

    Livewire::actingAs($this->outsider)
        ->test('tasks.⚡index', ['project' => $this->project])
        ->set('activeTaskId', $task->id)
        ->set('commentBody', 'Should not be saved.')
        ->call('addComment')
        ->assertStatus(404);

    $this->assertDatabaseMissing('task_comments', [
        'task_id' => $task->id,
        'body' => 'Should not be saved.',
    ]);
});

test('task status validation rejects values outside the kanban workflow', function () {
    $task = $this->project->tasks()->create([
        'assignee_id' => $this->member->id,
        'title' => 'Keep workflow constrained',
        'priority' => 'medium',
        'status' => 'todo',
    ]);

    Livewire::actingAs($this->member)
        ->test('tasks.⚡index', ['project' => $this->project])
        ->call('moveTask', $task->id, 'archived')
        ->assertHasErrors(['status']);

    expect($task->fresh()->status)->toBe('todo');
});

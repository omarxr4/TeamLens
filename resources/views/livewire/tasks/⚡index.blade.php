<?php

use App\Models\Project;
use App\Models\Task;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Title('لوحة المهام')] class extends Component {
    public Project $project;

    public string $taskTitle = '';

    public string $taskDescription = '';

    public string $taskPriority = 'medium';

    public string $taskDueDate = '';

    public string $taskAssigneeId = '';

    public ?int $activeTaskId = null;

    public string $commentBody = '';

    public function mount(Project $project): void
    {
        $this->authorize('view', $project);

        $this->project = $project;
    }

    public function createTask(): void
    {
        $project = $this->currentProject();
        $this->authorize('update', $project);

        $allowedAssigneeIds = $project->members()
            ->wherePivot('status', 'active')
            ->pluck('users.id')
            ->push($project->leader_id)
            ->unique()
            ->values()
            ->all();

        $validated = $this->validate([
            'taskTitle' => ['required', 'string', 'max:255'],
            'taskDescription' => ['nullable', 'string', 'max:5000'],
            'taskPriority' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'taskDueDate' => ['nullable', 'date'],
            'taskAssigneeId' => ['nullable', 'integer', Rule::in($allowedAssigneeIds)],
        ]);

        $project->tasks()->create([
            'title' => $validated['taskTitle'],
            'description' => $validated['taskDescription'] ?: null,
            'priority' => $validated['taskPriority'],
            'status' => 'todo',
            'progress_percent' => 0,
            'due_date' => $validated['taskDueDate'] ?: null,
            'assignee_id' => $validated['taskAssigneeId'] ?: null,
        ]);

        $this->reset(['taskTitle', 'taskDescription', 'taskPriority', 'taskDueDate', 'taskAssigneeId']);
        $this->taskPriority = 'medium';
        $this->dispatch('close-modal', name: 'create-task');

        Flux::toast(variant: 'success', text: __('تمت إضافة المهمة إلى لوحة كانبان.'));
    }

    public function moveTask(int $taskId, string $status): void
    {
        $task = $this->taskInProject($taskId);
        $this->authorize('update', $task);

        $validated = validator(
            ['status' => $status],
            ['status' => ['required', Rule::in(['todo', 'in_progress', 'done'])]],
        )->validate();

        $task->update([
            'status' => $validated['status'],
            'progress_percent' => match ($validated['status']) {
                'todo' => 0,
                'in_progress' => 50,
                'done' => 100,
            },
            'completed_at' => $validated['status'] === 'done' ? now() : null,
        ]);

        Flux::toast(variant: 'success', text: __('تم تحديث حالة المهمة.'));
    }

    public function selectTaskForComment(int $taskId): void
    {
        $task = $this->taskInProject($taskId);
        $this->authorize('comment', $task);

        $this->activeTaskId = $task->id;
        $this->commentBody = '';
        $this->resetErrorBag('commentBody');
    }

    public function addComment(): void
    {
        if ($this->activeTaskId === null) {
            throw ValidationException::withMessages([
                'activeTaskId' => __('اختر مهمة لإضافة تعليق.'),
            ]);
        }

        $task = $this->taskInProject($this->activeTaskId);
        $this->authorize('comment', $task);

        $validated = $this->validate([
            'commentBody' => ['required', 'string', 'max:2000'],
        ]);

        $task->comments()->create([
            'user_id' => Auth::id(),
            'body' => $validated['commentBody'],
        ]);

        $this->reset(['activeTaskId', 'commentBody']);

        Flux::toast(variant: 'success', text: __('تمت إضافة التعليق.'));
    }

    /**
     * @return EloquentCollection<int, Project>
     */
    public function activeMembers(): EloquentCollection
    {
        return $this->currentProject()
            ->members()
            ->wherePivot('status', 'active')
            ->orderBy('full_name')
            ->get();
    }

    /**
     * @return Collection<string, Collection<int, Task>>
     */
    public function tasksByStatus(): Collection
    {
        return $this->currentProject()
            ->tasks()
            ->with(['assignee', 'comments.user'])
            ->latest()
            ->get()
            ->groupBy('status');
    }

    private function currentProject(): Project
    {
        $project = Project::query()->findOrFail($this->project->getKey());
        $this->authorize('view', $project);

        return $project;
    }

    private function taskInProject(int $taskId): Task
    {
        return $this->currentProject()->tasks()->findOrFail($taskId);
    }

    public function render(): mixed
    {
        $project = $this->currentProject();

        return parent::render()
            ->with('tasksByStatus', $this->tasksByStatus())
            ->with('activeMembers', $this->activeMembers())
            ->extends('layouts.app')
            ->section('content');
    }
}; ?>

<section class="mx-auto max-w-7xl space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('projects.index') }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-semibold text-cyan-700 hover:text-cyan-900">
                <flux:icon name="arrow-right" variant="outline" class="size-4" />
                {{ __('العودة إلى المشاريع') }}
            </a>
            <p class="mt-4 text-sm font-semibold text-cyan-700">{{ __('لوحة كانبان') }}</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">{{ $project->name }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                {{ $project->description ?: __('تابع المهام وحالة التقدم وتواصل مع أعضاء المشروع.') }}
            </p>
        </div>
        @can('update', $project)
            <flux:modal.trigger name="create-task">
                <flux:button variant="primary" icon="plus">{{ __('إضافة مهمة') }}</flux:button>
            </flux:modal.trigger>
        @endcan
    </header>

    <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <span class="inline-flex items-center gap-2 rounded-xl bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700">
            <flux:icon name="users" variant="outline" class="size-4 text-cyan-700" />
            {{ $activeMembers->count() }} {{ __('أعضاء نشطون') }}
        </span>
        <span class="inline-flex items-center gap-2 rounded-xl bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700">
            <flux:icon name="check-circle" variant="outline" class="size-4 text-emerald-700" />
            {{ $tasksByStatus->get('done', collect())->count() }} {{ __('مهمة مكتملة') }}
        </span>
        <span class="mr-auto text-xs text-slate-500">{{ __('حدّث حالة المهمة من البطاقة أو أضف تعليقاً مرتبطاً بها.') }}</span>
    </div>

    @php
        $columns = [
            ['status' => 'todo', 'label' => __('بانتظار البدء'), 'icon' => 'clock', 'tone' => 'text-amber-700'],
            ['status' => 'in_progress', 'label' => __('قيد التنفيذ'), 'icon' => 'arrow-path', 'tone' => 'text-cyan-700'],
            ['status' => 'done', 'label' => __('مكتملة'), 'icon' => 'check-circle', 'tone' => 'text-emerald-700'],
        ];
    @endphp

    <div class="grid gap-5 xl:grid-cols-3">
        @foreach ($columns as $column)
            @php($columnTasks = $tasksByStatus->get($column['status'], collect()))
            <section class="min-w-0 rounded-2xl border border-slate-200 bg-slate-100/70 p-3 sm:p-4" aria-label="{{ $column['label'] }}">
                <header class="mb-4 flex items-center justify-between gap-3 px-1">
                    <div class="flex items-center gap-2">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-white {{ $column['tone'] }} shadow-sm">
                            <flux:icon :name="$column['icon']" variant="outline" class="size-4" />
                        </span>
                        <h2 class="font-bold text-slate-900">{{ $column['label'] }}</h2>
                    </div>
                    <span class="rounded-full bg-white px-2.5 py-1 text-xs font-bold text-slate-600">{{ $columnTasks->count() }}</span>
                </header>

                <div class="space-y-3">
                    @forelse ($columnTasks as $task)
                        <article wire:key="task-{{ $task->id }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <span class="rounded-md px-2 py-1 text-[11px] font-bold uppercase tracking-wide {{ $task->priority === 'critical' ? 'bg-rose-100 text-rose-700' : ($task->priority === 'high' ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-600') }}">
                                    {{ match ($task->priority) {
                                        'critical' => __('حرجة'),
                                        'high' => __('عالية'),
                                        'medium' => __('متوسطة'),
                                        default => __('منخفضة'),
                                    } }}
                                </span>
                                <span class="text-xs text-slate-400">#{{ $task->id }}</span>
                            </div>

                            <h3 class="mt-3 font-bold leading-6 text-slate-950">{{ $task->title }}</h3>
                            @if ($task->description)
                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $task->description }}</p>
                            @endif

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                                <div class="min-w-0">
                                    <p class="text-[11px] text-slate-500">{{ __('المسؤول') }}</p>
                                    <p class="truncate text-xs font-semibold text-slate-700">{{ $task->assignee?->full_name ?? __('غير معيّن') }}</p>
                                </div>
                                @if ($task->due_date)
                                    <p class="inline-flex items-center gap-1 text-xs text-slate-500">
                                        <flux:icon name="calendar-days" variant="outline" class="size-3.5" />
                                        {{ $task->due_date->format('Y-m-d') }}
                                    </p>
                                @endif
                            </div>

                            <div class="mt-3 flex items-center justify-between gap-3">
                                @can('update', $task)
                                    <label class="sr-only" for="task-status-{{ $task->id }}">{{ __('حالة المهمة') }}</label>
                                    <select id="task-status-{{ $task->id }}" wire:change="moveTask({{ $task->id }}, $event.target.value)" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-500/20">
                                        <option value="todo" @selected($task->status === 'todo')>{{ __('بانتظار البدء') }}</option>
                                        <option value="in_progress" @selected($task->status === 'in_progress')>{{ __('قيد التنفيذ') }}</option>
                                        <option value="done" @selected($task->status === 'done')>{{ __('مكتملة') }}</option>
                                    </select>
                                @else
                                    <span class="text-xs font-semibold text-slate-500">{{ __('نسبة الإنجاز') }}: {{ $task->progress_percent }}%</span>
                                @endcan
                                <button type="button" wire:click="selectTaskForComment({{ $task->id }})" class="inline-flex items-center gap-1.5 text-xs font-semibold text-cyan-700 hover:text-cyan-900">
                                    <flux:icon name="chat-bubble-left-right" variant="outline" class="size-4" />
                                    {{ __('تعليق') }} ({{ $task->comments->count() }})
                                </button>
                            </div>

                            @if ($task->comments->isNotEmpty())
                                <div class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                                    @foreach ($task->comments->sortByDesc('created_at')->take(2) as $comment)
                                        <div wire:key="comment-{{ $comment->id }}" class="rounded-lg bg-slate-50 px-3 py-2">
                                            <p class="text-xs font-bold text-slate-700">{{ $comment->user->full_name }}</p>
                                            <p class="mt-1 whitespace-pre-line text-xs leading-5 text-slate-600">{{ $comment->body }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if ($activeTaskId === $task->id)
                                <form wire:submit="addComment" class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                                    <flux:textarea wire:model="commentBody" :label="__('أضف تعليقاً')" rows="2" />
                                    <flux:error name="commentBody" />
                                    <div class="flex justify-end gap-2">
                                        <flux:button type="button" variant="ghost" size="sm" wire:click="$set('activeTaskId', null)">
                                            {{ __('إلغاء') }}
                                        </flux:button>
                                        <flux:button type="submit" variant="primary" size="sm">{{ __('إرسال') }}</flux:button>
                                    </div>
                                </form>
                            @endif
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-300 bg-white/70 px-4 py-8 text-center text-sm text-slate-500">
                            {{ __('لا توجد مهام في هذا العمود.') }}
                        </div>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    @can('update', $project)
        <flux:modal name="create-task" :show="$errors->has('taskTitle') || $errors->has('taskDescription') || $errors->has('taskPriority') || $errors->has('taskDueDate') || $errors->has('taskAssigneeId')" focusable class="max-w-xl">
            <form wire:submit="createTask" class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ __('إضافة مهمة للمشروع') }}</flux:heading>
                    <flux:subheading>{{ __('حدّد تفاصيل المهمة والمسؤول عنها لتظهر مباشرة في لوحة كانبان.') }}</flux:subheading>
                </div>

                <flux:input wire:model="taskTitle" :label="__('عنوان المهمة')" required maxlength="255" />
                <flux:error name="taskTitle" />
                <flux:textarea wire:model="taskDescription" :label="__('وصف المهمة')" rows="3" />
                <flux:error name="taskDescription" />

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="taskPriority" :label="__('الأولوية')">
                        <option value="low">{{ __('منخفضة') }}</option>
                        <option value="medium">{{ __('متوسطة') }}</option>
                        <option value="high">{{ __('عالية') }}</option>
                        <option value="critical">{{ __('حرجة') }}</option>
                    </flux:select>
                    <flux:input wire:model="taskDueDate" :label="__('تاريخ الاستحقاق')" type="date" />
                </div>
                <flux:error name="taskPriority" />
                <flux:error name="taskDueDate" />

                <flux:select wire:model="taskAssigneeId" :label="__('المسؤول عن المهمة')">
                    <option value="">{{ __('دون تعيين') }}</option>
                    @foreach ($activeMembers as $member)
                        <option value="{{ $member->id }}">{{ $member->full_name }}</option>
                    @endforeach
                </flux:select>
                <flux:error name="taskAssigneeId" />

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="filled">{{ __('إلغاء') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="plus">{{ __('إضافة المهمة') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endcan
</section>

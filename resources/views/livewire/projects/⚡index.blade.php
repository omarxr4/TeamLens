<?php

use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Title('المشاريع')] class extends Component {
    /**
     * @return Collection<int, Project>
     */
    #[Computed]
    public function projects(): Collection
    {
        $userId = Auth::id();

        return Project::query()
            ->with('leader:id,full_name')
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn (Builder $query) => $query->where('status', 'done'),
                'members as active_members_count' => fn (Builder $query) => $query
                    ->where('project_members.status', 'active'),
            ])
            ->where(function (Builder $query) use ($userId) {
                $query->where('leader_id', $userId)
                    ->orWhereHas('members', fn (Builder $members) => $members
                        ->whereKey($userId)
                        ->where('project_members.status', 'active'));
            })
            ->latest()
            ->get();
    }

    public function render(): mixed
    {
        return parent::render()
            ->extends('layouts.app')
            ->section('content');
    }
}; ?>

<section class="mx-auto max-w-7xl space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-semibold text-cyan-700">{{ __('مساحة العمل') }}</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">{{ __('المشاريع') }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ __('تابع مشاريعك، وافتح لوحة المهام لإدارة التقدم والتعليقات.') }}</p>
        </div>
        <div class="flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <span class="flex size-10 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700">
                <flux:icon name="folder" variant="outline" class="size-5" />
            </span>
            <div>
                <p class="text-xl font-bold text-slate-950">{{ $this->projects->count() }}</p>
                <p class="text-xs text-slate-500">{{ __('مشروع متاح') }}</p>
            </div>
        </div>
    </header>

    <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 text-white shadow-xl shadow-slate-950/10">
        <div class="grid gap-6 p-6 sm:p-8 lg:grid-cols-[1fr_auto] lg:items-center">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold text-cyan-300">{{ __('من الفكرة إلى الإنجاز') }}</p>
                <h2 class="mt-2 text-2xl font-bold sm:text-3xl">{{ __('كل فريق يعرف خطوته التالية') }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-300">
                    {{ __('أنشئ مشروعاً أو انضم برمز، ثم نظّم العمل وتابعه عبر لوحة كانبان مشتركة.') }}
                </p>
            </div>
            <div class="rounded-2xl border border-white/10 bg-white/5 p-3 sm:min-w-80">
                <livewire:dashboard-actions />
            </div>
        </div>
    </section>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle">
            {{ session('status') }}
        </flux:callout>
    @endif

    @if ($this->projects->isEmpty())
        <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-sm">
            <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-cyan-50 text-cyan-700">
                <flux:icon name="folder-plus" variant="outline" class="size-7" />
            </span>
            <h2 class="mt-4 text-lg font-bold text-slate-950">{{ __('لا توجد مشاريع بعد') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                {{ __('أنشئ مشروعك الأول أو أرسل طلب انضمام باستخدام الرمز الذي شاركه قائد المشروع.') }}
            </p>
        </div>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->projects as $project)
                <article wire:key="project-{{ $project->id }}" class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-cyan-200 hover:shadow-lg">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700">
                            <flux:icon name="rectangle-stack" variant="outline" class="size-5" />
                        </span>
                        @php
                            $statusLabel = match ($project->status) {
                                'active' => __('نشط'),
                                'planning' => __('قيد التخطيط'),
                                'completed' => __('مكتمل'),
                                'archived' => __('مؤرشف'),
                                default => $project->status,
                            };
                        @endphp
                        <flux:badge color="{{ $project->status === 'active' ? 'green' : 'zinc' }}">
                            {{ $statusLabel }}
                        </flux:badge>
                    </div>

                    <div class="mt-5 flex-1">
                        <h2 class="truncate text-lg font-bold text-slate-950">{{ $project->name }}</h2>
                        <p class="mt-2 line-clamp-2 min-h-12 text-sm leading-6 text-slate-600">
                            {{ $project->description ?: __('لا يوجد وصف لهذا المشروع.') }}
                        </p>
                        <p class="mt-3 text-xs text-slate-500">
                            {{ __('القائد') }}: <span class="font-semibold text-slate-700">{{ $project->leader->full_name }}</span>
                        </p>
                    </div>

                    <div class="mt-5 grid grid-cols-3 gap-2 border-t border-slate-100 pt-4 text-center">
                        <div>
                            <p class="text-lg font-bold text-slate-950">{{ $project->tasks_count }}</p>
                            <p class="text-xs text-slate-500">{{ __('المهام') }}</p>
                        </div>
                        <div>
                            <p class="text-lg font-bold text-emerald-700">{{ $project->completed_tasks_count }}</p>
                            <p class="text-xs text-slate-500">{{ __('مكتملة') }}</p>
                        </div>
                        <div>
                            <p class="text-lg font-bold text-slate-950">{{ $project->active_members_count }}</p>
                            <p class="text-xs text-slate-500">{{ __('الأعضاء') }}</p>
                        </div>
                    </div>

                    <a href="{{ route('projects.tasks.index', $project) }}" wire:navigate class="mt-4 inline-flex items-center justify-center gap-2 rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-cyan-700">
                        <flux:icon name="view-columns" variant="outline" class="size-4" />
                        {{ __('فتح لوحة المهام') }}
                    </a>
                </article>
            @endforeach
        </div>
    @endif
</section>

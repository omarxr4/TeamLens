@extends('layouts.app')

@section('content')
    <div class="mx-auto w-full max-w-7xl">
        <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-cyan-600">{{ __('نظرة عامة') }}</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950">{{ __('لوحة التحكم') }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('مرحبًا بعودتك') }}، {{ auth()->user()->name }}
                    @if ($currentTeam)
                        <span class="mx-1 text-slate-300">•</span>{{ $currentTeam->name }}
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500">
                    {{ now()->translatedFormat('d M Y') }}
                </span>
                <livewire:dashboard-actions />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <section class="dashboard-card overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" style="animation-delay: 40ms">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">{{ __('إجمالي المشاريع') }}</p>
                        <p class="mt-3 text-3xl font-bold text-slate-950">{{ $projectsCount }}</p>
                        <p class="mt-2 text-xs font-medium text-emerald-600">{{ __('مربوط ببياناتك') }}</p>
                    </div>
                    <span class="flex size-11 items-center justify-center rounded-xl bg-cyan-50 text-cyan-600">
                        <flux:icon name="folder" variant="outline" class="size-5" />
                    </span>
                </div>
            </section>
            <section class="dashboard-card overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" style="animation-delay: 80ms">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">{{ __('المهام النشطة') }}</p>
                        <p class="mt-3 text-3xl font-bold text-slate-950">{{ $activeTasksCount }}</p>
                        <p class="mt-2 text-xs font-medium text-sky-600">{{ __('مسندة إليك') }}</p>
                    </div>
                    <span class="flex size-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                        <flux:icon name="check-circle" variant="outline" class="size-5" />
                    </span>
                </div>
            </section>
            <section class="dashboard-card overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" style="animation-delay: 120ms">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">{{ __('أعضاء الفريق') }}</p>
                        <p class="mt-3 text-3xl font-bold text-slate-950">{{ $teamMembersCount }}</p>
                        <p class="mt-2 text-xs font-medium text-violet-600">{{ $currentTeam?->name ?? __('لا يوجد فريق حالي') }}</p>
                    </div>
                    <span class="flex size-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                        <flux:icon name="users" variant="outline" class="size-5" />
                    </span>
                </div>
            </section>
            <section class="dashboard-card overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" style="animation-delay: 160ms">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">{{ __('المشاريع النشطة') }}</p>
                        <p class="mt-3 text-3xl font-bold text-slate-950">{{ $activeProjectsCount }}</p>
                        <p class="mt-2 text-xs font-medium text-amber-600">{{ __('قيد التنفيذ') }}</p>
                    </div>
                    <span class="flex size-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <flux:icon name="bolt" variant="outline" class="size-5" />
                    </span>
                </div>
            </section>
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1.55fr)_minmax(280px,.45fr)]">
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-bold text-slate-950">{{ __('المشاريع الحديثة') }}</h2>
                        <p class="mt-1 text-xs text-slate-500">{{ __('آخر المشاريع التي تم تحديثها') }}</p>
                    </div>
                </div>
            @if ($recentProjects->isEmpty())
                <div class="flex min-h-56 items-center justify-center px-5 py-10">
                    <p class="text-sm text-slate-400">{{ __('لا توجد مشاريع حديثة بعد.') }}</p>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($recentProjects as $project)
                        <article class="flex items-center justify-between gap-4 px-5 py-4">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#0b2039] text-xs font-bold text-cyan-300">
                                    {{ mb_strtoupper(mb_substr($project->name, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                <p class="truncate font-medium text-slate-900">{{ $project->name }}</p>
                                    @if ($project->leader_id === auth()->id())
                                        <p class="mt-1 text-xs text-slate-500">{{ __('رمز الانضمام') }}</p>
                                        <code dir="ltr" class="mt-1 inline-block rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-semibold tracking-widest text-slate-700">
                                            {{ $project->join_code }}
                                        </code>
                                    @else
                                        <p class="mt-1 text-xs text-slate-400">{{ __('مشروع برمجي') }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <span class="rounded-full border border-cyan-100 bg-cyan-50 px-2.5 py-1 text-xs font-medium text-cyan-700">
                                    {{ $project->status === 'active' ? __('نشط') : __($project->status) }}
                                </span>
                                <time class="text-xs text-slate-400" datetime="{{ $project->updated_at->toIso8601String() }}">
                                    {{ $project->updated_at->diffForHumans() }}
                                </time>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="font-bold text-slate-950">{{ __('حالة العمل') }}</h2>
                        <p class="mt-1 text-xs text-slate-500">{{ __('ملخص المهام المسندة إليك') }}</p>
                    </div>
                    <flux:icon name="chart-bar" variant="outline" class="size-5 text-cyan-600" />
                </div>
                <div class="mt-6 flex items-center justify-center">
                    <div class="relative flex size-36 items-center justify-center rounded-full"
                         style="background: conic-gradient(#22d3ee 0 {{ $taskCompletionPercent }}%, #e2e8f0 {{ $taskCompletionPercent }}% 100%)">
                        <div class="flex size-28 items-center justify-center rounded-full bg-white text-center">
                            <div>
                                <p class="text-3xl font-bold text-slate-950">{{ $taskCompletionPercent }}%</p>
                                <p class="mt-1 text-xs text-slate-500">{{ __('مكتملة') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-slate-50 p-3 text-center">
                        <p class="text-xl font-bold text-slate-950">{{ $activeTasksCount }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ __('نشطة') }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3 text-center">
                        <p class="text-xl font-bold text-slate-950">{{ $completedTasksCount }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ __('مكتملة') }}</p>
                    </div>
                </div>
            </section>
        </div>

        <section class="dashboard-card mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" style="animation-delay: 200ms">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-slate-950">{{ __('تقارير التحليل الذكي') }}</h2>
                    <p class="mt-1 text-xs text-slate-500">{{ __('آخر نتائج تحليل الشيفرة لمشاريعك') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-600">
                        {{ $reportMetrics['critical'] }} {{ __('حرج') }}
                    </span>
                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700">
                        {{ $reportMetrics['high'] }} {{ __('مرتفع') }}
                    </span>
                </div>
            </div>

            @if ($recentReports->isEmpty())
                <div class="flex min-h-40 items-center justify-center px-5 py-8 text-center">
                    <div>
                        <span class="mx-auto flex size-10 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                            <flux:icon name="document-magnifying-glass" variant="outline" class="size-5" />
                        </span>
                        <p class="mt-3 text-sm text-slate-500">{{ __('لا توجد تقارير تحليل بعد.') }}</p>
                    </div>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($recentReports as $report)
                        <article class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#0b2039] text-cyan-300">
                                    <flux:icon name="shield-check" variant="micro" class="size-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900">
                                        {{ $report->project?->name ?? __('مشروع غير معروف') }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $report->analysisRun?->branch ?? __('فرع غير معروف') }}
                                        @if ($report->analysisRun?->commit_sha)
                                            <span class="mx-1">•</span>{{ \Illuminate\Support\Str::limit($report->analysisRun->commit_sha, 8, '') }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-xs font-medium text-slate-500">
                                    {{ $report->total_issues }} {{ __('مشكلة') }}
                                </span>
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold
                                    {{ $report->ai_status === 'completed' || $report->ai_status === 'success' ? 'bg-emerald-50 text-emerald-700' : 'bg-sky-50 text-sky-700' }}">
                                    {{ __($report->ai_status) }}
                                </span>
                                <time class="text-xs text-slate-400" datetime="{{ $report->created_at->toIso8601String() }}">
                                    {{ $report->created_at->diffForHumans() }}
                                </time>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection

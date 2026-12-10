<?php

use App\Actions\Teams\CreateTeam;
use App\Data\UserTeam;
use App\Models\Team;
use App\Rules\TeamName;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Title('الفرق')] class extends Component {
    public string $name = '';

    public function createTeam(CreateTeam $createTeam): void
    {
        Gate::authorize('create', Team::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', new TeamName],
        ]);

        $team = $createTeam->handle(Auth::user(), $validated['name']);

        $this->dispatch('close-modal', name: 'create-team');

        $this->reset('name');

        Flux::toast(variant: 'success', text: __('Team created.'));

        $this->redirectRoute('teams.edit', ['team' => $team->slug], navigate: true);
    }

    public function leaveTeam(int $teamId): void
    {
        $team = Team::findOrFail($teamId);
        $user = Auth::user();

        Gate::authorize('leave', $team);

        $fallbackTeam = $user->isCurrentTeam($team)
            ? $user->fallbackTeam($team)
            : null;

        $team->memberships()
            ->where('user_id', $user->id)
            ->delete();

        if ($fallbackTeam) {
            $user->switchTeam($fallbackTeam);
        }

        $this->dispatch('close-modal', name: "leave-team-{$teamId}");

        Flux::toast(variant: 'success', text: __('You left the team ":name"', ['name' => $team->name]));

        $this->redirectRoute('teams.index', navigate: true);
    }

    /**
     * @return Collection<int, UserTeam>
     */
    #[Computed]
    public function teams(): Collection
    {
        return Auth::user()->toUserTeams(includeCurrent: true);
    }

    public function render(): mixed
    {
        return parent::render()
            ->extends('layouts.app')
            ->section('content');
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Teams') }}</flux:heading>

    <x-pages::settings.layout
        :heading="__('الفرق')"
        :subheading="__('أنشئ فرقك، وأدر أعضاءها وصلاحياتهم من مكان واحد.')"
        :wide="true"
    >
        <div class="space-y-6">
            <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 text-white shadow-xl shadow-slate-950/10">
                <div class="flex flex-wrap items-end justify-between gap-6 p-6 sm:p-8">
                    <div class="max-w-2xl">
                        <p class="text-sm font-semibold text-cyan-300">{{ __('مساحة الفرق') }}</p>
                        <h2 class="mt-2 text-2xl font-bold sm:text-3xl">{{ __('تعاون أوضح يبدأ من هنا') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-300">
                            {{ __('نظّم أعضاءك، وزّع الأدوار، وتابع فرق العمل من مساحة واحدة.') }}
                        </p>
                    </div>

                    <div class="flex w-full items-center justify-between gap-4 sm:w-auto">
                        <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3">
                            <p class="text-2xl font-bold">{{ $this->teams->count() }}</p>
                            <p class="text-xs text-slate-300">{{ __('فرقك') }}</p>
                        </div>
                        <flux:modal.trigger name="create-team">
                            <flux:button variant="primary" icon="plus" data-test="teams-new-team-button">
                                {{ __('إنشاء فريق') }}
                            </flux:button>
                        </flux:modal.trigger>
                    </div>
                </div>
            </section>

            <div class="grid gap-4 md:grid-cols-2">
            @forelse ($this->teams as $team)
                <article class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-cyan-200 hover:shadow-lg dark:border-zinc-700 dark:bg-zinc-900" data-test="team-row">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300">
                            <flux:icon name="users" variant="outline" class="size-6" />
                        </span>
                        <div class="flex flex-wrap justify-end gap-2">
                            @if ($team->isCurrent)
                                <span class="rounded-full bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300">
                                    {{ __('الفريق الحالي') }}
                                </span>
                            @endif
                            @if ($team->isPersonal)
                                <flux:badge color="zinc">{{ __('الفريق الشخصي') }}</flux:badge>
                            @endif
                        </div>
                    </div>

                    <div class="mt-5 flex-1">
                        <h3 class="truncate text-lg font-bold text-slate-950 dark:text-white">{{ $team->name }}</h3>
                        <p class="mt-1 text-sm leading-6 text-slate-500 dark:text-zinc-400">
                            {{ __('مساحة مشتركة لتنظيم العمل والتعاون بين الأعضاء.') }}
                        </p>
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4 dark:border-zinc-800">
                        <div>
                            <p class="text-xs text-slate-500 dark:text-zinc-400">{{ __('دورك في الفريق') }}</p>
                            @if ($team->roleLabel)
                                <div class="mt-1">
                                    <flux:badge color="zinc">{{ $team->roleLabel }}</flux:badge>
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            @if (! $team->isPersonal && $team->role !== 'owner')
                                <flux:modal.trigger :name="'leave-team-'.$team->id">
                                    <flux:tooltip :content="__('Leave team')">
                                        <flux:button
                                            variant="ghost"
                                            size="sm"
                                            icon="arrow-right-start-on-rectangle"
                                            data-test="team-leave-button"
                                        />
                                    </flux:tooltip>
                                </flux:modal.trigger>
                            @endif

                            <flux:button
                                variant="primary"
                                size="sm"
                                :icon="$team->role === 'member' ? 'eye' : 'pencil'"
                                :href="route('teams.edit', $team->slug)"
                                wire:navigate
                                :data-test="$team->role === 'member' ? 'team-view-button' : 'team-edit-button'"
                            >
                                {{ $team->role === 'member' ? __('عرض الفريق') : __('إدارة الفريق') }}
                            </flux:button>
                        </div>
                    </div>
                </article>

                @if (! $team->isPersonal && $team->role !== 'owner')
                    <flux:modal :name="'leave-team-'.$team->id" focusable class="max-w-lg">
                        <form wire:submit="leaveTeam({{ $team->id }})" class="space-y-6">
                            <div>
                                <flux:heading size="lg">{{ __('Leave team') }}</flux:heading>
                                <flux:subheading>
                                    {{ __('Are you sure you want to leave :name?', ['name' => $team->name]) }}
                                </flux:subheading>
                            </div>

                            <div class="flex justify-end gap-2">
                                <flux:modal.close>
                                    <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                                </flux:modal.close>

                                <flux:button variant="danger" type="submit" data-test="leave-team-confirm">
                                    {{ __('Leave team') }}
                                </flux:button>
                            </div>
                        </form>
                    </flux:modal>
                @endif
            @empty
                <div class="col-span-full rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-300">
                        <flux:icon name="users" variant="outline" class="size-7" />
                    </span>
                    <h3 class="mt-4 text-lg font-bold text-slate-950 dark:text-white">{{ __('لم تنضم إلى أي فريق بعد') }}</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500 dark:text-zinc-400">
                        {{ __('أنشئ فريقًا جديدًا لتبدأ بإدارة الأعضاء والعمل معهم.') }}
                    </p>
                    <div class="mt-5">
                        <flux:modal.trigger name="create-team">
                            <flux:button variant="primary" icon="plus" data-test="teams-empty-create-button">
                                {{ __('إنشاء فريق') }}
                            </flux:button>
                        </flux:modal.trigger>
                    </div>
                </div>
            @endforelse
            </div>

            <flux:modal name="create-team" :show="$errors->has('name')" focusable class="max-w-lg">
                <form wire:submit="createTeam" class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('Create a new team') }}</flux:heading>
                        <flux:subheading>{{ __('Give your team a name to get started.') }}</flux:subheading>
                    </div>

                    <flux:input wire:model="name" :label="__('Team name')" type="text" required autofocus data-test="create-team-name" />

                    <div class="flex justify-end gap-2">
                        <flux:modal.close>
                            <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                        </flux:modal.close>

                        <flux:button variant="primary" type="submit" data-test="create-team-submit">
                            {{ __('Create team') }}
                        </flux:button>
                    </div>
                </form>
            </flux:modal>
        </div>
    </x-pages::settings.layout>
</section>

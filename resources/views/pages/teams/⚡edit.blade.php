<?php

use App\Data\TeamPermissions;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Rules\TeamName;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public Team $teamModel;

    public string $teamName = '';

    public array $teamData = [];

    public array $members = [];

    public array $invitations = [];

    public array $availableRoles = [];

    public bool $isCurrentTeam = false;

    public function mount(Team $team): void
    {
        Gate::authorize('view', $team);

        $this->teamModel = $team;
        $this->teamName = $team->name;

        $this->populateTeamData();
    }

    public function updateTeam(): void
    {
        Gate::authorize('update', $this->teamModel);

        $validated = $this->validate([
            'teamName' => ['required', 'string', 'max:255', new TeamName],
        ]);

        $team = DB::transaction(function () use ($validated) {
            $team = Team::whereKey($this->teamModel->id)->lockForUpdate()->firstOrFail();

            $team->update(['name' => $validated['teamName']]);

            return $team;
        });

        $this->teamModel = $team;

        $this->populateTeamData();

        Flux::toast(variant: 'success', text: __('Team updated.'));

        $this->redirectRoute('teams.edit', ['team' => $this->teamModel->fresh()->slug], navigate: true);
    }

    public function updateMember(int $userId, string $role): void
    {
        Gate::authorize('updateMember', $this->teamModel);

        $validated = Validator::make(['role' => $role], [
            'role' => ['required', 'string', Rule::enum(TeamRole::class)],
        ])->validate();

        $this->teamModel->memberships()
            ->where('user_id', $userId)
            ->firstOrFail()
            ->update(['role' => TeamRole::from($validated['role'])]);

        $this->populateTeamData();

        Flux::toast(variant: 'success', text: __('Member role updated.'));
    }

    private function populateTeamData(): void
    {
        $user = Auth::user();

        $team = $this->teamModel->fresh();

        $this->teamData = [
            'id' => $team->id,
            'name' => $team->name,
            'slug' => $team->slug,
            'is_personal' => $team->is_personal,
        ];

        $this->members = $team->members()->get()->map(fn ($member) => [
            'id' => $member->id,
            'name' => $member->name,
            'email' => $member->email,
            'avatar' => $member->avatar ?? null,
            'initials' => $member->initials(),
            'role' => $member->pivot->role->value,
            'role_label' => $member->pivot->role->label(),
        ])->toArray();

        $this->invitations = $team->invitations()
            ->whereNull('accepted_at')
            ->get()
            ->map(fn ($invitation) => [
                'code' => $invitation->code,
                'email' => $invitation->email,
                'role' => $invitation->role->value,
                'role_label' => $invitation->role->label(),
                'created_at' => $invitation->created_at->toISOString(),
            ])->toArray();

        $this->availableRoles = TeamRole::assignable();

        $this->isCurrentTeam = $user->isCurrentTeam($team);
    }

    public function render(): mixed
    {
        $teamName = $this->teamData['name'] ?? $this->teamModel->name;

        $title = $this->permissions->canUpdateTeam
            ? __('Edit :name', ['name' => $teamName])
            : __('View :name', ['name' => $teamName]);

        return parent::render()->title($title);
    }

    #[Computed]
    public function permissions(): TeamPermissions
    {
        return Auth::user()->toTeamPermissions($this->teamModel);
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Teams') }}</flux:heading>

    <x-pages::settings.layout
        :heading="__('الفرق')"
        :subheading="__('أدِر أعضاء الفريق وإعداداته من مكان واحد.')"
        :wide="true"
    >
        <div class="space-y-6">
            <header class="overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 p-6 text-white shadow-xl shadow-slate-950/10 sm:p-8">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <div class="flex items-start gap-4">
                        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl border border-white/10 bg-white/10 text-cyan-300">
                            <flux:icon name="users" variant="outline" class="size-7" />
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-cyan-300">{{ __('إدارة الفريق') }}</p>
                            <h2 class="mt-1 text-2xl font-bold">{{ $teamData['name'] }}</h2>
                            <p class="mt-2 text-sm text-slate-300">{{ __('أدر الأعضاء والأدوار والدعوات من هذه الصفحة.') }}</p>
                        </div>
                    </div>

                    <div class="flex gap-3">
                        <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3">
                            <p class="text-xl font-bold">{{ count($members) }}</p>
                            <p class="text-xs text-slate-300">{{ __('أعضاء') }}</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3">
                            <p class="text-xl font-bold">{{ count($invitations) }}</p>
                            <p class="text-xs text-slate-300">{{ __('دعوات معلّقة') }}</p>
                        </div>
                    </div>
                </div>
            </header>

            @if ($this->permissions->canUpdateTeam)
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:p-6">
                    <div class="mb-5">
                        <h3 class="font-bold text-slate-950 dark:text-white">{{ __('إعدادات الفريق') }}</h3>
                        <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">{{ __('حدّث اسم الفريق ليظهر لجميع أعضائه.') }}</p>
                    </div>
                    <form wire:submit="updateTeam" class="flex flex-col gap-4 sm:flex-row sm:items-end">
                        <div class="min-w-0 flex-1">
                            <flux:input wire:model="teamName" :label="__('Team name')" required data-test="team-name-input" />
                        </div>
                        <flux:button variant="primary" type="submit" icon="check" data-test="team-save-button">
                            {{ __('Save') }}
                        </flux:button>
                    </form>
                </section>
            @endif

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="font-bold text-slate-950 dark:text-white">{{ __('Team members') }}</h3>
                        @if ($this->permissions->canAddMember || $this->permissions->canUpdateMember || $this->permissions->canRemoveMember)
                            <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">{{ __('Manage who belongs to this team') }}</p>
                        @endif
                    </div>

                    @if ($this->permissions->canCreateInvitation)
                        <flux:modal.trigger name="invite-member">
                            <flux:button variant="primary" icon="user-plus" data-test="invite-member-button">
                                {{ __('Invite member') }}
                            </flux:button>
                        </flux:modal.trigger>
                    @endif
                </div>

                <div class="mt-5 space-y-3">
                    @foreach ($members as $member)
                        <article class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-100 bg-slate-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/40" data-test="member-row">
                            <div class="flex min-w-0 items-center gap-3">
                                <flux:avatar :name="$member['name']" :initials="$member['initials']" />
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $member['name'] }}</p>
                                    <p class="truncate text-sm text-slate-500 dark:text-zinc-400">{{ $member['email'] }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($member['role'] !== 'owner' && $this->permissions->canUpdateMember)
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button variant="outline" size="sm" icon:trailing="chevron-down" data-test="member-role-trigger">
                                            {{ $member['role_label'] }}
                                        </flux:button>
                                        <flux:menu>
                                            @foreach ($availableRoles as $role)
                                                <flux:menu.item
                                                    as="button"
                                                    type="button"
                                                    wire:click="updateMember({{ $member['id'] }}, '{{ $role['value'] }}')"
                                                    data-test="member-role-option"
                                                >
                                                    {{ $role['label'] }}
                                                </flux:menu.item>
                                            @endforeach
                                        </flux:menu>
                                    </flux:dropdown>
                                @else
                                    <flux:badge color="zinc">{{ $member['role_label'] }}</flux:badge>
                                @endif

                                @if ($member['role'] !== 'owner' && $this->permissions->canRemoveMember)
                                    <flux:modal.trigger name="remove-member-{{ $member['id'] }}">
                                        <flux:tooltip :content="__('Remove member')">
                                            <flux:button
                                                variant="ghost"
                                                size="sm"
                                                icon="x-mark"
                                                data-test="member-remove-button"
                                            />
                                        </flux:tooltip>
                                    </flux:modal.trigger>
                                @endif
                            </div>
                        </article>

                        @if ($member['role'] !== 'owner' && $this->permissions->canRemoveMember)
                            <livewire:teams.⚡remove-member-modal
                                :team="$teamModel"
                                :member-id="$member['id']"
                                :member-name="$member['name']"
                                :modal-name="'remove-member-'.$member['id']"
                                :key="'remove-member-modal-'.$member['id']"
                            />
                        @endif
                    @endforeach
                </div>
            </section>

            @if (count($invitations) > 0)
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:p-6">
                    <div>
                        <h3 class="font-bold text-slate-950 dark:text-white">{{ __('Pending invitations') }}</h3>
                        <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">{{ __('Invitations that have not been accepted yet') }}</p>
                    </div>

                    <div class="mt-5 space-y-3">
                        @foreach ($invitations as $invitation)
                            <article class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-100 bg-slate-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/40" data-test="invitation-row">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-400/10 dark:text-indigo-300">
                                        <flux:icon name="envelope" class="size-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $invitation['email'] }}</p>
                                        <p class="text-sm text-slate-500 dark:text-zinc-400">{{ $invitation['role_label'] }}</p>
                                    </div>
                                </div>

                                @if ($this->permissions->canCancelInvitation)
                                    <flux:modal.trigger name="cancel-invitation-{{ $invitation['code'] }}">
                                        <flux:tooltip :content="__('Cancel invitation')">
                                            <flux:button
                                                variant="ghost"
                                                size="sm"
                                                icon="x-mark"
                                                data-test="invitation-cancel-button"
                                            />
                                        </flux:tooltip>
                                    </flux:modal.trigger>
                                @endif
                            </article>

                            @if ($this->permissions->canCancelInvitation)
                                <livewire:teams.⚡cancel-invitation-modal
                                    :team="$teamModel"
                                    :invitation-code="$invitation['code']"
                                    :invitation-email="$invitation['email']"
                                    :modal-name="'cancel-invitation-'.$invitation['code']"
                                    :key="'cancel-invitation-modal-'.$invitation['code']"
                                />
                            @endif
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($this->permissions->canDeleteTeam && ! $teamData['is_personal'])
                <section class="rounded-2xl border border-rose-200 bg-rose-50/70 p-5 dark:border-rose-900/50 dark:bg-rose-950/20 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h3 class="font-bold text-rose-900 dark:text-rose-200">{{ __('Delete team') }}</h3>
                            <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ __('Permanently delete your team') }}</p>
                        </div>

                        <flux:modal.trigger name="delete-team">
                            <flux:button variant="danger" icon="trash" data-test="delete-team-button">
                                {{ __('Delete team') }}
                            </flux:button>
                        </flux:modal.trigger>
                    </div>
                    <p class="mt-4 border-t border-rose-200 pt-4 text-sm text-rose-700 dark:border-rose-900/50 dark:text-rose-300">
                        {{ __('Warning') }}: {{ __('Please proceed with caution, this cannot be undone.') }}
                    </p>
                </section>
            @endif
        </div>
    </x-pages::settings.layout>

    @if ($this->permissions->canCreateInvitation)
        <livewire:teams.⚡invite-member-modal :team="$teamModel" />
    @endif

    @if ($this->permissions->canDeleteTeam && ! $teamData['is_personal'])
        <livewire:teams.⚡delete-team-modal :team="$teamModel" />
    @endif
</section>

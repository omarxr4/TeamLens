<?php

namespace App\Livewire;

use App\Models\JoinRequest;
use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class DashboardActions extends Component
{
    public string $projectName = '';

    public string $projectDescription = '';

    public string $projectStatus = 'active';

    public string $joinCode = '';

    public function createProject(): void
    {
        $validated = $this->validate([
            'projectName' => ['required', 'string', 'max:255'],
            'projectDescription' => ['nullable', 'string', 'max:1000'],
            'projectStatus' => ['required', 'in:active,planning,completed,archived'],
        ]);

        $project = DB::transaction(function () use ($validated) {
            $project = Project::create([
                'leader_id' => Auth::id(),
                'name' => $validated['projectName'],
                'description' => $validated['projectDescription'] ?: null,
                'status' => $validated['projectStatus'],
                'join_code' => $this->generateJoinCode(),
            ]);

            $project->members()->attach(Auth::id(), [
                'status' => 'active',
                'joined_at' => now(),
                'removed_at' => null,
            ]);

            return $project;
        });

        $this->reset(['projectName', 'projectDescription', 'projectStatus']);
        $this->projectStatus = 'active';
        $this->dispatch('close-modal', name: 'create-project');
        $this->dispatch('project-created');

        session()->flash('status', __('تم إنشاء المشروع ":name".', ['name' => $project->name]));
        session()->flash('createdProject', [
            'name' => $project->name,
            'join_code' => $project->join_code,
        ]);
        $this->redirectRoute('dashboard');
    }

    public function openCreateTeam(): void
    {
        $this->redirectRoute('teams.index');
    }

    public function submitJoinRequest(): void
    {
        $validated = $this->validate([
            'joinCode' => ['required', 'string', 'size:8', 'regex:/^[A-Za-z0-9]+$/'],
        ], [
            'joinCode.size' => __('يجب أن يتكون رمز الانضمام من 8 أحرف وأرقام.'),
            'joinCode.regex' => __('رمز الانضمام لا يقبل إلا الأحرف والأرقام.'),
        ]);

        $code = Str::upper($validated['joinCode']);
        $project = Project::query()
            ->where('join_code', $code)
            ->first();

        if (! $project) {
            $this->addError('joinCode', __('رمز الانضمام غير صحيح.'));

            return;
        }

        $user = Auth::user();
        $isMember = $project->members()
            ->where('users.id', $user->id)
            ->whereNull('project_members.removed_at')
            ->exists();

        if ($isMember) {
            $this->addError('joinCode', __('أنت عضو في هذا المشروع بالفعل.'));

            return;
        }

        $pendingRequest = $project->joinRequests()
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->exists();

        if ($pendingRequest) {
            $this->addError('joinCode', __('طلب انضمامك لهذا المشروع بانتظار المراجعة.'));

            return;
        }

        $project->joinRequests()->create([
            'user_id' => $user->id,
            'status' => 'pending',
            'pending_flag' => true,
        ]);

        $this->reset('joinCode');
        $this->dispatch('close-modal', name: 'join-project');
        session()->flash('status', __('تم إرسال طلب الانضمام إلى قائد المشروع ":name".', ['name' => $project->name]));
        $this->redirectRoute('dashboard');
    }

    public function approveJoinRequest(int $requestId): void
    {
        $this->reviewJoinRequest($requestId, true);
    }

    public function rejectJoinRequest(int $requestId): void
    {
        $this->reviewJoinRequest($requestId, false);
    }

    protected function reviewJoinRequest(int $requestId, bool $approve): void
    {
        $joinRequest = JoinRequest::query()
            ->with('project')
            ->findOrFail($requestId);

        abort_unless(
            $joinRequest->project->leader_id === Auth::id(),
            403,
        );

        abort_unless($joinRequest->status === 'pending', 422);

        DB::transaction(function () use ($joinRequest, $approve) {
            $joinRequest->update([
                'status' => $approve ? 'approved' : 'rejected',
                'pending_flag' => false,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            if ($approve) {
                $joinRequest->project->members()->syncWithoutDetaching([
                    $joinRequest->user_id => [
                        'status' => 'active',
                        'joined_at' => now(),
                        'removed_at' => null,
                    ],
                ]);
            }
        });

        session()->flash(
            'status',
            $approve
                ? __('تمت الموافقة على طلب الانضمام.')
                : __('تم رفض طلب الانضمام.')
        );
    }

    #[Computed]
    public function pendingRequests(): Collection
    {
        return JoinRequest::query()
            ->with(['project:id,name,leader_id', 'user:id,full_name,email'])
            ->where('status', 'pending')
            ->whereHas('project', fn ($query) => $query->where('leader_id', Auth::id()))
            ->latest()
            ->get();
    }

    protected function generateJoinCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (Project::query()->where('join_code', $code)->exists());

        return $code;
    }

    public function render(): View
    {
        return view('livewire.dashboard-actions');
    }
}

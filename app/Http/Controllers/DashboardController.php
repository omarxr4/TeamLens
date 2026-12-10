<?php

namespace App\Http\Controllers;

use App\Models\AnalysisReport;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $currentTeam = $user->currentTeam;

        $projectsQuery = Project::query()
            ->where('leader_id', $user->id)
            ->orWhereHas('members', function ($query) use ($user) {
                $query->where('users.id', $user->id)
                    ->whereNull('project_members.removed_at');
            });

        $projectsCount = (clone $projectsQuery)->distinct()->count('projects.id');
        $recentProjects = (clone $projectsQuery)
            ->distinct()
            ->latest('projects.updated_at')
            ->limit(5)
            ->get([
                'projects.id',
                'projects.leader_id',
                'projects.name',
                'projects.join_code',
                'projects.status',
                'projects.updated_at',
            ]);

        $activeTasksCount = Task::query()
            ->where('assignee_id', $user->id)
            ->whereNull('completed_at')
            ->where('status', '!=', 'completed')
            ->count();

        $completedTasksCount = Task::query()
            ->where('assignee_id', $user->id)
            ->where(function ($query) {
                $query->whereNotNull('completed_at')
                    ->orWhere('status', 'completed');
            })
            ->count();

        $assignedTasksCount = $activeTasksCount + $completedTasksCount;
        $taskCompletionPercent = $assignedTasksCount > 0
            ? (int) round(($completedTasksCount / $assignedTasksCount) * 100)
            : 0;

        $activeProjectsCount = (clone $projectsQuery)
            ->distinct()
            ->where('projects.status', 'active')
            ->count('projects.id');

        $projectIds = (clone $projectsQuery)
            ->distinct()
            ->pluck('projects.id');

        $reportsQuery = AnalysisReport::query()
            ->whereIn('project_id', $projectIds);

        $reportMetrics = [
            'total' => (clone $reportsQuery)->count(),
            'critical' => (clone $reportsQuery)->sum('critical_count'),
            'high' => (clone $reportsQuery)->sum('high_count'),
            'completed' => (clone $reportsQuery)
                ->whereIn('ai_status', ['completed', 'complete', 'success'])
                ->count(),
        ];

        $recentReports = (clone $reportsQuery)
            ->with([
                'project:id,name',
                'analysisRun:id,branch,commit_sha,status',
            ])
            ->latest('created_at')
            ->limit(5)
            ->get([
                'id',
                'analysis_run_id',
                'project_id',
                'ai_status',
                'total_issues',
                'critical_count',
                'high_count',
                'medium_count',
                'low_count',
                'created_at',
            ]);

        return view('dashboard', [
            'projectsCount' => $projectsCount,
            'activeTasksCount' => $activeTasksCount,
            'completedTasksCount' => $completedTasksCount,
            'taskCompletionPercent' => $taskCompletionPercent,
            'activeProjectsCount' => $activeProjectsCount,
            'reportMetrics' => $reportMetrics,
            'recentReports' => $recentReports,
            'teamMembersCount' => $currentTeam?->members()->count() ?? 0,
            'recentProjects' => $recentProjects,
            'currentTeam' => $currentTeam,
        ]);
    }
}

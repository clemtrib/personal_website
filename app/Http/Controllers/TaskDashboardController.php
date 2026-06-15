<?php

namespace App\Http\Controllers;

use App\Models\TaskProject;
use App\Models\Task;
use Inertia\Inertia;

class TaskDashboardController extends Controller
{

    /**
     *
     *
     */
    public function index()
    {
        $userId = auth()->id();
        $taskQuery = fn() => Task::whereHas('project', fn($q) => $q->forUser($userId));

        $stats = [
            'total_projects'   => TaskProject::forUser($userId)->count(),
            'active_projects'  => TaskProject::forUser($userId)->where('status', 'active')->count(),
            'total_tasks'      => $taskQuery()->count(),
            'completed_tasks'  => $taskQuery()->where('status', 'completed')->count(),
            'pending_tasks'    => $taskQuery()->where('status', 'pending')->count(),
            'total_revenue'    => $taskQuery()->where('invoice_generated', true)->sum('total_amount'),
            'pending_payments' => $taskQuery()->where('invoice_generated', false)->sum('total_amount'),
        ];

        $recent_tasks = $taskQuery()->with(['project.customer', 'users'])
            ->latest()
            ->limit(10)
            ->get();

        $upcoming_deadlines = $taskQuery()->with(['project.customer'])
            ->where('due_date', '>=', now())
            ->where('due_date', '<=', now()->addDays(7))
            ->where('status', '!=', 'completed')
            ->orderBy('due_date')
            ->get();


        return Inertia::render('projects_manager/Dashboard', [
            'stats' => $stats,
            'recent_tasks' => $recent_tasks,
            'upcoming_deadlines' => $upcoming_deadlines
        ]);
    }
}

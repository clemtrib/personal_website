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
        $stats = [
            'total_projects' => TaskProject::count(),
            'active_projects' => TaskProject::where('status', 'active')->count(),
            'total_tasks' => Task::count(),
            'completed_tasks' => Task::where('status', 'completed')->count(),
            'pending_tasks' => Task::where('status', 'pending')->count(),
            'total_revenue' => Task::where('invoice_generated', true)->sum('total_amount'),
            'pending_payments' => Task::where('invoice_generated', false)->sum('total_amount'),
        ];

        $recent_tasks = Task::with(['project.customer', 'users'])
            ->latest()
            ->limit(10)
            ->get();

        $upcoming_deadlines = Task::with(['project.customer'])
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

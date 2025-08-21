<?php

namespace App\Http\Controllers;

use App\Models\TaskProject;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TaskController extends Controller
{

    /**
     *
     * @param Request $request
     */
    public function index(Request $request)
    {
        $query = Task::with(['project.customer', 'project.contact', 'users']);

        if ($request->has('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('user_id')) {
            $query->whereHas('users', function ($q) use ($request) {
                $q->where('user_id', $request->user_id);
            });
        }

        return Inertia::render('projects_manager/Tasks', [
            'tasks' => $query->where('invoice_generated', false)->get(),
            'projects' => TaskProject::all(),
            'users' => User::all(),
        ]);
    }

    /**
     *
     * @param Request $request
     */
    public function archives(Request $request)
    {
        $query = Task::with(['project.customer', 'project.contact', 'users']);

        if ($request->has('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        return Inertia::render('projects_manager/TasksArchives', [
            'tasks' => $query->where('invoice_generated', true)->get(),
            'projects' => TaskProject::all(),
            'users' => User::all(),
        ]);
    }

    /**
     *
     * @param Task $task
     */
    public function form(Task $task)
    {
        return Inertia::render('projects_manager/TaskForm', [
            'task' => null,
            'projects' => TaskProject::all(),
            'users' => User::all(),
        ]);
    }

    /**
     *
     *  @param Task $task
     */
    public function view(Task $task)
    {
        return Inertia::render('projects_manager/TaskView', [
            'task' => $task->load(['project.customer', 'project.contact', 'users', 'messages.user']),
        ]);
    }

    /**
     *
     * @param Request $request
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'project_id' => 'required|exists:task_projects,id',
                'name' => 'required|string|max:255',
                'details' => 'nullable|string',
                'estimated_hours' => 'required|numeric|min:0',
                'hourly_rate' => 'required|numeric|min:0',
                'due_date' => 'required|date',
                'user_ids' => 'required|array',
                'user_ids.*' => 'exists:users,id',
                'responsible_user_id' => 'required|exists:users,id'
            ]);
            $task = Task::create($validated);
            // Assigner les utilisateurs
            foreach ($validated['user_ids'] as $userId) {
                $role = $userId == $validated['responsible_user_id'] ? 'responsible' : 'collaborator';
                $task->users()->attach($userId, ['role' => $role]);
            }
            return to_route('task.list')->with('success', 'Tâche créée avec succès');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     *
     * @param Task $task
     */
    public function show(Task $task)
    {
        return Inertia::render('projects_manager/TaskForm', [
            'task' => $task->load(['project.customer', 'project.contact', 'users']),
            'projects' => TaskProject::all(),
            'users' => User::all(),
        ]);
    }

    /**
     *
     * @param Request $request
     * @param Task $task
     */
    public function update(Request $request, Task $task)
    {
        try {
            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'details' => 'nullable|string',
                'estimated_hours' => 'sometimes|numeric|min:0',
                'hourly_rate' => 'sometimes|numeric|min:0',
                'due_date' => 'sometimes|date',
                'invoice_generated' => 'sometimes|boolean',
                'status' => 'sometimes|in:pending,in_progress,completed,cancelled',
                'user_ids' => 'sometimes|array',
                'user_ids.*' => 'exists:users,id',
                'responsible_user_id' => 'sometimes|exists:users,id'
            ]);
            $task->update($validated);
            // Mettre à jour les utilisateurs si fournis
            if (isset($validated['user_ids'])) {
                $task->users()->detach();
                foreach ($validated['user_ids'] as $userId) {
                    $role = isset($validated['responsible_user_id']) &&
                        $userId == $validated['responsible_user_id'] ? 'responsible' : 'collaborator';
                    $task->users()->attach($userId, ['role' => $role]);
                }
            }
            return to_route('task.list')->with('success', 'Tâche modifiée avec succès');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     *
     * @param Task $task
     */
    public function destroy(Task $task)
    {
        try {
            $task->delete();
            return to_route('task.list')->with('success', 'Tâche supprimée avec succès');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     *
     * @param Request $request
     * @param Task $task
     */
    public function updateStatus(Request $request, Task $task)
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:pending,in_progress,completed,cancelled'
            ]);
            $task->update($validated);
            return to_route('task.list')->with('success', 'Status de la tâche modifiée avec succès');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\TaskProject;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TaskController extends Controller
{
    private function authorizeTask(Task $task): void
    {
        abort_if($task->project->customer->user_id !== auth()->id(), 403);
    }

    private function userTaskQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return Task::whereHas('project', fn($q) => $q->forUser(auth()->id()));
    }

    private function userProjects(): \Illuminate\Database\Eloquent\Collection
    {
        return TaskProject::forUser(auth()->id())->get();
    }

    public function index(Request $request)
    {
        $query = $this->userTaskQuery()->with(['project.customer', 'project.contact', 'users']);

        if ($request->has('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('user_id')) {
            $query->whereHas('users', fn($q) => $q->where('user_id', $request->user_id));
        }

        return Inertia::render('projects_manager/Tasks', [
            'tasks' => $query->where('invoice_generated', false)->get(),
            'projects' => $this->userProjects(),
            'users' => User::where('id', auth()->id())->get(),
        ]);
    }

    public function archives(Request $request)
    {
        $query = $this->userTaskQuery()->with(['project.customer', 'project.contact', 'users']);

        if ($request->has('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        return Inertia::render('projects_manager/TasksArchives', [
            'tasks' => $query->where('invoice_generated', true)->get(),
            'projects' => $this->userProjects(),
            'users' => User::where('id', auth()->id())->get(),
        ]);
    }

    public function form()
    {
        return Inertia::render('projects_manager/TaskForm', [
            'task' => null,
            'projects' => TaskProject::with('customer:id,tjm')->forUser(auth()->id())->get(),
            'users' => User::where('id', auth()->id())->get(),
        ]);
    }

    public function view(Task $task)
    {
        $this->authorizeTask($task);

        return Inertia::render('projects_manager/TaskView', [
            'task' => $task->load(['project.customer', 'project.contact', 'users', 'messages.user']),
        ]);
    }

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
                'responsible_user_id' => 'required|exists:users,id',
            ]);

            // Vérifie que le projet appartient à l'utilisateur
            abort_if(
                !TaskProject::where('id', $validated['project_id'])->forUser(auth()->id())->exists(),
                403
            );

            $task = Task::create($validated);
            foreach ($validated['user_ids'] as $userId) {
                $role = $userId == $validated['responsible_user_id'] ? 'responsible' : 'collaborator';
                $task->users()->attach($userId, ['role' => $role]);
            }
            return to_route('task.list')->with('success', __('Tâche créée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function show(Task $task)
    {
        $this->authorizeTask($task);

        $task->load(['project.customer', 'project.contact', 'users']);
        $task->user_ids = $task->users->pluck('id')->toArray();
        $task->responsible_user_id = $task->users->firstWhere('pivot.role', 'responsible')?->id;

        return Inertia::render('projects_manager/TaskForm', [
            'task' => $task,
            'projects' => TaskProject::with('customer:id,tjm')->forUser(auth()->id())->get(),
            'users' => User::where('id', auth()->id())->get(),
        ]);
    }

    public function update(Request $request, Task $task)
    {
        $this->authorizeTask($task);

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
                'responsible_user_id' => 'sometimes|exists:users,id',
            ]);
            $task->update($validated);
            if (isset($validated['user_ids'])) {
                $task->users()->detach();
                foreach ($validated['user_ids'] as $userId) {
                    $role = isset($validated['responsible_user_id']) &&
                        $userId == $validated['responsible_user_id'] ? 'responsible' : 'collaborator';
                    $task->users()->attach($userId, ['role' => $role]);
                }
            }
            return to_route('task.list')->with('success', __('Tâche modifiée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Task $task)
    {
        $this->authorizeTask($task);

        try {
            $task->delete();
            return to_route('task.list')->with('success', __('Tâche supprimée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateStatus(Request $request, Task $task)
    {
        $this->authorizeTask($task);

        try {
            $validated = $request->validate([
                'status' => 'required|in:pending,in_progress,completed,cancelled',
            ]);
            $task->update($validated);
            return to_route('task.list')->with('success', __('Status de la tâche modifiée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Contact;
use App\Models\Task;
use App\Models\TaskProject;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TaskProjectController extends Controller
{

    /**
     *
     * @param Request $request
     */
    public function index(Request $request)
    {
        $query = TaskProject::with(['customer', 'contact', 'tasks']);

        if ($request->has('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        return Inertia::render('projects_manager/Projects', [
            'projects' => $query->get(),
            'customers' => Customer::all(),
            'contacts' => Contact::all(),
        ]);
    }

    /**
     *
     * @param TaskProject $project
     */
    public function form()
    {
        return Inertia::render('projects_manager/ProjectForm', [
            'project' => null,
            'customers' => Customer::all(),
            'contacts' => Contact::all(),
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
                'name' => 'required|string|max:255',
                'contract_number' => 'required|string|unique:task_projects,contract_number',
                'customer_id' => 'required|exists:customers,id',
                'contact_id' => 'required|exists:contacts,id',
                'description' => 'nullable|string',
                'total_budget' => 'nullable|numeric|min:0',
                'status' => 'sometimes|in:active,completed,on_hold,cancelled'
            ]);
            TaskProject::create($validated);
            return to_route('project.list')->with('success', 'Projet créé avec succès');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     *
     * @param TaskProject $project
     */
    public function show(TaskProject $project)
    {
        return Inertia::render('projects_manager/ProjectForm', [
            'project' => $project->load(['customer', 'contact', 'tasks.users']),
            'customers' => Customer::all(),
            'contacts' => Contact::all(),
        ]);
    }

    /**
     *
     * @param Request $request
     * @param TaskProject $project
     */
    public function update(Request $request, TaskProject $project)
    {
        try {
            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'contract_number' => 'sometimes|string|unique:task_projects,contract_number,' . $project->id, // ✅ Nom de table corrigé
                'customer_id' => 'sometimes|exists:customers,id', // ✅ Corrigé
                'contact_id' => 'sometimes|exists:contacts,id',
                'description' => 'nullable|string',
                'total_budget' => 'nullable|numeric|min:0',
                'status' => 'sometimes|in:active,completed,on_hold,cancelled'
            ]);
            $project->update($validated);
            return to_route('project.list')->with('success', 'Projet modifié avec succès');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     *
     * @param TaskProject $project
     */
    public function destroy(TaskProject $project)
    {
        try {
            $project->delete();
            return to_route('project.list')->with('success', 'Projet supprimé avec succès');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     *
     * @param TaskProject $project
     */
    public function stats(TaskProject $project)
    {
        $tasks = $project->tasks;

        return Inertia::render('projects_manager/Project', [
            'project' => [
                'name' => $project->name,
            ],
            'stats' => [
                'total_tasks' => $tasks->count(),
                'completed_tasks' => $tasks->where('status', 'completed')->count(),
                'pending_tasks' => $tasks->where('status', 'pending')->count(),
                'in_progress_tasks' => $tasks->where('status', 'in_progress')->count(),
                'total_hours' => $tasks->sum('estimated_hours'),
                'total_amount' => $tasks->sum('total_amount'),
                'paid_amount' => $tasks->where('invoice_generated', true)->sum('total_amount'),
                'pending_amount' => $tasks->where('invoice_generated', false)->sum('total_amount'),
            ],
        ]);
    }
}

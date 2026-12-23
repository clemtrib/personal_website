<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Contact;
use App\Models\Task;
use App\Models\TaskProject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TaskProjectController extends Controller
{
    private function userCustomers(): \Illuminate\Database\Eloquent\Collection
    {
        return Customer::where('user_id', auth()->id())->get();
    }

    private function authorizeProject(TaskProject $project): void
    {
        abort_if($project->customer->user_id !== auth()->id(), 403);
    }

    public function index(Request $request)
    {
        $query = TaskProject::with(['customer', 'contact', 'tasks'])->forUser(auth()->id());

        if ($request->has('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $customerIds = $this->userCustomers()->pluck('id');

        return Inertia::render('projects_manager/Projects', [
            'projects' => $query->get(),
            'customers' => $this->userCustomers(),
            'contacts' => Contact::whereIn('customer_id', $customerIds)->get(),
        ]);
    }

    public function form()
    {
        $customerIds = $this->userCustomers()->pluck('id');

        return Inertia::render('projects_manager/ProjectForm', [
            'project' => null,
            'customers' => $this->userCustomers(),
            'contacts' => Contact::whereIn('customer_id', $customerIds)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $userCustomerIds = Customer::where('user_id', auth()->id())->pluck('id');

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'contract_number' => [
                'required', 'string',
                Rule::unique('task_projects', 'contract_number')
                    ->whereIn('customer_id', $userCustomerIds),
            ],
            'customer_id'  => 'required|exists:customers,id',
            'contact_id'   => 'required|exists:contacts,id',
            'description'  => 'nullable|string',
            'total_budget' => 'nullable|numeric|min:0',
            'status'       => 'sometimes|in:active,completed,on_hold,cancelled',
        ]);

        abort_if(
            !Customer::where('id', $validated['customer_id'])->where('user_id', auth()->id())->exists(),
            403
        );

        try {
            TaskProject::create($validated);
            return to_route('project.list')->with('success', __('Projet créé avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function show(TaskProject $project)
    {
        $this->authorizeProject($project);

        $customerIds = $this->userCustomers()->pluck('id');

        return Inertia::render('projects_manager/ProjectForm', [
            'project' => $project->load(['customer', 'contact', 'tasks.users']),
            'customers' => $this->userCustomers(),
            'contacts' => Contact::whereIn('customer_id', $customerIds)->get(),
        ]);
    }

    public function update(Request $request, TaskProject $project)
    {
        $this->authorizeProject($project);

        $userCustomerIds = Customer::where('user_id', auth()->id())->pluck('id');

        try {
            $validated = $request->validate([
                'name'            => 'sometimes|string|max:255',
                'contract_number' => [
                    'sometimes', 'string',
                    Rule::unique('task_projects', 'contract_number')
                        ->whereIn('customer_id', $userCustomerIds)
                        ->ignore($project->id),
                ],
                'customer_id'  => 'sometimes|exists:customers,id',
                'contact_id'   => 'sometimes|exists:contacts,id',
                'description'  => 'nullable|string',
                'total_budget' => 'nullable|numeric|min:0',
                'status'       => 'sometimes|in:active,completed,on_hold,cancelled',
            ]);
            $project->update($validated);
            return to_route('project.list')->with('success', __('Projet modifié avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(TaskProject $project)
    {
        $this->authorizeProject($project);

        try {
            $project->delete();
            return to_route('project.list')->with('success', __('Projet supprimé avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function stats(TaskProject $project)
    {
        $this->authorizeProject($project);

        $tasks = $project->tasks;

        return Inertia::render('projects_manager/Project', [
            'project' => ['name' => $project->name],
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

<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Contact;
use App\Models\Contract;
use App\Models\Task;
use App\Models\TaskProject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class TaskProjectController extends Controller
{
    private function userCustomers(): \Illuminate\Database\Eloquent\Collection
    {
        return Customer::where('user_id', auth()->id())->get();
    }

    /** Contrats de service de l'utilisateur proposés pour remplir le numéro de contrat */
    private function userContracts(): array
    {
        return Contract::where('user_id', auth()->id())
            ->ofType(Contract::TYPE_CONTRACT)
            ->orderByDesc('number')
            ->get(['id', 'type', 'number', 'title', 'status', 'customer_id', 'customer'])
            ->map(fn (Contract $c) => [
                'id'            => $c->id,
                'reference'     => $c->reference,
                'title'         => $c->title,
                'status'        => $c->status,
                'customer_id'   => $c->customer_id,
                'customer_name' => (string) data_get($c->customer, 'name', ''),
            ])
            ->all();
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
            'contracts' => $this->userContracts(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateProject($request);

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
            'contracts' => $this->userContracts(),
        ]);
    }

    public function update(Request $request, TaskProject $project)
    {
        $this->authorizeProject($project);

        $validated = $this->validateProject($request, $project);

        try {
            $project->update($validated);
            return to_route('project.list')->with('success', __('Projet modifié avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Validation commune création / modification, scopée à l'utilisateur (client, contact, contrat).
     * Avec un contrat de l'application, son numéro et son client font foi.
     */
    private function validateProject(Request $request, ?TaskProject $project = null): array
    {
        $userCustomerIds = Customer::where('user_id', auth()->id())->pluck('id');
        $required = $project ? 'sometimes' : 'required';

        $validated = $request->validate([
            'name'        => [$required, 'string', 'max:255'],
            'contract_id' => [
                'nullable', 'integer',
                Rule::exists('contracts', 'id')->where('user_id', auth()->id())->where('type', Contract::TYPE_CONTRACT),
            ],
            'contract_number' => [
                Rule::requiredIf(! $request->filled('contract_id') && (! $project || $request->has('contract_number'))), 'nullable', 'string', 'max:255',
            ],
            'customer_id'  => [$required, Rule::in($userCustomerIds->all())],
            'contact_id'   => [$required, Rule::exists('contacts', 'id')->whereIn('customer_id', $userCustomerIds->all())],
            'description'  => 'nullable|string',
            'total_budget' => 'nullable|numeric|min:0',
            'status'       => 'sometimes|in:active,completed,on_hold,cancelled',
        ], [
            'customer_id.in' => __('Client invalide.'),
        ]);

        if (! empty($validated['contract_id'])) {
            $contract = Contract::find($validated['contract_id']);
            $validated['contract_number'] = $contract->reference;
            $validated['customer_id'] = $contract->customer_id ?? $validated['customer_id'] ?? $project?->customer_id;
        } elseif (array_key_exists('contract_id', $validated) || array_key_exists('contract_number', $validated)) {
            $validated['contract_id'] = null;
        }

        // Numéro unique par client de l'utilisateur
        if (isset($validated['contract_number'])) {
            $taken = TaskProject::whereIn('customer_id', $userCustomerIds)
                ->where('contract_number', $validated['contract_number'])
                ->when($project, fn ($q) => $q->whereKeyNot($project->id))
                ->exists();
            if ($taken) {
                throw ValidationException::withMessages(['contract_number' => __('Ce numéro de contrat est déjà utilisé par un autre projet.')]);
            }
        }

        return $validated;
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

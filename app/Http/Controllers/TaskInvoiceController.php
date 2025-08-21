<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\BillDetail;
use App\Models\Customer;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TaskInvoiceController extends Controller
{

    /**
     * Affiche la liste des clients ayant des tâches à facturer
     *
     */
    public function create()
    {
        // Récupère uniquement les entreprises ayant des tâches non facturées
        $customers = Customer::whereHas('taskProjects', function ($projectQuery) {
            $projectQuery->whereHas('tasks', function ($taskQuery) {
                $taskQuery->where('status', 'completed')
                    ->where('invoice_generated', false);
            });
        })->get();

        return inertia('projects_manager/CreateInvoice', [
            'customers' => $customers
        ]);
    }

    /**
     * Récupère les tâches non facturées pour un client
     *
     * @param Request $request
     */
    public function getTasks(Request $request)
    {
        $request->validate(['customer_id' => 'required|exists:customers,id']);

        $tasks = Task::whereHas('project', function ($q) use ($request) {
            $q->where('customer_id', $request->customer_id);
        })
            ->where('status', 'completed')
            ->where('invoice_generated', false)
            ->with('project:id,name')
            ->get();

        // Retourne les tâches sous forme de tableau pour Inertia
        return inertia()->render('projects_manager/CreateInvoice', [
            'selectedCustomerId' => $request->customer_id,
            'tasks' => $tasks,
            'companies' => Customer::whereHas('taskProjects.tasks', function ($q) {
                $q->where('status', 'completed')
                    ->where('invoice_generated', false);
            })->get()
        ]);
    }

    /**
     * Génère la facture PDF
     *
     * @param Request $request
     */
    public function generate(Request $request)
    {


        $request->validate([
            'task_ids' => 'required|array',
            'task_ids.*' => 'exists:tasks,id'
        ]);

        // Générer un hash unique de 16 caractères
        do {
            $hash = Str::random(128);
        } while (Bill::where('hash', $hash)->exists());

        try {

            $tasks = Task::with('project.customer')
                ->whereIn('id', $request->task_ids)
                ->get();

            $customer = $tasks[0]->project()->first()->customer()->first();

            $subtotal = 0;

            $bill = new Bill();
            $bill->customer_id = $customer->id;
            $bill->hash = $hash;
            $bill->start_date = null;
            $bill->end_date = null;
            $bill->provider_name = getenv('BILLING_FULLNAME') ?? '';
            $bill->provider_address_line_1 = getenv('BILLING_ADDRESS_LINE_1') ?? '';
            $bill->provider_address_line_2 = getenv('BILLING_ADDRESS_LINE_2') ?? '';
            $bill->provider_zip_code = getenv('BILLING_ZIP_CODE') ?? '';
            $bill->provider_city = getenv('BILLING_CITY') ?? '';
            $bill->provider_province = getenv('BILLING_PROVINCE') ?? '';
            $bill->provider_country = getenv('BILLING_COUNTRY') ?? '';
            $bill->provider_logo = getenv('BILLING_LOGO') ?? '';
            $bill->provider_phone = getenv('BILLING_PHONE') ?? '';
            $bill->provider_mail = getenv('BILLING_EMAIL') ?? '';
            $bill->provider_website = getenv('BILLING_WEBSITE') ?? '';
            $bill->customer_name = $customer->name;
            $bill->customer_company = $customer->company ?? '';
            $bill->customer_address_line_1 = $customer->address_line_1 ?? '';
            $bill->customer_address_line_2 = $customer->address_line_2 ?? '';
            $bill->customer_zip_code = $customer->zip_code ?? '';
            $bill->customer_city = $customer->city ?? '';
            $bill->customer_province = $customer->province ?? '';
            $bill->customer_country = $customer->country ?? '';
            $bill->subtotal = 0;
            $bill->id_tps = getenv('NO_TPS') ?? null;
            $bill->id_tvq = getenv('NO_TVQ') ?? null;
            $bill->tps = null;
            $bill->tvq = null;
            $bill->total = 0;
            $bill->save();

            foreach ($tasks as $task) {

                $billDetail = new BillDetail();
                $billDetail->bill_id = $bill->id;
                $billDetail->product = sprintf('%s - %s - Forfait', $task->project()->first()->name, $task->name);
                $billDetail->price = $task->hourly_rate;
                $billDetail->quantity = $task->estimated_hours;
                $billDetail->total = $task->total_amount;
                $billDetail->save();

                $subtotal += $billDetail->total;
            }

            $bill->subtotal = $subtotal;
            $bill->tps = $bill->id_tps && $bill->id_tvq ? $bill->subtotal * 0.05 : null;
            $bill->tvq = $bill->id_tps && $bill->id_tvq  ? $bill->subtotal * 0.09975 : null;
            $bill->total = $bill->subtotal + $bill->tps + $bill->tvq;
            $bill->save();

            // Marquer les tâches comme facturées
            Task::whereIn('id', $request->task_ids)->update(['invoice_generated' => true]);

            return to_route('bills')->with('success', 'Facture créée avec succès');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

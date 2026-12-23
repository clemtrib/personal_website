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
    public function create()
    {
        $customers = Customer::where('user_id', auth()->id())
            ->whereHas('taskProjects', function ($projectQuery) {
                $projectQuery->whereHas('tasks', function ($taskQuery) {
                    $taskQuery->where('status', 'completed')
                        ->where('invoice_generated', false);
                });
            })->get();

        return inertia('projects_manager/CreateInvoice', [
            'customers' => $customers,
        ]);
    }

    public function getTasks(Request $request)
    {
        $request->validate(['customer_id' => 'required|exists:customers,id']);

        $customer = Customer::where('id', $request->customer_id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $tasks = Task::whereHas('project', function ($q) use ($request) {
            $q->where('customer_id', $request->customer_id);
        })
            ->where('status', 'completed')
            ->where('invoice_generated', false)
            ->with('project:id,name')
            ->get();

        return inertia()->render('projects_manager/CreateInvoice', [
            'selectedCustomerId' => $request->customer_id,
            'tasks' => $tasks,
            'companies' => Customer::where('user_id', auth()->id())
                ->whereHas('taskProjects.tasks', function ($q) {
                    $q->where('status', 'completed')->where('invoice_generated', false);
                })->get(),
        ]);
    }

    public function generate(Request $request)
    {
        $request->validate([
            'task_ids' => 'required|array',
            'task_ids.*' => 'exists:tasks,id',
        ]);

        do {
            $hash = Str::random(128);
        } while (Bill::where('hash', $hash)->exists());

        try {
            $user = auth()->user();

            $tasks = Task::with('project.customer')
                ->whereIn('id', $request->task_ids)
                ->get();

            $customer = $tasks[0]->project()->first()->customer()->first();

            $bill = new Bill();
            $bill->user_id = $user->id;
            $bill->customer_id = $customer->id;
            $bill->hash = $hash;
            $bill->start_date = null;
            $bill->end_date = null;
            $bill->provider_name = $user->billing_name ?: $user->name;
            $bill->provider_address_line_1 = $user->billing_address_line_1 ?? '';
            $bill->provider_address_line_2 = $user->billing_address_line_2 ?? '';
            $bill->provider_zip_code = $user->billing_zip_code ?? '';
            $bill->provider_city = $user->billing_city ?? '';
            $bill->provider_province = $user->billing_province ?? '';
            $bill->provider_country = $user->billing_country ?? '';
            $bill->provider_logo = $user->billing_logo ?? '';
            $bill->provider_phone = $user->billing_phone ?? '';
            $bill->provider_mail = $user->email;
            $bill->provider_website = $user->billing_website ?? '';
            $bill->customer_name = $customer->name;
            $bill->customer_company = $customer->company ?? '';
            $bill->customer_address_line_1 = $customer->address_line_1 ?? '';
            $bill->customer_address_line_2 = $customer->address_line_2 ?? '';
            $bill->customer_zip_code = $customer->zip_code ?? '';
            $bill->customer_city = $customer->city ?? '';
            $bill->customer_province = $customer->province ?? '';
            $bill->customer_country = $customer->country ?? '';
            $bill->id_tps = $user->no_tps ?: null;
            $bill->id_tvq = $user->no_tvq ?: null;
            $bill->subtotal = 0;
            $bill->tps = null;
            $bill->tvq = null;
            $bill->total = 0;
            $bill->save();

            $subtotal = 0;
            foreach ($tasks as $task) {
                $billDetail = new BillDetail();
                $billDetail->bill_id = $bill->id;
                $billDetail->product = sprintf('%s — %s', $task->project()->first()->name, $task->name);
                $billDetail->price = $task->hourly_rate;
                $billDetail->quantity = $task->estimated_hours;
                $billDetail->total = $task->total_amount;
                $billDetail->save();
                $subtotal += $billDetail->total;
            }

            $bill->subtotal = $subtotal;
            $bill->tps = $bill->id_tps && $bill->id_tvq ? round($subtotal * 0.05, 2) : null;
            $bill->tvq = $bill->id_tps && $bill->id_tvq ? round($subtotal * 0.09975, 2) : null;
            $bill->total = $subtotal + ($bill->tps ?? 0) + ($bill->tvq ?? 0);
            $bill->save();

            Task::whereIn('id', $request->task_ids)->update(['invoice_generated' => true]);

            return to_route('bills')->with('success', __('Facture créée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

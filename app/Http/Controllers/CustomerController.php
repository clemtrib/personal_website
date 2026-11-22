<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Customer;
use App\Models\CustomerRate;
use Illuminate\Http\Request;

class CustomerController extends Controller
{

    const VALIDATION_RULES = [
        'name'                   => 'required|string|max:255',
        'company'                => 'nullable|string|max:255',
        'address_line_1'         => 'nullable|string|max:255',
        'address_line_2'         => 'nullable|string|max:255',
        'zip_code'               => 'nullable|string|max:7',
        'city'                   => 'nullable|string|max:255',
        'province'               => 'nullable|string|max:2',
        'country'                => 'nullable|string|max:2',
        'tjm'                    => 'nullable|decimal:0,2',
        'email'                  => 'nullable|string|max:255',
        'emails_cc'              => 'nullable|string|max:255',
        'auto_reminder'          => 'boolean',
        'communication_language' => 'required|string|in:fr,en',
    ];

    public function index(Request $request)
    {
        $customers = Customer::query()
            ->where('user_id', auth()->id())
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'LIKE', "%{$search}%");
            })
            ->orderBy('name', 'ASC')
            ->paginate(10);

        return Inertia::render('Customers', [
            'customers' => $customers,
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate(self::VALIDATION_RULES);

        $customer = new Customer();
        $customer->user_id = auth()->id();
        $customer->name = $validatedData['name'];
        $customer->company = $validatedData['company'];
        $customer->address_line_1 = $validatedData['address_line_1'];
        $customer->address_line_2 = $validatedData['address_line_2'];
        $customer->zip_code = $validatedData['zip_code'];
        $customer->city = $validatedData['city'];
        $customer->province = $validatedData['province'];
        $customer->country = $validatedData['country'];
        $customer->tjm = $validatedData['tjm'];
        $customer->email = $validatedData['email'];
        $customer->emails_cc = $validatedData['emails_cc'];
        $customer->auto_reminder = $validatedData['auto_reminder'] ?? false;
        $customer->communication_language = $validatedData['communication_language'];

        try {
            $customer->save();

            if (!empty($validatedData['tjm'])) {
                CustomerRate::create([
                    'user_id' => auth()->id(),
                    'customer_id' => $customer->id,
                    'rate' => $validatedData['tjm'],
                    'effective_date' => now()->toDateString(),
                ]);
            }

            return to_route('customers')->with('success', 'Client créé avec succès');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function edit(Customer $customer)
    {
        abort_if($customer->user_id !== auth()->id(), 403);
        return Inertia::render('CustomersForm', [
            'customer'     => $customer->only(['id', 'name', 'company', 'address_line_1', 'address_line_2', 'zip_code', 'city', 'province', 'country', 'tjm', 'email', 'emails_cc', 'auto_reminder', 'communication_language']),
            'rate_history' => $customer->rates()->get(['rate', 'effective_date']),
        ]);
    }

    public function update(Request $request, Customer $customer)
    {
        abort_if($customer->user_id !== auth()->id(), 403);
        $validatedData = $request->validate(self::VALIDATION_RULES);

        $rateChanged = !empty($validatedData['tjm']) && (float) $validatedData['tjm'] !== (float) $customer->tjm;

        try {
            $customer->update($validatedData);

            if ($rateChanged) {
                CustomerRate::create([
                    'user_id' => auth()->id(),
                    'customer_id' => $customer->id,
                    'rate' => $validatedData['tjm'],
                    'effective_date' => now()->toDateString(),
                ]);
            }

            return to_route('customers')->with('success', 'Client modifié avec succès');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Customer $customer)
    {
        abort_if($customer->user_id !== auth()->id(), 403);
        try {
            $customer->delete();
            return to_route('customers')->with('success', 'Client supprimé avec succès');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

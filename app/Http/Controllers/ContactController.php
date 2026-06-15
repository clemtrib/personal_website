<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Contact;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ContactController extends Controller
{
    private function userContacts(): \Illuminate\Database\Eloquent\Builder
    {
        return Contact::whereHas('customer', fn($q) => $q->where('user_id', auth()->id()));
    }

    private function userCustomers(): \Illuminate\Database\Eloquent\Collection
    {
        return Customer::where('user_id', auth()->id())->get();
    }

    private function authorizeContact(Contact $contact): void
    {
        abort_if($contact->customer->user_id !== auth()->id(), 403);
    }

	public function index(Request $request)
	{
		$query = $this->userContacts()->with('customer');
		if ($request->has('customer_id')) {
			$query->where('customer_id', $request->customer_id);
		}
		return Inertia::render('projects_manager/Contacts', [
			'contacts' => $query->get(),
			'customers' => $this->userCustomers(),
		]);
	}

	public function form()
	{
		return Inertia::render('projects_manager/ContactForm', [
			'customers' => $this->userCustomers(),
		]);
	}

	public function store(Request $request)
	{
		try {
			$validated = $request->validate([
				'customer_id' => 'required|exists:customers,id',
				'name' => 'required|string|max:255',
				'email' => 'nullable|email',
				'phone' => 'nullable|string',
				'position' => 'nullable|string'
			]);
            abort_if(
                !Customer::where('id', $validated['customer_id'])->where('user_id', auth()->id())->exists(),
                403
            );
			Contact::create($validated);
			return to_route('contact.list')->with('success', 'Contact créé avec succès');
		} catch (\Exception $e) {
			return back()->with('error', $e->getMessage());
		}
	}

	public function show(Contact $contact)
	{
        $this->authorizeContact($contact);
		return Inertia::render('projects_manager/ContactForm', [
			'contact' => $contact,
			'customers' => $this->userCustomers(),
		]);
	}

	public function update(Request $request, Contact $contact)
	{
		try {
            $this->authorizeContact($contact);
			$validated = $request->validate([
				'customer_id' => 'sometimes|exists:customers,id',
				'name' => 'sometimes|string|max:255',
				'email' => 'nullable|email',
				'phone' => 'nullable|string',
				'position' => 'nullable|string'
			]);
			$contact->update($validated);
			return to_route('contact.list')->with('success', 'Contact modifié avec succès');
		} catch (\Exception $e) {
			return back()->with('error', $e->getMessage());
		}
	}

	public function destroy(Contact $contact)
	{
		try {
            $this->authorizeContact($contact);
			$contact->delete();
			return to_route('contact.list')->with('success', 'Contact supprimé avec succès');
		} catch (\Exception $e) {
			return back()->with('error', $e->getMessage());
		}
	}
}

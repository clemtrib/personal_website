<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Contact;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ContactController extends Controller
{

	/**
	 *
	 * @param Request $request
	 */
	public function index(Request $request)
	{
		$query = Contact::with('customer');
		if ($request->has('customer_id')) {
			$query->where('customer_id', $request->customer_id);
		}
		return Inertia::render('projects_manager/Contacts', [
			'contacts' => $query->get(),
			'customers' => Customer::all(),
		]);
	}

	/**
	 *
	 * @param Contact $contact
	 */
	public function form(Contact $contact)
	{
		return Inertia::render('projects_manager/ContactForm', [
			'customers' => Customer::all(),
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
				'customer_id' => 'required|exists:customers,id',
				'name' => 'required|string|max:255',
				'email' => 'nullable|email',
				'phone' => 'nullable|string',
				'position' => 'nullable|string'
			]);
			Contact::create($validated);
			return to_route('contact.list')->with('success', 'Contact créé avec succès');
		} catch (\Exception $e) {
			return back()->with('error', $e->getMessage());
		}
	}

	/**
	 *
	 * @param Contact $contact
	 */
	public function show(Contact $contact)
	{
		$query = Contact::where('id', $contact->id);
		return Inertia::render('projects_manager/ContactForm', [
			'contact' => $query->first(),
			'customers' => Customer::all(),
		]);
	}

	/**
	 *
	 * @param Request $request
	 * @param Contact $contact
	 */
	public function update(Request $request, Contact $contact)
	{
		try {
			$validated = $request->validate([
				'company_id' => 'sometimes|exists:customers,id',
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

	/**
	 *
	 * @param Contact $contact
	 */
	public function destroy(Contact $contact)
	{
		try {
			$contact->delete();
			return to_route('contact.list')->with('success', 'Contact supprimé avec succès');
		} catch (\Exception $e) {
			return back()->with('error', $e->getMessage());
		}
	}
}

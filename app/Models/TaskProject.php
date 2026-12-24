<?php

namespace App\Models;

use App\Models\Customer;
use App\Models\Contact;
use App\Models\Task;
use Illuminate\Database\Eloquent\Model;

class TaskProject extends Model
{

	protected $fillable = [
		'name',
		'contract_number',
		'contract_id',
		'customer_id',
		'contact_id',
		'description',
		'status',
		'total_budget'
	];

	/** Contrat de l'application dont provient le numéro (facultatif) */
	public function contract()
	{
		return $this->belongsTo(Contract::class);
	}

	public function customer()
	{
		return $this->belongsTo(Customer::class);
	}

	public function contact()
	{
		return $this->belongsTo(Contact::class);
	}

	// ✅ Spécifier explicitement la clé étrangère
	public function tasks()
	{
		return $this->hasMany(Task::class, 'project_id');
	}

	public function getTotalAmountAttribute()
	{
		return $this->tasks()->sum('total_amount');
	}

	public function scopeForUser($query, int $userId)
	{
		return $query->whereHas('customer', fn($q) => $q->where('user_id', $userId));
	}
}

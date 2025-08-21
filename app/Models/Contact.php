<?php

namespace App\Models;

use App\Models\Customer;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{

	protected $fillable = [
		'customer_id',
		'name',
		'email',
		'phone',
		'position'
	];

	public function customer()
	{
		return $this->belongsTo(Customer::class);
	}

	public function projects()
	{
		return $this->hasMany(Project::class);
	}
}

<?php

namespace App\Models;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskMessage extends Model
{
	protected $fillable = [
		'task_id',
		'user_id',
		'content',
	];

	protected $casts = [
		'created_at' => 'datetime',
		'updated_at' => 'datetime',
	];

	// Relations
	public function task(): BelongsTo
	{
		return $this->belongsTo(Task::class);
	}

	public function user(): BelongsTo
	{
		return $this->belongsTo(User::class);
	}

	// Scope pour ordonner par date
	public function scopeLatest($query)
	{
		return $query->orderBy('created_at', 'desc');
	}

	public function scopeOldest($query)
	{
		return $query->orderBy('created_at', 'asc');
	}
}

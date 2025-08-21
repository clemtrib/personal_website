<?php

namespace App\Models;

use App\Models\TaskProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{

    protected $fillable = [
        'project_id',
        'name',
        'details',
        'estimated_hours',
        'hourly_rate',
        'total_amount',
        'due_date',
        'invoice_generated',
        'status'
    ];

    protected $casts = [
        'invoice_generated' => 'boolean',
    ];

    public function project()
    {
        return $this->belongsTo(TaskProject::class, 'project_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'task_users')->withPivot('role')->withTimestamps();
    }

    public function responsibleUsers()
    {
        return $this->users()->wherePivot('role', 'responsible');
    }

    public function collaborators()
    {
        return $this->users()->wherePivot('role', 'collaborator');
    }

    public function messages()
    {
        return $this->hasMany(TaskMessage::class)->latest();
    }

    public function latestMessage()
    {
        return $this->hasOne(TaskMessage::class)->latest();
    }

    // Calcul automatique du montant total
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($task) {
            $task->total_amount = $task->estimated_hours * $task->hourly_rate;
        });
    }
}

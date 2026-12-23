<?php

namespace App\Models;

use App\Models\Contact;
use App\Models\CustomerRate;
use App\Models\TaskProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'company',
        'neq',
        'address_line_1',
        'address_line_2',
        'zip_code',
        'city',
        'province',
        'country',
        'tjm',
        'email',
        'emails_cc',
        'auto_reminder',
        'communication_language',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at'             => 'datetime',
            'updated_at'             => 'datetime',
            'auto_reminder'          => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function contacts()
    {
        return $this->hasMany(Contact::class);
    }

    public function taskProjects()
    {
        return $this->hasMany(TaskProject::class);
    }

    public function rates()
    {
        return $this->hasMany(CustomerRate::class)->orderBy('effective_date', 'DESC')->orderBy('id', 'DESC');
    }

}

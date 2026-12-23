<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Competition extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'publish_count' => 'boolean',
        'publish_list' => 'boolean',
        'deleted_at' => 'datetime',
        'last_registration_at' => 'datetime:Y-m-d',
        'date' => 'datetime:Y-m-d',
        'end_date' => 'datetime:Y-m-d',
        'announced_at' => 'datetime',
        'reminded_of_deadline' => 'datetime:Y-m-d',
    ];

    public function registrations(): HasMany
    {
        return $this->hasMany(CompetitionRegistration::class);
    }

    public function adminTasks(): HasMany
    {
        return $this->hasMany(CompetitionAdminTask::class);
    }

    public function getPublishCountValueAttribute()
    {
        return $this->registrations()->whereStatus(1)->count();
    }

    /**
     * The list shown to every member, so only what the page displays: comments are for the admins.
     */
    public function getPublishListValueAttribute()
    {
        return $this->registrations()->whereStatus(1)->with('user:id,first_name,last_name')->get(['id', 'user_id', 'weight_class', 'events']);
    }

    public function scopeVisible($query)
    {
        return $query->where('show_status', 'show')->orWhere(function ($query) {
            $query->where('show_status', '!=', 'hide')->where(function ($query) {
                $query->where('date', '>=', now()->format('Y-m-d'))->orWhere('date', null);
            });
        });
    }
}

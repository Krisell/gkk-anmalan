<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Each time a member signs in. Not when they come back and are still signed in, which only counts as a visit. */
class Login extends Model
{
    use HasFactory;

    public const PASSWORD = 'PASSWORD';

    public const GOOGLE = 'GOOGLE';

    public const UPDATED_AT = null;

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

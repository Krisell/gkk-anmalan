<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A notification that was sent to a member, so that the app can find out which one was tapped. */
class SentPushMessage extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];
}

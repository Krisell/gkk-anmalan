<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Facts about the club, or an example of a reply, that Claude goes by when it drafts replies to emails. They are only in
 * the database, since the code is public.
 *
 * @property int $id
 * @property string $title
 * @property string $body
 */
class EmailReplyText extends Model
{
    protected $guarded = [];
}

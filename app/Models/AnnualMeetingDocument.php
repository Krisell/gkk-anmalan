<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A document for an annual meeting (handling), uploaded for one of its tasks.
 *
 * @property string $task_key
 */
class AnnualMeetingDocument extends Model
{
    protected $guarded = [];

    /** @return BelongsTo<Document, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}

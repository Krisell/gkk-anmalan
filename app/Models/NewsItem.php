<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class NewsItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /**
     * With only what the members see, the latest first.
     *
     * @param  Builder<NewsItem>  $query
     */
    public function scopeForMembers(Builder $query): void
    {
        $query->select('id', 'title', 'body', 'published_at_date', 'created_at')
            ->orderBy('published_at_date', 'desc')
            ->orderBy('created_at', 'desc');
    }

    /**
     * From the last year. The start page of Insidan shows these, and gets the older ones when the member asks for them.
     *
     * @param  Builder<NewsItem>  $query
     */
    public function scopeRecent(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('published_at_date', '>=', self::oldestRecentDate())
            ->orWhereNull('published_at_date'));
    }

    /** @param  Builder<NewsItem>  $query */
    public function scopeOlder(Builder $query): void
    {
        $query->where('published_at_date', '<', self::oldestRecentDate());
    }

    private static function oldestRecentDate(): string
    {
        return today()->subYear()->toDateString();
    }

    public function emailSends(): MorphMany
    {
        return $this->morphMany(EmailSend::class, 'subject');
    }
}

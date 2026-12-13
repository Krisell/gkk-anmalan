<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * The club's annual meeting (årsmöte) for a year, with the preparations the board has checked off and the formal
 * notice (kallelse) to it.
 *
 * @property int $year
 * @property ?Carbon $date
 * @property ?string $time
 * @property ?string $location
 * @property ?string $documents_location
 * @property ?array<int, string> $matters
 * @property ?Carbon $notice_published_at
 */
class AnnualMeeting extends Model
{
    /** The matters of an annual meeting, in order, as set by the statutes (3 kap 5 §). */
    public const AGENDA = [
        ['title' => 'Fastställande av röstlängd för mötet.'],
        ['title' => 'Val av ordförande och sekreterare för mötet.'],
        ['title' => 'Val av protokolljusterare och rösträknare.'],
        ['title' => 'Fråga om mötet har utlysts på rätt sätt.'],
        ['title' => 'Fastställande av föredragningslista.'],
        ['title' => 'Styrelsens verksamhetsberättelse med årsredovisning/årsbokslut för det senaste verksamhets-/räkenskapsåret.'],
        ['title' => 'Revisorernas berättelse över styrelsens förvaltning under det senaste verksamhets-/räkenskapsåret.'],
        ['title' => 'Fråga om ansvarsfrihet för styrelsen för den tid revisionen avser.'],
        ['title' => 'Fastställande av medlemsavgifter.'],
        ['title' => 'Fastställande av verksamhetsplan samt behandling av ekonomisk plan för kommande verksamhets-/räkenskapsår.'],
        ['title' => 'Behandling av styrelsens förslag och i rätt tid inkomna motioner.'],
        ['title' => 'Val av', 'items' => [
            'föreningens ordförande för en tid av ett år;',
            'halva antalet övriga ledamöter i styrelsen för en tid av två år;',
            'en, eller flera, suppleanter (ersättare) i styrelsen för en tid av ett år;',
            '1 revisor för en tid av ett år. I detta val får inte styrelsens ledamöter delta;',
            '1 revisorssuppleant för en tid av ett år. I detta val får inte styrelsens ledamöter delta;',
            '2 ledamöter i valberedningen för en tid av ett år, av vilka en ska utses till ordförande.',
        ]],
        ['title' => 'Eventuella övriga frågor som anmälts under punkt 5. Beslut i fråga av större ekonomisk eller annan avgörande betydelse för föreningen eller medlemmarna får inte fattas om den inte varit med i kallelsen till mötet.'],
    ];

    private const LANDING_CACHE_KEY = 'annual-meeting.landing';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::LANDING_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::LANDING_CACHE_KEY));
    }

    /**
     * The meeting to show on the landing page: the next one, from when its notice is published until the day it is held.
     * Cached, as the landing page otherwise needs no database and would keep it from scaling to zero.
     *
     * @return ?array{year: int, date: string, when: string, location: string}
     */
    public static function forLandingPage(): ?array
    {
        $meetings = Cache::remember(self::LANDING_CACHE_KEY, now()->addDay(), fn () => static::query()
            ->whereNotNull('notice_published_at')
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            ->get()
            ->map(fn (self $meeting) => [
                'year' => $meeting->year,
                'date' => $meeting->date->format('Y-m-d'),
                'when' => $meeting->when(),
                'location' => $meeting->location,
            ])
            ->all());

        return collect($meetings)->first(fn ($meeting) => $meeting['date'] >= today()->format('Y-m-d'));
    }

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'date' => 'date:Y-m-d',
            'matters' => 'array',
            'notice_published_at' => 'datetime',
        ];
    }

    /** @return HasMany<AnnualMeetingTask, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(AnnualMeetingTask::class);
    }

    /** @return HasMany<AnnualMeetingDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(AnnualMeetingDocument::class)->orderBy('id');
    }

    /** @return BelongsTo<Document, $this> */
    public function noticeDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'notice_document_id');
    }

    /** The date and time, e.g. "lördag 13 februari 2027 kl. 10.00". */
    public function when(): string
    {
        $day = $this->date->locale('sv')->isoFormat('dddd D MMMM YYYY');

        return $this->time ? $day.' kl. '.\str_replace(':', '.', $this->time) : $day;
    }

    /** The page that gathers the meeting's notice and documents. */
    public function pageUrl(): string
    {
        return "/arsmote/{$this->year}";
    }

    public function noticeUrl(): string
    {
        return "/arsmote/{$this->year}/kallelse";
    }

    /** Whether everything the notice has to say is filled in. */
    public function noticeIsComplete(): bool
    {
        return $this->date && filled($this->time) && filled($this->location) && filled($this->documents_location);
    }

    /** The last day for members to hand in motions (3 kap 2 §). */
    public function motionDeadline(): Carbon
    {
        return $this->date->copy()->subWeeks(4);
    }

    /** The last day the documents for the meeting have to be available (3 kap 1 §). */
    public function documentsDeadline(): Carbon
    {
        return $this->date->copy()->subWeek();
    }

    /** The last day to have been granted membership to be allowed to vote (3 kap 4 §). */
    public function membershipDeadline(): Carbon
    {
        return $this->date->copy()->subMonthsNoOverflow(2);
    }

    /**
     * What the admin page needs to show.
     *
     * @return array<string, mixed>
     */
    public function present(): array
    {
        $this->load(['tasks.completedBy', 'noticeDocument', 'documents.document']);

        return [
            'year' => $this->year,
            'date' => $this->date?->format('Y-m-d'),
            'tasks' => $this->tasks->map(fn (AnnualMeetingTask $task) => [
                'key' => $task->key,
                'completed_by' => $task->completedBy ? "{$task->completedBy->first_name} {$task->completedBy->last_name}" : null,
                'completed_at' => $task->created_at->toIso8601String(),
            ])->values()->all(),
            'documents' => $this->documents->map(fn (AnnualMeetingDocument $document) => [
                'id' => $document->id,
                'task_key' => $document->task_key,
                'name' => $document->document?->name,
                'url' => $document->document?->url,
            ])->values()->all(),
            'page_url' => url($this->pageUrl()),
            'minutes_id' => MeetingMinutes::where('kind', MeetingMinutes::ANNUAL)->where('year', $this->year)->value('id'),
            'notice' => [
                'time' => $this->time,
                'location' => $this->location,
                'documents_location' => $this->documents_location,
                'matters' => $this->matters ?? [],
                'complete' => $this->noticeIsComplete(),
                'published_at' => $this->notice_published_at?->format('Y-m-d'),
                'document_folder_id' => $this->noticeDocument?->document_folder_id,
                'url' => url($this->noticeUrl()),
            ],
        ];
    }
}

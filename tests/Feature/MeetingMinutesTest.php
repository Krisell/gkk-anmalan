<?php

use App\AnnualMeetingMinutesTemplate;
use App\Models\AnnualMeeting;
use App\Models\Document;
use App\Models\DocumentFolder;
use App\Models\MeetingMinutes;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;

function minutesPayload(array $overrides = []): array
{
    return [
        'meeting_type' => 'Styrelsemöte',
        'year' => 2026,
        'number' => 7,
        'date' => '2026-09-20',
        'start_time' => '17:00',
        'end_time' => '18:15',
        'location' => 'Discord (distans)',
        'chair' => 'Carl Öberg',
        'secretary' => 'Martin Sandström Krisell',
        'adjuster' => 'Philip Waagiström',
        'attendees' => [
            ['name' => 'Carl Öberg', 'present' => true],
            ['name' => 'Martin Sandström Krisell', 'present' => true],
            ['name' => 'Philip Waagiström', 'present' => true],
            ['name' => 'Ida Anemyr', 'present' => false],
        ],
        'items' => [
            ['title' => 'Serie 3 - utvärdering', 'body' => '<div>Det gick <strong>bra</strong>.</div>'],
            ['title' => 'Julfest', 'body' => '<div>En budget godkändes.</div>'],
        ],
        'other_business' => '',
        'next_meeting_at' => '2026-10-17T10:00',
        'next_meeting_location' => 'Majorna',
        'next_meeting_note' => 'Styrelsedag',
        ...$overrides,
    ];
}

test('only admins can reach the minutes', function () {
    login();

    $this->get('/admin/minutes')->assertStatus(401);
    $this->get('/admin/minutes/new')->assertStatus(401);
    $this->post('/admin/minutes', minutesPayload())->assertStatus(401);

    expect(MeetingMinutes::count())->toBe(0);
});

test('an admin can create minutes', function () {
    $admin = loginAdmin();

    $this->post('/admin/minutes', minutesPayload())->assertStatus(201);

    $minutes = MeetingMinutes::sole();
    expect($minutes->number)->toBe(7)
        ->and($minutes->created_by)->toBe($admin->id)
        ->and($minutes->items)->toHaveCount(2)
        ->and($minutes->absentNames())->toBe(['Ida Anemyr']);
});

test('an admin can update and delete minutes', function () {
    loginAdmin();
    $this->post('/admin/minutes', minutesPayload());
    $minutes = MeetingMinutes::sole();

    $this->put("/admin/minutes/{$minutes->id}", minutesPayload(['items' => []]))->assertOk();
    expect($minutes->fresh()->items)->toBe([]);

    $this->delete("/admin/minutes/{$minutes->id}")->assertOk();
    expect(MeetingMinutes::count())->toBe(0);
});

test('items need a title', function () {
    loginAdmin();

    $this->postJson('/admin/minutes', minutesPayload(['items' => [['title' => '', 'body' => 'x']]]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('items.0.title');
});

test('the printed minutes number the standard items before and after the meetings own items', function () {
    loginAdmin();
    $this->post('/admin/minutes', minutesPayload());
    $minutes = MeetingMinutes::sole();

    $this->get("/admin/minutes/{$minutes->id}/print")
        ->assertOk()
        ->assertSeeInOrder([
            'Styrelsemöte 7, verksamhetsåret 2026',
            'Datum: 2026-09-20',
            'Tid: 17.00–18.15',
            'Plats: Discord (distans)',
            'Närvarande: Carl Öberg, Martin Sandström Krisell, Philip Waagiström',
            'Frånvarande: Ida Anemyr',
            '1. Mötets öppnande',
            'Mötesordförande Carl Öberg öppnar mötet.',
            '2. Sekreterare och protokolljusterare',
            'Martin Sandström Krisell väljs till sekreterare och Philip Waagiström till protokolljusterare.',
            '3. Godkännande av föregående mötesprotokoll',
            '4. Fastställande av dagordning',
            '5. Serie 3 - utvärdering',
            'Det gick <strong>bra</strong>.',
            '6. Julfest',
            '7. Övrigt',
            'Inga övriga frågor.',
            '8. Nästa möte',
            'Styrelsedag, Lördag 17 oktober 2026 kl. 10.00, Majorna.',
        ], false);
});

test('new minutes pick up where the latest meeting left off', function () {
    loginAdmin();
    $this->post('/admin/minutes', minutesPayload());

    $draft = MeetingMinutes::draftFromLatest();

    expect($draft->number)->toBe(8)
        ->and($draft->year)->toBe(2026)
        ->and($draft->date->format('Y-m-d'))->toBe('2026-10-17')
        ->and($draft->start_time)->toBe('10:00')
        ->and($draft->location)->toBe('Majorna')
        ->and($draft->chair)->toBe('Carl Öberg')
        ->and($draft->adjuster)->toBeNull()
        ->and(collect($draft->attendees)->every(fn ($attendee) => $attendee['present']))->toBeTrue()
        ->and(collect($draft->attendees)->pluck('name')->all())->toContain('Ida Anemyr');

    $this->get('/admin/minutes/new')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/MinutesEditor'));
});

test('numbering starts over in a new year', function () {
    loginAdmin();
    $this->post('/admin/minutes', minutesPayload(['next_meeting_at' => '2027-01-10T17:00']));

    $draft = MeetingMinutes::draftFromLatest();

    expect($draft->year)->toBe(2027)->and($draft->number)->toBe(1)
        ->and(MeetingMinutes::nextNumbers())->toBe([2026 => 8]);
});

test('new minutes can be a copy of earlier minutes', function () {
    loginAdmin();
    $this->post('/admin/minutes', minutesPayload(['number' => 6, 'date' => '2026-08-20', 'other_business' => '<div>Fika</div>']));
    $this->post('/admin/minutes', minutesPayload(['items' => [], 'attendees' => []]));
    $original = MeetingMinutes::where('number', 6)->sole();

    $copy = MeetingMinutes::draftFromLatest($original);

    expect($copy->exists)->toBeFalse()
        ->and($copy->number)->toBe(8)
        ->and($copy->date->format('Y-m-d'))->toBe('2026-10-17')
        ->and($copy->items)->toBe($original->items)
        ->and($copy->other_business)->toBe('<div>Fika</div>')
        ->and($copy->adjuster)->toBe('Philip Waagiström')
        ->and(collect($copy->attendees)->pluck('name')->all())->toContain('Ida Anemyr')
        ->and(collect($copy->attendees)->every(fn ($attendee) => $attendee['present']))->toBeTrue();

    $this->get("/admin/minutes/new?copy={$original->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('copiedFrom', 'Styrelsemöte 6, verksamhetsåret 2026'));
    $this->get('/admin/minutes/new?copy=999')->assertNotFound();
});

test('attendees can be picked from active members', function () {
    loginAdmin();
    User::factory()->create(['first_name' => 'Aktiv', 'last_name' => 'Medlem']);
    User::factory()->inactivated()->create(['first_name' => 'Gammal', 'last_name' => 'Medlem']);

    $this->get('/admin/minutes/new')
        ->assertOk()
        ->assertSee('Aktiv Medlem')
        ->assertDontSee('Gammal Medlem');
});

function savedMinutes(array $overrides = []): MeetingMinutes
{
    return MeetingMinutes::create([...minutesPayload(), ...$overrides]);
}

function reviewUrl(MeetingMinutes $minutes, string $route = 'minutes.review'): string
{
    return URL::temporarySignedRoute($route, now()->addHour(), ['minutes' => $minutes->id]);
}

test('minutes can be sent to the adjuster, who approves them through a signed link', function () {
    loginAdmin();
    $minutes = savedMinutes();

    $this->postJson("/admin/minutes/{$minutes->id}/review")
        ->assertOk()
        ->assertJsonPath('status', 'review')
        ->assertJson(fn ($json) => $json->has('reviews', 1)->where('reviews.0.url', fn ($url) => \str_contains($url, 'signature='))->etc());

    Auth::logout();

    $this->get("/minutes/{$minutes->id}/review")->assertForbidden();
    $this->get(reviewUrl($minutes))->assertOk()->assertSee('Justera protokollet')->assertSee('<meta name="robots" content="noindex">', false);

    $this->post(reviewUrl($minutes, 'minutes.review.approve'))->assertRedirect();

    $minutes->refresh();
    expect($minutes->status())->toBe('approved')
        ->and($minutes->approved_by_name)->toBe('Philip Waagiström');

    $this->get(reviewUrl($minutes))->assertSee('Protokollet är justerat')
        ->assertSee('Justerat '.now()->format('Y-m-d').' av Philip Waagiström');
});

test('the adjuster can ask for changes, and the minutes can be sent again', function () {
    loginAdmin();
    $minutes = savedMinutes(['review_requested_at' => now()]);

    $this->post(reviewUrl($minutes, 'minutes.review.changes'), ['comment' => 'Stavfel i punkt 5'])->assertRedirect();
    expect($minutes->fresh()->status())->toBe('changes_requested');

    $this->get("/admin/minutes/{$minutes->id}")->assertOk();
    $this->postJson("/admin/minutes/{$minutes->id}/review")->assertJsonPath('status', 'review')->assertJsonPath('review_comment', null);
});

test('minutes cannot be sent for review without an adjuster', function () {
    loginAdmin();
    $minutes = savedMinutes(['adjuster' => null]);

    $this->postJson("/admin/minutes/{$minutes->id}/review")->assertStatus(422);
});

test('a link cannot approve minutes that are not waiting for review', function () {
    $minutes = savedMinutes();

    $this->post(reviewUrl($minutes, 'minutes.review.approve'))->assertStatus(409);
    expect($minutes->fresh()->approved_at)->toBeNull();
});

test('approved minutes are locked until reopened', function () {
    loginAdmin();
    $minutes = savedMinutes(['review_requested_at' => now(), 'approved_at' => now(), 'approved_by_name' => 'Philip Waagiström']);

    $this->putJson("/admin/minutes/{$minutes->id}", minutesPayload(['items' => []]))->assertStatus(409);

    $this->postJson("/admin/minutes/{$minutes->id}/reopen")->assertJsonPath('status', 'draft');
    $this->putJson("/admin/minutes/{$minutes->id}", minutesPayload(['items' => []]))->assertOk();
});

test('approved minutes can be published to a document folder for members and unpublished again', function () {
    loginAdmin();
    $folder = DocumentFolder::factory()->create(['name' => 'Styrelseprotokoll', 'only_administrators' => false]);
    $minutes = savedMinutes(['review_requested_at' => now(), 'approved_at' => now(), 'approved_by_name' => 'Philip Waagiström']);

    $this->postJson("/admin/minutes/{$minutes->id}/publish", ['document_folder_id' => $folder->id, 'name' => 'Styrelsemöte 7, 2026'])
        ->assertOk()
        ->assertJsonPath('status', 'published')
        ->assertJsonPath('document_folder_id', $folder->id);

    $document = Document::sole();
    expect($document->url)->toBe("/member-documents/minutes/{$minutes->id}")
        ->and($document->name)->toBe('Styrelsemöte 7, 2026');

    login();
    $this->get($document->url)->assertOk()->assertSee('Styrelsemöte 7, verksamhetsåret 2026')->assertSee('Julfest');

    loginAdmin();
    $this->postJson("/admin/minutes/{$minutes->id}/reopen")->assertStatus(409);
    $this->deleteJson("/admin/minutes/{$minutes->id}/publish")->assertJsonPath('status', 'approved');
    expect(Document::count())->toBe(0);

    login();
    $this->get("/member-documents/minutes/{$minutes->id}")->assertNotFound();
});

test('only approved minutes can be published', function () {
    loginAdmin();
    $folder = DocumentFolder::factory()->create();
    $minutes = savedMinutes(['review_requested_at' => now()]);

    $this->postJson("/admin/minutes/{$minutes->id}/publish", ['document_folder_id' => $folder->id, 'name' => 'x'])->assertStatus(409);
    expect(Document::count())->toBe(0);
});

test('minutes published to an admin only folder are hidden from members', function () {
    $folder = DocumentFolder::factory()->create(['only_administrators' => true]);
    $minutes = savedMinutes(['approved_at' => now(), 'published_at' => now()]);
    $document = Document::create(['name' => 'x', 'url' => $minutes->publishedUrl(), 'document_folder_id' => $folder->id]);
    $minutes->update(['document_id' => $document->id]);

    login();
    $this->get($minutes->publishedUrl())->assertNotFound();

    loginAdmin();
    $this->get($minutes->publishedUrl())->assertOk();
});

describe('saving the same minutes from two places', function () {
    test('a save based on an older version is stopped, and says who saved', function () {
        $first = User::factory()->create(['role' => 'admin', 'first_name' => 'Carl', 'last_name' => 'Öberg']);
        $minutes = savedMinutes();
        $url = "/admin/minutes/{$minutes->id}";

        login($first);
        $this->putJson($url, minutesPayload(['location' => 'Carls plats', 'version' => 1]))->assertOk()->assertJsonPath('version', 2);

        loginAdmin();
        $this->putJson($url, minutesPayload(['location' => 'Min plats', 'version' => 1]))
            ->assertConflict()
            ->assertJsonPath('version', 2)
            ->assertJsonPath('updated_by', 'Carl Öberg');
        expect($minutes->fresh()->location)->toBe('Carls plats');

        // Choosing to overwrite is to save again with the version that was reported.
        $this->putJson($url, minutesPayload(['location' => 'Min plats', 'version' => 2]))->assertOk()->assertJsonPath('version', 3);
        expect($minutes->fresh()->location)->toBe('Min plats');
    });

    test('a save without changes keeps the version', function () {
        loginAdmin();
        $id = $this->postJson('/admin/minutes', minutesPayload(['actions' => []]))->json('id');

        $this->putJson("/admin/minutes/{$id}", minutesPayload(['actions' => [], 'version' => 1]))->assertOk()->assertJsonPath('version', 1);
    });
});

describe('actions', function () {
    $action = fn (array $attributes = []) => ['text' => 'Boka lokal', 'responsible' => 'Ida Anemyr', 'due' => '2026-10-01', 'done' => false, 'from' => null, ...$attributes];

    test('open actions follow along to the next board meeting, with where they came from', function () use ($action) {
        savedMinutes(['actions' => [$action(), $action(['text' => 'Köp magnesium', 'done' => true]), $action(['text' => 'Äldre', 'from' => 'Styrelsemöte 5, 2026'])]]);

        expect(collect(MeetingMinutes::draftFromLatest()->actions)->pluck('from', 'text')->all())
            ->toBe(['Boka lokal' => 'Styrelsemöte 7, 2026', 'Äldre' => 'Styrelsemöte 5, 2026']);
    });

    test('are saved and printed with the minutes', function () use ($action) {
        loginAdmin();
        $id = $this->postJson('/admin/minutes', minutesPayload(['actions' => [$action()]]))->assertCreated()->json('id');

        $this->get("/admin/minutes/{$id}/print")->assertSeeInOrder(['Åtgärdslista', 'Boka lokal', 'Ida Anemyr', '2026-10-01', 'Pågår']);
        $this->postJson('/admin/minutes', minutesPayload(['actions' => [$action(['text' => ''])]]))->assertJsonValidationErrors('actions.0.text');
    });
});

describe('the annual meeting', function () {
    function annualMinutes(array $overrides = []): MeetingMinutes
    {
        $meeting = AnnualMeeting::firstOrCreate(['year' => 2027], ['date' => '2027-02-13', 'time' => '10:00', 'location' => 'Majorna', 'matters' => ['Ny <stadga>']]);
        $minutes = AnnualMeetingMinutesTemplate::for($meeting);
        $minutes->fill(['chair' => 'Anna A', 'secretary' => 'Bo B', 'adjuster' => 'Cia C', 'second_adjuster' => 'Dan D', 'vote_counters' => 'Eva E', 'voter_count' => 25, ...$overrides])->save();

        return $minutes;
    }

    test('has minutes with the items of the statutes', function () {
        loginAdmin();
        $minutes = annualMinutes();

        $this->get("/admin/minutes/{$minutes->id}/print")
            ->assertOk()
            ->assertSeeInOrder([
                'Årsmöte 2027',
                '1. Fastställande av röstlängd', '25 röstberättigade',
                '2. Val av ordförande', 'Anna A valdes till mötesordförande och Bo B till sekreterare',
                '3. Val av protokolljusterare och rösträknare', 'Cia C och Dan D', 'Eva E',
                '4. Fråga om mötet har utlysts på rätt sätt',
                '8. Fråga om ansvarsfrihet',
                '11. Behandling av styrelsens förslag', 'Ny &lt;stadga&gt;',
                '12. Val', 'Revisorssuppleant',
                '13. Övriga frågor',
                '14. Mötets avslutande',
            ], false)
            ->assertDontSee('Nästa möte')
            ->assertDontSee('Frånvarande');
    });

    test('opens the minutes that exist rather than starting new ones', function () {
        loginAdmin();
        $this->get('/admin/minutes/new?annual=2027')->assertNotFound();

        AnnualMeeting::create(['year' => 2027, 'date' => '2027-02-13']);
        $this->get('/admin/minutes/new?annual=2027')->assertOk();

        $minutes = annualMinutes();
        $this->get('/admin/minutes/new?annual=2027')->assertRedirect("/admin/minutes/{$minutes->id}");
        $this->get("/admin/minutes/new?copy={$minutes->id}")->assertNotFound();
    });

    test('does not affect the board meetings that follow', function () {
        savedMinutes(['year' => 2027, 'number' => 3, 'date' => '2027-01-24', 'chair' => 'Carl Öberg', 'next_meeting_at' => null]);
        annualMinutes();

        expect(MeetingMinutes::draftFromLatest()->chair)->toBe('Carl Öberg')
            ->and(MeetingMinutes::nextNumberFor(2027))->toBe(4)
            ->and(MeetingMinutes::nextNumbers())->toBe([2027 => 4]);
    });

    test('needs both adjusters to approve', function () {
        loginAdmin();
        $minutes = annualMinutes(['second_adjuster' => null]);
        $this->postJson("/admin/minutes/{$minutes->id}/review")->assertUnprocessable();
        $minutes->update(['second_adjuster' => 'Cia C']);
        $this->postJson("/admin/minutes/{$minutes->id}/review")->assertUnprocessable();
        $minutes->update(['second_adjuster' => 'Dan D']);

        $reviews = $this->postJson("/admin/minutes/{$minutes->id}/review")->assertOk()->assertJsonCount(2, 'reviews')->json('reviews');
        Auth::logout();

        $approve = fn (int $adjuster) => $this->post($minutes->signedReviewUrl('minutes.review.approve', $adjuster, now()->addHour()));
        $this->get($reviews[1]['url'])->assertOk()->assertSee('Hej Dan D!');
        // Which adjuster it is can't be changed in the link.
        $this->get(\str_replace('adjuster=2', 'adjuster=1', $reviews[1]['url']))->assertForbidden();

        $approve(2)->assertRedirect();
        expect($minutes->fresh()->status())->toBe('review');
        $this->get($reviews[1]['url'])->assertSee('Du har justerat protokollet');
        $this->get($reviews[0]['url'])->assertSee('Hej Cia C!')->assertSee('Något behöver ändras');

        $approve(1)->assertRedirect();
        expect($minutes->fresh())->status()->toBe('approved')->approved_by_name->toBe('Cia C och Dan D');
    });

    test('an approval no longer counts when the text has changed', function () {
        loginAdmin();
        $minutes = annualMinutes(['review_requested_at' => now()]);
        $minutes->approve(1);

        $payload = fn (string $location) => [...minutesPayload(), ...$minutes->fresh()->only(['kind', 'items', 'adjuster', 'second_adjuster']), 'location' => $location];
        $this->putJson("/admin/minutes/{$minutes->id}", $payload('Ny plats'))->assertOk();
        expect($minutes->fresh()->approvals)->toBeNull();

        $minutes->fresh()->approve(2);
        expect($minutes->fresh()->status())->toBe('review');
    });
});

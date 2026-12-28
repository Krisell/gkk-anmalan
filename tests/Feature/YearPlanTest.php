<?php

use App\Models\ActivityLog;
use App\Models\AnnualMeeting;
use App\Models\Competition;
use App\Models\Event;
use App\Models\User;
use App\Models\YearPlanDate;
use App\Models\YearPlanItem;
use App\Models\YearPlanStatus;
use App\Services\YearPlan;
use Inertia\Testing\AssertableInertia;

function yearPlanItem(array $attributes = []): YearPlanItem
{
    return YearPlanItem::create([...yearPlanPayload(), ...$attributes]);
}

function yearPlanPayload(array $attributes = []): array
{
    return [
        'title' => 'Klubbmästerskap',
        'category' => 'competition',
        'description' => null,
        'starts_on' => '2027-03-01',
        'ends_on' => '2027-04-30',
        'repeats_yearly' => true,
        'approximate' => true,
        'important' => false,
        ...$attributes,
    ];
}

test('the page shows the items with their decided dates', function () {
    loginAdmin();
    yearPlanItem()->dates()->create(['year' => 2027, 'starts_on' => '2027-03-13', 'ends_on' => '2027-03-14']);

    $this->get('/admin/year-plan')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Admin/YearPlan')
        ->where('initialItems.0.title', 'Klubbmästerskap')
        ->where('initialItems.0.starts_on', '2027-03-01')
        ->where('initialItems.0.dates', [['year' => 2027, 'starts_on' => '2027-03-13', 'ends_on' => '2027-03-14']]));
});

test('an admin can add, change and remove an item', function () {
    loginAdmin();

    $this->postJson('/admin/year-plan', yearPlanPayload())->assertOk()->assertJsonPath('0.title', 'Klubbmästerskap');
    $item = YearPlanItem::sole();

    $this->putJson("/admin/year-plan/{$item->id}", yearPlanPayload(['title' => 'KM']))->assertOk()->assertJsonPath('0.title', 'KM');

    $this->deleteJson("/admin/year-plan/{$item->id}")->assertOk()->assertExactJson([]);
    expect(YearPlanItem::count())->toBe(0);
});

test('the date for a year can be decided, changed and removed', function () {
    loginAdmin();
    $url = '/admin/year-plan/'.yearPlanItem()->id.'/dates/2027';

    $this->putJson($url, ['starts_on' => '2027-03-13', 'ends_on' => '2027-03-13'])->assertOk();
    $this->putJson($url, ['starts_on' => '2027-03-20', 'ends_on' => '2027-03-21'])
        ->assertOk()
        ->assertJsonPath('0.dates', [['year' => 2027, 'starts_on' => '2027-03-20', 'ends_on' => '2027-03-21']]);

    $this->deleteJson($url)->assertOk()->assertJsonPath('0.dates', []);
});

test('a decided date has to be in its year', function () {
    loginAdmin();
    $item = yearPlanItem();

    $this->putJson("/admin/year-plan/{$item->id}/dates/2027", ['starts_on' => '2028-01-10', 'ends_on' => '2028-01-10'])
        ->assertJsonValidationErrors('starts_on');

    // From December to January, so the date for 2027 can be in January 2028.
    $item->update(['starts_on' => '2027-12-01', 'ends_on' => '2028-01-31']);
    $this->putJson("/admin/year-plan/{$item->id}/dates/2027", ['starts_on' => '2028-01-10', 'ends_on' => '2028-01-10'])
        ->assertOk();
});

test('an item for a single year has no dates of its own per year', function () {
    loginAdmin();
    $item = yearPlanItem();
    $item->dates()->create(['year' => 2027, 'starts_on' => '2027-03-13', 'ends_on' => '2027-03-13']);

    $this->putJson("/admin/year-plan/{$item->id}", yearPlanPayload(['repeats_yearly' => false]))->assertOk();
    expect(YearPlanDate::count())->toBe(0);

    $this->putJson("/admin/year-plan/{$item->id}/dates/2027", ['starts_on' => '2027-03-13', 'ends_on' => '2027-03-13'])
        ->assertStatus(422);
});

test('an item needs a title, a known category and dates in order', function (array $attributes, string $field) {
    loginAdmin();

    $this->postJson('/admin/year-plan', yearPlanPayload($attributes))->assertJsonValidationErrors($field);
    expect(YearPlanItem::count())->toBe(0);
})->with([
    [['title' => ''], 'title'],
    [['category' => 'party'], 'category'],
    [['starts_on' => null], 'starts_on'],
    [['ends_on' => '2027-02-01'], 'ends_on'],
    [['ends_on' => '2028-03-01'], 'ends_on'],
]);

test('only admins can see and change the plan', function () {
    login();
    $item = yearPlanItem();

    $this->get('/admin/year-plan')->assertStatus(401);
    $this->post('/admin/year-plan', yearPlanPayload())->assertStatus(401);
    $this->delete("/admin/year-plan/{$item->id}")->assertStatus(401);

    expect(YearPlanItem::count())->toBe(1);
});

test('competitions, events and annual meetings with a date are included', function () {
    loginAdmin();
    $competition = Competition::factory()->create([
        'name' => 'DM', 'date' => '2027-10-02', 'end_date' => '2027-10-03', 'time' => '10.00', 'location' => 'Göteborg',
    ]);
    $event = Event::factory()->create(['name' => 'Funktionär på DM', 'date' => '2027-10-02']);
    AnnualMeeting::create(['year' => 2027, 'date' => '2027-02-13']);

    $this->get('/admin/year-plan')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('initialItems', 3)
        ->where('initialItems.0', [
            'id' => "competition-{$competition->id}",
            'source' => 'competition',
            'title' => 'DM',
            'category' => 'competition',
            'description' => '10.00, Göteborg',
            'url' => "/admin/competitions/{$competition->id}",
            'starts_on' => '2027-10-02',
            'ends_on' => '2027-10-03',
            'repeats_yearly' => false,
            'approximate' => false,
            'dates' => [],
            'important' => false,
            'done' => [],
        ])
        ->where('initialItems.1.url', "/admin/events/{$event->id}")
        ->where('initialItems.1.ends_on', '2027-10-02')
        ->where('initialItems.2.title', 'Årsmöte')
        ->where('initialItems.2.starts_on', '2027-02-13'));
});

test('those without a date, or that are deleted, are left out', function () {
    loginAdmin();
    Competition::factory()->create(['date' => null]);
    Competition::factory()->create()->delete();
    Event::factory()->create(['date' => null]);
    AnnualMeeting::create(['year' => 2027]);

    $this->get('/admin/year-plan')->assertInertia(fn (AssertableInertia $page) => $page->has('initialItems', 0));
});

test('an event for the annual meeting is not shown beside the meeting itself', function () {
    AnnualMeeting::create(['year' => 2027, 'date' => '2027-02-13']);
    Event::factory()->create(['name' => 'Årsmöte', 'date' => '2027-02-13']);
    Event::factory()->create(['name' => 'Årsmöte 2028', 'date' => '2028-02-12']);
    Event::factory()->create(['name' => 'Städdag', 'date' => '2027-02-13']);

    expect(collect(YearPlan::items())->map(fn ($item) => "{$item['source']}: {$item['title']}")->all())->toEqualCanonicalizing([
        'annual-meeting: Årsmöte',
        'event: Årsmöte 2028',
        'event: Städdag',
    ]);
});

test('an end date before the start is ignored', function () {
    loginAdmin();
    Competition::factory()->create(['date' => '2027-10-02', 'end_date' => '2026-10-03']);

    $this->get('/admin/year-plan')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('initialItems.0.ends_on', '2027-10-02'));
});

test('what comes from elsewhere is still there after a change', function () {
    loginAdmin();
    Competition::factory()->create(['name' => 'DM']);

    $this->postJson('/admin/year-plan', yearPlanPayload())->assertOk()->assertJsonCount(2)->assertJsonPath('1.title', 'DM');
});

describe('the import command', function () {
    test('fills in the plan, by default with approximate items for every year', function () {
        $json = \json_encode([
            ['title' => 'Sommarfest', 'category' => 'members', 'starts_on' => '2027-06-01', 'ends_on' => '2027-06-30'],
            [
                'title' => 'Prova på', 'category' => 'competition', 'starts_on' => '2027-02-21', 'ends_on' => '2027-02-28',
                'dates' => [['year' => 2027, 'starts_on' => '2027-02-27']],
            ],
        ]);

        $this->artisan('gkk:import-year-plan', ['source' => $json])->assertSuccessful();

        expect(YearPlanItem::firstWhere('title', 'Sommarfest'))->repeats_yearly->toBeTrue()->approximate->toBeTrue();
        expect(YearPlanDate::sole())->year->toBe(2027)->ends_on->toDateString()->toBe('2027-02-27');
    });

    test('keeps an existing plan unless told to replace it', function () {
        $old = yearPlanItem();
        $json = \json_encode([yearPlanPayload(['title' => 'Ny'])]);

        $this->artisan('gkk:import-year-plan', ['source' => $json])->assertFailed();
        expect(YearPlanItem::sole()->id)->toBe($old->id);

        $this->artisan('gkk:import-year-plan', ['source' => $json, '--replace' => true])->assertSuccessful();
        expect(YearPlanItem::sole()->title)->toBe('Ny');
    });

    test('rejects invalid input without changing anything', function () {
        $this->artisan('gkk:import-year-plan', ['source' => '[{"title": "KM"}]'])->assertFailed();
        $this->artisan('gkk:import-year-plan', ['source' => 'missing.json'])->assertFailed();

        expect(YearPlanItem::count())->toBe(0);
    });
});

describe('checking off', function () {
    test('an item is checked off for one year at a time', function () {
        $admin = loginAdmin();
        $item = yearPlanItem();

        $this->putJson("/admin/year-plan/{$item->id}/done/2027")
            ->assertOk()
            ->assertJsonCount(1, '0.done')
            ->assertJsonPath('0.done.0.year', 2027)
            ->assertJsonPath('0.done.0.by', $admin->fullName());

        $this->deleteJson("/admin/year-plan/{$item->id}/done/2027")->assertOk()->assertJsonPath('0.done', []);
    });

    test('it keeps who checked it off first', function () {
        $first = loginAdmin();
        $item = yearPlanItem();
        $this->putJson("/admin/year-plan/{$item->id}/done/2027")->assertOk();

        loginAdmin();
        $this->putJson("/admin/year-plan/{$item->id}/done/2027")->assertOk();

        expect(YearPlanStatus::sole()->completed_by)->toBe($first->id);
    });

    test('something for a single year cannot be checked off another year', function () {
        loginAdmin();
        $item = yearPlanItem(['repeats_yearly' => false]);

        $this->putJson("/admin/year-plan/{$item->id}/done/2028")->assertStatus(422);
    });

    test('members cannot check anything off', function () {
        login();
        $this->put('/admin/year-plan/'.yearPlanItem()->id.'/done/2027')->assertStatus(401);
    });
});

test('the dates of a year are the same as on the page', function (array $attributes, int $year, ?array $expected) {
    $dates = yearPlanItem($attributes)->datesIn($year);

    expect($dates ? [$dates['starts_on']->toDateString(), $dates['ends_on']->toDateString()] : null)->toBe($expected);
})->with([
    'repeats' => [[], 2030, ['2030-03-01', '2030-04-30']],
    'a single year' => [['repeats_yearly' => false], 2028, null],
    'over New Year' => [['starts_on' => '2026-12-01', 'ends_on' => '2027-01-31'], 2027, ['2027-12-01', '2028-01-31']],
    'leap year' => [['starts_on' => '2027-02-21', 'ends_on' => '2027-02-28'], 2028, ['2028-02-21', '2028-02-29']],
    'leap day' => [['approximate' => false, 'starts_on' => '2028-02-29', 'ends_on' => '2028-02-29'], 2027, ['2027-02-28', '2027-02-28']],
]);

describe('the reminders', function () {
    /** The days the admin is notified, when the command runs every morning. */
    function remindedOn(User $admin, string $from, string $to): array
    {
        $days = [];

        for ($day = now()->parse($from); $day->lte(now()->parse($to)); $day = $day->copy()->addDay()) {
            test()->travelTo($day->copy()->setTime(6, 20));
            $before = $admin->notifications()->count();
            test()->artisan('gkk:remind-of-year-plan')->assertSuccessful();

            if ($admin->notifications()->count() > $before) {
                $days[] = $day->toDateString();
            }
        }

        return $days;
    }

    beforeEach(function () {
        config(['gkk.push-notifications-for' => 'all']);
        $this->admin = User::factory()->admin()->create();
    });

    test('an exact deadline: 7 days, 3 days and 1 day before', function () {
        yearPlanItem(['approximate' => false, 'starts_on' => '2027-02-25', 'ends_on' => '2027-02-25', 'important' => true]);

        expect(remindedOn($this->admin, '2027-01-20', '2027-03-10'))->toBe(['2027-02-18', '2027-02-22', '2027-02-24']);
    });

    test('an approximate time: counted from the last day of it', function () {
        yearPlanItem(['important' => true]);

        expect(remindedOn($this->admin, '2027-02-10', '2027-05-10'))->toBe(['2027-04-23', '2027-04-27', '2027-04-29']);
    });

    test('a decided date is used instead of the approximate time', function () {
        yearPlanItem(['important' => true])
            ->dates()->create(['year' => 2027, 'starts_on' => '2027-03-20', 'ends_on' => '2027-03-20']);

        expect(remindedOn($this->admin, '2027-02-10', '2027-05-10'))->toBe(['2027-03-13', '2027-03-17', '2027-03-19']);
    });

    test('a deadline in January is reminded of in December', function () {
        yearPlanItem(['approximate' => false, 'starts_on' => '2026-01-05', 'ends_on' => '2026-01-05', 'important' => true]);

        expect(remindedOn($this->admin, '2027-12-10', '2028-01-10'))->toBe(['2027-12-29', '2028-01-02', '2028-01-04']);
    });

    test('something added late is reminded of at once, and then on the usual days', function () {
        yearPlanItem(['important' => true]);

        expect(remindedOn($this->admin, '2027-04-25', '2027-05-10'))->toBe(['2027-04-25', '2027-04-27', '2027-04-29']);
    });

    test('nothing is sent about what is done, not important or over', function () {
        $done = yearPlanItem(['important' => true]);
        $done->statuses()->create(['year' => 2027, 'completed_at' => now()]);
        yearPlanItem();

        expect(remindedOn($this->admin, '2027-02-10', '2027-05-10'))->toBe([]);

        yearPlanItem(['important' => true]);
        expect(remindedOn($this->admin, '2027-05-01', '2027-05-10'))->toBe([]);
    });

    test('several are sent as one, to admins only', function () {
        $member = User::factory()->create();
        yearPlanItem(['title' => 'Bidrag', 'important' => true]);
        yearPlanItem(['title' => 'Fakturor', 'important' => true]);

        $this->travelTo('2027-04-23 06:20');
        $this->artisan('gkk:remind-of-year-plan')->assertSuccessful();

        expect($this->admin->notifications()->sole()->data)
            ->title->toBe('2 saker i årshjulet närmar sig')
            ->body->toBe('Bidrag och Fakturor.')
            ->url->toBe('/admin/year-plan')
            ->and($member->notifications()->count())->toBe(0);
    });

    test('one says what it is and when', function () {
        yearPlanItem(['approximate' => false, 'starts_on' => '2027-02-25', 'ends_on' => '2027-02-25', 'important' => true]);

        $this->travelTo('2027-02-18 06:20');
        $this->artisan('gkk:remind-of-year-plan')->assertSuccessful();

        expect($this->admin->notifications()->sole()->data)
            ->title->toBe('Årshjulet: Klubbmästerskap')
            ->body->toBe('Deadline om 7 dagar, torsdag 25 februari. Inte klart än.');
    });
});

describe('the activity log', function () {
    /** @return array{0: string, 1: array<string, mixed>} The action and data of the only entry, which is removed */
    function yearPlanLog(): array
    {
        $log = ActivityLog::sole();
        expect($log->performed_by)->toBe(auth()->id());
        $log->delete();

        return [$log->action, \json_decode($log->data, true)];
    }

    test('every change is logged with what it was before and after', function () {
        loginAdmin();
        $data = [
            'title' => 'KM', 'category' => 'competition', 'description' => null, 'repeats_yearly' => true,
            'approximate' => true, 'starts_on' => '2026-03-01', 'ends_on' => '2026-04-30', 'important' => false,
        ];

        $this->postJson('/admin/year-plan', $data)->assertOk();
        $url = '/admin/year-plan/'.YearPlanItem::sole()->id;
        [$action, $log] = yearPlanLog();
        expect($action)->toBe('year-plan-created')
            ->and($log)->title->toBe('KM')->before->toBeNull()
            ->and($log['after'])->starts_on->toBe('2026-03-01');

        $this->putJson($url, [...$data, 'title' => 'DM'])->assertOk();
        [$action, $log] = yearPlanLog();
        expect($action)->toBe('year-plan-updated')
            ->and($log['before']['title'])->toBe('KM')
            ->and($log['after']['title'])->toBe('DM');

        $this->putJson("{$url}/dates/2027", ['starts_on' => '2027-03-13', 'ends_on' => '2027-03-13'])->assertOk();
        [$action, $log] = yearPlanLog();
        expect($action)->toBe('year-plan-date-decided')
            ->and($log)->year->toBe(2027)
            ->and($log['before']['dates'])->toBe([])
            ->and($log['after']['dates'][0]['starts_on'])->toBe('2027-03-13');

        $this->putJson("{$url}/done/2027")->assertOk();
        [$action, $log] = yearPlanLog();
        expect($action)->toBe('year-plan-completed')
            ->and($log['before']['done'])->toBe([])
            ->and($log['after']['done'][0]['year'])->toBe(2027);

        $this->deleteJson("{$url}/done/2027")->assertOk();
        expect(yearPlanLog()[0])->toBe('year-plan-uncompleted');

        $this->deleteJson("{$url}/dates/2027")->assertOk();
        expect(yearPlanLog()[0])->toBe('year-plan-date-removed');

        $this->deleteJson($url)->assertOk();
        [$action, $log] = yearPlanLog();
        expect($action)->toBe('year-plan-deleted')->and($log)->after->toBeNull()
            ->and($log['before']['title'])->toBe('DM');
    });

    test('nothing is logged when nothing changed or the change was refused', function () {
        loginAdmin();
        $item = yearPlanItem();
        $item->statuses()->create(['year' => 2027, 'completed_at' => now()]);

        $this->putJson("/admin/year-plan/{$item->id}/done/2027")->assertOk();
        $this->deleteJson("/admin/year-plan/{$item->id}/dates/2027")->assertOk();
        $this->putJson("/admin/year-plan/{$item->id}", ['title' => ''])->assertStatus(422);

        expect(ActivityLog::count())->toBe(0);
    });

    test('an import is logged with what it replaced', function () {
        yearPlanItem(['title' => 'Gammalt']);
        $json = \json_encode([['title' => 'Nytt', 'category' => 'other', 'starts_on' => '2027-01-01']]);

        $this->artisan('gkk:import-year-plan', ['source' => $json, '--replace' => true])->assertSuccessful();

        $log = ActivityLog::sole();
        $data = \json_decode($log->data, true);
        expect($log->action)->toBe('year-plan-imported')
            ->and($data['imported'])->toBe(1)
            ->and($data['removed'][0]['title'])->toBe('Gammalt');
    });
});

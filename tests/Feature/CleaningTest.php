<?php

use App\Mail\CleaningReminderMail;
use App\Models\ActivityLog;
use App\Models\CleaningPeriod;
use App\Models\EmailSend;
use App\Models\User;
use App\Services\CleaningSchedule;
use Illuminate\Support\Facades\Mail;

function periodToPick(array $picks = [], int $startsIn = 28): CleaningPeriod
{
    $period = CleaningPeriod::factory()->startsIn($startsIn)->create(['activated_at' => null, 'pick_until' => today()->addDays(14)]);
    $period->cleaners()->attach(collect($picks)->pluck('id'), ['picked' => true]);

    return $period;
}

function cleaningPeriod(array $users = [], int $startsIn = 0): CleaningPeriod
{
    $period = CleaningPeriod::factory()->startsIn($startsIn)->create();
    $period->cleaners()->attach(collect($users)->pluck('id'));

    return $period;
}

test('every group mixes members who visit the site often and seldom', function (int $members, array $sizes) {
    // Member 1 visited most recently. The last two have never visited.
    $users = User::factory()->count($members)->sequence(fn ($sequence) => [
        'last_visited_at' => $sequence->index < $members - 2 ? now()->subDays($sequence->index) : null,
    ])->create();
    $rank = $users->pluck('id')->flip();
    $groupCount = \count($sizes);

    $groups = CleaningSchedule::groups($users->shuffle());

    expect($groups->map->count()->sort()->values()->all())->toBe($sizes)
        ->and($groups->flatten()->pluck('id')->all())->toEqualCanonicalizing($users->pluck('id')->all());

    foreach ($groups as $group) {
        $ranks = $group->map(fn ($user) => $rank[$user->id]);

        // One of the most active, and everyone from a level of their own.
        expect($ranks->min())->toBeLessThan($groupCount)
            ->and($ranks->map(fn ($rank) => \intdiv($rank, $groupCount))->unique())->toHaveCount($group->count());
    }
})->with([
    'groups of four' => [12, [4, 4, 4]],
    'some groups with one more' => [14, [4, 5, 5]],
    'too few for a full group' => [3, [3]],
]);

test('the members who picked keep their group, which is filled with members who seldom visit the site too', function () {
    // Member 1 visited most recently. The ten most active members have picked the first five of ten groups.
    $users = User::factory()->count(40)->sequence(fn ($sequence) => ['last_visited_at' => now()->subDays($sequence->index)])->create();
    $rank = $users->pluck('id')->flip();
    $picks = $users->take(10)->pluck('id')->chunk(2)->map->values()->map->all()->values()->all();

    $groups = CleaningSchedule::groups($users->shuffle(), $picks);

    expect($groups)->toHaveCount(10)
        ->and($groups->flatten()->pluck('id')->all())->toEqualCanonicalizing($users->pluck('id')->all());

    foreach ($groups as $index => $group) {
        $ranks = $group->map(fn ($user) => $rank[$user->id]);

        expect($group)->toHaveCount(4)
            ->and($group->pluck('id')->all())->toContain(...$picks[$index] ?? [])
            ->and($ranks->min())->toBeLessThan(20)
            ->and($ranks->max())->toBeGreaterThanOrEqual(30);
    }
});

test('a new schedule is a draft with two-week periods, without the exempt, inactive and unapproved members', function () {
    $members = User::factory()->count(7)->create();
    User::factory()->create(['exempt_from_cleaning' => true]);
    User::factory()->inactivated()->create();
    User::factory()->ungranted()->create();
    $admin = loginAdmin();
    $monday = today()->startOfWeek()->addWeeks(2);

    $this->postJson('/admin/cleaning/draft', ['starts_on' => $monday->toDateString()])
        ->assertOk()->assertJsonCount(2, 'draft')->assertJsonCount(0, 'active');

    $periods = CleaningPeriod::orderBy('starts_on')->get();
    expect($periods->map(fn ($period) => [$period->starts_on->toDateString(), $period->ends_on->toDateString()])->all())->toBe([
        [$monday->toDateString(), $monday->copy()->addDays(13)->toDateString()],
        [$monday->copy()->addDays(14)->toDateString(), $monday->copy()->addDays(27)->toDateString()],
    ])
        ->and($periods->flatMap->cleaners->pluck('id')->all())->toEqualCanonicalizing([...$members->pluck('id'), $admin->id]);

    // A new randomization replaces the draft.
    $this->postJson('/admin/cleaning/draft', ['starts_on' => $monday->toDateString()])->assertOk();
    expect(CleaningPeriod::count())->toBe(2);
});

test('a schedule has to start on a monday that is not in the past', function (Closure $date) {
    loginAdmin();

    $this->postJson('/admin/cleaning/draft', ['starts_on' => $date()->toDateString()])
        ->assertJsonValidationErrors('starts_on');

    expect(CleaningPeriod::count())->toBe(0);
})->with([
    'a tuesday' => [fn () => today()->startOfWeek()->addDays(8)],
    'last week' => [fn () => today()->startOfWeek()->subWeek()],
]);

test('the members see nothing of a draft until it is activated', function () {
    $member = User::factory()->create();
    CleaningPeriod::factory()->draft()->create()->cleaners()->attach($member);

    $this->actingAs($member);
    expect($this->get('/insidan')->inertiaProps('cleaning'))->toBeNull()
        ->and($this->get('/cleaning')->inertiaProps('periods'))->toBeEmpty();

    loginAdmin();
    $this->postJson('/admin/cleaning/activate')->assertOk()->assertJsonCount(1, 'active')->assertJsonCount(0, 'draft');

    $this->actingAs($member);
    expect(\array_column($this->get('/insidan')->inertiaProps('cleaning.period.cleaners'), 'id'))->toBe([$member->id])
        ->and($this->get('/cleaning')->inertiaProps('periods'))->toHaveCount(1);
});

test('everyone sees who cleans now, and when their own turn is', function () {
    $current = cleaningPeriod([User::factory()->create(['first_name' => 'Anna', 'last_name' => 'Alm'])]);
    cleaningPeriod([User::factory()->create()], 14);
    $member = User::factory()->create();
    $own = cleaningPeriod([$member], 28);
    CleaningPeriod::factory()->create(['starts_on' => today()->subDays(20), 'ends_on' => today()->subDay()])->cleaners()->attach($member);

    $cleaning = $this->actingAs($member)->get('/insidan')->assertOk()->inertiaProps('cleaning');

    expect($cleaning['period']['id'])->toBe($current->id)
        ->and($cleaning['period']['started'])->toBeTrue()
        ->and(\array_column($cleaning['period']['cleaners'], 'name'))->toBe(['Anna Alm'])
        ->and($cleaning['own']['id'])->toBe($own->id)
        ->and($cleaning['own']['started'])->toBeFalse();
});

test('an activated draft replaces the old schedule from the day it starts', function () {
    $monday = today()->startOfWeek();
    $ongoing = CleaningPeriod::factory()->create(['starts_on' => $monday, 'ends_on' => $monday->copy()->addDays(13)]);
    $replaced = CleaningPeriod::factory()->create(['starts_on' => $monday->copy()->addDays(14), 'ends_on' => $monday->copy()->addDays(27)]);
    $draft = CleaningPeriod::factory()->draft()->create(['starts_on' => $monday->copy()->addDays(7), 'ends_on' => $monday->copy()->addDays(20)]);

    loginAdmin();
    $this->postJson('/admin/cleaning/activate')->assertOk();

    expect(CleaningPeriod::active()->orderBy('starts_on')->pluck('id')->all())->toBe([$ongoing->id, $draft->id])
        ->and($replaced->fresh())->toBeNull()
        ->and($ongoing->fresh()->ends_on->toDateString())->toBe($monday->copy()->addDays(6)->toDateString());
});

test('a draft whose first period has passed can not be activated', function () {
    CleaningPeriod::factory()->draft()->startsIn(-14)->create();
    CleaningPeriod::factory()->draft()->startsIn(0)->create();

    loginAdmin();
    $this->postJson('/admin/cleaning/activate')->assertJsonValidationErrors('draft');

    expect(CleaningPeriod::active()->count())->toBe(0);
});

test('a deactivated schedule is hidden from the members and a draft is kept', function () {
    $ended = CleaningPeriod::factory()->startsIn(-20)->create();
    cleaningPeriod();
    cleaningPeriod([], 14);
    $draft = CleaningPeriod::factory()->draft()->startsIn(28)->create();

    loginAdmin();
    $this->deleteJson('/admin/cleaning/active')->assertOk()->assertJsonCount(0, 'active');

    expect(CleaningPeriod::pluck('id')->all())->toEqualCanonicalizing([$ended->id, $draft->id]);
});

test('a member can be moved between periods', function () {
    $member = User::factory()->create();
    $from = cleaningPeriod([$member, User::factory()->create()]);
    $to = cleaningPeriod([], 14);

    loginAdmin();
    $this->deleteJson("/admin/cleaning/periods/{$from->id}/cleaners/{$member->id}")->assertOk();
    $this->postJson("/admin/cleaning/periods/{$to->id}/cleaners/{$member->id}")->assertOk();
    $this->postJson("/admin/cleaning/periods/{$to->id}/cleaners/{$member->id}")->assertOk();

    expect($from->cleaners()->count())->toBe(1)
        ->and($to->cleaners()->pluck('users.id')->all())->toBe([$member->id]);
});

test('an exempted member leaves the schedule, and comes back when the exemption is removed', function () {
    $member = User::factory()->create();
    $period = cleaningPeriod([$member]);

    loginAdmin();
    $this->patchJson("/admin/cleaning/members/{$member->id}", ['exempt_from_cleaning' => true])
        ->assertOk()->assertJsonCount(0, 'active.0.cleaners');
    expect($period->cleaners()->count())->toBe(0)
        ->and(ActivityLog::sole()->only('action', 'user_id', 'data'))
        ->toBe(['action' => 'cleaning-exemption-update', 'user_id' => $member->id, 'data' => 'exempted']);

    $this->patchJson("/admin/cleaning/members/{$member->id}", ['exempt_from_cleaning' => false])->assertOk();
    expect($period->cleaners()->count())->toBe(1);
});

test('members can not change the schedule', function () {
    $period = cleaningPeriod();
    $member = login();

    $this->get('/admin/cleaning')->assertUnauthorized();
    $this->postJson('/admin/cleaning/activate')->assertUnauthorized();
    $this->deleteJson('/admin/cleaning/active')->assertUnauthorized();
    $this->postJson("/admin/cleaning/periods/{$period->id}/cleaners/{$member->id}")->assertUnauthorized();
    $this->patchJson("/admin/cleaning/members/{$member->id}", ['exempt_from_cleaning' => true])->assertUnauthorized();
    $this->postJson('/admin/cleaning/picks')->assertUnauthorized();
    $this->postJson('/admin/cleaning/draft/rest')->assertUnauthorized();
});

test('an unapproved account can not see who cleans', function () {
    cleaningPeriod([User::factory()->create()]);
    $this->actingAs(User::factory()->ungranted()->create());

    $picking = periodToPick();

    $this->get('/cleaning')->assertRedirect('/insidan');
    $this->post("/cleaning/periods/{$picking->id}/pick")->assertRedirect('/insidan');
    expect($picking->cleaners()->count())->toBe(0);
    expect($this->get('/insidan')->inertiaProps('cleaning'))->toBeNull();
});

test('the reminders are off by default', function () {
    Mail::fake();
    cleaningPeriod([User::factory()->create()]);

    $this->artisan('gkk:remind-cleaners')->expectsOutput('The cleaning reminders are turned off.')->assertSuccessful();

    Mail::assertNothingSent();
});

test('the group is reminded once, from three days before their period', function () {
    config(['gkk.cleaning-reminders' => true]);
    Mail::fake();
    $members = User::factory()->count(2)->create();
    $exempt = User::factory()->create(['exempt_from_cleaning' => true]);
    $period = cleaningPeriod([...$members, $exempt], 4);
    CleaningPeriod::factory()->draft()->startsIn(4)->create()->cleaners()->attach(User::factory()->create());

    $this->artisan('gkk:remind-cleaners')->assertSuccessful();
    Mail::assertNothingSent();

    $this->travel(1)->days();
    $this->artisan('gkk:remind-cleaners')->assertSuccessful();
    Mail::assertSentCount(2);
    $members->each(fn ($member) => Mail::assertSent(CleaningReminderMail::class, fn ($mail) => $mail->hasTo($member->email)));

    // Someone who joins the group later is reminded too, but not the others again.
    $late = User::factory()->create();
    $period->cleaners()->attach($late);
    $this->travel(1)->days();
    $this->artisan('gkk:remind-cleaners')->assertSuccessful();
    Mail::assertSentCount(3);
    Mail::assertSent(CleaningReminderMail::class, fn ($mail) => $mail->hasTo($late->email));
    expect(EmailSend::where('subject_type', CleaningPeriod::class)->count())->toBe(3);
});

test('a period that has ended gives no reminders', function () {
    config(['gkk.cleaning-reminders' => true]);
    Mail::fake();
    cleaningPeriod([User::factory()->create()], -14);

    $this->artisan('gkk:remind-cleaners')->assertSuccessful();

    Mail::assertNothingSent();
});

test('an admin can send a test reminder to themselves while the reminders are off', function () {
    Mail::fake();
    CleaningPeriod::factory()->draft()->create()->cleaners()->attach(User::factory()->create());

    $admin = loginAdmin();
    $this->postJson('/admin/cleaning/test-reminder')->assertOk();

    Mail::assertSentCount(1);
    Mail::assertSent(CleaningReminderMail::class, fn ($mail) => $mail->hasTo($admin->email));
    expect(EmailSend::count())->toBe(0);
});

test('the reminder says when to clean and with whom', function () {
    $user = User::factory()->create(['first_name' => 'Anna', 'last_name' => 'Alm']);
    $period = CleaningPeriod::factory()->create(['starts_on' => '2027-01-25', 'ends_on' => '2027-02-07']);
    $period->cleaners()->attach([$user->id, User::factory()->create(['first_name' => 'Bo', 'last_name' => 'Ek'])->id]);

    $mail = new CleaningReminderMail($period, $user);

    $mail->assertHasSubject('Din tur att städa klubblokalen, vecka 4–5');
    $mail->assertSeeInHtml('Hej Anna');
    $mail->assertSeeInHtml('25 januari – 7 februari (vecka 4–5)');
    $mail->assertSeeInHtml('Bo Ek');
    $mail->assertSeeInHtml('Dammsug golv och ställningar');
    $mail->assertSeeInHtml('finns att låna i receptionen');
    $mail->assertSeeInHtml(url('/cleaning'));
});

test('the weeks and dates of a period are written in swedish', function (string $start, string $end, string $weeks, string $dates) {
    $period = new CleaningPeriod(['starts_on' => $start, 'ends_on' => $end]);

    expect($period->weeks())->toBe($weeks)->and($period->dates())->toBe($dates);
})->with([
    ['2027-01-11', '2027-01-24', '2–3', '11–24 januari'],
    ['2026-12-28', '2027-01-10', '53–1', '28 december – 10 januari'],
    ['2027-01-11', '2027-01-17', '2', '11–17 januari'],
]);

test('the next schedule starts when the one before it ends', function () {
    $this->travelTo('2026-12-23 12:00');
    // The one that is kept outside the site ends with week 28.
    expect(CleaningSchedule::nextStart()->toDateString())->toBe('2027-07-19');

    CleaningPeriod::factory()->create(['starts_on' => '2027-07-19', 'ends_on' => '2027-08-01']);
    CleaningPeriod::factory()->draft()->create(['starts_on' => '2027-08-02', 'ends_on' => '2027-08-15']);
    expect(CleaningSchedule::nextStart()->toDateString())->toBe('2027-08-02');

    $this->travelTo('2027-09-01 12:00');
    expect(CleaningSchedule::nextStart()->toDateString())->toBe('2027-09-06');
});

test('an admin lets the members pick a period in a new schedule', function () {
    Mail::fake();
    $member = User::factory()->count(8)->create()->first();
    $exempt = User::factory()->create(['exempt_from_cleaning' => true]);
    $monday = today()->startOfWeek()->addWeeks(4);

    loginAdmin();
    $this->postJson('/admin/cleaning/picks', ['starts_on' => $monday->toDateString(), 'pick_until' => today()->addDays(14)->toDateString()])
        ->assertOk()->assertJsonCount(2, 'draft')->assertJsonCount(0, 'draft.0.cleaners')->assertJson(['picksAreOpen' => true]);

    expect($this->actingAs($member)->get('/insidan')->inertiaProps('cleaning'))
        ->period->toBeNull()
        ->invitation->toMatchArray(['lastDay' => today()->addDays(14)->locale('sv')->isoFormat('D MMMM'), 'own' => null])
        ->and($this->get('/cleaning')->inertiaProps('picking'))->open->toBeTrue()->periods->toHaveCount(2)
        ->and($this->actingAs($exempt)->get('/insidan')->inertiaProps('cleaning'))->toBeNull();
    Mail::assertNothingSent();
});

test('the last day to pick has to be before the schedule starts', function (int $days) {
    loginAdmin();

    $this->postJson('/admin/cleaning/picks', [
        'starts_on' => today()->startOfWeek()->addWeeks(2)->toDateString(),
        'pick_until' => today()->startOfWeek()->addDays($days)->toDateString(),
    ])->assertJsonValidationErrors('pick_until');

    expect(CleaningPeriod::count())->toBe(0);
})->with(['the same day' => 14, 'in the past' => -1]);

test('a member picks a period, changes it and removes it', function () {
    [$first, $second] = [periodToPick(), periodToPick([], 42)];
    $member = login();

    $this->postJson("/cleaning/periods/{$first->id}/pick")->assertOk()->assertJsonPath('picking.periods.0.cleaners.0.id', $member->id);
    expect($this->get('/insidan')->inertiaProps('cleaning')['invitation']['own']['id'])->toBe($first->id);

    $this->postJson("/cleaning/periods/{$second->id}/pick")->assertOk();
    expect($first->cleaners()->count())->toBe(0)
        ->and($second->cleaners()->pluck('users.id')->all())->toBe([$member->id]);

    $this->deleteJson('/cleaning/pick')->assertOk()->assertJsonCount(0, 'picking.periods.1.cleaners');
    expect($second->cleaners()->count())->toBe(0);
});

test('a member keeps their period when the one they want is full', function () {
    $member = User::factory()->create();
    $own = periodToPick([$member]);
    $full = periodToPick(User::factory()->count(2)->create()->all(), 42);

    $this->actingAs($member)->postJson("/cleaning/periods/{$full->id}/pick")
        ->assertConflict()
        ->assertJson(['message' => 'Någon annan hann före. Välj en annan period.'])
        ->assertJsonCount(2, 'picking.periods.1.cleaners');

    expect($own->cleaners()->count())->toBe(1)->and($full->cleaners()->count())->toBe(2);
});

test('nobody can pick after the last day, or a period that is not open', function () {
    $member = User::factory()->create();
    $picked = periodToPick([$member]);
    $draft = CleaningPeriod::factory()->draft()->startsIn(28)->create();
    $active = cleaningPeriod();
    $this->actingAs($member);

    $this->postJson("/cleaning/periods/{$draft->id}/pick")->assertConflict();
    $this->postJson("/cleaning/periods/{$active->id}/pick")->assertConflict();

    $this->travel(14)->days();
    $this->postJson("/cleaning/periods/{$picked->id}/pick")->assertOk();

    $this->travel(1)->days();
    $this->postJson("/cleaning/periods/{$picked->id}/pick")->assertConflict();
    $this->deleteJson('/cleaning/pick')->assertOk()->assertJsonPath('picking.open', false);
    expect($picked->cleaners()->count())->toBe(1);
});

test('an exempted member can not pick', function () {
    $period = periodToPick();
    login(User::factory()->create(['exempt_from_cleaning' => true]));

    $this->postJson("/cleaning/periods/{$period->id}/pick")->assertForbidden();
});

test('the rest are randomized around those who picked, as many times as the admin wants', function () {
    $members = User::factory()->count(11)->create();
    [$first, $second, $third] = [periodToPick(), periodToPick($members->take(2)->all(), 42), periodToPick([$members[2]], 56)];
    loginAdmin();

    foreach (\range(1, 3) as $ignored) {
        $this->postJson('/admin/cleaning/draft/rest')->assertOk()->assertJson(['pickUntil' => null]);

        expect(\array_map(fn ($period) => $period->cleaners()->count(), [$first, $second, $third]))->toBe([4, 4, 4])
            ->and($second->cleaners()->wherePivot('picked', true)->pluck('users.id')->all())->toEqualCanonicalizing($members->take(2)->pluck('id')->all())
            ->and($third->cleaners()->wherePivot('picked', true)->pluck('users.id')->all())->toBe([$members[2]->id]);
    }

    $this->actingAs($members[0])->postJson("/cleaning/periods/{$first->id}/pick")->assertConflict();
    expect($this->get('/cleaning')->inertiaProps('picking'))->toBeNull();
});

test('there are more or fewer periods if the number of members has changed since the picking started', function (int $members, int $periods) {
    $member = User::factory()->create();
    periodToPick();
    $picked = periodToPick([$member], 42);
    periodToPick([], 56);
    // Together with the admin and the one who picked
    User::factory()->count($members - 2)->create();
    loginAdmin();

    $this->postJson('/admin/cleaning/draft/rest')->assertOk()->assertJsonCount($periods, 'draft');

    $starts = CleaningPeriod::orderBy('starts_on')->get()->map(fn ($period) => (int) today()->diffInDays($period->starts_on));
    expect($starts->all())->toBe(\array_slice([28, 42, 56, 70], 0, $periods))
        ->and($picked->cleaners()->whereKey($member->id)->exists())->toBeTrue();
})->with([
    'more' => [16, 4],
    'fewer' => [8, 2],
    'fewer, but a member has picked the last one' => [5, 2],
]);

test('a new schedule can not replace what the members are picking', function (string $url) {
    $period = periodToPick([User::factory()->create()]);
    loginAdmin();

    $this->postJson($url, ['starts_on' => today()->startOfWeek()->addWeeks(4)->toDateString(), 'pick_until' => today()->toDateString()])
        ->assertJsonValidationErrors('starts_on');
    expect($period->cleaners()->count())->toBe(1);

    $this->deleteJson('/admin/cleaning/draft')->assertOk();
    expect(CleaningPeriod::count())->toBe(0);
})->with(['/admin/cleaning/picks', '/admin/cleaning/draft']);

test('an admin can pick for a member', function () {
    $member = User::factory()->create();
    [$from, $to] = [periodToPick([$member]), periodToPick([], 42)];
    loginAdmin();

    $this->postJson("/admin/cleaning/periods/{$to->id}/cleaners/{$member->id}")->assertOk()->assertJsonPath('draft.1.cleaners.0.picked', true);

    expect($from->cleaners()->count())->toBe(0);
});

test('the group ticks off what it has done', function () {
    $members = User::factory()->sequence(['first_name' => 'Anna', 'last_name' => 'Alm'], ['first_name' => 'Bo', 'last_name' => 'Ek'])->count(2)->create();
    $period = cleaningPeriod($members->all());
    $url = "/cleaning/periods/{$period->id}/tasks";

    $this->actingAs($members[0])->postJson("{$url}/vacuum")->assertOk()->assertJsonCount(6);
    // The first one to tick off a task is the one who is shown.
    $this->actingAs($members[1])->postJson("{$url}/vacuum")->assertOk();
    $this->postJson("{$url}/wall")->assertOk();
    $this->deleteJson("{$url}/wall")->assertOk();
    $this->postJson("{$url}/windows")->assertNotFound();

    $done = collect($this->get('/cleaning')->inertiaProps('own')['tasks'])->whereNotNull('done');
    expect($done->sole())->toBe([
        'key' => 'vacuum',
        'name' => 'Dammsug golv och ställningar',
        'done' => ['by' => 'Anna Alm', 'on' => today()->locale('sv')->isoFormat('D MMMM')],
    ]);
});

test('only the group can tick off its tasks, from the first day until a week after the last', function () {
    $member = User::factory()->create();
    $period = cleaningPeriod([$member], 1);
    $url = "/cleaning/periods/{$period->id}/tasks/vacuum";
    $this->actingAs($member);

    $this->postJson($url)->assertForbidden();
    $this->travel(1)->days();
    $this->postJson($url)->assertOk();
    $this->travel(13 + 7)->days();
    $this->deleteJson($url)->assertOk();
    $this->travel(1)->days();
    $this->postJson($url)->assertForbidden();
    expect($this->get('/cleaning')->inertiaProps('own'))->toBeNull();

    $this->travelBack();
    $this->travel(1)->days();
    $this->actingAs(User::factory()->create())->postJson($url)->assertForbidden();
    expect($period->doneTasks()->count())->toBe(0);
});

test('an admin sees what was done in the periods that have ended', function () {
    $member = User::factory()->create();
    $period = cleaningPeriod([$member], -20);
    $period->doneTasks()->create(['task' => 'trash', 'user_id' => $member->id]);
    // The account may be removed later.
    $period->doneTasks()->create(['task' => 'wall']);
    loginAdmin();

    $ended = $this->get('/admin/cleaning')->inertiaProps('initialSchedule')['ended'];

    expect($ended)->toHaveCount(1)
        ->and(collect($ended[0]['tasks'])->whereNotNull('done')->pluck('done.by', 'key')->all())->toBe(['trash' => $member->fullName(), 'wall' => null]);
});

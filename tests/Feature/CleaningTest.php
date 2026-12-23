<?php

use App\Mail\CleaningReminderMail;
use App\Models\ActivityLog;
use App\Models\CleaningPeriod;
use App\Models\EmailSend;
use App\Models\User;
use App\Services\CleaningSchedule;
use Illuminate\Support\Facades\Mail;

function cleaningPeriod(array $users = [], int $startsIn = 0): CleaningPeriod
{
    $period = CleaningPeriod::factory()->startsIn($startsIn)->create();
    $period->cleaners()->attach(collect($users)->pluck('id'));

    return $period;
}

test('every group mixes members who visit the site often and seldom', function (int $members, int $size, array $sizes) {
    // Member 1 visited most recently. The last two have never visited.
    $users = User::factory()->count($members)->sequence(fn ($sequence) => [
        'last_visited_at' => $sequence->index < $members - 2 ? now()->subDays($sequence->index) : null,
    ])->create();
    $rank = $users->pluck('id')->flip();
    $groupCount = \count($sizes);

    $groups = CleaningSchedule::groups($users->shuffle(), $size);

    expect($groups->map->count()->sort()->values()->all())->toBe($sizes)
        ->and($groups->flatten()->pluck('id')->all())->toEqualCanonicalizing($users->pluck('id')->all());

    foreach ($groups as $group) {
        $ranks = $group->map(fn ($user) => $rank[$user->id]);

        // One of the most active, and everyone from a level of their own.
        expect($ranks->min())->toBeLessThan($groupCount)
            ->and($ranks->map(fn ($rank) => \intdiv($rank, $groupCount))->unique())->toHaveCount($group->count());
    }
})->with([
    'full groups' => [12, 4, [4, 4, 4]],
    'some groups one short' => [14, 4, [3, 3, 4, 4]],
    'groups of three' => [9, 3, [3, 3, 3]],
]);

test('a new schedule is a draft with two-week periods, without the exempt, inactive and unapproved members', function () {
    $members = User::factory()->count(6)->create();
    User::factory()->create(['exempt_from_cleaning' => true]);
    User::factory()->inactivated()->create();
    User::factory()->ungranted()->create();
    $admin = loginAdmin();
    $monday = today()->startOfWeek()->addWeeks(2);

    $this->postJson('/admin/cleaning/draft', ['starts_on' => $monday->toDateString(), 'group_size' => 4])
        ->assertOk()->assertJsonCount(2, 'draft')->assertJsonCount(0, 'active');

    $periods = CleaningPeriod::orderBy('starts_on')->get();
    expect($periods->map(fn ($period) => [$period->starts_on->toDateString(), $period->ends_on->toDateString()])->all())->toBe([
        [$monday->toDateString(), $monday->copy()->addDays(13)->toDateString()],
        [$monday->copy()->addDays(14)->toDateString(), $monday->copy()->addDays(27)->toDateString()],
    ])
        ->and($periods->flatMap->cleaners->pluck('id')->all())->toEqualCanonicalizing([...$members->pluck('id'), $admin->id]);

    // A new randomization replaces the draft.
    $this->postJson('/admin/cleaning/draft', ['starts_on' => $monday->toDateString(), 'group_size' => 7])->assertOk();
    expect(CleaningPeriod::count())->toBe(1);
});

test('a schedule has to start on a monday that is not in the past', function (Closure $date) {
    loginAdmin();

    $this->postJson('/admin/cleaning/draft', ['starts_on' => $date()->toDateString(), 'group_size' => 4])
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
    expect($this->get('/insidan')->viewData('cleaning'))->toBeNull()
        ->and($this->get('/cleaning')->viewData('periods'))->toBeEmpty();

    loginAdmin();
    $this->postJson('/admin/cleaning/activate')->assertOk()->assertJsonCount(1, 'active')->assertJsonCount(0, 'draft');

    $this->actingAs($member);
    expect($this->get('/insidan')->viewData('cleaning')['period']['cleaners']->pluck('id')->all())->toBe([$member->id])
        ->and($this->get('/cleaning')->viewData('periods'))->toHaveCount(1);
});

test('everyone sees who cleans now, and when their own turn is', function () {
    $current = cleaningPeriod([User::factory()->create(['first_name' => 'Anna', 'last_name' => 'Alm'])]);
    cleaningPeriod([User::factory()->create()], 14);
    $member = User::factory()->create();
    $own = cleaningPeriod([$member], 28);
    CleaningPeriod::factory()->create(['starts_on' => today()->subDays(20), 'ends_on' => today()->subDay()])->cleaners()->attach($member);

    $cleaning = $this->actingAs($member)->get('/insidan')->assertOk()->viewData('cleaning');

    expect($cleaning['period']['id'])->toBe($current->id)
        ->and($cleaning['period']['started'])->toBeTrue()
        ->and($cleaning['period']['cleaners']->pluck('name')->all())->toBe(['Anna Alm'])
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
});

test('an unapproved account can not see who cleans', function () {
    cleaningPeriod([User::factory()->create()]);
    $this->actingAs(User::factory()->ungranted()->create());

    $this->get('/cleaning')->assertRedirect('/insidan');
    expect($this->get('/insidan')->viewData('cleaning'))->toBeNull();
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

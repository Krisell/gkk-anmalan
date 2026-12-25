<?php

use App\Models\AnnualMeeting;

test('an admin can set and change the date of the annual meeting', function () {
    loginAdmin();

    $this->putJson('/admin/annual-meeting/2027', ['date' => '2027-02-20'])->assertSuccessful();
    $this->putJson('/admin/annual-meeting/2027', ['date' => '2027-02-27'])
        ->assertOk()
        ->assertJson(['year' => 2027, 'date' => '2027-02-27', 'tasks' => []]);

    expect(AnnualMeeting::sole()->date->format('Y-m-d'))->toBe('2027-02-27');
});

test('the date must be in the year of the meeting', function () {
    loginAdmin();

    foreach (['2026-12-31', '2028-01-01', 'inte ett datum', null] as $date) {
        $this->putJson('/admin/annual-meeting/2027', ['date' => $date])->assertJsonValidationErrors('date');
    }

    expect(AnnualMeeting::count())->toBe(0);
});

test('an admin can check off a task, also before a date is set', function () {
    $admin = loginAdmin();

    $this->putJson('/admin/annual-meeting/2027/tasks/notice', ['completed' => true])
        ->assertOk()
        ->assertJsonPath('date', null)
        ->assertJsonPath('tasks.0.key', 'notice')
        ->assertJsonPath('tasks.0.completed_by', "{$admin->first_name} {$admin->last_name}");
});

test('checking off a task twice keeps who did it first', function () {
    $first = loginAdmin();
    $this->putJson('/admin/annual-meeting/2027/tasks/notice', ['completed' => true])->assertOk();

    loginAdmin();
    $this->putJson('/admin/annual-meeting/2027/tasks/notice', ['completed' => true])->assertOk();

    expect(AnnualMeeting::sole()->tasks()->sole()->completed_by)->toBe($first->id);
});

test('unchecking a task only affects that task and year', function () {
    loginAdmin();
    $this->putJson('/admin/annual-meeting/2027/tasks/notice', ['completed' => true]);
    $this->putJson('/admin/annual-meeting/2027/tasks/motions', ['completed' => true]);
    $this->putJson('/admin/annual-meeting/2028/tasks/notice', ['completed' => true]);

    $this->putJson('/admin/annual-meeting/2027/tasks/notice', ['completed' => false])
        ->assertOk()
        ->assertJsonCount(1, 'tasks')
        ->assertJsonPath('tasks.0.key', 'motions');

    expect(AnnualMeeting::firstWhere('year', 2028)->tasks()->count())->toBe(1);
});

test('the page gets the saved meetings', function () {
    loginAdmin();
    AnnualMeeting::create(['year' => 2027, 'date' => '2027-02-27']);

    $meetings = $this->get('/admin/annual-meeting')->assertOk()->inertiaProps('initialMeetings');

    expect($meetings)->toHaveCount(1)
        ->and($meetings[0])->toMatchArray(['year' => 2027, 'date' => '2027-02-27', 'tasks' => []]);
});

test('a non admin cant see or change the annual meeting', function () {
    login();

    $this->get('/admin/annual-meeting')->assertUnauthorized();
    $this->putJson('/admin/annual-meeting/2027', ['date' => '2027-02-27'])->assertUnauthorized();
    $this->putJson('/admin/annual-meeting/2027/tasks/notice', ['completed' => true])->assertUnauthorized();

    expect(AnnualMeeting::count())->toBe(0);
});

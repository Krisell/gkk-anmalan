<?php

use App\Mail\ExitSurveyMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;

test('an_inactive_user_is_redirected_to_an_information_page', function () {
    login(User::factory()->inactivated()->create());

    $this->get('/')->assertRedirect('/inactivated');
    $this->get('/events')->assertRedirect('/inactivated');
    $this->get('/competitions')->assertRedirect('/inactivated');
    $this->get('/dokument')->assertRedirect('/inactivated');
});

test('a_reactivated_user_gets_back_in_with_the_link_on_the_information_page', function () {
    login($user = User::factory()->inactivated()->create());

    $this->get('/inactivated')->assertInertia(fn (AssertableInertia $page) => $page->component('Member/Inactivated'));
    $this->get('/insidan')->assertRedirect('/inactivated');

    $user->update(['inactivated_at' => null]);

    $this->get('/insidan')->assertOk();
});

test('an_administrator_can_inactivate_a_user_account', function () {
    $user = User::factory()->create();

    $this->assertNull($user->inactivated_at);

    login(User::factory()->create(['role' => 'user']));

    $this->post("/admin/accounts/inactivate/{$user->id}")->assertUnauthorized();

    loginAdmin();

    $this->post("/admin/accounts/inactivate/{$user->id}")->assertRedirect();
    $this->assertNotNull($user->fresh()->inactivated_at);
});

test('an_administrator_can_reactivate_a_user_account', function () {
    $user = User::factory()->inactivated()->create();
    $this->assertNotNull($user->inactivated_at);

    login(User::factory()->create(['role' => 'user']));

    $this->post("/admin/accounts/reactivate/{$user->id}")->assertUnauthorized();

    loginAdmin();

    $this->post("/admin/accounts/reactivate/{$user->id}")->assertRedirect();
    $this->assertNull($user->fresh()->inactivated_at);
});

test('exit_survey_email_is_sent_when_sendSurveyEmail_is_true', function () {
    Mail::fake();

    $user = User::factory()->create();
    loginAdmin();

    $this->post("/admin/accounts/inactivate/{$user->id}", [
        'sendSurveyEmail' => true,
    ])->assertRedirect();

    Mail::assertSent(ExitSurveyMail::class, function ($mail) use ($user) {
        return $mail->hasTo($user->email) && $mail->user->id === $user->id;
    });
});

test('exit_survey_email_is_not_sent_when_sendSurveyEmail_is_false', function () {
    Mail::fake();

    $user = User::factory()->create();
    loginAdmin();

    $this->post("/admin/accounts/inactivate/{$user->id}", [
        'sendSurveyEmail' => false,
    ])->assertRedirect();

    Mail::assertNotSent(ExitSurveyMail::class);
});

test('exit_survey_email_is_not_sent_when_sendSurveyEmail_is_not_provided', function () {
    Mail::fake();

    $user = User::factory()->create();
    loginAdmin();

    $this->post("/admin/accounts/inactivate/{$user->id}")->assertRedirect();

    Mail::assertNotSent(ExitSurveyMail::class);
});

test('exit_survey_email_contains_correct_user_data', function () {
    Mail::fake();

    $user = User::factory()->create([
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john.doe@example.com',
    ]);
    loginAdmin();

    $this->post("/admin/accounts/inactivate/{$user->id}", [
        'sendSurveyEmail' => true,
    ])->assertRedirect();

    Mail::assertSent(ExitSurveyMail::class, function ($mail) use ($user) {
        return $mail->hasTo('john.doe@example.com')
            && $mail->user->first_name === 'John'
            && $mail->user->last_name === 'Doe'
            && $mail->user->id === $user->id;
    });
});

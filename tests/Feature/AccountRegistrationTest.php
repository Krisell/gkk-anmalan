<?php

use App\Mail\GrantAccountMail;
use App\Mail\WelcomeMail;
use Illuminate\Support\Facades\Mail;

test('an email is sent to the registered user', function () {
    $this->post('register')->assertSessionHasErrors();

    Mail::fake();
    $this->post('register', [
        'first_name' => 'Martin',
        'last_name' => 'Krisell',
        'birth_year' => 1987,
        'email' => 'martin.krisell@gmail.com',
        'password' => 'asdasdasd',
        'password_confirmation' => 'asdasdasd',
    ])->assertRedirect('/insidan');

    $this->assertDatabaseHas('users', [
        'email' => 'martin.krisell@gmail.com',
    ]);

    Mail::assertSent(WelcomeMail::class, function ($mail) {
        return $mail->hasTo('martin.krisell@gmail.com');
    });
});

test('a password has to be confirmed and at least 6 characters', function (string $password, string $confirmation, string $message) {
    Mail::fake();

    $this->from('/register')->followingRedirects()->post('register', [
        'first_name' => 'Martin',
        'last_name' => 'Krisell',
        'birth_year' => 1987,
        'email' => 'kurt.svensson@gmail.com',
        'password' => $password,
        'password_confirmation' => $confirmation,
    ])->assertSee($message);

    $this->assertDatabaseMissing('users', ['email' => 'kurt.svensson@gmail.com']);
})->with([
    'too short' => ['12345', '12345', 'Lösenordet måste vara minst 6 tecken.'],
    'not confirmed' => ['123456', '654321', 'Lösenorden är inte lika.'],
]);

test('a password of 6 characters is enough', function () {
    Mail::fake();

    $this->post('register', [
        'first_name' => 'Martin',
        'last_name' => 'Krisell',
        'birth_year' => 1987,
        'email' => 'kurt.svensson@gmail.com',
        'password' => '123456',
        'password_confirmation' => '123456',
    ])->assertRedirect('/insidan');
});

test('an email is sent to administrators abount account granting', function () {
    Mail::fake();

    $this->post('register', [
        'first_name' => 'Martin',
        'last_name' => 'Krisell',
        'birth_year' => 1987,
        'email' => 'kurt.svensson@gmail.com',
        'password' => 'asdasdasd',
        'password_confirmation' => 'asdasdasd',
    ])->assertRedirect('/insidan');

    Mail::assertSent(GrantAccountMail::class, function ($mail) {
        return $mail->hasTo('martin.krisell@gmail.com'); // administrator
    });
});

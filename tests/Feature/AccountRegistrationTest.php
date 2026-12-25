<?php

use App\Mail\GrantAccountMail;
use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;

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

    $page = $this->from('/register')->followingRedirects()->post('register', [
        'first_name' => 'Martin',
        'last_name' => 'Krisell',
        'birth_year' => 1987,
        'email' => 'kurt.svensson@gmail.com',
        'password' => $password,
        'password_confirmation' => $confirmation,
    ]);

    expect($page->inertiaProps('errors.password'))->toBe($message);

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

test('the page says what is wrong with each field', function (array $input, array $messages) {
    Mail::fake();
    User::factory()->create(['email' => 'taken@example.com']);

    $this->from('/register')->post('register', [
        'first_name' => 'Kurt',
        'last_name' => 'Svensson',
        'birth_year' => 1987,
        'email' => 'kurt.svensson@example.com',
        'password' => 'asdasdasd',
        'password_confirmation' => 'asdasdasd',
        ...$input,
    ])->assertRedirect('/register');

    expect(\array_values($this->get('/register')->inertiaProps('errors')))->toBe($messages);
})->with([
    'nothing filled in' => [
        ['first_name' => '', 'last_name' => '', 'birth_year' => '', 'email' => '', 'password' => ''],
        [
            'Skriv ett förnamn, högst 255 tecken.',
            'Skriv ett efternamn, högst 255 tecken.',
            'Skriv ditt födelseår med 4 siffror.',
            'Skriv en giltig epostadress.',
            'Lösenordet måste vara minst 6 tecken.',
        ],
    ],
    'birth year with 2 digits' => [['birth_year' => '87'], ['Skriv ditt födelseår med 4 siffror.']],
    'birth year in letters' => [['birth_year' => 'nittio'], ['Skriv ditt födelseår med 4 siffror.']],
    'not an email' => [['email' => 'kurt.svensson'], ['Skriv en giltig epostadress.']],
    'email with an account' => [
        ['email' => 'taken@example.com'],
        ['Epostadressen används redan av ett konto. Logga in, eller återställ lösenordet om du har glömt det.'],
    ],
]);

test('an address from Google sign-in without an account is explained and filled in', function () {
    $this->get('/register?email=kurt%2Bgkk%40example.com')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Auth/Register')
            ->where('emailWithoutAccount', 'kurt+gkk@example.com'));

    $this->get('/register')->assertInertia(fn (AssertableInertia $page) => $page->where('emailWithoutAccount', null));
});

test('an address in the link is never treated as HTML', function (string $email) {
    $response = $this->get('/register?'.\http_build_query(['email' => $email]))->assertOk()->assertDontSee($email, false);

    expect($response->inertiaProps('emailWithoutAccount'))->toBe($email);
})->with([
    'a tag' => ['"<b>1+1</b>"@example.com'],
    'the end of the script tag that the page data is in' => ['"</script><script>alert(1)</script>"@example.com'],
]);

test('anything but an address in the link is ignored', function (string $query) {
    $this->get("/register?{$query}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('emailWithoutAccount', null));
})->with([
    'text, HTML and template code' => ['email='.\rawurlencode('<b>{{ 1 + 1 }}</b>')],
    'a list' => ['email[]=kurt@example.com'],
]);

test('a link with data fills in the form', function () {
    $data = \base64_encode('{"firstName":"Kurt","lastName":"Svensson","email":"kurt+gkk@example.com"}');

    $this->get('/register?'.\http_build_query(['data' => $data]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('prefill', ['firstName' => 'Kurt', 'lastName' => 'Svensson', 'email' => 'kurt+gkk@example.com'])
            ->where('emailWithoutAccount', null));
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

test('only so many accounts can be created from the same network in an hour', function () {
    Mail::fake();

    $register = function (int $number) {
        auth()->logout();

        return $this->post('register', [
            'first_name' => 'Kurt',
            'last_name' => 'Svensson',
            'birth_year' => 1987,
            'email' => "kurt{$number}@example.com",
            'password' => '123456',
            'password_confirmation' => '123456',
        ]);
    };

    foreach (\range(1, 20) as $number) {
        $register($number)->assertRedirect('/insidan');
    }

    $register(21)->assertRedirect('/register');
    expect($this->get('/register')->inertiaProps('errors.email'))->toStartWith('För många försök.');
    $this->assertDatabaseMissing('users', ['email' => 'kurt21@example.com']);
    Mail::assertSent(WelcomeMail::class, 20);

    $this->travel(61)->minutes();
    $register(21)->assertRedirect('/insidan');
});

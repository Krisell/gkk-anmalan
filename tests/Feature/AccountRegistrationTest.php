<?php

use App\Mail\GrantAccountMail;
use App\Mail\WelcomeMail;
use App\Models\User;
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

    \preg_match_all('/<li>(.*?)<\/li>/', $this->get('/register')->getContent(), $shown);
    expect($shown[1])->toBe($messages);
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
        ->assertSee('Det finns inget konto med adressen kurt+gkk@example.com än.')
        ->assertSee('value="kurt+gkk@example.com"', false);

    $this->get('/register')->assertOk()->assertDontSee('Det finns inget konto med adressen');
});

test('an address in the link is never treated as HTML or template code', function (string $email) {
    $html = $this->get('/register?'.\http_build_query(['email' => $email]))->assertOk()->getContent();

    expect($html)->toContain('inget konto med adressen '.e($email))->not->toContain('<b>');

    // Vue compiles the page, except for what is inside v-pre
    expect(\preg_replace('/<form v-pre.*?<\/form>/s', '', $html))->not->toContain('1+1');
})->with([
    'template code' => ['{{1+1}}@example.com'],
    'HTML' => ['"<b>1+1</b>"@example.com'],
]);

test('anything but an address in the link is ignored', function (string $query) {
    $this->get("/register?{$query}")
        ->assertOk()
        ->assertDontSee('Det finns inget konto med adressen')
        ->assertDontSee('1 + 1');
})->with([
    'text, HTML and template code' => ['email='.\rawurlencode('<b>{{ 1 + 1 }}</b>')],
    'a list' => ['email[]=kurt@example.com'],
]);

test('what the user typed is kept instead of the prefilled values', function (string $query) {
    $this->from("/register?{$query}")->followingRedirects()->post('register', [
        'first_name' => 'Typed first',
        'last_name' => 'Typed last',
        'birth_year' => 1987,
        'email' => 'typed@example.com',
        'password' => '12345',
        'password_confirmation' => '12345',
    ])
        ->assertSee('Lösenordet måste vara minst 6 tecken.')
        ->assertSee('value="Typed first"', false)
        ->assertSee('value="Typed last"', false)
        ->assertSee('value="typed@example.com"', false)
        ->assertDontSee('prefilled@example.com');
})->with([
    'from Google sign-in' => ['email=prefilled@example.com'],
    'from a link with data' => [
        'data='.\urlencode(\base64_encode('{"firstName":"Kurt","lastName":"Svensson","email":"prefilled@example.com"}')),
    ],
]);

test('a link with data fills in the form', function () {
    $data = \base64_encode('{"firstName":"Kurt","lastName":"Svensson","email":"kurt+gkk@example.com"}');

    $this->get('/register?'.\http_build_query(['data' => $data]))
        ->assertOk()
        ->assertSee('value="Kurt"', false)
        ->assertSee('value="Svensson"', false)
        ->assertSee('value="kurt+gkk@example.com"', false)
        ->assertDontSee('Det finns inget konto med adressen');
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
    $this->get('/register')->assertSee('För många försök.')->assertSee('value="kurt21@example.com"', false);
    $this->assertDatabaseMissing('users', ['email' => 'kurt21@example.com']);
    Mail::assertSent(WelcomeMail::class, 20);

    $this->travel(61)->minutes();
    $register(21)->assertRedirect('/insidan');
});

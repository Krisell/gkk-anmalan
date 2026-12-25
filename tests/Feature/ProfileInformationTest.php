<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;

test('a user can update their name', function () {
    $user = User::factory()->create([
        'first_name' => 'Before1',
        'last_name' => 'Before2',
    ]);

    login($user);

    $this->post('/profile/name', [
        'first_name' => 'After1',
        'last_name' => 'After2',
    ])->assertRedirect();

    $this->assertDatabaseHas('users', [
        'first_name' => 'After1',
        'last_name' => 'After2',
    ]);
});

test('a name is required and can be at most 255 characters', function (?string $name) {
    $user = login(User::factory()->create(['first_name' => 'Before1', 'last_name' => 'Before2']));

    $this->postJson('/profile/name', ['first_name' => $name, 'last_name' => 'After2'])
        ->assertJsonValidationErrors(['first_name' => 'Skriv ett förnamn, högst 255 tecken.']);

    $this->postJson('/profile/name', ['first_name' => 'After1', 'last_name' => $name])
        ->assertJsonValidationErrors(['last_name' => 'Skriv ett efternamn, högst 255 tecken.']);

    expect($user->fresh())->first_name->toBe('Before1')->last_name->toBe('Before2');
})->with([
    'missing' => null,
    'empty' => '',
    'too long' => \str_repeat('a', 256),
]);

test('a user can update their email', function () {
    login(User::factory()->create(['email' => 'a@b.c']));

    $this->post('/profile/email', ['email' => 'b@c.d'])->assertRedirect();

    $this->assertDatabaseHas('users', ['email' => 'b@c.d']);
});

test('an email has to be valid', function (?string $email) {
    $user = login(User::factory()->create(['email' => 'a@b.c']));

    $this->postJson('/profile/email', ['email' => $email])
        ->assertJsonValidationErrors(['email' => 'Skriv en giltig epostadress.']);

    expect($user->fresh()->email)->toBe('a@b.c');
})->with([
    'missing' => null,
    'empty' => '',
    'not an email' => 'not-an-email',
    'too long' => \str_repeat('a', 252).'@b.c',
]);

test('an email that another member has is rejected regardless of case', function (string $email) {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = login(User::factory()->create(['email' => 'a@b.c']));

    $this->postJson('/profile/email', ['email' => $email])
        ->assertJsonValidationErrors(['email' => 'Epostadressen används redan av ett annat konto.']);

    expect($user->fresh()->email)->toBe('a@b.c');
})->with(['taken@example.com', 'Taken@Example.com']);

test('a user can save their own email unchanged regardless of case', function (string $email) {
    $user = login(User::factory()->create(['email' => 'martin@example.com']));

    $this->postJson('/profile/email', ['email' => $email])->assertRedirect();

    expect($user->fresh()->email)->toBe('martin@example.com');
})->with(['martin@example.com', 'Martin@Example.com']);

test('a new password has to be confirmed and at least 6 characters', function () {
    login();

    $this->postJson('/profile/password', [
        'password' => 'new_password',
        'password_confirmation' => 'not_confirmed',
    ])->assertJsonValidationErrors(['password' => 'Lösenorden är inte lika.']);

    $this->postJson('/profile/password', [
        'password' => '12345',
        'password_confirmation' => '12345',
    ])->assertJsonValidationErrors(['password' => 'Lösenordet måste vara minst 6 tecken.']);
});

test('a user can update their password', function () {
    $user = User::factory()->create(['password' => bcrypt('old_password')]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'WRONG',
    ]);

    $this->assertNull(auth()->id());

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'old_password',
    ]);

    $this->assertEquals($user->id, auth()->id());

    $this->json('post', '/profile/password', [
        'password' => 'new_password',
        'password_confirmation' => 'not_confirmed',
    ])->assertStatus(422);

    $this->post('/profile/password', [
        'password' => 'new_password',
        'password_confirmation' => 'new_password',
    ])->assertRedirect();

    $this->post('/logout');
    $this->assertNull(auth()->id());

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'old_password',
    ]);
    $this->assertNull(auth()->id());

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'new_password',
    ]);

    $this->assertEquals($user->id, auth()->id());
});

test('a new password signs the member out everywhere else, but keeps the app that changed it signed in', function (bool $inApp) {
    $user = login(User::factory()->create(['remember_token' => 'old-token']));
    $cookie = Auth::getRecallerName();

    $response = $this->withCookies($inApp ? [$cookie => "{$user->id}|old-token|hash"] : [])
        ->post('/profile/password', ['password' => 'new_password', 'password_confirmation' => 'new_password'])
        ->assertRedirect();

    $token = $user->fresh()->remember_token;
    expect($token)->not->toBe('old-token');
    $inApp
        ? expect($response->getCookie($cookie)->getValue())->toContain("|{$token}|")
        : $response->assertCookieMissing($cookie);
})->with(['in the app' => true, 'in a browser' => false]);

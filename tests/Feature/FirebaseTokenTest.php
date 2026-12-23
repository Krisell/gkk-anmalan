<?php

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

beforeEach(function () {
    $key = \openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    \openssl_pkey_export($key, $privateKey);
    $this->publicKey = \openssl_pkey_get_details($key)['key'];

    config([
        'firebase.private_key' => $privateKey,
        'firebase.service_account_email' => 'test@example.iam.gserviceaccount.com',
    ]);
});

test('an administrator gets a sign-in to Firebase', function (string $role) {
    login($admin = User::factory()->create(['role' => $role]));

    $response = $this->getJson('/admin/firebase-token')->assertOk();
    $claims = JWT::decode($response->json('token'), new Key($this->publicKey, 'RS256'));

    // database.rules.json lets this claim write slideshow/control and slideshow/commands.
    expect($claims->claims->type)->toBe('admin')
        ->and($claims->uid)->toBe($admin->id);
})->with(['admin', 'superadmin']);

test('a guest gets no sign-in to Firebase', function () {
    $this->getJson('/admin/firebase-token')->assertUnauthorized()->assertJsonMissingPath('token');
    $this->get('/admin/firebase-token')->assertRedirect(route('login'));
});

test('a member gets no sign-in to Firebase', function () {
    login();
    $this->getJson('/admin/firebase-token')->assertUnauthorized()->assertJsonMissingPath('token');

    login(User::factory()->inactivated()->create());
    $this->getJson('/admin/firebase-token')->assertUnauthorized()->assertJsonMissingPath('token');
});

test('an inactivated administrator gets no sign-in to Firebase', function (string $role) {
    login(User::factory()->inactivated()->create(['role' => $role]));

    $this->getJson('/admin/firebase-token')->assertRedirect('/inactivated');
})->with(['admin', 'superadmin']);

<?php

use App\Models\User;

test('the text of the landing page is in the HTML, without JavaScript', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['<h1', 'Kraftsportklubb', 'Prova på-tävling i styrkelyft', 'Styrka kommer från gemenskap', 'Marklyft'], false)
        ->assertSee('href="/prova-pa"', false)
        ->assertDontSee('Logga ut');
});

test('the menu is the same as on the other pages', function () {
    $links = \json_decode(\file_get_contents(resource_path('js/layouts/publicLinks.json')), true);

    expect($links)->not->toBeEmpty();

    foreach ($links as $link) {
        $this->get('/')->assertSee('href="'.$link['href'].'"', false)->assertSee($link['name']);
        $this->get($link['href'])->assertOk();
    }
});

test('a signed-in member can sign out from the landing page', function () {
    $user = login();

    $this->get('/')->assertSee('action="/logout"', false)->assertSee($user->email);
    $this->post('/logout')->assertRedirect('/insidan');
    $this->assertGuest();
});

test('an admin can stop impersonating from the landing page', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $this->actingAs($admin)->post("/admin/impersonate/{$member->id}");

    $this->get('/')->assertSee("Inloggad som {$member->email}")->assertSee('value="delete"', false);
    $this->post('/impersonate', ['_method' => 'delete'])->assertRedirect('/admin/accounts');
    expect(auth()->id())->toBe($admin->id);
});

test('every size of the photos on the landing page exists', function () {
    \preg_match_all('#/img/[\w/-]+\.webp#', $this->get('/')->getContent(), $images);

    expect($images[0])->not->toBeEmpty();

    foreach ($images[0] as $image) {
        expect(public_path($image))->toBeFile();
    }
});

test('the photos on the landing page are described, apart from the one that is only a background', function () {
    \preg_match_all('/<img[^>]*>/', $this->get('/')->getContent(), $images);

    $undescribed = \array_values(\array_filter($images[0], fn ($image) => ! \preg_match('/alt="[^"]+"/', $image)));

    expect($undescribed)->toHaveCount(1)
        ->and($undescribed[0])->toContain('opacity-30');
});

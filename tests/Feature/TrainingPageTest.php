<?php

use Inertia\Testing\AssertableInertia;

test('the training page has an address of its own', function () {
    $this->get('/traning')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Site/Training'));
});

test('the old training programs address redirects to the training page', function () {
    $this->get('/traningsprogram')->assertRedirect('/traning');
});

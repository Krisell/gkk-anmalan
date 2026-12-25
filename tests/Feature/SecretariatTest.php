<?php

use Inertia\Testing\AssertableInertia;

test('the secretariat page is served at /sek', function () {
    $this->get('/sek')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Screens/Secretariat'));
});

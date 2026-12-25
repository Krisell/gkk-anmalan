<?php

use Inertia\Testing\AssertableInertia;

test('records page can be viewed', function () {
    $this->get('/klubbrekord')->assertInertia(fn (AssertableInertia $page) => $page->component('Site/Records')->has('results'));
});

<?php

test('an administrator can open the slideshow page', function () {
    loginAdmin();

    $this->get('/admin/slideshow')->assertOk()->assertSee('gkk-admin-slideshow', false);
});

test('the old live control address leads to the slideshow page', function () {
    loginAdmin();

    $this->get('/admin/slideshow/live')->assertRedirect('/admin/slideshow');
});

test('members and guests cannot open the slideshow page', function () {
    $this->get('/admin/slideshow')->assertRedirect();
    $this->get('/admin/slideshow/live')->assertRedirect();

    login();
    $this->get('/admin/slideshow')->assertUnauthorized();
    $this->get('/admin/slideshow/live')->assertUnauthorized();
});

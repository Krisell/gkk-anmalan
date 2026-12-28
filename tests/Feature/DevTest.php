<?php

test('the superadmin may load dev routes', function () {
    $this->json('get', '/admin/dev/opcache')->assertUnauthorized();

    login();

    $this->json('get', '/admin/dev/opcache')->assertUnauthorized();

    loginAdmin();

    $this->json('get', '/admin/dev/opcache')->assertUnauthorized();

    loginSuperadmin();

    $this->json('get', '/admin/dev/opcache')->assertOk();
});

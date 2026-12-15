<?php

test('the training page lists the training programs', function () {
    $this->get('/traning')
        ->assertOk()
        ->assertSee('Träning &amp; träningsprogram', false)
        ->assertSee('Beard Press')
        ->assertSee('Carl Öbergs bänkpressprogram')
        ->assertSee('12W4X av Valdemar Alsin')
        ->assertSee('https://www.styrkelabbet.se/traningsprogram/')
        ->assertSee('https://liftvault.com/programs/');
});

test('the old training programs address redirects to the training page', function () {
    $this->get('/traningsprogram')->assertRedirect('/traning');
});

test('the documents page no longer lists the training programs', function () {
    $this->get('/dokument')
        ->assertOk()
        ->assertDontSee('Beard Press');
});

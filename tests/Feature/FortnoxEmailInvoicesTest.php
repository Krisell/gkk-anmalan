<?php

use App\Models\Payment;
use App\Services\Fortnox;
use Illuminate\Support\Facades\Http;

test('command only marks an invoice as emailed when fortnox could send it', function () {
    $fortnox = Mockery::mock(Fortnox::class);
    $fortnox->shouldReceive('token')->andReturn('test-token');
    $this->app->instance(Fortnox::class, $fortnox);

    [$failing, $working] = collect(['101', '102'])->map(fn ($number) => Payment::factory()->create([
        'fortnox_invoice_document_number' => $number,
        'fortnox_invoice_emailed_at' => null,
    ]));

    Http::fake([
        'https://api.fortnox.se/3/invoices/101/email' => Http::response([], 500),
        'https://api.fortnox.se/3/invoices/102/email' => Http::response(['Invoice' => []], 200),
    ]);

    $this->artisan('fortnox:email-invoices')
        ->expectsConfirmation('2 fakturor kommer skickas ut via mail. Vill du fortsätta?', 'yes')
        ->expectsOutput("Kunde inte skicka faktura 101 till {$failing->user->email}.")
        ->expectsOutput("Faktura skickad till {$working->user->email}.")
        ->assertExitCode(0);

    expect($failing->fresh()->fortnox_invoice_emailed_at)->toBeNull();
    expect($working->fresh()->fortnox_invoice_emailed_at)->not->toBeNull();
});

<?php

use App\Models\Payment;
use App\Services\Fortnox;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();

    $this->mock(Fortnox::class)->shouldReceive('token')->andReturn('test-token');
});

test('command checks the remaining invoices when some of them could not be checked', function () {
    $payments = collect(['101', '102', '103', '104'])->map(fn ($number) => Payment::factory()->create([
        'fortnox_invoice_document_number' => $number,
    ]));

    Http::fake([
        'https://api.fortnox.se/3/invoices/101' => Http::response(['ErrorInformation' => ['Error' => 1, 'Message' => 'Kan inte hitta dokumentet.', 'Code' => 1]], 404),
        'https://api.fortnox.se/3/invoices/102' => Http::failedConnection(),
        'https://api.fortnox.se/3/invoices/103' => Http::response(['Invoice' => ['FinalPayDate' => null]]),
        'https://api.fortnox.se/3/invoices/104' => Http::response(['Invoice' => ['FinalPayDate' => '2026-04-15']]),
    ]);

    $this->artisan('fortnox:verify-payment --all')
        ->expectsOutput('Faktura 101 kunde inte kontrolleras: Kan inte hitta dokumentet.')
        ->expectsOutput('Faktura 102 kunde inte kontrolleras: Fortnox svarade inte')
        ->expectsOutput('Faktura 104 är markerad som betald.')
        ->assertFailed();

    expect($payments->map(fn ($payment) => $payment->fresh()->state)->all())->toBe([null, null, null, 'PAID']);
});

test('command succeeds when all invoices could be checked, also the unpaid ones', function () {
    Payment::factory()->create(['fortnox_invoice_document_number' => '101']);

    Http::fake(['https://api.fortnox.se/3/invoices/101' => Http::response(['Invoice' => ['FinalPayDate' => null]])]);

    $this->artisan('fortnox:verify-payment --all')->assertSuccessful();
});

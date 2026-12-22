<?php

use App\Models\User;
use App\Services\Fortnox;
use Illuminate\Support\Facades\Http;

test('command syncs the remaining members when some of them fail', function () {
    Http::preventStrayRequests();
    $this->mock(Fortnox::class)->shouldReceive('token')->andReturn('test-token');

    [$rejected, $unanswered, $working] = User::factory(3)->create(['fortnox_customer_id' => null]);

    Http::fake(fn ($request) => match (true) {
        $request->method() === 'GET' => Http::response(['Customers' => []]),
        $request['Customer']['Email'] === $rejected->email => Http::response(['ErrorInformation' => ['error' => 1, 'message' => 'Ogiltig e-postadress.', 'code' => 1]], 400),
        $request['Customer']['Email'] === $unanswered->email => Http::failedConnection()($request, []),
        default => Http::response(['Customer' => ['CustomerNumber' => 'CUST-new']], 201),
    });

    $this->artisan('gkk:sync-fortnox-customers')
        ->expectsConfirmation('Found 0 customers in Fortnox. Do you want to continue?', 'yes')
        ->expectsConfirmation('Found 3 active users without Fortnox connection in the database. Do you want to sync these?', 'yes')
        ->expectsOutput("Failed to sync user {$rejected->first_name} {$rejected->last_name}: Ogiltig e-postadress.")
        ->expectsOutput("Failed to sync user {$unanswered->first_name} {$unanswered->last_name}: Fortnox svarade inte")
        ->assertExitCode(0);

    expect($rejected->fresh()->fortnox_customer_id)->toBeNull();
    expect($unanswered->fresh()->fortnox_customer_id)->toBeNull();
    expect($working->fresh()->fortnox_customer_id)->toBe('CUST-new');
});

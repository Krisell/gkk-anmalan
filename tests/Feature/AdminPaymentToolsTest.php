<?php

use App\Mail\UnpaidFeeReminderMail;
use App\Models\Competition;
use App\Models\CompetitionRegistration;
use App\Models\Payment;
use App\Models\User;
use App\Services\Fortnox;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

function mockFortnoxToken(): void
{
    $mock = Mockery::mock(Fortnox::class);
    $mock->shouldReceive('token')->andReturn('test-token');
    app()->instance(Fortnox::class, $mock);
}

/** Runs a tool like the page does: one request per row, continuing after the last handled one. */
function runPaymentTool(string $tool, array $params = []): array
{
    $rows = [];

    do {
        $row = test()->postJson("/admin/payment-tools/{$tool}/execute", $params)->assertOk()->json();
        $rows[] = $row;
        $params['after_id'] = $row['id'] ?? null;
    } while ($row['remaining'] > 0 && \count($rows) < 10);

    return $rows;
}

// --- Auth ---

test('unauthenticated users cannot access payment tools', function () {
    $this->get('/admin/payment-tools')->assertRedirect();
});

test('non-admin users cannot access payment tools', function () {
    login();

    $this->get('/admin/payment-tools')->assertStatus(401);
});

test('admin users can access payment tools index', function () {
    loginAdmin();

    $this->get('/admin/payment-tools')->assertSuccessful();
});

// --- Generate Membership Payments: Preview ---

test('preview memberships returns count of eligible members', function () {
    loginAdmin(); // admin user is also eligible

    User::factory(3)->create(['birth_year' => 1990]);
    User::factory()->inactivated()->create();
    User::factory()->honorary()->create();

    $response = $this->postJson('/admin/payment-tools/generate-memberships/preview', [
        'year' => now()->year,
    ]);

    $response->assertOk();
    // 3 created + 1 admin user = 4 eligible
    expect($response->json('count'))->toBe(4);
});

test('preview memberships excludes users with existing payment', function () {
    loginAdmin(); // admin user is also eligible

    $users = User::factory(3)->create(['birth_year' => 1990]);

    Payment::factory()->create([
        'user_id' => $users[0]->id,
        'type' => 'MEMBERSHIP',
        'year' => now()->year,
    ]);

    $response = $this->postJson('/admin/payment-tools/generate-memberships/preview', [
        'year' => now()->year,
    ]);

    $response->assertOk();
    // 2 without payment + 1 admin user = 3 eligible
    expect($response->json('count'))->toBe(3);
});

// --- Generate Membership Payments: Execute ---

test('execute memberships creates payment records for eligible members', function () {
    loginAdmin(); // admin user is also eligible
    $this->travelTo('2025-01-03');

    $normalUser = User::factory()->create(['birth_year' => 1990]);
    $youngUser = User::factory()->create(['birth_year' => now()->subYears(20)->year]);
    $studentUser = User::factory()->student()->create(['birth_year' => 1990]);

    $response = $this->postJson('/admin/payment-tools/generate-memberships/execute', [
        'year' => 2025,
    ]);

    $response->assertOk();
    // 3 created + 1 admin user = 4
    expect($response->json('count'))->toBe(4);

    $this->assertDatabaseHas(Payment::class, [
        'user_id' => $normalUser->id,
        'type' => 'MEMBERSHIP',
        'year' => 2025,
        'sek_amount' => 1500,
        'sek_discount' => 0,
        'modifier' => null,
    ]);

    $this->assertDatabaseHas(Payment::class, [
        'user_id' => $youngUser->id,
        'type' => 'MEMBERSHIP',
        'year' => 2025,
        'sek_amount' => 700,
        'modifier' => 'AGE_DISCOUNT',
    ]);

    $this->assertDatabaseHas(Payment::class, [
        'user_id' => $studentUser->id,
        'type' => 'MEMBERSHIP',
        'year' => 2025,
        'sek_amount' => 700,
        'modifier' => 'STUDENT_DISCOUNT',
    ]);
});

test('execute memberships skips honorary and inactivated members', function () {
    loginAdmin(); // admin user is also eligible

    User::factory()->create();
    $honorary = User::factory()->honorary()->create();
    $inactive = User::factory()->inactivated()->create();

    $response = $this->postJson('/admin/payment-tools/generate-memberships/execute', [
        'year' => now()->year,
    ]);

    $response->assertOk();
    // 1 created + 1 admin user = 2
    expect($response->json('count'))->toBe(2);

    $this->assertDatabaseMissing(Payment::class, ['user_id' => $honorary->id]);
    $this->assertDatabaseMissing(Payment::class, ['user_id' => $inactive->id]);
});

test('execute memberships applies half year discount after june 15', function () {
    loginAdmin();
    $this->travelTo('2025-06-18');

    $user = User::factory()->create(['birth_year' => 1990]);

    $this->postJson('/admin/payment-tools/generate-memberships/execute', ['year' => 2025]);

    $this->assertDatabaseHas(Payment::class, [
        'user_id' => $user->id,
        'sek_amount' => 1500,
        'sek_discount' => 750,
    ]);
});

test('execute memberships applies quarter year discount after september 15', function () {
    loginAdmin();
    $this->travelTo('2025-09-18');

    $user = User::factory()->create(['birth_year' => 1990]);

    $this->postJson('/admin/payment-tools/generate-memberships/execute', ['year' => 2025]);

    $this->assertDatabaseHas(Payment::class, [
        'user_id' => $user->id,
        'sek_amount' => 1500,
        'sek_discount' => 1125,
    ]);
});

test('execute memberships only reduces the fee for late joiners in the current year', function (int $year, int $discount) {
    loginAdmin();
    $this->travelTo('2026-12-22');

    $user = User::factory()->create(['birth_year' => 1990]);

    $this->postJson('/admin/payment-tools/generate-memberships/execute', ['year' => $year])->assertOk();

    $this->assertDatabaseHas(Payment::class, [
        'user_id' => $user->id,
        'year' => $year,
        'sek_amount' => 1500,
        'sek_discount' => $discount,
    ]);
})->with([
    'next year' => [2027, 0],
    'current year' => [2026, 1125],
    'past year' => [2025, 0],
]);

test('execute memberships does not create duplicates', function () {
    loginAdmin();

    $user = User::factory()->create(['birth_year' => 1990]);

    $this->postJson('/admin/payment-tools/generate-memberships/execute', ['year' => now()->year]);
    $this->postJson('/admin/payment-tools/generate-memberships/execute', ['year' => now()->year]);

    expect(Payment::where('user_id', $user->id)->where('type', 'MEMBERSHIP')->count())->toBe(1);
});

test('memberships skips members without a birth year and tells who they are', function () {
    loginAdmin(); // admin user is also eligible

    $user = User::factory()->create([
        'first_name' => 'Anna',
        'last_name' => 'Andersson',
        'email' => 'anna@example.com',
        'birth_year' => null,
    ]);
    User::factory()->inactivated()->create(['birth_year' => null]);
    User::factory()->honorary()->create(['birth_year' => null]);

    $messages = [['message' => 'Anna Andersson (anna@example.com) saknar födelseår och får ingen avgift.']];

    $this->postJson('/admin/payment-tools/generate-memberships/preview', ['year' => 2027])
        ->assertOk()
        ->assertJson(['count' => 1])
        ->assertJsonPath('warnings', $messages);

    $this->postJson('/admin/payment-tools/generate-memberships/execute', ['year' => 2027])
        ->assertOk()
        ->assertJson(['count' => 1])
        ->assertJsonPath('failures', $messages);

    $this->assertDatabaseMissing(Payment::class, ['user_id' => $user->id]);

    $user->update(['birth_year' => 1990]);

    $this->postJson('/admin/payment-tools/generate-memberships/execute', ['year' => 2027])
        ->assertOk()
        ->assertJson(['count' => 1, 'failures' => []]);

    $this->assertDatabaseHas(Payment::class, ['user_id' => $user->id, 'year' => 2027, 'sek_amount' => 1500]);
});

// --- Generate License Payments: Preview ---

test('preview licenses returns count of users needing licenses', function () {
    loginAdmin();

    $competition = Competition::factory()->create(['date' => now()->year.'-06-01']);
    $user = User::factory()->create();

    CompetitionRegistration::factory()->create([
        'user_id' => $user->id,
        'competition_id' => $competition->id,
        'status' => true,
    ]);

    $response = $this->postJson('/admin/payment-tools/generate-licenses/preview', [
        'year' => now()->year,
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(1);
});

test('preview licenses excludes users with existing license', function () {
    loginAdmin();

    $competition = Competition::factory()->create(['date' => now()->year.'-06-01']);
    $user = User::factory()->create();

    CompetitionRegistration::factory()->create([
        'user_id' => $user->id,
        'competition_id' => $competition->id,
        'status' => true,
    ]);

    Payment::factory()->create([
        'user_id' => $user->id,
        'type' => 'SSFLICENSE',
        'year' => now()->year,
    ]);

    $response = $this->postJson('/admin/payment-tools/generate-licenses/preview', [
        'year' => now()->year,
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(0);
});

test('preview licenses only includes users with active registrations', function () {
    loginAdmin();

    $competition = Competition::factory()->create(['date' => now()->year.'-06-01']);
    $user = User::factory()->create();

    CompetitionRegistration::factory()->create([
        'user_id' => $user->id,
        'competition_id' => $competition->id,
        'status' => false,
    ]);

    $response = $this->postJson('/admin/payment-tools/generate-licenses/preview', [
        'year' => now()->year,
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(0);
});

// --- Generate License Payments: Execute ---

test('execute licenses creates license payments using SSFLicense class', function () {
    loginAdmin();

    $competition = Competition::factory()->create(['date' => '2026-06-01']);

    $adultUser = User::factory()->create(['birth_year' => 2026 - 30]);
    $youthUser = User::factory()->create(['birth_year' => 2026 - 17]);

    foreach ([$adultUser, $youthUser] as $user) {
        CompetitionRegistration::factory()->create([
            'user_id' => $user->id,
            'competition_id' => $competition->id,
            'status' => true,
        ]);
    }

    $response = $this->postJson('/admin/payment-tools/generate-licenses/execute', [
        'year' => 2026,
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(2);

    $this->assertDatabaseHas(Payment::class, [
        'user_id' => $adultUser->id,
        'type' => 'SSFLICENSE',
        'year' => 2026,
        'sek_amount' => 1050,
    ]);

    $this->assertDatabaseHas(Payment::class, [
        'user_id' => $youthUser->id,
        'type' => 'SSFLICENSE',
        'year' => 2026,
        'sek_amount' => 300,
        'modifier' => 'YOUTH',
    ]);
});

test('licenses can be created for the members registered for one competition', function () {
    loginAdmin();

    [$first, $second] = [
        Competition::factory()->create(['date' => '2027-01-23', 'name' => 'Serie 1']),
        Competition::factory()->create(['date' => '2027-05-08', 'name' => 'Serie 2']),
    ];
    [$inFirst, $inBoth, $inSecond, $declined] = User::factory(4)->create();

    foreach ([[$inFirst, $first], [$inBoth, $first], [$inBoth, $second], [$inSecond, $second]] as [$user, $competition]) {
        CompetitionRegistration::factory()->create([
            'user_id' => $user->id,
            'competition_id' => $competition->id,
            'status' => true,
        ]);
    }

    CompetitionRegistration::factory()->create([
        'user_id' => $declined->id,
        'competition_id' => $first->id,
        'status' => false,
    ]);

    $params = ['year' => 2027, 'competition_id' => $first->id];

    $this->postJson('/admin/payment-tools/generate-licenses/preview', $params)
        ->assertOk()
        ->assertJson(['count' => 2, 'message' => '2 användare anmälda till Serie 1 saknar licens för 2027.']);

    $this->postJson('/admin/payment-tools/generate-licenses/execute', $params)->assertOk()->assertJson(['count' => 2]);

    expect(Payment::where('type', 'SSFLICENSE')->where('year', 2027)->pluck('user_id')->sort()->values()->all())
        ->toBe([$inFirst->id, $inBoth->id]);

    // The one in both competitions has already got their license
    $this->postJson('/admin/payment-tools/generate-licenses/execute', ['year' => 2027, 'competition_id' => $second->id])
        ->assertOk()
        ->assertJson(['count' => 1]);

    expect(Payment::where('type', 'SSFLICENSE')->where('user_id', $inBoth->id)->count())->toBe(1);
    $this->assertDatabaseHas(Payment::class, ['user_id' => $inSecond->id, 'type' => 'SSFLICENSE', 'year' => 2027]);
});

test('licenses are not created for a competition in another year, or for a choice that is not a competition', function () {
    loginAdmin();

    $competition = Competition::factory()->create(['date' => '2026-06-01']);
    CompetitionRegistration::factory()->create([
        'user_id' => User::factory()->create()->id,
        'competition_id' => $competition->id,
        'status' => true,
    ]);

    $url = '/admin/payment-tools/generate-licenses/execute';

    $this->postJson($url, ['year' => 2027, 'competition_id' => $competition->id])->assertOk()->assertJson(['count' => 0]);
    $this->postJson($url, ['year' => 2026, 'competition_id' => 0])->assertOk()->assertJson(['count' => 0]);
    $this->postJson($url, ['year' => 2026, 'competition_id' => 'all'])->assertStatus(422);

    $this->assertDatabaseCount(Payment::class, 0);
});

// --- Create Competition Payments: Preview ---

test('preview competition payments returns counts and breakdown', function () {
    loginAdmin();

    $competition = Competition::factory()->create([
        'name' => 'Test Tävling',
        'date' => now()->addDays(30),
        'show_status' => 'show',
    ]);

    $senior = User::factory()->create(['birth_year' => 1990]);
    $junior = User::factory()->create(['birth_year' => 2010]);

    CompetitionRegistration::factory()->create([
        'competition_id' => $competition->id,
        'user_id' => $senior->id,
        'status' => 1,
    ]);

    CompetitionRegistration::factory()->create([
        'competition_id' => $competition->id,
        'user_id' => $junior->id,
        'status' => 1,
    ]);

    $response = $this->postJson('/admin/payment-tools/competition-payments/preview', [
        'competition_id' => $competition->id,
        'senior_amount' => 500,
        'junior_amount' => 300,
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(2);
    expect($response->json('seniors'))->toBe(1);
    expect($response->json('juniors'))->toBe(1);
    expect($response->json('competition_name'))->toBe('Test Tävling');
});

// --- Create Competition Payments: Execute ---

test('execute competition payments creates records with correct amounts', function () {
    loginAdmin();

    $competition = Competition::factory()->create([
        'date' => now()->addDays(30),
        'show_status' => 'show',
    ]);

    $senior = User::factory()->create(['birth_year' => 1990]);
    $junior = User::factory()->create(['birth_year' => 2010]);

    CompetitionRegistration::factory()->create([
        'competition_id' => $competition->id,
        'user_id' => $senior->id,
        'status' => 1,
    ]);

    CompetitionRegistration::factory()->create([
        'competition_id' => $competition->id,
        'user_id' => $junior->id,
        'status' => 1,
    ]);

    $response = $this->postJson('/admin/payment-tools/competition-payments/execute', [
        'competition_id' => $competition->id,
        'senior_amount' => 500,
        'junior_amount' => 300,
    ]);

    $response->assertOk();
    expect($response->json('created'))->toBe(2);
    expect($response->json('skipped'))->toBe(0);

    $this->assertDatabaseHas(Payment::class, [
        'user_id' => $senior->id,
        'competition_id' => $competition->id,
        'type' => 'COMPETITION',
        'sek_amount' => 500,
    ]);

    $this->assertDatabaseHas(Payment::class, [
        'user_id' => $junior->id,
        'competition_id' => $competition->id,
        'type' => 'COMPETITION',
        'sek_amount' => 300,
    ]);
});

test('competition payments created before new year are not created again after it', function () {
    loginAdmin();
    $this->travelTo('2026-12-20');

    $competition = Competition::factory()->create(['date' => '2027-01-23', 'show_status' => 'show']);
    $early = CompetitionRegistration::factory()->create(['competition_id' => $competition->id, 'status' => 1]);

    $payload = ['competition_id' => $competition->id, 'senior_amount' => 500, 'junior_amount' => 300];

    $this->postJson('/admin/payment-tools/competition-payments/execute', $payload)
        ->assertJson(['created' => 1, 'skipped' => 0]);

    $this->travelTo('2027-01-05');
    $late = CompetitionRegistration::factory()->create(['competition_id' => $competition->id, 'status' => 1]);

    $this->postJson('/admin/payment-tools/competition-payments/preview', $payload)
        ->assertJson(['count' => 1, 'existing' => 1]);

    $this->postJson('/admin/payment-tools/competition-payments/execute', $payload)
        ->assertJson(['created' => 1, 'skipped' => 1]);

    expect(Payment::where('user_id', $early->user_id)->pluck('year')->all())->toEqual([2026]);
    expect(Payment::where('user_id', $late->user_id)->pluck('year')->all())->toEqual([2027]);
});

test('preview competition payments counts a member with two payments once', function () {
    loginAdmin();

    $competition = Competition::factory()->create(['show_status' => 'show']);
    $registrations = CompetitionRegistration::factory(2)->create(['competition_id' => $competition->id, 'status' => 1]);

    foreach ([2025, 2026] as $year) {
        Payment::factory()->create([
            'user_id' => $registrations[0]->user_id,
            'competition_id' => $competition->id,
            'type' => 'COMPETITION',
            'year' => $year,
        ]);
    }

    $this->postJson('/admin/payment-tools/competition-payments/preview', ['competition_id' => $competition->id])
        ->assertJson(['count' => 1, 'existing' => 1]);
});

test('execute competition payments skips existing payments', function () {
    loginAdmin();

    $competition = Competition::factory()->create([
        'date' => now()->addDays(30),
        'show_status' => 'show',
    ]);

    $user = User::factory()->create(['birth_year' => 1990]);

    CompetitionRegistration::factory()->create([
        'competition_id' => $competition->id,
        'user_id' => $user->id,
        'status' => 1,
    ]);

    Payment::factory()->create([
        'user_id' => $user->id,
        'competition_id' => $competition->id,
        'type' => 'COMPETITION',
        'year' => now()->year,
    ]);

    $response = $this->postJson('/admin/payment-tools/competition-payments/execute', [
        'competition_id' => $competition->id,
        'senior_amount' => 500,
        'junior_amount' => 300,
    ]);

    $response->assertOk();
    expect($response->json('created'))->toBe(0);
    expect($response->json('skipped'))->toBe(1);
});

// --- Sync Fortnox Customers: Preview ---

test('preview sync customers returns count of users without fortnox id', function () {
    loginAdmin();

    User::factory(2)->create(['fortnox_customer_id' => null]);
    User::factory()->create(['fortnox_customer_id' => 'GKK-123']);

    $response = $this->postJson('/admin/payment-tools/sync-customers/preview');

    $response->assertOk();
    // Count includes the admin user created by loginAdmin() who also lacks fortnox_customer_id
    expect($response->json('count'))->toBeGreaterThanOrEqual(2);
});

// --- Create Fortnox Invoices: Preview ---

test('preview create invoices returns count of payments needing invoices', function () {
    loginAdmin();

    Payment::factory(3)->create([
        'type' => 'MEMBERSHIP',
        'year' => now()->year,
        'fortnox_invoice_document_number' => null,
        'state' => null,
    ]);

    Payment::factory()->create([
        'type' => 'MEMBERSHIP',
        'year' => now()->year,
        'fortnox_invoice_document_number' => '12345',
        'state' => null,
    ]);

    $response = $this->postJson('/admin/payment-tools/create-invoices/preview', [
        'type' => 'MEMBERSHIP',
        'year' => now()->year,
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(3);
});

test('preview create invoices filters by type', function () {
    loginAdmin();

    Payment::factory(2)->create([
        'type' => 'MEMBERSHIP',
        'year' => now()->year,
        'fortnox_invoice_document_number' => null,
        'state' => null,
    ]);

    Payment::factory()->create([
        'type' => 'SSFLICENSE',
        'year' => now()->year,
        'fortnox_invoice_document_number' => null,
        'state' => null,
    ]);

    $response = $this->postJson('/admin/payment-tools/create-invoices/preview', [
        'type' => 'SSFLICENSE',
        'year' => now()->year,
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(1);
});

// --- Email Invoices: Preview ---

test('preview email invoices returns count of unsent invoices', function () {
    loginAdmin();

    Payment::factory(2)->create([
        'fortnox_invoice_document_number' => '12345',
        'fortnox_invoice_emailed_at' => null,
    ]);

    Payment::factory()->create([
        'fortnox_invoice_document_number' => '12346',
        'fortnox_invoice_emailed_at' => now(),
    ]);

    $response = $this->postJson('/admin/payment-tools/email-invoices/preview');

    $response->assertOk();
    expect($response->json('count'))->toBe(2);
});

// --- Verify Payments: Preview ---

test('preview verify payments returns count of unverified invoices', function () {
    loginAdmin();

    Payment::factory(3)->create([
        'fortnox_invoice_document_number' => '12345',
        'state' => null,
    ]);

    Payment::factory()->create([
        'fortnox_invoice_document_number' => '12346',
        'state' => 'PAID',
    ]);

    $response = $this->postJson('/admin/payment-tools/verify-payments/preview');

    $response->assertOk();
    expect($response->json('count'))->toBe(3);
});

// --- Remind Unpaid Fees: Preview ---

test('preview remind unpaid returns overdue payments', function () {
    loginAdmin();

    $user = User::factory()->create(['first_name' => 'Test', 'last_name' => 'User']);

    Payment::factory()->create([
        'user_id' => $user->id,
        'type' => 'MEMBERSHIP',
        'year' => now()->year,
        'state' => null,
        'sek_amount' => 1500,
        'sek_discount' => 0,
        'fortnox_invoice_emailed_at' => now()->subDays(45),
    ]);

    // This one is too recent, should not be included
    Payment::factory()->create([
        'type' => 'MEMBERSHIP',
        'year' => now()->year,
        'state' => null,
        'fortnox_invoice_emailed_at' => now()->subDays(10),
    ]);

    $response = $this->postJson('/admin/payment-tools/remind-unpaid/preview', [
        'type' => 'ALL',
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(1);
    expect($response->json('items.0.user'))->toBe('Test User');
    expect($response->json('items.0.amount'))->toBe(1500);
});

test('preview remind unpaid filters by type', function () {
    loginAdmin();

    Payment::factory()->create([
        'type' => 'MEMBERSHIP',
        'state' => null,
        'fortnox_invoice_emailed_at' => now()->subDays(45),
    ]);

    Payment::factory()->create([
        'type' => 'SSFLICENSE',
        'state' => null,
        'fortnox_invoice_emailed_at' => now()->subDays(45),
    ]);

    $response = $this->postJson('/admin/payment-tools/remind-unpaid/preview', [
        'type' => 'MEMBERSHIP',
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(1);
});

// --- Remind Unpaid Fees: Execute ---

test('execute remind unpaid sends emails', function () {
    loginAdmin();
    Mail::fake();

    $user = User::factory()->create(['email' => 'test@example.com']);

    Payment::factory()->create([
        'user_id' => $user->id,
        'type' => 'MEMBERSHIP',
        'state' => null,
        'fortnox_invoice_emailed_at' => now()->subDays(45),
    ]);

    $response = $this->postJson('/admin/payment-tools/remind-unpaid/execute', [
        'type' => 'ALL',
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(1);

    Mail::assertSent(UnpaidFeeReminderMail::class, function ($mail) {
        return $mail->hasTo('test@example.com');
    });
});

test('execute remind unpaid does not send to paid or recent invoices', function () {
    loginAdmin();
    Mail::fake();

    // Paid - should not receive reminder
    Payment::factory()->create([
        'type' => 'MEMBERSHIP',
        'state' => 'PAID',
        'fortnox_invoice_emailed_at' => now()->subDays(45),
    ]);

    // Recent invoice - should not receive reminder
    Payment::factory()->create([
        'type' => 'MEMBERSHIP',
        'state' => null,
        'fortnox_invoice_emailed_at' => now()->subDays(10),
    ]);

    $response = $this->postJson('/admin/payment-tools/remind-unpaid/execute', [
        'type' => 'ALL',
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(0);

    Mail::assertNothingSent();
});

// --- Streaming Fortnox operations: Auth check ---

test('execute sync customers returns error when fortnox not activated', function () {
    loginAdmin();

    $response = $this->postJson('/admin/payment-tools/sync-customers/execute');

    $response->assertStatus(422);
    expect($response->json('error'))->toContain('Fortnox');
});

test('execute create invoices returns error when fortnox not activated', function () {
    loginAdmin();

    $response = $this->postJson('/admin/payment-tools/create-invoices/execute', [
        'type' => 'MEMBERSHIP',
        'year' => now()->year,
    ]);

    $response->assertStatus(422);
    expect($response->json('error'))->toContain('Fortnox');
});

test('execute email invoices returns error when fortnox not activated', function () {
    loginAdmin();

    $response = $this->postJson('/admin/payment-tools/email-invoices/execute');

    $response->assertStatus(422);
    expect($response->json('error'))->toContain('Fortnox');
});

test('execute verify payments returns error when fortnox not activated', function () {
    loginAdmin();

    $response = $this->postJson('/admin/payment-tools/verify-payments/execute');

    $response->assertStatus(422);
    expect($response->json('error'))->toContain('Fortnox');
});

// --- Single-record execute behavior ---

test('execute sync customers processes one user per call and reports remaining', function () {
    $admin = loginAdmin();
    $admin->update(['fortnox_customer_id' => 'CUST-admin']);
    mockFortnoxToken();

    User::factory(2)->create(['fortnox_customer_id' => null]);

    Http::fake([
        'https://api.fortnox.se/3/customers' => Http::response(['Customer' => ['CustomerNumber' => 'CUST-new']], 200),
    ]);

    $response = $this->postJson('/admin/payment-tools/sync-customers/execute');

    $response->assertOk();
    expect($response->json('processed'))->toBeTrue();
    expect($response->json('status'))->toBe('ok');
    expect($response->json('remaining'))->toBe(1);
    expect(User::whereNull('fortnox_customer_id')->count())->toBe(1);
});

test('execute sync customers returns processed false when nothing remains', function () {
    $admin = loginAdmin();
    $admin->update(['fortnox_customer_id' => 'CUST-admin']);
    mockFortnoxToken();

    Http::preventingStrayRequests();

    $response = $this->postJson('/admin/payment-tools/sync-customers/execute');

    $response->assertOk();
    expect($response->json('processed'))->toBeFalse();
    expect($response->json('remaining'))->toBe(0);
});

test('execute sync customers reports error status on fortnox failure', function () {
    $admin = loginAdmin();
    $admin->update(['fortnox_customer_id' => 'CUST-admin']);
    mockFortnoxToken();

    $user = User::factory()->create(['fortnox_customer_id' => null]);

    Http::fake([
        'https://api.fortnox.se/3/customers' => Http::response([], 500),
    ]);

    $response = $this->postJson('/admin/payment-tools/sync-customers/execute');

    $response->assertOk();
    expect($response->json('processed'))->toBeTrue();
    expect($response->json('status'))->toBe('error');
    expect($user->fresh()->fortnox_customer_id)->toBeNull();
});

test('sync customers tries every user once when fortnox rejects some of them', function () {
    $admin = loginAdmin();
    $admin->update(['fortnox_customer_id' => 'CUST-admin']);
    mockFortnoxToken();

    $users = User::factory(3)->create(['fortnox_customer_id' => null]);

    Http::fake(fn ($request) => $request['Customer']['Email'] === $users[1]->email
        ? Http::response(['Customer' => ['CustomerNumber' => 'CUST-new']], 201)
        : Http::response(['ErrorInformation' => ['error' => 1, 'message' => 'Ogiltig e-postadress.', 'code' => 1]], 400));

    $rows = runPaymentTool('sync-customers');

    expect(\array_column($rows, 'id'))->toBe($users->modelKeys());
    expect(\array_column($rows, 'status'))->toBe(['error', 'ok', 'error']);
    expect(\array_column($rows, 'remaining'))->toBe([2, 1, 0]);
    expect($rows[0]['message'])->toBe("{$users[0]->first_name} {$users[0]->last_name}: Ogiltig e-postadress.");
    expect($users[1]->fresh()->fortnox_customer_id)->toBe('CUST-new');
    Http::assertSentCount(3);
});

test('execute create invoices processes one payment per call and reports remaining', function () {
    loginAdmin();
    mockFortnoxToken();

    $user = User::factory()->create(['fortnox_customer_id' => 'CUST123']);
    Payment::factory(2)->create([
        'user_id' => $user->id,
        'type' => 'MEMBERSHIP',
        'year' => 2026,
        'sek_amount' => 500,
        'sek_discount' => 0,
        'modifier' => null,
        'fortnox_invoice_document_number' => null,
        'state' => null,
    ]);

    Http::fake([
        'https://api.fortnox.se/3/articles/GKK-MEMBERSHIP-2026' => Http::response(['Article' => []], 200),
        'https://api.fortnox.se/3/articles/GKK-MEMBERSHIP-2026-DISCOUNT' => Http::response(['Article' => []], 200),
        'https://api.fortnox.se/3/invoices' => Http::response(['Invoice' => ['DocumentNumber' => 'INV-1']], 200),
    ]);

    $response = $this->postJson('/admin/payment-tools/create-invoices/execute', [
        'type' => 'MEMBERSHIP',
        'year' => 2026,
    ]);

    $response->assertOk();
    expect($response->json('processed'))->toBeTrue();
    expect($response->json('status'))->toBe('ok');
    expect($response->json('remaining'))->toBe(1);
    expect(Payment::whereNotNull('fortnox_invoice_document_number')->count())->toBe(1);
});

test('create invoices tries every payment once when a member lacks a customer number', function () {
    loginAdmin();
    mockFortnoxToken();

    $withoutNumber = User::factory()->create(['fortnox_customer_id' => null]);
    $withNumber = User::factory()->create(['fortnox_customer_id' => 'CUST123']);
    $payments = collect([$withoutNumber, $withNumber])->map(fn ($user) => Payment::factory()->create([
        'user_id' => $user->id,
        'type' => 'MEMBERSHIP',
        'year' => 2026,
    ]));

    Http::fake([
        'https://api.fortnox.se/3/articles/*' => Http::response(['Article' => []], 200),
        'https://api.fortnox.se/3/invoices' => fn ($request) => $request['Invoice']['CustomerNumber'] === 'CUST123'
            ? Http::response(['Invoice' => ['DocumentNumber' => 'INV-1']], 201)
            : Http::response(['ErrorInformation' => ['error' => 1, 'message' => 'Kunde inte hitta kund.', 'code' => 2000433]], 400),
    ]);

    $rows = runPaymentTool('create-invoices', ['type' => 'MEMBERSHIP', 'year' => 2026]);

    expect(\array_column($rows, 'id'))->toBe($payments->pluck('id')->all());
    expect(\array_column($rows, 'status'))->toBe(['error', 'ok']);
    expect(\array_column($rows, 'remaining'))->toBe([1, 0]);
    expect($rows[0]['message'])->toEndWith("{$withoutNumber->last_name}: Kunde inte hitta kund.");
    expect($payments[0]->fresh()->fortnox_invoice_document_number)->toBeNull();
    expect($payments[1]->fresh()->fortnox_invoice_document_number)->toBe('INV-1');
});

test('create invoices tells when the article the invoice needs could not be created', function () {
    loginAdmin();
    mockFortnoxToken();
    Http::preventStrayRequests();

    $user = User::factory()->create(['fortnox_customer_id' => 'CUST123']);
    Payment::factory()->create(['user_id' => $user->id, 'type' => 'OTHER', 'year' => 2026]);

    Http::fake([
        'https://api.fortnox.se/3/articles/GKK-OTHER-2026' => Http::response([], 404),
        'https://api.fortnox.se/3/articles' => Http::response(['ErrorInformation' => ['error' => 1, 'message' => 'Behörighet saknas.', 'code' => 1]], 403),
        'https://api.fortnox.se/3/invoices' => Http::response(['ErrorInformation' => ['error' => 1, 'message' => 'Kunde inte hitta artikel.', 'code' => 1]], 400),
    ]);

    $rows = runPaymentTool('create-invoices', ['type' => 'OTHER', 'year' => 2026]);

    expect($rows)->toHaveCount(1);
    expect($rows[0]['status'])->toBe('error');
    expect($rows[0]['message'])->toEndWith("{$user->last_name}: Kunde inte hitta artikel. (Artikeln GKK-OTHER-2026 kunde inte skapas: Behörighet saknas.)");
});

test('execute create invoices returns processed false when nothing remains', function () {
    loginAdmin();
    mockFortnoxToken();

    Http::preventingStrayRequests();

    $response = $this->postJson('/admin/payment-tools/create-invoices/execute', [
        'type' => 'MEMBERSHIP',
        'year' => 2026,
    ]);

    $response->assertOk();
    expect($response->json('processed'))->toBeFalse();
    expect($response->json('remaining'))->toBe(0);
});

test('execute email invoices processes one invoice per call and reports remaining', function () {
    loginAdmin();
    mockFortnoxToken();

    $user = User::factory()->create(['email' => 'a@b.se']);
    Payment::factory(2)->create([
        'user_id' => $user->id,
        'fortnox_invoice_document_number' => '12345',
        'fortnox_invoice_emailed_at' => null,
    ]);

    Http::fake([
        'https://api.fortnox.se/3/invoices/*/email' => Http::response([], 200),
    ]);

    $response = $this->postJson('/admin/payment-tools/email-invoices/execute');

    $response->assertOk();
    expect($response->json('processed'))->toBeTrue();
    expect($response->json('status'))->toBe('ok');
    expect($response->json('remaining'))->toBe(1);
    expect(Payment::whereNotNull('fortnox_invoice_emailed_at')->count())->toBe(1);
});

test('email invoices keeps an invoice that fortnox could not send, so that it can be sent again', function () {
    loginAdmin();
    mockFortnoxToken();

    $payments = collect(['101', '102'])->map(fn ($number) => Payment::factory()->create([
        'fortnox_invoice_document_number' => $number,
        'fortnox_invoice_emailed_at' => null,
    ]));

    Http::fake([
        'https://api.fortnox.se/3/invoices/101/email' => Http::sequence()->push('', 500)->push(['Invoice' => []], 200),
        'https://api.fortnox.se/3/invoices/102/email' => Http::response(['Invoice' => []], 200),
    ]);

    $rows = runPaymentTool('email-invoices');

    expect(\array_column($rows, 'status'))->toBe(['error', 'ok']);
    expect(\array_column($rows, 'remaining'))->toBe([1, 0]);
    expect($rows[0]['message'])->toBe("Kunde inte skicka faktura 101 till {$payments[0]->user->email}: HTTP 500");
    expect($payments[0]->fresh()->fortnox_invoice_emailed_at)->toBeNull();
    expect($payments[1]->fresh()->fortnox_invoice_emailed_at)->not->toBeNull();

    // A new run starts from the beginning and only has the failed one left.
    $rows = runPaymentTool('email-invoices');

    expect(\array_column($rows, 'id'))->toBe([$payments[0]->id]);
    expect($payments[0]->fresh()->fortnox_invoice_emailed_at)->not->toBeNull();
});

test('execute email invoices returns processed false when nothing remains', function () {
    loginAdmin();
    mockFortnoxToken();

    Http::preventingStrayRequests();

    $response = $this->postJson('/admin/payment-tools/email-invoices/execute');

    $response->assertOk();
    expect($response->json('processed'))->toBeFalse();
    expect($response->json('remaining'))->toBe(0);
});

test('execute verify payments marks paid invoices and reports paid status', function () {
    loginAdmin();
    mockFortnoxToken();

    $payment = Payment::factory()->create([
        'fortnox_invoice_document_number' => '12345',
        'state' => null,
    ]);

    Http::fake([
        'https://api.fortnox.se/3/invoices/12345' => Http::response([
            'Invoice' => ['FinalPayDate' => '2026-04-15'],
        ], 200),
    ]);

    $response = $this->postJson('/admin/payment-tools/verify-payments/execute');

    $response->assertOk();
    expect($response->json('processed'))->toBeTrue();
    expect($response->json('paid'))->toBeTrue();
    expect($response->json('status'))->toBe('paid');
    expect($response->json('remaining'))->toBe(0);
    expect($payment->fresh()->state)->toBe('PAID');
});

test('execute verify payments leaves unpaid invoices unchanged', function () {
    loginAdmin();
    mockFortnoxToken();

    $payment = Payment::factory()->create([
        'fortnox_invoice_document_number' => '12345',
        'state' => null,
    ]);

    Http::fake([
        'https://api.fortnox.se/3/invoices/12345' => Http::response([
            'Invoice' => ['FinalPayDate' => null],
        ], 200),
    ]);

    $response = $this->postJson('/admin/payment-tools/verify-payments/execute');

    $response->assertOk();
    expect($response->json('processed'))->toBeTrue();
    expect($response->json('paid'))->toBeFalse();
    expect($response->json('status'))->toBe('unpaid');
    expect($payment->fresh()->state)->toBeNull();
});

test('verify payments checks every invoice once and reaches the ones after an unpaid invoice', function () {
    loginAdmin();
    mockFortnoxToken();

    $payments = collect(['101', '102', '103'])->map(fn ($number) => Payment::factory()->create([
        'fortnox_invoice_document_number' => $number,
    ]));

    Http::fake([
        'https://api.fortnox.se/3/invoices/101' => Http::response(['Invoice' => ['FinalPayDate' => null]], 200),
        'https://api.fortnox.se/3/invoices/102' => Http::response([], 500),
        'https://api.fortnox.se/3/invoices/103' => Http::response(['Invoice' => ['FinalPayDate' => '2026-04-15']], 200),
    ]);

    $rows = runPaymentTool('verify-payments');

    expect(\array_column($rows, 'id'))->toBe($payments->pluck('id')->all());
    expect(\array_column($rows, 'status'))->toBe(['unpaid', 'error', 'paid']);
    expect(\array_column($rows, 'remaining'))->toBe([2, 1, 0]);
    expect($payments->map(fn ($payment) => $payment->fresh()->state)->all())->toBe([null, null, 'PAID']);
    Http::assertSentCount(3);
});

test('execute verify payments returns processed false when nothing remains', function () {
    loginAdmin();
    mockFortnoxToken();

    Http::preventingStrayRequests();

    $response = $this->postJson('/admin/payment-tools/verify-payments/execute');

    $response->assertOk();
    expect($response->json('processed'))->toBeFalse();
    expect($response->json('remaining'))->toBe(0);
});

<?php

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\User;

test('a user has many payments', function () {
    $user = User::factory()->create();

    Payment::factory(2)->create([
        'user_id' => $user->id,
        'type' => 'MEMBERSHIP',
        'year' => 2022,
    ]);

    Payment::factory()->create([
        'user_id' => $user->id,
        'type' => 'COMPETITION',
        'sek_amount' => 700,
        'year' => 2022,
    ]);

    $this->assertCount(3, $user->payments);
});

test('an admin can mark user as paid', function () {
    login();

    $user = User::factory()->create();

    $payment = Payment::factory()->for($user)->create([
        'type' => 'MEMBERSHIP',
        'year' => 2022,
        'sek_amount' => 100,
    ]);

    $this->patch("/payments/{$payment->id}", [
        'state' => 'PAID',
    ])->assertStatus(403);

    loginAdmin();

    $this->patch("/payments/{$payment->id}", [
        'state' => 'PAID',
    ])->assertOk();

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => auth()->id(),
        'action' => "updated payment {$payment['id']}",
    ]);

    $this->assertDatabaseHas(ActivityLog::class, [
        'performed_by' => auth()->id(),
        'action' => 'payment-update',
        'data' => \json_encode([
            'payment_id' => $payment['id'],
            'state' => 'PAID',
        ]),
    ]);

    $this->assertDatabaseHas('payments', [
        'user_id' => $user->id,
        'type' => 'MEMBERSHIP',
        'year' => 2022,
        'sek_amount' => 100,
        'state' => 'PAID',
    ]);
});

test('an admin can mark a payment as not paid', function () {
    login();

    $user = User::factory()->create();

    $paymentA = Payment::factory()->for($user)->create(['year' => 2022, 'state' => 'PAID']);
    $paymentB = Payment::factory()->for($user)->create(['year' => 2021, 'state' => 'PAID']);

    loginAdmin();

    $this->patch("/payments/{$paymentA->id}")->assertOk();

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => auth()->id(),
        'action' => "updated payment {$paymentA->id}",
    ]);

    $this->assertDatabaseHas('payments', [
        'user_id' => $user->id,
        'type' => 'MEMBERSHIP',
        'year' => 2022,
        'state' => null,
    ]);

    $this->assertDatabaseHas('payments', [
        'user_id' => $user->id,
        'type' => 'MEMBERSHIP',
        'year' => 2021,
        'state' => 'PAID',
    ]);

    $this->patch("/payments/{$paymentB->id}")->assertOk();

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => auth()->id(),
        'action' => "updated payment {$paymentB->id}",
    ]);

    $this->assertDatabaseHas(ActivityLog::class, [
        'performed_by' => auth()->id(),
        'action' => 'payment-update',
        'data' => \json_encode([
            'payment_id' => $paymentB->id,
            'state' => null,
        ]),
    ]);

    $this->assertDatabaseHas('payments', [
        'user_id' => $user->id,
        'type' => 'MEMBERSHIP',
        'year' => 2021,
        'state' => null,
    ]);
});

test('a member cannot change the state of their own payment', function () {
    $user = login();

    $payment = Payment::factory()->for($user)->create(['year' => 2022, 'state' => null]);

    $this->patch("/payments/{$payment->id}", ['state' => 'PAID'])->assertForbidden();

    expect($payment->fresh()->state)->toBeNull();
});

test('members can view their own invoice but not the invoices of others', function () {
    $user = login();

    $own = Payment::factory()->for($user)->create(['year' => 2022]);
    $other = Payment::factory()->for(User::factory())->create(['year' => 2022]);

    $this->get("/invoices/{$own->id}")->assertOk();
    $this->get("/invoices/{$other->id}")->assertForbidden();
});

test('a payment can only be marked as paid or not paid', function () {
    loginAdmin();

    $payment = Payment::factory()->for(User::factory())->create(['year' => 2022, 'state' => null]);

    $this->patchJson("/payments/{$payment->id}", ['state' => 'SOMETHING'])->assertJsonValidationErrors('state');

    expect($payment->fresh()->state)->toBeNull();
});

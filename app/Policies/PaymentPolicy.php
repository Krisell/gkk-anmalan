<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Whether a payment is paid is decided by admins and by the check against Fortnox, never by the member.
     */
    public function update(User $user, Payment $payment): bool
    {
        return \in_array($user->role, ['admin', 'superadmin'], true);
    }

    /**
     * Members can see their own invoices and receipts.
     */
    public function show(User $user, Payment $payment): bool
    {
        return $this->update($user, $payment) || $user->id === $payment->user_id;
    }
}

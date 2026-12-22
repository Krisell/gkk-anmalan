<?php

namespace App;

use App\Models\User;

class MembershipFee
{
    public static function createFor(User $user, $year)
    {
        $discountedByAge = ((int) $year - $user->birth_year) <= 23 || ((int) $year - $user->birth_year) >= 65;
        $discountedByStudentState = $user->is_student_over_23;

        $sekAmount = ($discountedByAge || $discountedByStudentState) ? 700 : 1500;

        $user->payments()->create([
            'type' => 'MEMBERSHIP',
            'year' => $year,
            'sek_amount' => $sekAmount,
            'sek_discount' => self::lateJoinerDiscount($sekAmount, $year), // Note that age discounts are handled as separate articles
            'modifier' => $discountedByAge ? 'AGE_DISCOUNT' : ($discountedByStudentState ? 'STUDENT_DISCOUNT' : null),
        ]);
    }

    private static function lateJoinerDiscount(int $sekAmount, $year): int
    {
        // Fees for next year can be created in advance, and those are for the full year.
        if ((int) $year !== now()->year) {
            return 0;
        }

        // If date is more than september 15, add a quarter year discount, i.e. 3/4 of the full amount.
        if (now()->month > 9 || (now()->month === 9 && now()->day > 15)) {
            return (int) ($sekAmount / 4) * 3;
        }

        // If date is on or after june 15, add a half year discount, i.e. 1/2 of the full amount.
        if (now()->month > 6 || (now()->month === 6 && now()->day >= 15)) {
            return (int) ($sekAmount / 2);
        }

        return 0;
    }
}

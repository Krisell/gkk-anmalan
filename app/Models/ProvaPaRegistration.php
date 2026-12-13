<?php

namespace App\Models;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * A registration for the prova på competition, from the public form or added by an admin.
 *
 * @property string $name
 * @property string $email
 * @property Carbon $birth_date
 * @property string $event
 * @property float|null $squat
 * @property float|null $bench
 * @property float|null $deadlift
 * @property bool $member
 */
class ProvaPaRegistration extends Model
{
    protected $guarded = [];

    protected $casts = [
        'birth_date' => 'date:Y-m-d',
        'squat' => 'float',
        'bench' => 'float',
        'deadlift' => 'float',
        'member' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $registration) {
            $registration->name = Str::squish($registration->name);

            if ($registration->event === 'bankpress') {
                $registration->squat = null;
                $registration->deadlift = null;
            }
        });
    }

    /**
     * The same rules for the public form and the admin page.
     *
     * @param  array<string, mixed>  $data
     */
    public static function validator(array $data): ValidatorContract
    {
        $weight = ['nullable', 'numeric', 'min:0', 'max:500'];

        return Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
            'event' => ['required', 'in:styrkelyft,bankpress'],
            'squat' => $weight,
            'bench' => $weight,
            'deadlift' => $weight,
            'member' => ['nullable', 'boolean'],
        ], [
            'name.*' => 'Skriv ett namn, högst 100 tecken.',
            'email.*' => 'Skriv en giltig e-postadress.',
            'birth_date.*' => 'Ange ett giltigt födelsedatum.',
            'event.*' => 'Välj styrkelyft eller enbart bänkpress.',
            'squat.*' => 'Ange vikten i kilo, högst 500.',
            'bench.*' => 'Ange vikten i kilo, högst 500.',
            'deadlift.*' => 'Ange vikten i kilo, högst 500.',
        ]);
    }
}

@php
  $weight = fn (?float $kilos) => $kilos === null ? 'Ej angiven' : $kilos . ' kg';
@endphp
Ny anmälan till prova på-tävlingen söndag 28 februari 2027.

Namn: {!! $registration->name !!}
E-post: {!! $registration->email !!}
Födelsedatum: {!! $registration->birth_date->toDateString() !!}
Gren: {!! $registration->event === 'bankpress' ? 'Enbart bänkpress' : 'Styrkelyft' !!}
Medlem i GKK: {!! $registration->member ? 'Ja (ingen avgift)' : 'Nej (300 kr)' !!}

Ungefärliga startvikter
@if ($registration->event === 'styrkelyft')
Knäböj: {!! $weight($registration->squat) !!}
@endif
Bänkpress: {!! $weight($registration->bench) !!}
@if ($registration->event === 'styrkelyft')
Marklyft: {!! $weight($registration->deadlift) !!}
@endif

Svara på det här mejlet för att kontakta den anmälda.
Se, ändra eller ta bort anmälningar: {!! url('/admin/prova-pa') !!}

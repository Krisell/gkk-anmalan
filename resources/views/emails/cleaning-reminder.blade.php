@component('mail::message')
# Din tur att städa klubblokalen

Hej {{ $user->first_name }},

Din grupp städar klubblokalen {{ $period->dates() }} (vecka {{ $period->weeks() }}). Ni bestämmer själva vilken dag det blir.

**Ni som städar:**

@foreach ($period->cleaners as $cleaner)
- {{ $cleaner->fullName() }}
@endforeach

Kan du inte städa då? Hör av dig till info@gkk-styrkelyft.se så snart som möjligt.

@component('mail::button', ['url' => url('/cleaning')])
Visa städschemat
@endcomponent

Med vänliga hälsningar,<br>
{{ config('app.name') }}
@endcomponent

@component('mail::message')
# Tack för din anmälan!

Vi har tagit emot din anmälan till prova på-tävlingen och ser fram emot att träffa dig.

@if ($registration->member)
Som medlem i GKK behöver du inte betala någon avgift.
@else
## Betala avgiften på 300 kr

Swish: **123-581 34 56**<br>
Bankgiro: **846-0891**<br>
Märk betalningen med: **PROVA PÅ** och ditt namn

Har du redan betalat är allt klart.
@endif

## Om tävlingen

**Tid:** Söndag 28 februari 2027, samling kl. 10.00 och start ca kl. 11.00<br>
**Plats:** Friskis & Svettis Majorna, Karl Johansgatan 152, Göteborg<br>
**Gren:** {{ $registration->event === 'bankpress' ? 'Enbart bänkpress' : 'Styrkelyft (knäböj, bänkpress och marklyft)' }}

Ta med kläder du brukar träna i och något att äta och dricka. Du kan ändra dina startvikter ända tills tävlingen börjar, även under uppvärmningen.

@component('mail::button', ['url' => url('/prova-pa')])
Läs mer om dagen
@endcomponent

Har du frågor, fått förhinder eller inte anmält dig? Svara på det här mejlet.

Vi ses!<br>
{{ config('app.name') }}
@endcomponent

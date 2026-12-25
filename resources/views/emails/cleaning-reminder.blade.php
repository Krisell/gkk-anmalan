@component('mail::message')
# Din tur att städa klubblokalen

Hej {{ $user->first_name }},

Din grupp städar klubblokalen {{ $period->dates() }} (vecka {{ $period->weeks() }}). Ni bestämmer själva vilken dag det blir.

**Ni som städar:**

@foreach ($period->cleaners as $cleaner)
- {{ $cleaner->fullName() }}
@endforeach

Kan du inte städa då? Du ansvarar själv för att byta tillfälle med någon annan.

**Att göra:**

@foreach ($period::TASKS as $task)
- {{ $task }}
@endforeach

{{ $period::SUPPLIES }}

Kryssa i det ni har gjort på Insidan när ni har städat.

@component('mail::button', ['url' => url('/cleaning')])
Visa städschemat
@endcomponent

Med vänliga hälsningar,<br>
{{ config('app.name') }}
@endcomponent

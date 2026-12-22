@extends('layouts.app')
@section('title', 'Prova på-tävling')
@section('description', 'Testa att tävla i styrkelyft eller bänkpress söndag 28 februari 2027 på Friskis & Svettis Majorna i Göteborg. Du behöver varken licens eller tävlingsvana.')

@section('content')
@php
  $img = 'https://goteborg-kraftsportklubb.web.app/';
  $link = 'font-medium text-gkk underline decoration-gkk/30 underline-offset-4 transition-colors hover:decoration-gkk';
  $label = 'block text-sm font-semibold text-gray-900';
  $input = 'mt-2 block w-full rounded-xl border-gray-300 px-4 py-3 text-gray-900 shadow-sm focus:border-gkk focus:ring-gkk';
  $registered = session('registered');
@endphp

<x-page-hero image="{{ $img }}img/mark-min.jpg" position="35%" eyebrow="Söndag 28 februari 2027" title="Prova på-tävling">
  Brukar du köra knäböj, bänkpress och marklyft på gymmet och undrar hur det är att tävla? Nu har du chansen att testa!
  <x-slot:actions>
    <a href="#anmalan" class="group inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 font-semibold text-gkk shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:shadow-xl">
      Anmäl dig <i class="fa fa-arrow-right transition-transform group-hover:translate-x-1"></i>
    </a>
    <a href="#dagen" class="inline-flex items-center gap-2 rounded-full px-6 py-3 font-semibold text-white ring-1 ring-white/40 backdrop-blur-sm transition hover:bg-white/10 hover:ring-white/70">
      Så går dagen till
    </a>
  </x-slot:actions>
</x-page-hero>

{{-- Praktisk information --}}
<section class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
  <dl class="grid gap-px overflow-hidden rounded-3xl bg-gray-200 shadow-xl shadow-gkk/10 ring-1 ring-gray-900/5 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ([
      ['fa-calendar', 'När', 'Söndag 28 februari', 'Samling 10.00, start ca 11.00'],
      ['fa-map-marker', 'Var', 'Friskis & Svettis Majorna', 'Karl Johansgatan 152, Göteborg'],
      ['fa-trophy', 'Gren', 'Styrkelyft', 'Eller enbart bänkpress'],
      ['fa-ticket', 'Avgift', '300 kr', 'Gratis för medlemmar i GKK'],
    ] as [$icon, $label, $value, $detail])
      <div class="flex items-start gap-4 bg-white p-6">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gkk text-white">
          <i class="fa {{ $icon }} text-lg"></i>
        </div>
        <div>
          <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ $label }}</dt>
          <dd class="mt-1 font-bold text-gray-900">{{ $value }}</dd>
          <dd class="text-sm text-gray-600">{{ $detail }}</dd>
        </div>
      </div>
    @endforeach
  </dl>
</section>

{{-- För dig som är ny --}}
<section class="overflow-x-clip mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
  <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-16">
    <div>
      <x-section-heading eyebrow="För dig som är ny" title="Tävlingskänsla utan press" />
      <div class="mt-6 space-y-5 text-lg leading-relaxed text-gray-600">
        <p>
          Du får kliva upp på flaket precis som på en riktig tävling, med domare som dömer lyften, en speaker som ropar upp ditt namn och klovare som passar dig.
        </p>
        <p>
          Skillnaden är att allt sker under avslappnade former. Ingen vägs in och vi räknar inga placeringar. Här handlar det om att testa, ha roligt och få heja på varandra.
        </p>
      </div>
    </div>
    <div class="relative">
      <div class="absolute -inset-3 -z-10 rotate-2 rounded-[2rem] bg-gradient-to-br from-gkk/10 to-gkk-lightest/30"></div>
      <img src="{{ $img }}img/tavling-min.jpg" alt="Bänkpress på en av klubbens tävlingar, med klovare och publik runt flaket" class="h-72 w-full rounded-2xl object-cover shadow-lg sm:h-96">
    </div>
  </div>

  <div class="mt-16 grid gap-6 md:grid-cols-2">
    <div class="rounded-3xl bg-white p-8 shadow-lg shadow-gkk/5 ring-1 ring-gray-900/5">
      <h3 class="text-xl font-bold text-gray-900">Det här behöver du</h3>
      <ul class="mt-5 space-y-3 leading-relaxed text-gray-600">
        @foreach ([
          'Ha tränat lyften du ska tävla i',
          'Veta ungefär vad som krävs för ett godkänt lyft',
          'Kläder du brukar träna i',
          'Något att äta och dricka under dagen',
        ] as $item)
          <li class="flex gap-3"><i class="fa fa-check mt-1.5 text-emerald-600"></i><span>{{ $item }}</span></li>
        @endforeach
      </ul>
    </div>
    <div class="rounded-3xl bg-white p-8 shadow-lg shadow-gkk/5 ring-1 ring-gray-900/5">
      <h3 class="text-xl font-bold text-gray-900">Det här behöver du inte</h3>
      <ul class="mt-5 space-y-3 leading-relaxed text-gray-600">
        @foreach ([
          'Ha tävlat förut',
          'Ha tävlingslicens eller vara medlem i GKK',
          'Köpa särskilda kläder eller utrustning',
          'Lyfta en viss vikt för att få vara med',
        ] as $item)
          <li class="flex gap-3"><i class="fa fa-times mt-1.5 text-gray-400"></i><span>{{ $item }}</span></li>
        @endforeach
      </ul>
    </div>
  </div>
</section>

{{-- De tre grenarna --}}
<section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
  <x-section-heading eyebrow="Grenarna" title="Tre lyft, eller bara bänk" />
  <div class="mt-10 grid gap-6 md:grid-cols-3">
    @foreach ([
      ['Knäböj', 'squat-resized.png', 'Gå ner tills höftleden är under knäets överkant och res dig upp igen.'],
      ['Bänkpress', 'benchpress.jpg', 'Sänk stången till bröstet, håll still och pressa på domarens signal.'],
      ['Marklyft', 'deadlift.3.png', 'Lyft stången från golvet tills du står upprätt med raka knän och axlarna bakåt.'],
    ] as [$lift, $file, $description])
      <div class="group relative h-80 overflow-hidden rounded-2xl bg-gkk shadow-lg">
        <img src="{{ $img }}grenar/{{ $file }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
        <div class="absolute inset-0 bg-gradient-to-t from-gkk via-gkk/60 to-transparent"></div>
        <div class="absolute inset-x-0 bottom-0 p-6">
          <h3 class="text-2xl font-bold text-white">{{ $lift }}</h3>
          <p class="mt-2 leading-relaxed text-white/85">{{ $description }}</p>
        </div>
      </div>
    @endforeach
  </div>
  <p class="mt-6 text-gray-600">
    Osäker på reglerna? Vi går igenom vad som gäller på plats. Du kan också <a href="/styrkelyft" class="{{ $link }}">läsa mer om styrkelyft</a>.
  </p>
</section>

{{-- Så går dagen till --}}
<section id="dagen" class="mx-auto max-w-7xl scroll-mt-16 px-4 pt-24 sm:px-6 lg:px-8">
  <div class="relative isolate overflow-hidden rounded-3xl bg-gkk px-6 py-14 shadow-xl shadow-gkk/20 sm:px-12">
    <div class="absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-white/5"></div>
    <div class="absolute -bottom-32 -left-16 -z-10 h-80 w-80 rounded-full bg-gkk-light/60 blur-3xl"></div>
    <x-section-heading eyebrow="Söndag 28 februari" title="Så går dagen till" dark />
    <ol class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
      @foreach ([
        ['10.00', 'Samling', 'Vi ses i GKK:s träningslokal på Friskis & Svettis Majorna och går igenom upplägget.'],
        ['Därefter', 'Uppvärmning', 'Licensierade styrkelyftare hjälper dig att värma upp och se till att lyften blir godkända.'],
        ['Ca 11.00', 'Tävlingen börjar', 'Vi lyfter i stora gympasalen, med domare, speaker och publik.'],
        ['Ca 14.00', 'Klart!', 'Du har gjort din första tävling i styrkelyft.'],
      ] as [$time, $title, $description])
        <li class="border-t-2 border-white/25 pt-5">
          <div class="text-2xl font-extrabold text-white">{{ $time }}</div>
          <h3 class="mt-2 font-bold text-white">{{ $title }}</h3>
          <p class="mt-2 leading-relaxed text-white/80">{{ $description }}</p>
        </li>
      @endforeach
    </ol>
    <p class="mt-10 leading-relaxed text-white/90">
      <strong class="text-white">Publik är varmt välkommen!</strong> Ta gärna med familj och vänner som hejar. Friskis har en kiosk med ett mindre utbud.
    </p>
  </div>
</section>

{{-- Anmälan. v-pre, so that Vue does not evaluate what a visitor has typed. --}}
<section id="anmalan" v-pre class="mx-auto max-w-7xl scroll-mt-16 px-4 py-24 sm:px-6 lg:px-8">
  <x-section-heading eyebrow="Anmälan" title="Vill du vara med?" />
  @if ($registrationOpen)
    <p class="mt-6 max-w-3xl text-lg leading-relaxed text-gray-600">
      Anmäl dig <strong class="text-gray-900">senast fredag 19 februari 2027</strong>. Antalet platser är begränsat och det är först till kvarn som gäller.
    </p>
  @endif

  <div class="mt-10 grid items-start gap-6 lg:grid-cols-3">
    <div class="rounded-3xl bg-white p-6 shadow-lg shadow-gkk/5 ring-1 ring-gray-900/5 sm:p-8 lg:col-span-2">
      @if ($registered)
        <div role="status">
          <div class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
            <i class="fa fa-check text-2xl"></i>
          </div>
          <h3 class="mt-5 text-2xl font-bold text-gray-900">Tack för din anmälan!</h3>
          <p class="mt-3 text-lg leading-relaxed text-gray-600">
            Vi har tagit emot den.
            @if ($registered['member'])
              Som medlem i GKK behöver du inte betala någon avgift.
            @else
              Betala avgiften på 300 kr nu, så är allt klart.
            @endif
            Vi ses söndag 28 februari kl. 10.00!
          </p>
          @if ($registered['confirmed'])
            <p class="mt-3 leading-relaxed text-gray-600">
              Vi har skickat en bekräftelse{{ $registered['member'] ? '' : ' med betalningsinformation' }} till din e-post. Titta i skräpposten om du inte hittar den.
            </p>
          @endif
          <a href="/prova-pa?ny=1#anmalan" class="mt-6 inline-block {{ $link }}">Anmäl en till person</a>
        </div>
      @elseif (! $registrationOpen)
        <h3 class="text-xl font-bold text-gray-900">Anmälan har stängt</h3>
        <p class="mt-3 leading-relaxed text-gray-600">
          Sista anmälningsdag var 19 februari. Du är varmt välkommen att komma och titta, eller att <a href="/medlem" class="{{ $link }}">provträna hos oss</a>.
        </p>
      @else
        <form method="POST" action="/prova-pa" class="group/form space-y-6">
          @if ($errors->any())
            <div role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-700 ring-1 ring-red-200">
              Anmälan är inte skickad än. Rätta det som är markerat nedan.
            </div>
          @endif

          <div class="grid gap-6 sm:grid-cols-2">
            @foreach ([
              ['name', 'Namn', 'text', 'name', 'maxlength="100"'],
              ['birth_date', 'Födelsedatum', 'date', 'bday', 'min="1900-01-02" max="' . now()->subDay()->toDateString() . '"'],
              ['email', 'E-post', 'email', 'email', 'maxlength="255"'],
            ] as [$name, $text, $type, $autocomplete, $attributes])
              <div class="{{ $name === 'email' ? 'sm:col-span-2' : '' }}">
                <label for="{{ $name }}" class="{{ $label }}">{{ $text }}</label>
                <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name) }}" autocomplete="{{ $autocomplete }}" required {!! $attributes !!} class="{{ $input }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                @error($name) <p id="{{ $name }}-error" class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
              </div>
            @endforeach
          </div>

          <fieldset>
            <legend class="{{ $label }}">Vad vill du tävla i?</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
              @foreach ([
                ['styrkelyft', 'Styrkelyft', 'Knäböj, bänkpress och marklyft'],
                ['bankpress', 'Enbart bänkpress', 'Bara ett av lyften'],
              ] as [$value, $text, $detail])
                <label class="flex cursor-pointer items-start gap-3 rounded-xl p-4 ring-1 ring-gray-300 transition hover:bg-gkk/5 has-checked:bg-gkk/5 has-checked:ring-2 has-checked:ring-gkk">
                  <input id="event-{{ $value }}" type="radio" name="event" value="{{ $value }}" required @checked(old('event', 'styrkelyft') === $value) class="mt-1 text-gkk focus:ring-gkk">
                  <span>
                    <span class="block font-semibold text-gray-900">{{ $text }}</span>
                    <span class="block text-sm text-gray-600">{{ $detail }}</span>
                  </span>
                </label>
              @endforeach
            </div>
            @error('event') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
          </fieldset>

          <fieldset>
            <legend class="{{ $label }}">Ungefärliga startvikter i kilo <span class="ml-1 inline-block rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Frivilligt</span></legend>
            <p class="mt-2 text-sm leading-relaxed text-gray-600">
              Vet du inte än? Lämna tomt eller gissa. <strong class="text-gray-900">Du kan ändra dina startvikter ända tills tävlingen börjar, även under uppvärmningen.</strong> En gissning hjälper oss om vi behöver dela in i grupper.
            </p>
            <div class="mt-3 grid gap-4 sm:grid-cols-3">
              @foreach (['squat' => 'Knäböj', 'bench' => 'Bänkpress', 'deadlift' => 'Marklyft'] as $name => $text)
                <div class="{{ $name === 'bench' ? '' : 'group-has-[#event-bankpress:checked]/form:hidden' }}">
                  <label for="{{ $name }}" class="text-sm text-gray-700">{{ $text }}</label>
                  <input id="{{ $name }}" name="{{ $name }}" type="number" inputmode="decimal" min="0" max="500" step="any" value="{{ old($name) }}" class="{{ $input }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                  @error($name) <p id="{{ $name }}-error" class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
              @endforeach
            </div>
          </fieldset>

          <label class="flex cursor-pointer items-center gap-3 text-gray-700">
            <input type="checkbox" name="member" value="1" @checked(old('member')) class="rounded text-gkk focus:ring-gkk">
            Jag är medlem i GKK
          </label>

          {{-- Only bots fill this in --}}
          <div class="hidden" aria-hidden="true">
            <label>Lämna tomt <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
          </div>

          <div>
            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-gkk px-8 py-3.5 font-semibold text-white shadow-lg shadow-gkk/20 transition hover:-translate-y-0.5 hover:bg-gkk-light sm:w-auto">
              Skicka anmälan <i class="fa fa-arrow-right"></i>
            </button>
            <p class="mt-4 text-sm text-gray-600">Uppgifterna sparas hos GKK och används för att planera tävlingen.</p>
          </div>
        </form>
      @endif
    </div>

    <div class="rounded-3xl bg-white p-6 shadow-lg shadow-gkk/5 ring-1 ring-gray-900/5 sm:p-8">
      <h3 class="text-xl font-bold text-gray-900">Betala avgiften</h3>
      <p class="mt-4 leading-relaxed text-gray-600">
        Betala 300 kr i samband med anmälan och märk betalningen med ”PROVA PÅ” och ditt namn. Är du medlem i GKK är det gratis.
      </p>
      <dl class="mt-6 space-y-4">
        <div>
          <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Swish</dt>
          <dd class="mt-1 text-xl font-extrabold text-gkk">123-581 34 56</dd>
        </div>
        <div>
          <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Bankgiro</dt>
          <dd class="mt-1 text-xl font-extrabold text-gkk">846-0891</dd>
        </div>
      </dl>
      <a href="https://app.swish.nu/1/p/sw/?sw=1235813456" class="mt-6 inline-flex items-center gap-2 rounded-full px-6 py-3 font-semibold text-gkk ring-1 ring-gkk/25 transition hover:bg-gkk/5">
        <i class="fa fa-mobile text-lg"></i> Öppna Swish
      </a>
    </div>
  </div>
  <p class="mt-8 text-gray-600">
    Har du frågor, eller vill du träna med oss innan? Mejla <a href="mailto:info@gkk-styrkelyft.se" class="{{ $link }}">info@gkk-styrkelyft.se</a> eller läs om hur du <a href="/medlem" class="{{ $link }}">provtränar hos oss</a>.
  </p>
</section>
@endsection

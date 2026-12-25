{{--
  The only page of the site that is not in Vue: the text is then in the HTML, for search engines that don't run
  JavaScript, and it is shown without waiting for any. Links to it are ordinary <a> links and load it from scratch.
--}}
<!doctype html>
<html lang="sv">
<head>
    @include('partials.head')
    @vite(['resources/css/main.css', 'resources/js/landing.js'])
</head>
<body class="bg-gray-50 h-full min-h-full">
<div class="mt-16 flex min-h-[calc(100dvh-4rem)] flex-col">
@include('landing.header')

<main class="flex-1">
@php
  // The sizes are how wide the photos are before their sides are cut off.
  $photos = [
    ['mark', [500, 900, 1500], '(min-width: 768px) 750px, 625px', 'col-span-2 row-span-2', 'En lyftare står upprätt med stången i marklyft, med domare och publik runt om'],
    ['bankpress', [500, 900, 1500], '(min-width: 768px) 620px, 500px', 'col-span-2', 'Bänkpress på tävling, med klovare runt lyftaren och domare vid sidan'],
    ['bjornlyftare', [500, 900], '(min-width: 768px) 425px, 350px', '', 'En person i klubbtröja lägger armen om en lyftare med magnesium på ryggen'],
    ['tavling', [500, 853], '(min-width: 768px) 355px, 295px', '', 'Bänkpress på en av klubbens tävlingar, med klovare och publik runt flaket'],
  ];
@endphp

{{-- Hero --}}
<section class="relative isolate overflow-hidden bg-gkk">
  <x-photo name="bella" :widths="[800, 1200, 1500]" sizes="100vw" alt="En lyftare ligger på bänken och greppar stången, med en klovare på varje sida" fetchpriority="high" class="landing-hero-image absolute inset-0 -z-20 h-full w-full object-cover object-center" />
  <div class="absolute inset-0 -z-10 bg-gradient-to-t from-gkk via-gkk/70 to-black/40"></div>
  <div class="absolute inset-0 -z-10 bg-gradient-to-r from-black/50 to-transparent"></div>

  <div class="mx-auto flex max-w-7xl flex-col justify-end px-4 pt-14 pb-14 sm:min-h-[clamp(480px,64svh,680px)] sm:px-6 sm:pt-20 sm:pb-24 lg:px-8">
    <div class="landing-rise max-w-3xl">
      <div class="mb-6 inline-flex items-center gap-2 rounded-full bg-white/20 px-4 py-1.5 text-[11px] font-semibold uppercase tracking-[0.15em] sm:text-xs sm:tracking-[0.25em] text-white shadow-sm ring-1 ring-white/40 backdrop-blur-md">
        <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
        Styrkelyft i Göteborg sedan 1933
      </div>
      <h1 class="text-[2.75rem] font-extrabold leading-[0.95] tracking-tight text-white drop-shadow-lg sm:text-6xl lg:text-7xl">
        Göteborg<br>
        Kraftsportklubb
      </h1>
      <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/85 sm:text-xl">
        Knäböj, bänkpress och marklyft – från motionärer till elitaktiva på högsta nivå. Vi tränar tillsammans och hjälper varandra.
      </p>
      <div class="mt-10 flex flex-wrap gap-4">
        <a href="/medlem" class="group inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 font-semibold text-gkk shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:shadow-xl">
          Bli medlem
          <i class="fa fa-arrow-right transition-transform group-hover:translate-x-1"></i>
        </a>
        <a href="/styrkelyft" class="inline-flex items-center gap-2 rounded-full px-6 py-3 font-semibold text-white ring-1 ring-white/40 backdrop-blur-sm transition hover:bg-white/10 hover:ring-white/70">
          Vad är styrkelyft?
        </a>
      </div>
    </div>
  </div>
</section>

{{-- Aktuellt --}}
<section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
  <div class="mb-8 flex items-end justify-between gap-4">
    <h2 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Aktuellt</h2>
    <a href="https://www.instagram.com/goteborgkk/" target="_blank" class="hidden shrink-0 items-center gap-2 font-semibold text-gkk transition-colors hover:text-gkk-light sm:inline-flex">
      <i class="fa fa-instagram text-lg"></i> Följ oss på Instagram
    </a>
  </div>

  <div class="space-y-6">
    @if ($annualMeeting)
      <article class="relative overflow-hidden rounded-3xl bg-white p-6 shadow-xl shadow-gkk/10 ring-1 ring-gkk/15 sm:p-10">
        <div class="absolute -right-12 -top-12 h-48 w-48 rounded-full bg-gkk/5"></div>
        <div class="relative flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
          <div>
            <div class="mb-4 inline-flex items-center gap-2 rounded-full bg-gkk/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-gkk">
              <i class="fa fa-calendar"></i> {{ $annualMeeting['when'] }}
            </div>
            <h3 class="text-2xl font-bold text-gray-900 sm:text-3xl">Årsmöte {{ $annualMeeting['year'] }}</h3>
            <p class="mt-3 text-base leading-relaxed text-gray-600 sm:text-lg">
              Alla medlemmar är välkomna! Plats: {{ $annualMeeting['location'] }}.
            </p>
          </div>
          <div class="flex shrink-0 flex-wrap gap-3">
            <a href="/arsmote/{{ $annualMeeting['year'] }}/kallelse" class="inline-flex items-center gap-2 rounded-full bg-gkk px-5 py-2.5 font-semibold text-white transition hover:bg-gkk-light">
              Läs kallelsen <i class="fa fa-arrow-right"></i>
            </a>
            <a href="/arsmote/{{ $annualMeeting['year'] }}" class="inline-flex items-center gap-2 rounded-full px-5 py-2.5 font-semibold text-gkk ring-1 ring-gkk/25 transition hover:bg-gkk/5">
              Alla handlingar
            </a>
          </div>
        </div>
      </article>
    @endif

    <article class="group relative grid overflow-hidden rounded-3xl bg-gkk shadow-xl shadow-gkk/20 md:grid-cols-5">
      <div class="relative h-56 overflow-hidden md:col-span-2 md:h-auto">
        <x-photo name="bankpress-klovare" :widths="[600, 1000]" sizes="(min-width: 768px) 550px, 100vw" alt="En lyftare i bänkpress med en klovare på varje sida och publik bakom" class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-105" style="object-position: 40% 50%" />
        <div class="absolute inset-0 bg-gradient-to-t from-gkk/80 to-transparent md:bg-gradient-to-r md:from-transparent md:to-gkk"></div>
      </div>
      <div class="relative p-6 sm:p-10 md:col-span-3">
        <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/5"></div>
        <div class="relative">
          <div class="mb-4 inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-white">
            <i class="fa fa-calendar"></i> Söndag 28 februari 2027
          </div>
          <h3 class="text-2xl font-bold text-white sm:text-3xl">Prova på-tävling i styrkelyft</h3>
          <p class="mt-3 text-base leading-relaxed text-white/85 sm:text-lg">
            Nyfiken på hur det känns att kliva upp på tävlingsflaket? Kom och testa under avslappnade former. Du behöver varken licens, specialutrustning eller tävlingsvana, och vi hjälper dig hela vägen.
          </p>
          <a href="/prova-pa" class="mt-6 inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 font-semibold text-gkk shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:shadow-xl">
            Läs mer och anmäl dig <i class="fa fa-arrow-right transition-transform group-hover:translate-x-1"></i>
          </a>
        </div>
      </div>
    </article>

    {{-- <div>
      <a 
        target="_blank"
        class="inline-flex items-center px-4 py-2 border border-gkk bg-white text-gkk leading-5 font-medium rounded-md focus:outline-hidden focus:shadow-outline-indigo transition duration-150 ease-in-out" 
        href="https://firebasestorage.googleapis.com/v0/b/goteborg-kraftsportklubb.appspot.com/o/documents%2FVerksamhetsplan%20och%20budget%202024.pdf?alt=media&token=d15bbc76-f0dd-4d2a-a678-11b60fe2c79d">
        <i class="fa fa-file-pdf-o mr-2"></i>Verksamhetsplan och budget 2024
      </a>
    </div> --}}
    {{-- <div>
      <a 
        target="_blank"
        class="inline-flex items-center px-4 py-2 border border-gkk bg-white text-gkk leading-5 font-medium rounded-md focus:outline-hidden focus:shadow-outline-indigo transition duration-150 ease-in-out" 
        href="https://firebasestorage.googleapis.com/v0/b/goteborg-kraftsportklubb.appspot.com/o/uploaded%2FEuEFEZcycAXmSp1d1JJjc5VEbv1lgh.pdf?alt=media&token=3687af19-bfaa-4d65-9826-c4a646d70b79">
        <i class="fa fa-file-pdf-o mr-2"></i>Valberedningens förslag för 2025
      </a>
    </div>
    <div>
      <a 
        target="_blank"
        class="inline-flex items-center px-4 py-2 border border-gkk bg-white text-gkk leading-5 font-medium rounded-md focus:outline-hidden focus:shadow-outline-indigo transition duration-150 ease-in-out" 
        href="https://firebasestorage.googleapis.com/v0/b/goteborg-kraftsportklubb.appspot.com/o/uploaded%2FocGMIpBbUbFUteTxgxr5Bu5bJKbrvZ.pdf?alt=media&token=4f9b5ff7-f004-4fc2-bb2f-e821414aa589">
        <i class="fa fa-file-pdf-o mr-2"></i>Revisionsberättelse 2024
      </a>
    </div>
    <div>
      <a 
        target="_blank"
        class="inline-flex items-center px-4 py-2 border border-gkk bg-white text-gkk leading-5 font-medium rounded-md focus:outline-hidden focus:shadow-outline-indigo transition duration-150 ease-in-out" 
        href="https://firebasestorage.googleapis.com/v0/b/goteborg-kraftsportklubb.appspot.com/o/uploaded%2FXSlmDdMsbMNAUo2SkErTwfIzf93sDQ.pdf?alt=media&token=6346e687-ffac-4e86-8111-7641adf5aae1">
        <i class="fa fa-file-pdf-o mr-2"></i>Motion (Veteranutskott) och styrelsens yttrande
      </a>
    </div>
    <div>
      <p class="text-xl leading-normal text-black">
        Ytterligare möteshandlingar hittar medlemmar på "Insidan" under "Dokument".
      </p>
    </div> --}}

    

  </div>
</section>

{{-- Om klubben --}}
<section class="overflow-x-clip mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8">
  <div class="grid items-center gap-16 lg:grid-cols-2">
    <div>
      <p class="text-sm font-semibold uppercase tracking-[0.2em] text-gkk-light">Om GKK</p>
      <h2 class="mt-2 text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Styrka kommer från gemenskap</h2>
      <div class="mt-6 space-y-5 text-lg leading-relaxed text-gray-600">
        <p>
          Göteborg Kraftsportklubb (GKK) är en idrottsförening som bildades 1933. Vi ägnar oss åt idrotten Styrkelyft och tränar och tävlar därmed i knäböj, bänkpress och marklyft. I föreningen finns allt från motionärer till elitaktiva på högsta nivå. Vi tränar tillsammans, hjälper varandra och tror på att styrka kommer från gemenskap.
        </p>
        <p>
          Sedan december 2018 har vi vår egna klubb- och träningslokal hos <a class="font-medium text-gkk underline decoration-gkk/30 underline-offset-4 transition-colors hover:decoration-gkk" href="https://www.friskissvettis.se/goteborg/harfinnsvi/majorna" target="_blank">Friskis & Svettis Majorna</a> i Göteborg. För att träna hos oss behöver du därmed också vara medlem och ha träningskort hos Friskis & Svettis. Träning kan ske även under obemannade tider genom att registrera en kod i kassan. Mer information om du är intresserad av att bli medlem i GKK hittar du under <a class="font-medium text-gkk underline decoration-gkk/30 underline-offset-4 transition-colors hover:decoration-gkk" href="/medlem">Medlemskap</a>.
        </p>
      </div>
    </div>

    <div class="relative mx-auto w-full max-w-lg lg:max-w-none">
      <div class="absolute -inset-4 -z-10 rotate-2 rounded-[2rem] bg-gradient-to-br from-gkk/10 to-gkk-lightest/30"></div>
      <div class="grid grid-cols-5 gap-4">
        <img src="/img/photos/kram.webp" alt="Två lyftare kramas" loading="lazy" class="col-span-3 h-80 w-full rounded-2xl object-cover shadow-lg sm:h-96" style="object-position: 50% 20%">
        <img src="/img/photos/klubbtroja-pokaler.webp" alt="En person i klubbtröja, sedd bakifrån, med pokaler i förgrunden" loading="lazy" class="col-span-2 mt-12 h-80 w-full rounded-2xl object-cover shadow-lg sm:h-96" style="object-position: 50% 30%">
      </div>
      <div class="absolute -bottom-6 left-6 flex items-center gap-4 rounded-2xl bg-white px-5 py-4 shadow-xl ring-1 ring-gray-900/5">
        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gkk text-white">
          <i class="fa fa-map-marker text-xl"></i>
        </div>
        <div>
          <div class="text-sm text-gray-500">Vi tränar på</div>
          <div class="font-semibold text-gray-900">Friskis & Svettis Majorna</div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- Tre lyft --}}
<section class="relative isolate overflow-hidden bg-gkk py-24">
  <div class="absolute -left-24 top-0 -z-10 h-96 w-96 rounded-full bg-white/5 blur-2xl"></div>
  <div class="absolute -right-24 bottom-0 -z-10 h-96 w-96 rounded-full bg-gkk-light/60 blur-3xl"></div>
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl">
      <p class="text-sm font-semibold uppercase tracking-[0.2em] text-gkk-lightest">Styrkelyft</p>
      <h2 class="mt-2 text-3xl font-bold tracking-tight text-white sm:text-4xl">Tre lyft – eller bara bänk</h2>
      <p class="mt-4 text-lg text-white/75">I styrkelyft tävlar man i tre grenar och den som lyfter tyngst sammanlagt vinner. Bänkpress är dessutom en egen tävlingsform, så du kan välja att tävla i enbart bänkpress.</p>
    </div>
    <div class="mt-12 grid gap-6 md:grid-cols-3">
      @foreach ([
        ['01', 'Knäböj', 'Med stången på ryggen går du ner tills höftleden är under knäets överkant och reser dig upp igen.', false],
        ['02', 'Bänkpress', 'Liggandes på bänken sänker du stången till bröstet, håller still och pressar upp den på domarens signal.', true],
        ['03', 'Marklyft', 'Stången lyfts från golvet tills du står helt upprätt med raka knän och bakåtdragna axlar.', false],
      ] as [$number, $lift, $description, $standalone])
        <div class="relative rounded-2xl p-8 backdrop-blur-sm transition duration-300 hover:-translate-y-1 {{ $standalone ? 'bg-white/10 ring-1 ring-white/10 hover:bg-white/15' : 'bg-white/5 ring-1 ring-white/10 hover:bg-white/10' }}">
          @if ($standalone)
            <div class="absolute right-6 top-6 inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-semibold text-gkk shadow-sm">
              <i class="fa fa-trophy"></i> Egen tävlingsform
            </div>
          @endif
          <div class="text-5xl font-extrabold text-white/20">{{ $number }}</div>
          <h3 class="mt-4 text-xl font-bold text-white">{{ $lift }}</h3>
          <p class="mt-2 leading-relaxed text-white/70">{{ $description }}</p>
          @if ($standalone)
            <p class="mt-4 border-t border-white/15 pt-4 text-sm font-medium text-white/90">Tävla i bänkpress som del av styrkelyft, eller i enbart bänkpress.</p>
          @endif
        </div>
      @endforeach
    </div>
    <a href="/styrkelyft" class="mt-10 inline-flex items-center gap-2 font-semibold text-white transition-colors hover:text-gkk-lightest">
      Läs mer om styrkelyft <i class="fa fa-arrow-right"></i>
    </a>
  </div>
</section>

{{-- Bilder. The other public pages have the same gallery in components/site/PhotoGallery.vue. --}}
<section class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8">
  <div class="mb-10 flex flex-wrap items-end justify-between gap-4">
    <h2 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Bilder</h2>
    <a href="https://www.instagram.com/goteborgkk/" target="_blank" class="inline-flex items-center gap-2 font-semibold text-gkk transition-colors hover:text-gkk-light">
      <i class="fa fa-instagram text-lg"></i> Fler bilder på Instagram
    </a>
  </div>
  <div class="grid auto-rows-[200px] grid-cols-2 gap-4 md:auto-rows-[240px] md:grid-cols-4">
    @foreach ($photos as [$name, $widths, $sizes, $span, $description])
      <div class="group relative overflow-hidden rounded-2xl bg-gray-200 shadow-md {{ $span }}">
        <x-photo :name="$name" :widths="$widths" :sizes="$sizes" :alt="$description" loading="lazy" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105" />
        <div class="absolute inset-0 bg-gkk/0 transition-colors duration-300 group-hover:bg-gkk/10"></div>
      </div>
    @endforeach
  </div>
</section>

{{-- CTA --}}
<section class="mx-auto max-w-7xl px-4 pb-24 sm:px-6 lg:px-8">
  <div class="relative isolate overflow-hidden rounded-3xl bg-gray-900 px-6 py-16 text-center shadow-2xl sm:px-16">
    {{-- Barely visible behind the color, so a small one is enough. --}}
    <x-photo name="bjornlyftare" :widths="[500, 900]" sizes="(min-width: 768px) 900px, 250px" loading="lazy" class="absolute inset-0 -z-20 h-full w-full object-cover opacity-30" />
    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-gkk/90 to-gray-900/90"></div>
    <h2 class="mx-auto max-w-2xl text-3xl font-bold tracking-tight text-white sm:text-4xl">Sugen på att testa?</h2>
    <p class="mx-auto mt-4 max-w-xl text-lg leading-relaxed text-white/80">
      Varmt välkommen att hälsa på och träna ett pass med oss – oavsett om du är nybörjare eller har tävlat i många år.
    </p>
    <div class="mt-10 flex flex-wrap items-center justify-center gap-4">
      <a href="/medlem" class="group inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 font-semibold text-gkk shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl">
        Bli medlem <i class="fa fa-arrow-right transition-transform group-hover:translate-x-1"></i>
      </a>
      <a href="/gkk" class="inline-flex items-center gap-2 rounded-full px-6 py-3 font-semibold text-white ring-1 ring-white/40 transition hover:bg-white/10">
        Kontakta oss
      </a>
    </div>
  </div>
</section>
</main>

@include('landing.footer')
</div>

{{-- For the visitor statistics. --}}
</body>
</html>

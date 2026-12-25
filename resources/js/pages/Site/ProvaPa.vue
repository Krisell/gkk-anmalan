<template>
  <div>
    <PageHero
      :image="`${img}img/mark-min.jpg`"
      position="35%"
      eyebrow="Söndag 28 februari 2027"
      title="Prova på-tävling"
    >
      Brukar du köra knäböj, bänkpress och marklyft på gymmet och undrar hur det är att tävla? Nu har du chansen att
      testa!
      <template #actions>
        <a
          href="#anmalan"
          class="group inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 font-semibold text-gkk shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:shadow-xl"
        >
          Anmäl dig <i class="fa fa-arrow-right transition-transform group-hover:translate-x-1"></i>
        </a>
        <a
          href="#dagen"
          class="inline-flex items-center gap-2 rounded-full px-6 py-3 font-semibold text-white ring-1 ring-white/40 backdrop-blur-sm transition hover:bg-white/10 hover:ring-white/70"
        >
          Så går dagen till
        </a>
      </template>
    </PageHero>

    <!-- Praktisk information -->
    <section class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
      <dl
        class="grid gap-px overflow-hidden rounded-3xl bg-gray-200 shadow-xl shadow-gkk/10 ring-1 ring-gray-900/5 sm:grid-cols-2 lg:grid-cols-4"
      >
        <div v-for="[icon, label, value, detail] in facts" :key="icon" class="flex items-start gap-4 bg-white p-6">
          <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gkk text-white">
            <i :class="`fa ${icon} text-lg`"></i>
          </div>
          <div>
            <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ label }}</dt>
            <dd class="mt-1 font-bold text-gray-900">{{ value }}</dd>
            <dd class="text-sm text-gray-600">{{ detail }}</dd>
          </div>
        </div>
      </dl>
    </section>

    <!-- För dig som är ny -->
    <section class="overflow-x-clip mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
      <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-16">
        <div>
          <SectionHeading eyebrow="För dig som är ny" title="Tävlingskänsla utan press" />
          <div class="mt-6 space-y-5 text-lg leading-relaxed text-gray-600">
            <p>
              Du får kliva upp på flaket precis som på en riktig tävling, med domare som dömer lyften, en speaker som
              ropar upp ditt namn och klovare som passar dig.
            </p>
            <p>
              Skillnaden är att allt sker under avslappnade former. Ingen vägs in och vi räknar inga placeringar. Här
              handlar det om att testa, ha roligt och få heja på varandra.
            </p>
          </div>
        </div>
        <div class="relative">
          <div
            class="absolute -inset-3 -z-10 rotate-2 rounded-[2rem] bg-gradient-to-br from-gkk/10 to-gkk-lightest/30"
          ></div>
          <img
            :src="`${img}img/tavling-min.jpg`"
            alt="Bänkpress på en av klubbens tävlingar, med klovare och publik runt flaket"
            class="h-72 w-full rounded-2xl object-cover shadow-lg sm:h-96"
          />
        </div>
      </div>

      <div class="mt-16 grid gap-6 md:grid-cols-2">
        <div class="rounded-3xl bg-white p-8 shadow-lg shadow-gkk/5 ring-1 ring-gray-900/5">
          <h3 class="text-xl font-bold text-gray-900">Det här behöver du</h3>
          <ul class="mt-5 space-y-3 leading-relaxed text-gray-600">
            <li v-for="item in needed" :key="item" class="flex gap-3">
              <i class="fa fa-check mt-1.5 text-emerald-600"></i><span>{{ item }}</span>
            </li>
          </ul>
        </div>
        <div class="rounded-3xl bg-white p-8 shadow-lg shadow-gkk/5 ring-1 ring-gray-900/5">
          <h3 class="text-xl font-bold text-gray-900">Det här behöver du inte</h3>
          <ul class="mt-5 space-y-3 leading-relaxed text-gray-600">
            <li v-for="item in notNeeded" :key="item" class="flex gap-3">
              <i class="fa fa-times mt-1.5 text-gray-400"></i><span>{{ item }}</span>
            </li>
          </ul>
        </div>
      </div>
    </section>

    <!-- De tre grenarna -->
    <section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
      <SectionHeading eyebrow="Grenarna" title="Tre lyft, eller bara bänk" />
      <div class="mt-10 grid gap-6 md:grid-cols-3">
        <div
          v-for="[lift, file, description] in lifts"
          :key="lift"
          class="group relative h-80 overflow-hidden rounded-2xl bg-gkk shadow-lg"
        >
          <img
            :src="`${img}grenar/${file}`"
            alt=""
            loading="lazy"
            class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
          />
          <div class="absolute inset-0 bg-gradient-to-t from-gkk via-gkk/60 to-transparent"></div>
          <div class="absolute inset-x-0 bottom-0 p-6">
            <h3 class="text-2xl font-bold text-white">{{ lift }}</h3>
            <p class="mt-2 leading-relaxed text-white/85">{{ description }}</p>
          </div>
        </div>
      </div>
      <p class="mt-6 text-gray-600">
        Osäker på reglerna? Vi går igenom vad som gäller på plats. Du kan också
        <Link href="/styrkelyft" :class="link">läsa mer om styrkelyft</Link>.
      </p>
    </section>

    <!-- Så går dagen till -->
    <section id="dagen" class="mx-auto max-w-7xl scroll-mt-16 px-4 pt-24 sm:px-6 lg:px-8">
      <div class="relative isolate overflow-hidden rounded-3xl bg-gkk px-6 py-14 shadow-xl shadow-gkk/20 sm:px-12">
        <div class="absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-white/5"></div>
        <div class="absolute -bottom-32 -left-16 -z-10 h-80 w-80 rounded-full bg-gkk-light/60 blur-3xl"></div>
        <SectionHeading eyebrow="Söndag 28 februari" title="Så går dagen till" dark />
        <ol class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
          <li v-for="[time, title, description] in schedule" :key="time" class="border-t-2 border-white/25 pt-5">
            <div class="text-2xl font-extrabold text-white">{{ time }}</div>
            <h3 class="mt-2 font-bold text-white">{{ title }}</h3>
            <p class="mt-2 leading-relaxed text-white/80">{{ description }}</p>
          </li>
        </ol>
        <p class="mt-10 leading-relaxed text-white/90">
          <strong class="text-white">Publik är varmt välkommen!</strong> Ta gärna med familj och vänner som hejar.
          Friskis har en kiosk med ett mindre utbud.
        </p>
      </div>
    </section>

    <Registration :registration-open="registrationOpen" :registered="registered" :latest-birth-date="latestBirthDate" />
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import PageHero from '@/components/site/PageHero.vue'
import SectionHeading from '@/components/site/SectionHeading.vue'
import Registration from '@/components/site/ProvaPaRegistration.vue'

defineProps({
  registrationOpen: { type: Boolean, required: true },
  // Set when a registration has just been sent.
  registered: { type: Object, default: null },
  latestBirthDate: { type: String, required: true },
})

const img = 'https://goteborg-kraftsportklubb.web.app/'
const link =
  'font-medium text-gkk underline decoration-gkk/30 underline-offset-4 transition-colors hover:decoration-gkk'
const facts = [
  ['fa-calendar', 'När', 'Söndag 28 februari', 'Samling 10.00, start ca 11.00'],
  ['fa-map-marker', 'Var', 'Friskis & Svettis Majorna', 'Karl Johansgatan 152, Göteborg'],
  ['fa-trophy', 'Gren', 'Styrkelyft', 'Eller enbart bänkpress'],
  ['fa-ticket', 'Avgift', '300 kr', 'Gratis för medlemmar i GKK'],
]
const needed = [
  'Ha tränat lyften du ska tävla i',
  'Veta ungefär vad som krävs för ett godkänt lyft',
  'Kläder du brukar träna i',
  'Något att äta och dricka under dagen',
]
const notNeeded = [
  'Ha tävlat förut',
  'Ha tävlingslicens eller vara medlem i GKK',
  'Köpa särskilda kläder eller utrustning',
  'Lyfta en viss vikt för att få vara med',
]
const lifts = [
  ['Knäböj', 'squat-resized.png', 'Gå ner tills höftleden är under knäets överkant och res dig upp igen.'],
  ['Bänkpress', 'benchpress.jpg', 'Sänk stången till bröstet, håll still och pressa på domarens signal.'],
  ['Marklyft', 'deadlift.3.png', 'Lyft stången från golvet tills du står upprätt med raka knän och axlarna bakåt.'],
]
const schedule = [
  ['10.00', 'Samling', 'Vi ses i GKK:s träningslokal på Friskis & Svettis Majorna och går igenom upplägget.'],
  [
    'Därefter',
    'Uppvärmning',
    'Licensierade styrkelyftare hjälper dig att värma upp och se till att lyften blir godkända.',
  ],
  ['Ca 11.00', 'Tävlingen börjar', 'Vi lyfter i stora gympasalen, med domare, speaker och publik.'],
  ['Ca 14.00', 'Klart!', 'Du har gjort din första tävling i styrkelyft.'],
]
</script>

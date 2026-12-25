<template>
  <div>
    <PageHero
      image="https://goteborg-kraftsportklubb.web.app/img/mark-min.jpg"
      eyebrow="Träning"
      title="Träning & träningsprogram"
    >
      Gratis träningsprogram för styrkelyft, skrivna av våra medlemmar och andra.
    </PageHero>

    <!-- Träningsprogram -->
    <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
      <SectionHeading eyebrow="Från våra medlemmar" title="Träningsprogram" />
      <p class="mt-4 max-w-3xl text-lg leading-relaxed text-gray-600">
        Programmen är fria att använda. Ladda ner Excelfilen, eller gör en egen kopia av kalkylarket i Google Sheets,
        och anpassa programmet efter dig själv.
      </p>
      <div class="mt-8 grid gap-6 md:grid-cols-2">
        <a
          v-for="[title, description, image, url, kind] in programs"
          :key="title"
          :href="url"
          target="_blank"
          rel="noopener noreferrer"
          class="group flex items-center gap-5 rounded-2xl bg-white p-6 shadow-md shadow-gkk/5 ring-1 ring-gray-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-xl"
        >
          <img v-if="image" :src="image" :alt="title" class="h-20 w-20 shrink-0 rounded-xl object-cover shadow-sm" />
          <div
            v-else
            class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl bg-gkk/10 text-3xl text-gkk shadow-sm"
          >
            <i class="fa fa-table"></i>
          </div>
          <div class="min-w-0 flex-1">
            <h3 class="font-bold text-gray-900 transition-colors group-hover:text-gkk">{{ title }}</h3>
            <p class="mt-1 text-sm leading-relaxed text-gray-600">{{ description }}</p>
            <span
              class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-700 ring-1 ring-green-200"
            >
              <i :class="`fa ${kind === 'sheets' ? 'fa-table' : 'fa-file-excel-o'}`"></i>
              {{ kind === 'sheets' ? 'Google Sheets' : 'Excelfil' }}
            </span>
          </div>
          <i
            :class="`fa ${kind === 'sheets' ? 'fa-external-link' : 'fa-download'} text-gray-300 transition-colors group-hover:text-gkk`"
          ></i>
        </a>
      </div>
    </section>

    <!-- Externa program -->
    <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
      <SectionHeading eyebrow="Externa program" title="Fler träningsprogram" />
      <div class="mt-8 grid gap-6 md:grid-cols-2">
        <a
          v-for="[title, description, url] in externalPrograms"
          :key="title"
          :href="url"
          target="_blank"
          rel="noopener noreferrer"
          class="group flex flex-col rounded-2xl bg-white p-6 shadow-md shadow-gkk/5 ring-1 ring-gray-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-xl"
        >
          <div
            class="flex h-11 w-11 items-center justify-center rounded-xl bg-gkk/10 text-gkk transition-colors group-hover:bg-gkk group-hover:text-white"
          >
            <i class="fa fa-globe"></i>
          </div>
          <h3 class="mt-4 font-semibold text-gray-900">{{ title }}</h3>
          <p class="mt-1 flex-1 text-sm leading-relaxed text-gray-600">{{ description }}</p>
          <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-gkk">
            Besök <i class="fa fa-arrow-right transition-transform group-hover:translate-x-1"></i>
          </span>
        </a>
      </div>
    </section>

    <!-- Råd -->
    <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
      <SectionHeading eyebrow="Råd" title="Några tips om träning" />
      <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <li
          v-for="[icon, title, text] in advice"
          :key="icon"
          class="flex gap-4 rounded-2xl bg-white p-6 shadow-md shadow-gkk/5 ring-1 ring-gray-900/5"
        >
          <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gkk/10 text-gkk">
            <i :class="`fa ${icon}`"></i>
          </div>
          <div>
            <h3 class="font-semibold text-gray-900">{{ title }}</h3>
            <p class="mt-1 text-sm leading-relaxed text-gray-600">{{ text }}</p>
          </div>
        </li>
      </ul>
    </section>

    <!-- Träna hos oss -->
    <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
      <div class="rounded-3xl bg-gkk/5 p-8 ring-1 ring-gkk/10 sm:p-10">
        <SectionHeading eyebrow="Träna hos oss" title="Vill du träna med GKK?" />
        <p class="mt-4 max-w-3xl text-lg leading-relaxed text-gray-600">
          Vi har vår klubb- och träningslokal hos Friskis & Svettis Majorna i Göteborg. Läs mer om hur du blir medlem
          och provtränar under <Link :class="link" href="/medlem">Medlemskap</Link>, och om sporten under
          <Link :class="link" href="/styrkelyft">Styrkelyft</Link>.
        </p>
      </div>
    </section>

    <PhotoGallery />
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import PageHero from '@/components/site/PageHero.vue'
import SectionHeading from '@/components/site/SectionHeading.vue'
import PhotoGallery from '@/components/site/PhotoGallery.vue'

const storage = 'https://firebasestorage.googleapis.com/v0/b/goteborg-kraftsportklubb.appspot.com/o/'
const link =
  'font-medium text-gkk underline decoration-gkk/30 underline-offset-4 transition-colors hover:decoration-gkk'
// [title, description, image or null, url, kind]; kind is 'excel' (downloaded) or 'sheets' (opened in Google Sheets).
const programs = [
  [
    'Beard Press',
    'Ett bänkpressprogram av Karl Malmberg (@kraftkarlos)',
    'https://goteborg-kraftsportklubb.web.app/img/beardpress-logo-excel.png',
    storage + 'documents%2FBeard-Press%202021-02-14.xlsx?alt=media&token=30924370-12aa-4ddf-8bf1-2fd45cc70717',
    'excel',
  ],
  [
    'Carl Öbergs bänkpressprogram',
    'Hög volym och hög intensitet. Riktar sig till dig med år av dedikerad bänkpressträning.',
    'https://goteborg-kraftsportklubb.web.app/img/hemside-bild.png',
    storage +
      'documents%2FBa%CC%88nkprogram%20CalleO%CC%88berg.xlsx?alt=media&token=731f217f-fe83-4950-88b6-402515862445',
    'excel',
  ],
  [
    '12W4X av Valdemar Alsin',
    'Ett styrkelyftsprogram på 12 veckor med fyra pass i veckan och toppning mot ett maxtest. Fyll i ditt 1RM så räknas föreslagna vikter ut. Gör en egen kopia av kalkylarket.',
    null,
    'https://docs.google.com/spreadsheets/d/1a5spSlVqdDJ7JLfZm6eyDkgyOhZDSHcPbnjs7ZiFbWg/edit?usp=sharing',
    'sheets',
  ],
]
// Programs from outside the club: [title, description, url].
const externalPrograms = [
  [
    'Styrkelabbet',
    'Många gratis träningsprogram för att bli starkare eller bygga muskler. Våga börja med ett nybörjarprogram även om du har tränat en del tidigare.',
    'https://www.styrkelabbet.se/traningsprogram/',
  ],
  [
    'Lift Vault',
    'Ett mycket stort bibliotek med gratis träningsprogram i kalkylark, bland annat för styrkelyft. På engelska.',
    'https://liftvault.com/programs/',
  ],
]
// General training advice: [icon, title, text].
const advice = [
  [
    'fa-medkit',
    'Undvik skador',
    'Den bästa träningen är den du kan fortsätta med. Lyssna på kroppen, och glöm inte återhämtningen.',
  ],
  [
    'fa-calendar-check-o',
    'Var konsekvent',
    'Regelbunden träning vecka efter vecka ger resultat över tid. Hitta ett upplägg som passar ditt liv och håll fast vid det.',
  ],
  [
    'fa-crosshairs',
    'Fokusera på tekniken',
    'Bra teknik gör lyften säkrare och starkare. Be gärna en klubbkamrat att titta, och filma dina set för att kunna studera tekniken.',
  ],
  [
    'fa-line-chart',
    'Progression över tid',
    'Du blir starkare genom att gradvis öka belastningen. Små ökningar i vikt, reps eller set ger stora resultat på sikt.',
  ],
  ['fa-bed', 'Återhämtning', 'Sömn, mat och vilodagar är lika viktiga som själva träningen.'],
  [
    'fa-book',
    'Skriv träningsdagbok',
    'Anteckna vad du lyfter, i en app eller på valfritt sätt. Då ser du hur du utvecklas över tid och lär dig känna igen kroppens signaler.',
  ],
  [
    'fa-users',
    'Gå med i en styrkelyftsförening',
    'Stark på riktigt blir du genom att träna med andra med samma mål, och dessutom får du betydligt bättre teknik på köpet. Att tävla är valfritt men rekommenderas!',
  ],
]
</script>

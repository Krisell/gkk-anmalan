<template>
  <section id="anmalan" ref="section" class="mx-auto max-w-7xl scroll-mt-16 px-4 py-24 sm:px-6 lg:px-8">
    <SectionHeading eyebrow="Anmälan" title="Vill du vara med?" />
    <p v-if="registrationOpen" class="mt-6 max-w-3xl text-lg leading-relaxed text-gray-600">
      Anmäl dig <strong class="text-gray-900">senast fredag 19 februari 2027</strong>. Antalet platser är begränsat och
      det är först till kvarn som gäller.
    </p>

    <div class="mt-10 grid items-start gap-6 lg:grid-cols-3">
      <div class="rounded-3xl bg-white p-6 shadow-lg shadow-gkk/5 ring-1 ring-gray-900/5 sm:p-8 lg:col-span-2">
        <div v-if="registered" role="status">
          <div class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
            <i class="fa fa-check text-2xl"></i>
          </div>
          <h3 class="mt-5 text-2xl font-bold text-gray-900">Tack för din anmälan!</h3>
          <p class="mt-3 text-lg leading-relaxed text-gray-600">
            Vi har tagit emot den.
            {{
              registered.member
                ? 'Som medlem i GKK behöver du inte betala någon avgift.'
                : 'Betala avgiften på 300 kr nu, så är allt klart.'
            }}
            Vi ses söndag 28 februari kl. 10.00!
          </p>
          <p v-if="registered.confirmed" class="mt-3 leading-relaxed text-gray-600">
            Vi har skickat en bekräftelse{{ registered.member ? '' : ' med betalningsinformation' }} till din e-post.
            Titta i skräpposten om du inte hittar den.
          </p>
          <Link href="/prova-pa#anmalan" class="mt-6 inline-block" :class="link">Anmäl en till person</Link>
        </div>

        <template v-else-if="!registrationOpen">
          <h3 class="text-xl font-bold text-gray-900">Anmälan har stängt</h3>
          <p class="mt-3 leading-relaxed text-gray-600">
            Sista anmälningsdag var 19 februari. Du är varmt välkommen att komma och titta, eller att
            <Link href="/medlem" :class="link">provträna hos oss</Link>.
          </p>
        </template>

        <form v-else class="space-y-6" @submit.prevent="submit">
          <div
            v-if="form.hasErrors"
            role="alert"
            class="rounded-xl bg-red-50 p-4 text-sm text-red-700 ring-1 ring-red-200"
          >
            Anmälan är inte skickad än. Rätta det som är markerat nedan.
          </div>

          <div class="grid gap-6 sm:grid-cols-2">
            <div v-for="field in fields" :key="field.name" :class="{ 'sm:col-span-2': field.name === 'email' }">
              <label :for="field.name" :class="label">{{ field.label }}</label>
              <input
                :id="field.name"
                v-model="form[field.name]"
                :name="field.name"
                v-bind="field.input"
                required
                :class="input"
                :aria-invalid="form.errors[field.name] ? 'true' : null"
                :aria-describedby="form.errors[field.name] ? `${field.name}-error` : null"
              />
              <p v-if="form.errors[field.name]" :id="`${field.name}-error`" class="mt-2 text-sm text-red-700">
                {{ form.errors[field.name] }}
              </p>
            </div>
          </div>

          <fieldset>
            <legend :class="label">Vad vill du tävla i?</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
              <label
                v-for="[value, text, detail] in events"
                :key="value"
                class="flex cursor-pointer items-start gap-3 rounded-xl p-4 ring-1 ring-gray-300 transition hover:bg-gkk/5 has-checked:bg-gkk/5 has-checked:ring-2 has-checked:ring-gkk"
              >
                <input
                  v-model="form.event"
                  type="radio"
                  name="event"
                  :value="value"
                  required
                  class="mt-1 text-gkk focus:ring-gkk"
                />
                <span>
                  <span class="block font-semibold text-gray-900">{{ text }}</span>
                  <span class="block text-sm text-gray-600">{{ detail }}</span>
                </span>
              </label>
            </div>
            <p v-if="form.errors.event" class="mt-2 text-sm text-red-700">{{ form.errors.event }}</p>
          </fieldset>

          <fieldset>
            <legend :class="label">
              Ungefärliga startvikter i kilo
              <span
                class="ml-1 inline-block rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800"
                >Frivilligt</span
              >
            </legend>
            <p class="mt-2 text-sm leading-relaxed text-gray-600">
              Vet du inte än? Lämna tomt eller gissa.
              <strong class="text-gray-900"
                >Du kan ändra dina startvikter ända tills tävlingen börjar, även under uppvärmningen.</strong
              >
              En gissning hjälper oss om vi behöver dela in i grupper.
            </p>
            <div class="mt-3 grid gap-4 sm:grid-cols-3">
              <div v-for="[name, text] in shownLifts" :key="name">
                <label :for="name" class="text-sm text-gray-700">{{ text }}</label>
                <input
                  :id="name"
                  v-model="form[name]"
                  :name="name"
                  type="number"
                  inputmode="decimal"
                  min="0"
                  max="500"
                  step="any"
                  :class="input"
                  :aria-invalid="form.errors[name] ? 'true' : null"
                  :aria-describedby="form.errors[name] ? `${name}-error` : null"
                />
                <p v-if="form.errors[name]" :id="`${name}-error`" class="mt-2 text-sm text-red-700">
                  {{ form.errors[name] }}
                </p>
              </div>
            </div>
          </fieldset>

          <label class="flex cursor-pointer items-center gap-3 text-gray-700">
            <input v-model="form.member" type="checkbox" name="member" class="rounded text-gkk focus:ring-gkk" />
            Jag är medlem i GKK
          </label>

          <!-- Only bots fill this in -->
          <div class="hidden" aria-hidden="true">
            <label
              >Lämna tomt <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off"
            /></label>
          </div>

          <div>
            <button
              type="submit"
              :disabled="form.processing"
              class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-gkk px-8 py-3.5 font-semibold text-white shadow-lg shadow-gkk/20 transition hover:-translate-y-0.5 hover:bg-gkk-light disabled:opacity-60 sm:w-auto"
            >
              Skicka anmälan <i class="fa fa-arrow-right"></i>
            </button>
            <p class="mt-4 text-sm text-gray-600">Uppgifterna sparas hos GKK och används för att planera tävlingen.</p>
          </div>
        </form>
      </div>

      <div class="rounded-3xl bg-white p-6 shadow-lg shadow-gkk/5 ring-1 ring-gray-900/5 sm:p-8">
        <h3 class="text-xl font-bold text-gray-900">Betala avgiften</h3>
        <p class="mt-4 leading-relaxed text-gray-600">
          Betala 300 kr i samband med anmälan och märk betalningen med ”PROVA PÅ” och ditt namn. Är du medlem i GKK är
          det gratis.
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
        <a
          href="https://app.swish.nu/1/p/sw/?sw=1235813456"
          class="mt-6 inline-flex items-center gap-2 rounded-full px-6 py-3 font-semibold text-gkk ring-1 ring-gkk/25 transition hover:bg-gkk/5"
        >
          <i class="fa fa-mobile text-lg"></i> Öppna Swish
        </a>
      </div>
    </div>
    <p class="mt-8 text-gray-600">
      Har du frågor, eller vill du träna med oss innan? Mejla
      <a href="mailto:info@gkk-styrkelyft.se" :class="link">info@gkk-styrkelyft.se</a> eller läs om hur du
      <Link href="/medlem" :class="link">provtränar hos oss</Link>.
    </p>
  </section>
</template>

<script setup>
import { computed, useTemplateRef } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import SectionHeading from './SectionHeading.vue'

const props = defineProps({
  registrationOpen: { type: Boolean, required: true },
  registered: { type: Object, default: null },
  latestBirthDate: { type: String, required: true },
})

const link =
  'font-medium text-gkk underline decoration-gkk/30 underline-offset-4 transition-colors hover:decoration-gkk'
const label = 'block text-sm font-semibold text-gray-900'
const input =
  'mt-2 block w-full rounded-xl border-gray-300 px-4 py-3 text-gray-900 shadow-sm focus:border-gkk focus:ring-gkk'

const fields = [
  { name: 'name', label: 'Namn', input: { type: 'text', autocomplete: 'name', maxlength: 100 } },
  {
    name: 'birth_date',
    label: 'Födelsedatum',
    input: { type: 'date', autocomplete: 'bday', min: '1900-01-02', max: props.latestBirthDate },
  },
  { name: 'email', label: 'E-post', input: { type: 'email', autocomplete: 'email', maxlength: 255 } },
]
const events = [
  ['styrkelyft', 'Styrkelyft', 'Knäböj, bänkpress och marklyft'],
  ['bankpress', 'Enbart bänkpress', 'Bara ett av lyften'],
]
const lifts = [
  ['squat', 'Knäböj'],
  ['bench', 'Bänkpress'],
  ['deadlift', 'Marklyft'],
]

const form = useForm({
  name: '',
  birth_date: '',
  email: '',
  event: 'styrkelyft',
  squat: '',
  bench: '',
  deadlift: '',
  member: false,
  website: '',
})

const shownLifts = computed(() => (form.event === 'bankpress' ? lifts.filter(([name]) => name === 'bench') : lifts))

const section = useTemplateRef('section')

function submit() {
  form.post('/prova-pa', {
    preserveScroll: true,
    // The answer is at the top of the section, which may be above what is shown.
    onSuccess: () => section.value?.scrollIntoView(),
    onError: () => section.value?.scrollIntoView(),
  })
}
</script>

<template>
  <div class="container mx-auto max-w-3xl px-4 pb-16 lg:px-0">
    <Breadcrumbs title="Årsmöte" />
    <p class="mt-4 text-gray-500">
      Välj datum så räknas alla frister ut enligt
      <a :href="statutesUrl" target="_blank" rel="noopener" class="font-medium text-gkk hover:underline"
        >klubbens stadgar</a
      >. Datumet och det som bockas av delas av alla administratörer.
    </p>

    <section class="relative mt-6 overflow-hidden rounded-3xl bg-gkk text-white shadow-lg shadow-gkk/20">
      <div class="pointer-events-none absolute -top-16 -right-16 size-56 rounded-full bg-white/5"></div>
      <div class="pointer-events-none absolute -bottom-24 left-1/3 size-64 rounded-full bg-white/5"></div>

      <div class="relative flex flex-col gap-6 p-6 sm:flex-row sm:items-center sm:p-8">
        <div class="min-w-0 flex-1">
          <p class="text-sm font-medium text-white/70">Årsmöte {{ year }}</p>
          <p class="mt-1 text-3xl leading-tight font-extrabold tracking-tight text-balance sm:text-4xl">
            {{ heroDate }}
          </p>
          <p class="mt-2 inline-flex items-center gap-2 text-white/80">
            <CalendarClock class="size-4" stroke-width="2" />
            {{ countdown }}
          </p>
        </div>

        <div class="relative size-28 shrink-0 self-start sm:self-center">
          <svg viewBox="0 0 36 36" class="size-full -rotate-90">
            <circle cx="18" cy="18" r="15.5" fill="none" stroke="currentColor" stroke-width="3" class="text-white/15" />
            <circle
              v-if="doneCount"
              cx="18"
              cy="18"
              r="15.5"
              fill="none"
              stroke="currentColor"
              stroke-width="3"
              stroke-linecap="round"
              pathLength="100"
              :stroke-dasharray="`${progress} 100`"
              class="text-white transition-all duration-500"
            />
          </svg>
          <div class="absolute inset-0 flex flex-col items-center justify-center">
            <span class="text-2xl font-extrabold">{{ doneCount }}</span>
            <span class="text-xs text-white/70">av {{ taskCount }} klara</span>
          </div>
        </div>
      </div>

      <form
        class="relative flex flex-wrap items-end gap-3 border-t border-white/10 bg-black/10 px-6 py-5 sm:px-8"
        @submit.prevent="saveDate"
      >
        <label class="block">
          <span class="mb-1 block text-xs font-medium text-white/70">År</span>
          <select id="annual-meeting-year" v-model.number="year" :class="inputClass" class="pr-9">
            <option v-for="option in years" :key="option" :value="option">{{ option }}</option>
          </select>
        </label>
        <label class="block">
          <span class="mb-1 block text-xs font-medium text-white/70">Mötesdatum</span>
          <input
            id="annual-meeting-date"
            type="date"
            required
            :value="date"
            :min="`${year}-01-01`"
            :max="`${year}-12-31`"
            :class="inputClass"
            @change="pickDate($event.target.value)"
          />
        </label>
        <button
          v-if="!dateIsSaved"
          class="inline-flex h-10 items-center gap-2 rounded-lg bg-white px-4 text-sm font-semibold text-gkk shadow-xs transition hover:bg-gkk-lightest/40 disabled:opacity-60"
          :disabled="savingDate"
        >
          <LoaderCircle v-if="savingDate" class="size-4 animate-spin" />
          Spara datum
        </button>
        <span v-else class="inline-flex h-10 items-center gap-1.5 text-sm font-medium text-white/80">
          <CircleCheck class="size-4" stroke-width="2.5" /> Datumet är sparat
        </span>

        <div class="flex w-full flex-wrap items-center gap-2">
          <span class="text-xs font-medium text-white/70">Lördagar i februari</span>
          <button
            v-for="suggestion in suggestions"
            :key="suggestion"
            type="button"
            class="rounded-full px-3 py-1 text-sm font-medium transition"
            :class="suggestion === date ? 'bg-white text-gkk' : 'bg-white/10 text-white hover:bg-white/20'"
            :aria-pressed="suggestion === date"
            @click="pickDate(suggestion)"
          >
            {{ shortDate(suggestion) }}
          </button>
        </div>
        <p v-if="!dateIsSaved" class="w-full text-sm text-white/70">
          {{
            meeting.date
              ? `Det sparade datumet är ${shortDate(meeting.date)}. Spara för att byta.`
              : 'Inget datum är sparat ännu, så fristerna nedan är ett förslag.'
          }}
        </p>
      </form>
    </section>

    <p
      v-if="tooLate"
      class="mt-4 flex items-start gap-3 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200"
      role="alert"
    >
      <TriangleAlert class="mt-0.5 size-4 shrink-0" stroke-width="2.25" />
      Enligt stadgarna ska årsmötet hållas senast {{ shortDate(lastAllowed) }} (3 kap 1 §).
    </p>
    <p
      v-if="overdueCount"
      class="mt-4 flex items-start gap-3 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200"
    >
      <Clock class="mt-0.5 size-4 shrink-0" stroke-width="2.25" />
      {{ overdueCount === 1 ? '1 uppgift har' : `${overdueCount} uppgifter har` }} passerat sin frist.
    </p>

    <AnnualMeetingNotice
      :key="year"
      :year="year"
      :date="meeting.date"
      :date-is-saved="dateIsSaved"
      :notice="meeting.notice"
      :folders="folders"
      @change="meetings[$event.year] = $event"
    />

    <section
      v-if="meeting.date"
      class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-3 rounded-2xl bg-white p-5 shadow-xs ring-1 ring-gray-900/5 sm:p-6"
    >
      <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-gkk/5 text-gkk">
        <Files class="size-5" stroke-width="2" />
      </span>
      <div class="min-w-48 flex-1">
        <h2 class="font-semibold text-gray-900">Handlingar</h2>
        <p class="text-sm text-gray-500">
          {{ meeting.documents.length === 1 ? '1 fil uppladdad' : `${meeting.documents.length} filer uppladdade` }}.
          Ladda upp under varje uppgift nedan, så samlas allt på en sida att dela.
          {{ meeting.notice.published_at ? '' : 'Sidan öppnas för alla när kallelsen är publicerad.' }}
        </p>
      </div>
      <div class="flex flex-wrap gap-2">
        <Button type="secondary" @click="copyPageUrl">Kopiera länk</Button>
        <a
          :href="meeting.page_url"
          target="_blank"
          class="inline-flex items-center rounded-md border border-gkk bg-white px-4 py-2 text-sm leading-5 font-medium text-gkk transition hover:bg-gray-200"
          >Visa sidan</a
        >
      </div>
    </section>

    <ToggleButton v-model="overview" class="mt-6">
      <span class="ml-3 text-sm font-medium text-gray-700">Visa som översikt</span>
    </ToggleButton>

    <ol
      v-if="overview"
      aria-label="Översikt"
      class="mt-4 divide-y divide-gray-100 overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-900/5"
    >
      <li
        v-for="step in steps"
        :key="step.tasks[0].key"
        class="flex gap-4 px-4 py-3 sm:px-5"
        :class="{ 'bg-gkk/5': step.meeting }"
      >
        <div class="w-24 shrink-0">
          <p class="font-bold whitespace-nowrap text-gkk">{{ dayOf(step.deadline) }} {{ monthOf(step.deadline) }}</p>
          <p class="text-xs" :class="isOverdue(step) ? 'font-semibold text-red-700' : 'text-gray-500'">
            {{ statusText(step) }}
          </p>
        </div>
        <ul class="min-w-0 flex-1 space-y-0.5 text-sm">
          <li v-if="step.meeting" class="font-bold text-gkk">Årsmöte</li>
          <li v-for="note in step.notes" :key="note.short" class="flex gap-2 font-medium text-gkk">
            <Info class="mt-0.5 size-4 shrink-0" stroke-width="2.25" />{{ note.short }}
          </li>
          <li
            v-for="task in step.tasks"
            :key="task.key"
            class="flex gap-2"
            :class="completed[task.key] ? 'text-gray-400' : 'text-gray-900'"
          >
            <Check v-if="completed[task.key]" class="mt-0.5 size-4 shrink-0 text-green-600" stroke-width="2.5" />
            <span v-else class="flex size-4 shrink-0 items-center justify-center pt-1" aria-hidden="true">
              <span class="size-1.5 rounded-full bg-gray-300"></span>
            </span>
            <span>{{ task.short }}<span v-if="completed[task.key]" class="sr-only"> (klart)</span></span>
          </li>
        </ul>
      </li>
    </ol>

    <ol v-else class="relative mt-4">
      <li v-for="(step, index) in steps" :key="step.tasks[0].key" class="relative flex gap-4 pb-6 sm:gap-6">
        <div
          v-if="index < steps.length - 1"
          class="absolute top-14 bottom-0 left-7 w-0.5 -translate-x-1/2 bg-gray-200"
          aria-hidden="true"
        ></div>

        <div
          class="relative flex size-14 shrink-0 flex-col items-center justify-center rounded-2xl leading-none shadow-xs ring-1"
          :class="badgeClass(step)"
        >
          <span class="text-xl font-extrabold">{{ dayOf(step.deadline) }}</span>
          <span class="mt-0.5 text-xs font-semibold">{{ monthOf(step.deadline) }}</span>
        </div>

        <section
          class="min-w-0 flex-1 overflow-hidden rounded-2xl bg-white shadow-xs ring-1"
          :class="step.meeting ? 'ring-2 ring-gkk' : 'ring-gray-900/5'"
        >
          <header class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 pt-3.5 sm:px-5">
            <h2 class="font-semibold text-gray-900">
              {{ step.meeting ? 'Årsmötet' : 'Senast' }} {{ longDate(step.deadline) }}
            </h2>
            <span
              class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold"
              :class="pillClass(step)"
            >
              <CircleCheck v-if="!remaining(step)" class="size-3.5" stroke-width="2.5" />
              {{ statusText(step) }}
            </span>
          </header>

          <p
            v-for="note in step.notes"
            :key="note.text"
            class="mx-4 mt-3 flex gap-2.5 rounded-xl bg-gkk/5 px-3 py-2 text-sm text-gray-700 sm:mx-5"
          >
            <Info class="mt-0.5 size-4 shrink-0 text-gkk" stroke-width="2.25" />
            <span
              >{{ note.text }} <span class="whitespace-nowrap text-gray-400">{{ note.source }}</span></span
            >
          </p>

          <ul class="mt-2 pb-1.5">
            <li v-for="task in step.tasks" :key="task.key">
              <label
                class="group flex cursor-pointer items-start gap-3 px-4 py-2.5 transition hover:bg-gray-50 sm:px-5"
              >
                <input
                  type="checkbox"
                  class="mt-0.5 size-5 shrink-0 cursor-pointer rounded-md border-gray-300 text-gkk transition focus:ring-gkk disabled:opacity-50"
                  :checked="!!completed[task.key]"
                  :disabled="saving[task.key]"
                  @change="toggle(task, $event.target)"
                />
                <span class="min-w-0 flex-1">
                  <span
                    class="block font-medium transition"
                    :class="completed[task.key] ? 'text-gray-400 line-through decoration-gray-300' : 'text-gray-900'"
                    >{{ task.title }}</span
                  >
                  <span v-if="task.description && !completed[task.key]" class="block text-sm text-gray-500">{{
                    task.description
                  }}</span>
                  <span class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="rounded-full px-2 py-0.5 font-semibold" :class="ownerClass(task.owner)">{{
                      task.owner
                    }}</span>
                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-gray-500">{{
                      task.source || 'Rekommendation'
                    }}</span>
                    <span v-if="completed[task.key]" class="inline-flex items-center gap-1 text-green-700">
                      <Check class="size-3.5" stroke-width="2.5" />
                      {{ completedText(completed[task.key]) }}
                    </span>
                  </span>
                </span>
              </label>
              <AnnualMeetingDocuments
                v-if="task.upload"
                :year="year"
                :task="task"
                :documents="documentsFor(task)"
                :folders="folders"
                :jwt="jwt"
                @change="meetings[$event.year] = $event"
              />
            </li>
          </ul>

          <div v-if="step.meeting" class="flex flex-wrap items-center gap-3 border-t border-gray-100 px-4 py-3 sm:px-5">
            <p class="min-w-48 flex-1 text-sm text-gray-500">
              {{
                meeting.minutes_id
                  ? 'Protokollet för årsmötet är påbörjat.'
                  : 'Ett protokoll med stadgarnas punkter, två justerare, rösträknare och valen ifyllda i förväg.'
              }}
            </p>
            <Link
              v-if="meeting.date"
              :href="meeting.minutes_id ? `/admin/minutes/${meeting.minutes_id}` : `/admin/minutes/new?annual=${year}`"
              class="inline-flex items-center gap-2 rounded-md bg-gkk px-4 py-2 text-sm leading-5 font-medium text-white transition hover:bg-gkk-light"
            >
              {{ meeting.minutes_id ? 'Öppna protokollet' : 'Skapa årsmötesprotokoll' }}
            </Link>
            <span v-else class="text-sm text-gray-500">Spara mötesdatumet först.</span>
          </div>
        </section>
      </li>
    </ol>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import axios from 'axios'
import moment from 'moment'
import { computed, reactive, ref } from 'vue'
import { CalendarClock, Check, CircleCheck, Clock, Files, Info, LoaderCircle, TriangleAlert } from 'lucide-vue-next'
import { useToast } from 'vue-toast-notification'
import AnnualMeetingDocuments from '@/components/AnnualMeetingDocuments.vue'
import AnnualMeetingNotice from '@/components/AnnualMeetingNotice.vue'
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import Button from '@/components/ui/Button.vue'
import ToggleButton from '@/components/ui/ToggleButton.vue'
import Dates from '@/modules/Date.js'
import { remembered } from '@/modules/remembered.js'
import {
  STATUTES_URL as statutesUrl,
  TASK_COUNT as taskCount,
  lastAllowedDate,
  stepsFor,
  suggestedDates,
  upcomingYear,
} from '@/modules/AnnualMeeting.js'

const props = defineProps({
  initialMeetings: { type: Array, default: () => [] },
  // The document folders the notice and the documents can be published in.
  folders: { type: Array, default: () => [] },
  // For uploading files.
  jwt: { type: String, default: '' },
})

const inputClass =
  'block h-10 rounded-lg border-0 bg-white px-3 py-2 text-base text-gray-900 shadow-xs focus:ring-2 focus:ring-white/60'

const today = moment().format('YYYY-MM-DD')
const year = ref(upcomingYear(today))
// The meetings by year, as saved.
const meetings = reactive(Object.fromEntries(props.initialMeetings.map((meeting) => [meeting.year, meeting])))
// Dates picked but not saved yet, by year.
const picked = reactive({})
const saving = reactive({})
const savingDate = ref(false)
// Only the deadlines with a few words for each task.
const overview = remembered('annual-meeting-overview', false)

const years = computed(() => {
  const upcoming = upcomingYear(today)

  return [...new Set([...Object.keys(meetings).map(Number), upcoming - 1, upcoming, upcoming + 1, upcoming + 2])].sort()
})
const meeting = computed(() => meetings[year.value] ?? { year: year.value, date: null, tasks: [], documents: [] })
const suggestions = computed(() => suggestedDates(year.value))
const lastAllowed = computed(() => lastAllowedDate(year.value))
const date = computed(() => picked[year.value] ?? meeting.value.date ?? suggestions.value.at(-1))
const dateIsSaved = computed(() => date.value === meeting.value.date)
const tooLate = computed(() => date.value > lastAllowed.value)

const steps = computed(() => stepsFor(date.value))
const completed = computed(() => Object.fromEntries(meeting.value.tasks.map((task) => [task.key, task])))
const remaining = (step) => step.tasks.filter((task) => !completed.value[task.key]).length
const doneCount = computed(() => taskCount - steps.value.reduce((sum, step) => sum + remaining(step), 0))
const progress = computed(() => (doneCount.value / taskCount) * 100)
const isOverdue = (step) => step.deadline < today && remaining(step) > 0
const overdueCount = computed(() => steps.value.filter(isOverdue).reduce((sum, step) => sum + remaining(step), 0))

const shortDate = (value) => `${moment(value).date()} ${Dates.month(value)}`
const longDate = (value) => `${Dates.string(value).toLowerCase()} ${moment(value).year()}`

const dayOf = (value) => moment(value).date()
const monthOf = (value) => Dates.month(value).slice(0, 3)
const heroDate = computed(() => {
  const text = Dates.string(date.value)

  return `${text} ${moment(date.value).year()}`
})
const countdown = computed(() => {
  const days = moment(date.value).diff(moment(today), 'days')
  if (days === 0) {
    return 'I dag'
  }
  if (days < 0) {
    return `För ${days === -1 ? '1 dag' : `${-days} dagar`} sedan`
  }

  return `Om ${days === 1 ? '1 dag' : `${days} dagar`}`
})

function statusText(step) {
  if (!remaining(step)) {
    return 'Klart'
  }

  const days = moment(step.deadline).diff(moment(today), 'days')
  if (days === 0) {
    return 'I dag'
  }

  const count = Math.abs(days) === 1 ? '1 dag' : `${Math.abs(days)} dagar`

  return days > 0 ? `Om ${count}` : `${count} sedan`
}

// The step whose deadline is next, among those with something left to do.
const nextStep = computed(() => steps.value.find((step) => step.deadline >= today && remaining(step) > 0))

function badgeClass(step) {
  if (!remaining(step)) {
    return 'bg-green-50 text-green-700 ring-green-200'
  }
  if (isOverdue(step)) {
    return 'bg-red-50 text-red-700 ring-red-200'
  }
  if (step.meeting || step === nextStep.value) {
    return 'bg-gkk text-white ring-gkk'
  }

  return 'bg-white text-gkk ring-gray-900/10'
}

function pillClass(step) {
  if (!remaining(step)) {
    return 'bg-green-50 text-green-700'
  }
  if (isOverdue(step)) {
    return 'bg-red-50 text-red-700'
  }
  if (step === nextStep.value) {
    return 'bg-gkk text-white'
  }

  return 'bg-gray-100 text-gray-600'
}

const ownerClasses = {
  Styrelsen: 'bg-gkk/10 text-gkk',
  'Nya styrelsen': 'bg-gkk/10 text-gkk',
  Kassören: 'bg-sky-50 text-sky-700',
  Valberedningen: 'bg-violet-50 text-violet-700',
  Revisorerna: 'bg-teal-50 text-teal-700',
}
const ownerClass = (owner) => ownerClasses[owner] ?? 'bg-gray-100 text-gray-600'

function completedText(task) {
  const day = shortDate(task.completed_at)

  return task.completed_by ? `Klart ${day} av ${task.completed_by}` : `Klart ${day}`
}

// Ignores a cleared or half-typed date, which the browser may report while the year is being written.
function pickDate(value) {
  if (value.startsWith(`${year.value}-`)) {
    picked[year.value] = value
  }
}

const documentsFor = (task) => meeting.value.documents.filter((document) => document.task_key === task.key)

async function copyPageUrl() {
  await navigator.clipboard.writeText(meeting.value.page_url)
  useToast().success('Länken är kopierad.', { position: 'top' })
}

function showError(text) {
  useToast().error(text, { position: 'top' })
}

async function saveDate() {
  const savedYear = year.value
  savingDate.value = true
  try {
    const { data } = await axios.put(`/admin/annual-meeting/${savedYear}`, { date: date.value })
    meetings[savedYear] = data
    delete picked[savedYear]
  } catch (error) {
    // Says why when the date is locked by a published notice.
    const locked = error.response?.status === 409
    showError(locked ? error.response.data.message : 'Det gick inte att spara datumet. Försök igen.')
  } finally {
    savingDate.value = false
  }
}

async function toggle(task, checkbox) {
  const savedYear = year.value
  saving[task.key] = true
  try {
    const { data } = await axios.put(`/admin/annual-meeting/${savedYear}/tasks/${task.key}`, {
      completed: checkbox.checked,
    })
    meetings[savedYear] = data
  } catch {
    checkbox.checked = !!completed.value[task.key]
    showError('Det gick inte att spara. Försök igen.')
  } finally {
    saving[task.key] = false
  }
}
</script>

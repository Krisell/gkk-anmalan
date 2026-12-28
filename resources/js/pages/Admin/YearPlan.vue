<template>
  <div class="container mx-auto max-w-6xl px-4 pb-12">
    <Breadcrumbs class="mb-6" title="Årshjul">
      <Button @click="openForm(null)"><i class="fa fa-plus mr-2"></i>Lägg till</Button>
    </Breadcrumbs>

    <div class="mb-4 flex flex-wrap items-center gap-x-6 gap-y-3">
      <div v-if="view === 'wheel'" class="flex items-center gap-1">
        <button
          type="button"
          :class="arrowClass"
          aria-label="Föregående år"
          :disabled="`${year}-01` <= FIRST_MONTH"
          @click="year--"
        >
          <i class="fa fa-chevron-left"></i>
        </button>
        <span class="w-14 text-center text-lg font-bold text-gkk" data-testid="year">{{ year }}</span>
        <button type="button" :class="arrowClass" aria-label="Nästa år" @click="year++">
          <i class="fa fa-chevron-right"></i>
        </button>
      </div>
      <div class="inline-flex rounded-lg bg-gray-200 p-1 text-sm font-medium" role="group" aria-label="Visa som">
        <button
          v-for="option in VIEWS"
          :key="option.key"
          type="button"
          class="rounded-md px-3 py-1.5"
          :class="view === option.key ? 'bg-white text-gkk shadow-xs' : 'text-gray-600 hover:text-gkk'"
          :aria-pressed="view === option.key"
          @click="view = option.key"
        >
          <i class="fa mr-1.5" :class="`fa-${option.icon}`" aria-hidden="true"></i>{{ option.name }}
        </button>
      </div>
      <div v-if="tasks.length" class="flex items-center gap-3 text-sm text-gray-600" data-testid="progress">
        <span class="h-2 w-28 overflow-hidden rounded-full bg-gray-200" aria-hidden="true">
          <span
            class="block h-full rounded-full bg-green-600 transition-all"
            :style="{ width: `${(doneCount / tasks.length) * 100}%` }"
          ></span>
        </span>
        {{ doneCount }} av {{ tasks.length }} klara
      </div>
    </div>

    <div class="mb-6 flex flex-wrap items-center gap-2 text-xs" role="group" aria-label="Kategorier">
      <button
        v-for="category in CATEGORIES"
        :key="category.key"
        type="button"
        class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3 py-1.5"
        :class="{ 'line-through opacity-50': hidden.includes(category.key) }"
        :aria-pressed="!hidden.includes(category.key)"
        @click="toggle(category.key)"
      >
        <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: category.color }" aria-hidden="true"></span>
        {{ category.name }}
      </button>
      <span class="ml-1 text-gray-500">Streckat: ungefärlig tid</span>
    </div>

    <p v-if="items.length === 0" class="mb-6 rounded-lg border border-gray-200 bg-white p-5 text-sm text-gray-600">
      Här samlas det som händer under året. Lägg till sådant som återkommer varje år, med ungefärlig tid eller exakt
      datum, och sådant som bara gäller ett visst år. När ett datum är bestämt fyller du i det för just det året.
      Tävlingar, funktionärsevent och årsmöten med datum hämtas automatiskt.
    </p>

    <div v-if="view === 'wheel'" class="grid items-start gap-6 lg:grid-cols-[2fr_1fr]">
      <div class="rounded-2xl bg-white p-2 shadow-sm ring-1 ring-gray-900/5 sm:p-6">
        <YearWheel v-model:selected-month="month" :occurrences="shown" :year="year" @select="openDetails" />
      </div>
      <section class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-900/5" data-testid="month">
        <h2 class="mb-2 px-2 text-lg font-bold tracking-tight text-gkk capitalize">
          {{ getSwedishMonthName(month - 1) }}
        </h2>
        <OccurrenceRow
          v-for="occurrence in inMonth"
          :key="occurrence.key"
          :occurrence="occurrence"
          :year="year"
          @select="openDetails"
          @toggle="toggleDone"
        />
        <p v-if="inMonth.length === 0" class="px-2 text-sm text-gray-500">Inget planerat.</p>
      </section>
    </div>
    <!-- Keeps the browser from scrolling past the months that are added at the top. -->
    <div v-else class="[overflow-anchor:none]">
      <button v-if="firstMonth > FIRST_MONTH" type="button" :class="[moreClass, 'mb-5']" @click="showEarlier">
        <i class="fa fa-chevron-up mr-2" aria-hidden="true"></i>Visa tidigare månader
        <span v-if="unfinishedBefore" class="ml-1 text-[#c7453d]">({{ unfinishedBefore }} inte klara)</span>
      </button>
      <component
        :is="view === 'calendar' ? YearCalendar : YearList"
        :occurrences="shown"
        :months="monthsBetween(firstMonth, lastMonth)"
        @select="openDetails"
        @toggle="toggleDone"
      />
      <button type="button" :class="[moreClass, 'mt-5']" @click="lastMonth = addMonths(lastMonth, 12)">
        <i class="fa fa-chevron-down mr-2" aria-hidden="true"></i>Visa fler månader
      </button>
    </div>

    <Modal ref="formModal" size="lg" :title="editing ? 'Redigera' : 'Lägg till i årshjulet'">
      <YearPlanForm
        :item="editing"
        :year="view === 'wheel' ? year : currentYear"
        :month="month"
        :busy="busy"
        @save="save"
        @cancel="formModal.close()"
      />
    </Modal>
    <Modal ref="detailsModal" size="lg" :title="selected?.item.title">
      <OccurrenceDetails
        v-if="selected"
        :occurrence="selected"
        :busy="busy"
        @decide="decide"
        @undecide="undecide"
        @edit="editSelected"
        @remove="remove"
        @toggle="toggleDone(selected, detailsModal)"
      />
    </Modal>
  </div>
</template>

<script setup>
import { computed, getCurrentInstance, ref } from 'vue'
import axios from 'axios'
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import Button from '@/components/ui/Button.vue'
import Modal from '@/components/ui/Modal.vue'
import OccurrenceDetails from '@/components/YearPlan/OccurrenceDetails.vue'
import OccurrenceRow from '@/components/YearPlan/OccurrenceRow.vue'
import YearCalendar from '@/components/YearPlan/YearCalendar.vue'
import YearList from '@/components/YearPlan/YearList.vue'
import YearPlanForm from '@/components/YearPlan/YearPlanForm.vue'
import YearWheel from '@/components/YearPlan/YearWheel.vue'
import { remembered } from '@/modules/remembered.js'
import { getSwedishMonthName, toDateString } from '@/utils/date.js'
import {
  addMonths,
  canBeDone,
  CATEGORIES,
  FIRST_MONTH,
  isInMonth,
  monthsBetween,
  occurrencesBetween,
} from '@/utils/yearPlan.js'

const VIEWS = [
  { key: 'wheel', name: 'Hjul', icon: 'pie-chart' },
  { key: 'calendar', name: 'Kalender', icon: 'calendar' },
  { key: 'list', name: 'Lista', icon: 'list' },
]

const props = defineProps({ initialItems: { type: Array, required: true } })

const toast = getCurrentInstance().appContext.config.globalProperties.$toast

const arrowClass = 'rounded-md px-2.5 py-1.5 text-gkk hover:bg-gkk/10 disabled:opacity-30'
const moreClass =
  'block w-full rounded-lg border border-dashed border-gray-300 py-2.5 text-sm font-medium text-gkk hover:bg-gkk/5'

const items = ref(props.initialItems)
const currentYear = new Date().getFullYear()
const currentMonth = toDateString(new Date()).slice(0, 7)
// The wheel shows a year. The calendar and the list start with this month, and more is added at either end.
const year = ref(currentYear)
const firstMonth = ref(currentMonth)
const lastMonth = ref(addMonths(currentMonth, 11))
const month = ref(new Date().getMonth() + 1)
const view = remembered('year-plan-view', 'wheel')
const hidden = ref([])
const editing = ref(null)
const selected = ref(null)
const busy = ref(false)
const formModal = ref(null)
const detailsModal = ref(null)

const later = (a, b) => (a > b ? a : b)
const shownItems = computed(() => items.value.filter((item) => !hidden.value.includes(item.category)))
const shown = computed(() =>
  view.value === 'wheel'
    ? occurrencesBetween(shownItems.value, later(`${year.value}-01`, FIRST_MONTH), `${year.value}-12`)
    : occurrencesBetween(shownItems.value, firstMonth.value, lastMonth.value),
)
// Not those that go on from the year before in the wheel, which belong to that year.
const tasks = computed(() =>
  shown.value.filter(
    (occurrence) => canBeDone(occurrence) && (view.value !== 'wheel' || occurrence.year === year.value),
  ),
)
const unfinishedBefore = computed(
  () =>
    occurrencesBetween(shownItems.value, FIRST_MONTH, addMonths(firstMonth.value, -1)).filter(
      (occurrence) => canBeDone(occurrence) && !occurrence.done && occurrence.ends_on < `${firstMonth.value}-01`,
    ).length,
)
const doneCount = computed(() => tasks.value.filter(({ done }) => done).length)
const inMonth = computed(() => shown.value.filter((occurrence) => isInMonth(occurrence, year.value, month.value)))

function toggle(key) {
  hidden.value = hidden.value.includes(key) ? hidden.value.filter((other) => other !== key) : [...hidden.value, key]
}

/** One row at a time in the calendar, when the window is wide. */
function showEarlier() {
  firstMonth.value = later(addMonths(firstMonth.value, -3), FIRST_MONTH)
}

function openForm(item) {
  editing.value = item
  formModal.value.show()
}

function openDetails(occurrence) {
  selected.value = occurrence
  detailsModal.value.show()
}

function editSelected() {
  detailsModal.value.close()
  openForm(selected.value.item)
}

/** Makes a change, shows the items as they are after it and closes the dialog, if there is one. */
async function change(modal, message, method, url, data) {
  if (busy.value) return
  busy.value = true
  try {
    items.value = (await axios({ method, url, data })).data
    toast.success(message)
    modal?.close()
  } catch (error) {
    const errors = error.response?.data?.errors
    toast.error(errors ? Object.values(errors).flat().join(' ') : 'Kunde inte spara. Ladda om sidan och försök igen.')
  } finally {
    busy.value = false
  }
}

const itemUrl = (item) => `/admin/year-plan/${item.id}`
const datesUrl = () => `${itemUrl(selected.value.item)}/dates/${selected.value.year}`

const save = (data) =>
  editing.value
    ? change(formModal.value, 'Sparat', 'put', itemUrl(editing.value), data)
    : change(formModal.value, 'Tillagt i årshjulet', 'post', '/admin/year-plan', data)
const decide = (dates) => change(detailsModal.value, 'Datumet är sparat', 'put', datesUrl(), dates)
const undecide = () => change(detailsModal.value, 'Datumet är borttaget', 'delete', datesUrl())
const toggleDone = ({ item, year: doneYear, done }, modal = null) =>
  change(
    modal,
    done ? 'Markerat som inte klart' : 'Markerat som klart',
    done ? 'delete' : 'put',
    `${itemUrl(item)}/done/${doneYear}`,
  )
const remove = () => change(detailsModal.value, 'Borttaget', 'delete', itemUrl(selected.value.item))
</script>

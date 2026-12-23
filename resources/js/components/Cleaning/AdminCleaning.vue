<template>
  <div class="container mx-auto max-w-4xl px-4 pb-12">
    <Breadcrumbs class="mb-6" title="Städning" />

    <div class="mb-8 rounded-lg border border-gray-200 bg-white p-5 text-sm text-gray-700 shadow-xs">
      <p>
        <strong>Schemat:</strong>
        {{
          active.length
            ? `Aktivt. Medlemmarna ser det på Insidan. Sista perioden är vecka ${active[active.length - 1].weeks}.`
            : 'Vilande. Medlemmarna ser inget om städning.'
        }}
      </p>
      <p class="mt-1">
        <strong>Påminnelser via mail:</strong>
        {{
          schedule.remindersEnabled
            ? 'På. Gruppen får ett mail tre dagar före sin period.'
            : 'Avstängda. Inga mail skickas till medlemmarna.'
        }}
      </p>
      <Button v-if="active.length || draft.length" type="secondary" class="mt-4" :disabled="busy" @click="testReminder">
        Skicka en påminnelse på prov till mig
      </Button>
    </div>

    <section class="mb-10">
      <h2 class="mb-3 text-lg font-semibold text-gray-900">Nytt schema</h2>
      <form
        class="flex flex-wrap items-end gap-4 rounded-lg border border-gray-200 bg-white p-5 shadow-xs"
        @submit.prevent="randomize"
      >
        <label class="block">
          <span class="mb-1.5 block text-sm font-medium text-gray-700">Börjar</span>
          <select v-model="form.starts_on" :class="[inputClass, 'pr-10']">
            <option v-for="monday in mondays" :key="monday.date" :value="monday.date">{{ monday.label }}</option>
          </select>
        </label>
        <label class="block">
          <span class="mb-1.5 block text-sm font-medium text-gray-700">Personer per grupp</span>
          <select v-model.number="form.group_size" :class="[inputClass, 'pr-10']">
            <option v-for="size in [3, 4, 5, 6]" :key="size" :value="size">{{ size - 1 }}–{{ size }}</option>
          </select>
        </label>
        <Button :disabled="busy || rotation.length === 0">
          {{ draft.length ? 'Slumpa om utkastet' : 'Slumpa ett utkast' }}
        </Button>
        <p class="basis-full text-sm text-gray-500">
          {{ rotation.length }} medlemmar ger {{ groupCount }} {{ groupCount === 1 ? 'grupp' : 'grupper' }} med två
          veckor var, alltså {{ groupCount * 2 }} veckor. Varje grupp får både medlemmar som ofta är inne på Insidan och
          sådana som sällan är det. Utkastet syns bara för administratörer.
        </p>
      </form>
    </section>

    <section v-if="draft.length" class="mb-10" data-testid="draft">
      <div class="mb-3 flex flex-wrap items-center gap-3">
        <h2 class="mr-auto text-lg font-semibold text-gray-900">Utkast</h2>
        <Button type="secondary" :disabled="busy" @click="change('delete', '/admin/cleaning/draft')">
          Kasta utkastet
        </Button>
        <Button :disabled="busy" @click="activateModal.show()">Aktivera schemat</Button>
      </div>
      <AdminCleaningPeriods :periods="draft" :members="members" @add="add" @remove="remove" />
      <p v-if="missingFrom(draft).length" class="mt-2 text-sm text-amber-700">
        Inte med i utkastet: {{ missingFrom(draft) }}
      </p>
    </section>

    <section v-if="active.length" class="mb-10" data-testid="active">
      <div class="mb-3 flex flex-wrap items-center gap-3">
        <h2 class="mr-auto text-lg font-semibold text-gray-900">Aktivt schema</h2>
        <Button type="secondary" :disabled="busy" @click="deactivateModal.show()">Avaktivera</Button>
      </div>
      <AdminCleaningPeriods :periods="active" :members="members" @add="add" @remove="remove" />
      <p class="mt-2 text-sm text-gray-500">
        Nya medlemmar kommer inte med av sig själva. Lägg till dem i en grupp, eller vänta till nästa gång schemat
        slumpas.
      </p>
    </section>

    <section>
      <h2 class="mb-1 text-lg font-semibold text-gray-900">Medlemmar</h2>
      <p class="mb-3 text-sm text-gray-500">
        {{ members.length - rotation.length }} undantagna. Den som undantas försvinner även från grupper som redan
        finns.
      </p>
      <input v-model="search" type="search" placeholder="Sök medlem" aria-label="Sök medlem" :class="inputClass" />
      <ul class="mt-3 max-h-128 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-sm">
        <li
          v-for="member in filteredMembers"
          :key="member.id"
          class="border-b border-gray-200 last:border-b-0 hover:bg-gray-50"
        >
          <label class="flex cursor-pointer items-center gap-3 px-4 py-2 text-sm">
            <span class="min-w-0 flex-1 text-gray-900">{{ member.name }}</span>
            <span class="text-xs text-gray-500">{{ member.last_visited_on || 'Aldrig inne' }}</span>
            <span class="flex items-center gap-2 text-gray-600">
              <input
                type="checkbox"
                class="rounded text-gkk focus:ring-gkk"
                :checked="member.exempt"
                :disabled="busy"
                @change="setExempt(member, $event.target)"
              />
              Undantagen
            </span>
          </label>
        </li>
      </ul>
    </section>

    <Modal ref="activateModal" title="Aktivera schemat?">
      <p class="text-sm text-gray-600">
        Alla medlemmar ser schemat på Insidan.
        {{ active.length ? 'Det ersätter det nuvarande schemat från den dag det börjar.' : '' }}
        {{
          schedule.remindersEnabled
            ? 'Grupperna får ett mail tre dagar före sin period.'
            : 'Inga mail skickas, eftersom påminnelserna är avstängda.'
        }}
      </p>
      <template #footer="{ close }">
        <div class="mt-4 flex items-center justify-center gap-2">
          <Button type="secondary" @click="close">Avbryt</Button>
          <Button :disabled="busy" @click="activate(close)">Ja, aktivera</Button>
        </div>
      </template>
    </Modal>

    <Modal ref="deactivateModal" title="Avaktivera schemat?">
      <p class="text-sm text-gray-600">
        Den pågående och alla kommande perioder tas bort, och medlemmarna ser inte längre något om städning. Det går
        inte att ångra.
      </p>
      <template #footer="{ close }">
        <div class="mt-4 flex items-center justify-center gap-2">
          <Button type="secondary" @click="close">Avbryt</Button>
          <Button type="danger" :disabled="busy" @click="deactivate(close)">Ja, avaktivera</Button>
        </div>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { computed, getCurrentInstance, reactive, ref } from 'vue'
import axios from 'axios'
import AdminCleaningPeriods from './AdminCleaningPeriods.vue'
import Breadcrumbs from '../ui/Breadcrumbs.vue'
import Button from '../ui/Button.vue'
import Modal from '../ui/Modal.vue'
import { upcomingMondays } from '../../utils/date.js'

const props = defineProps({ initialSchedule: { type: Object, required: true } })

const toast = getCurrentInstance().appContext.config.globalProperties.$toast

const inputClass =
  'rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-gkk focus:outline-hidden focus:ring-1 focus:ring-gkk'

const mondays = upcomingMondays(new Date(), 16)

const schedule = ref(props.initialSchedule)
const form = reactive({ starts_on: mondays[1].date, group_size: 4 })
const search = ref('')
const busy = ref(false)
const activateModal = ref(null)
const deactivateModal = ref(null)

const active = computed(() => schedule.value.active)
const draft = computed(() => schedule.value.draft)
const members = computed(() => schedule.value.members)
const rotation = computed(() => members.value.filter((member) => !member.exempt))
const groupCount = computed(() => Math.ceil(rotation.value.length / form.group_size))
const filteredMembers = computed(() =>
  members.value.filter((member) => member.name.toLowerCase().includes(search.value.trim().toLowerCase())),
)

function missingFrom(periods) {
  const included = new Set(periods.flatMap((period) => period.cleaners.map((cleaner) => cleaner.id)))
  return rotation.value
    .filter((member) => !included.has(member.id))
    .map((member) => member.name)
    .join(', ')
}

/** Makes a change and shows the schedule as it is after it. Returns whether it worked. */
async function change(method, url, data) {
  busy.value = true
  try {
    schedule.value = (await axios({ method, url, data })).data
    return true
  } catch (error) {
    const errors = error.response?.data?.errors
    toast.error(errors ? Object.values(errors).flat().join(' ') : 'Kunde inte spara. Ladda om sidan och försök igen.')
    return false
  } finally {
    busy.value = false
  }
}

const randomize = () => change('post', '/admin/cleaning/draft', form)
const cleanerUrl = (period, userId) => `/admin/cleaning/periods/${period.id}/cleaners/${userId}`
const add = (period, userId) => change('post', cleanerUrl(period, userId))
const remove = (period, cleaner) => change('delete', cleanerUrl(period, cleaner.id))

async function activate(close) {
  if (await change('post', '/admin/cleaning/activate')) toast.success('Schemat är aktivt')
  close()
}

async function deactivate(close) {
  if (await change('delete', '/admin/cleaning/active')) toast.success('Schemat är avaktiverat')
  close()
}

async function setExempt(member, checkbox) {
  const saved = await change('patch', `/admin/cleaning/members/${member.id}`, {
    exempt_from_cleaning: checkbox.checked,
  })
  if (!saved) checkbox.checked = member.exempt
}

async function testReminder() {
  busy.value = true
  try {
    await axios.post('/admin/cleaning/test-reminder')
    toast.success('Påminnelsen är skickad till dig')
  } catch {
    toast.error('Påminnelsen kunde inte skickas.')
  } finally {
    busy.value = false
  }
}
</script>

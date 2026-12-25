<template>
  <div class="container mx-auto max-w-4xl px-4 pb-12">
    <Breadcrumbs class="mb-6" title="Prova på-tävling">
      <Button v-if="!form" @click="startCreate"><i class="fa fa-plus mr-2"></i>Lägg till</Button>
      <a href="/prova-pa" target="_blank" class="text-sm text-gkk hover:underline">
        <i class="fa fa-external-link mr-1"></i>Visa sidan
      </a>
    </Breadcrumbs>

    <p class="mb-6 text-sm text-gray-600">
      Anmälningar från formuläret hamnar här och mejlas till info@gkk-styrkelyft.se, och den anmälda får en bekräftelse
      via mejl. Ändringar du gör här mejlas inte till någon.
    </p>

    <form
      v-if="form"
      class="mb-8 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-xs"
      @submit.prevent="save"
    >
      <div class="bg-gray-800 px-5 py-3">
        <h2 class="font-medium text-white">{{ form.id ? 'Redigera anmälan' : 'Ny anmälan' }}</h2>
      </div>
      <div class="grid gap-4 p-5 sm:grid-cols-6">
        <label class="block sm:col-span-3">
          <span :class="labelClass">Namn</span>
          <input v-model="form.name" required maxlength="100" :class="inputClass" />
        </label>
        <label class="block sm:col-span-3">
          <span :class="labelClass">E-post</span>
          <input v-model="form.email" type="email" required :class="inputClass" />
        </label>
        <label class="block sm:col-span-3">
          <span :class="labelClass">Födelsedatum</span>
          <input v-model="form.birth_date" type="date" required :class="inputClass" />
        </label>
        <label class="block sm:col-span-3">
          <span :class="labelClass">Gren</span>
          <select v-model="form.event" required :class="inputClass">
            <option v-for="(label, event) in EVENTS" :key="event" :value="event">{{ label }}</option>
          </select>
        </label>
        <label v-for="lift in lifts(form)" :key="lift.key" class="block sm:col-span-2">
          <span :class="labelClass">{{ lift.label }} (kg)</span>
          <input v-model="form[lift.key]" type="number" min="0" max="500" step="any" :class="inputClass" />
        </label>
        <label class="flex items-center gap-2 text-sm text-gray-700 sm:col-span-6">
          <input v-model="form.member" type="checkbox" class="rounded text-gkk focus:ring-gkk" />
          Medlem i GKK (ingen avgift)
        </label>
      </div>
      <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3">
        <Button type="secondary" @click.prevent="form = null">Avbryt</Button>
        <Button :disabled="saving">Spara</Button>
      </div>
    </form>

    <h2 class="mb-3 text-sm font-medium text-gray-700">{{ summary }}</h2>
    <ul class="overflow-hidden border-b border-gray-200 bg-white shadow-sm sm:rounded-lg">
      <li v-if="items.length === 0" class="px-6 py-6 text-center text-sm text-gray-500">Inga anmälningar ännu.</li>
      <li
        v-for="registration in items"
        :key="registration.id"
        class="flex flex-wrap items-center gap-x-4 gap-y-3 border-b border-gray-200 px-4 py-4 last:border-b-0 sm:px-6"
      >
        <div class="min-w-0 flex-1 basis-60">
          <div class="text-sm font-medium text-gray-900">
            {{ registration.name }}
            <span class="ml-1 text-xs font-semibold text-gkk-light">{{ EVENTS[registration.event] }}</span>
            <span v-if="registration.member" class="ml-1 rounded-full bg-gkk/10 px-2 py-0.5 text-xs text-gkk"
              >Medlem</span
            >
          </div>
          <div class="mt-1 text-xs text-gray-600">
            Född {{ registration.birth_date }} ·
            <a :href="`mailto:${registration.email}`" class="text-gkk hover:underline">{{ registration.email }}</a>
          </div>
          <div class="mt-1 text-xs text-gray-600">{{ weights(registration) }}</div>
          <div class="mt-2 text-xs text-gray-500">
            <i class="fa fa-calendar-check-o mr-1 text-gkk-light"></i>Anmäld {{ registeredDate(registration) }}
          </div>
        </div>
        <Button type="secondary" @click="startEdit(registration)">Redigera</Button>
        <button
          v-tooltip="'Ta bort'"
          class="cursor-pointer text-gkk-light hover:text-gkk"
          :aria-label="`Ta bort ${registration.name}`"
          @click="confirmDelete(registration)"
        >
          <i class="fa fa-trash-o text-lg"></i>
        </button>
      </li>
    </ul>

    <Modal ref="deleteModal" :title="`Ta bort anmälan för ${selected?.name}?`">
      <p class="text-sm text-gray-600">Anmälan raderas och går inte att få tillbaka.</p>
      <template #footer="{ close }">
        <div class="mt-4 flex items-center justify-center gap-2">
          <Button type="secondary" @click="close">Nej</Button>
          <Button type="danger" @click="destroy(close)">Ja, ta bort</Button>
        </div>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { computed, getCurrentInstance, ref } from 'vue'
import axios from 'axios'
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import Button from '@/components/ui/Button.vue'
import Modal from '@/components/ui/Modal.vue'

const EVENTS = { styrkelyft: 'Styrkelyft', bankpress: 'Enbart bänkpress' }
const LIFTS = [
  { key: 'squat', label: 'Knäböj' },
  { key: 'bench', label: 'Bänkpress' },
  { key: 'deadlift', label: 'Marklyft' },
]

const props = defineProps({ registrations: { type: Array, required: true } })

const toast = getCurrentInstance().appContext.config.globalProperties.$toast

const labelClass = 'mb-1.5 block text-sm font-medium text-gray-700'
const inputClass =
  'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gkk focus:outline-hidden focus:ring-1 focus:ring-gkk'

const items = ref([...props.registrations])
const form = ref(null)
const selected = ref(null)
const saving = ref(false)
const deleteModal = ref(null)

const summary = computed(() => {
  const bench = items.value.filter((item) => item.event === 'bankpress').length
  return `${items.value.length} ${items.value.length === 1 ? 'anmäld' : 'anmälda'} (${items.value.length - bench} styrkelyft, ${bench} enbart bänkpress)`
})

function lifts(registration) {
  return LIFTS.filter((lift) => registration.event === 'styrkelyft' || lift.key === 'bench')
}

function weights(registration) {
  return lifts(registration)
    .map((lift) => `${lift.label} ${registration[lift.key] === null ? '–' : `${registration[lift.key]} kg`}`)
    .join(' · ')
}

/** E.g. "23 december 2026" */
function registeredDate(registration) {
  return new Date(registration.created_at).toLocaleDateString('sv-SE', {
    dateStyle: 'long',
    timeZone: 'Europe/Stockholm',
  })
}

function startCreate() {
  form.value = {
    id: null,
    name: '',
    email: '',
    birth_date: '',
    event: 'styrkelyft',
    squat: null,
    bench: null,
    deadlift: null,
    member: false,
  }
}

function startEdit(registration) {
  form.value = { ...registration }
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

async function save() {
  saving.value = true
  try {
    if (form.value.id) {
      const { data } = await axios.put(`/admin/prova-pa/${form.value.id}`, form.value)
      items.value = items.value.map((item) => (item.id === data.id ? data : item))
    } else {
      const { data } = await axios.post('/admin/prova-pa', form.value)
      items.value.push({ squat: null, bench: null, deadlift: null, ...data })
    }
    form.value = null
    toast.success('Sparat')
  } catch (error) {
    const errors = error.response?.data?.errors
    toast.error(errors ? Object.values(errors).flat().join(' ') : 'Kunde inte spara.')
  } finally {
    saving.value = false
  }
}

function confirmDelete(registration) {
  selected.value = registration
  deleteModal.value.show()
}

async function destroy(close) {
  try {
    await axios.delete(`/admin/prova-pa/${selected.value.id}`)
    items.value = items.value.filter((item) => item.id !== selected.value.id)
    if (form.value?.id === selected.value.id) form.value = null
    close()
  } catch {
    toast.error('Kunde inte ta bort anmälan.')
  }
}
</script>

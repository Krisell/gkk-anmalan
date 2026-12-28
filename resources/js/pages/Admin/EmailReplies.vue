<template>
  <div class="mx-auto max-w-4xl px-4 sm:px-6">
    <Breadcrumbs class="mb-6" title="Mejlsvar" />

    <section class="rounded-2xl bg-white p-5 shadow-xs ring-1 ring-gray-900/5 sm:p-6">
      <h2 class="text-base font-semibold text-gray-900">Få förslag på svar</h2>
      <p class="mt-1 text-sm text-gray-500">
        Klistra in ett mejl till klubben, gärna hela konversationen, så skriver Claude ett förslag. Läs igenom det och
        skicka det själv från klubbens inkorg.
      </p>
      <p v-if="!configured" class="mt-4 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900">
        Kopplingen till Claude är inte uppsatt än, men texterna nedan kan redigeras.
      </p>
      <form v-else class="mt-4" @submit.prevent="write()">
        <label class="block text-sm font-medium text-gray-700">
          Mejlet
          <textarea v-model="message" required maxlength="50000" rows="10" :class="field"></textarea>
        </label>
        <p class="mt-2 text-xs text-gray-500">
          Personnummer, telefonnummer och mejladresser tas bort innan mejlet skickas till Claude, som körs i Googles
          datacenter i EU. Namn och postadresser är kvar. Varken mejlet eller svaret sparas här.
        </p>
        <Button class="mt-4" :disabled="busy">{{ busy === 'write' ? 'Skriver ...' : 'Skriv förslag' }}</Button>
      </form>
      <p v-if="failed" role="alert" class="mt-4 text-sm text-red-700">
        Det gick inte att få ett förslag just nu. Försök igen om en stund.
      </p>
    </section>

    <section
      v-if="reply !== null"
      ref="answer"
      class="mt-6 scroll-mt-20 rounded-2xl bg-white p-5 shadow-xs ring-1 ring-gray-900/5 sm:p-6"
    >
      <h2 class="text-base font-semibold text-gray-900">Förslag</h2>
      <div v-if="notes.length > 0" class="mt-3 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <h3 class="font-medium">Innan du skickar</h3>
        <ul class="mt-1 list-disc space-y-1 pl-5">
          <li v-for="note in notes" :key="note">{{ note }}</li>
        </ul>
      </div>
      <textarea v-model="reply" aria-label="Svaret" maxlength="20000" rows="18" class="mt-3!" :class="field"></textarea>
      <Button type="secondary" class="mt-3" @click="copy"><i class="fa fa-clipboard mr-2"></i>Kopiera</Button>
      <form class="mt-5 border-t border-gray-100 pt-5" @submit.prevent="write(change)">
        <label class="block text-sm font-medium text-gray-700">
          Vad ska ändras?
          <input
            v-model="change"
            required
            maxlength="2000"
            placeholder="T.ex. ”Kortare, och föreslå tisdag i stället”"
            :class="field"
          />
        </label>
        <Button type="secondary" class="mt-3" :disabled="busy">{{ busy === 'change' ? 'Ändrar ...' : 'Ändra' }}</Button>
      </form>
    </section>

    <div class="mb-3 mt-8 flex items-end justify-between gap-4">
      <div>
        <h2 class="text-base font-semibold text-gray-900">Det som svaren bygger på</h2>
        <p class="mt-1 text-sm text-gray-500">
          Fakta om klubben och exempel på bra svar. Avgifter och datum hämtas från Medlemskap och Prova på på hemsidan,
          så de behövs inte här. Skriv inte in några personuppgifter.
        </p>
      </div>
      <Button type="secondary" class="shrink-0" @click="edit({ title: '', body: '' })">Lägg till</Button>
    </div>
    <ul class="divide-y divide-gray-100 overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-900/5">
      <li v-for="text in listed" :key="text.id ?? 'new'">
        <button
          v-if="text.id"
          type="button"
          class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left font-medium text-gray-900 hover:bg-gray-50 sm:px-6"
          :aria-expanded="editing?.id === text.id"
          @click="editing?.id === text.id ? (editing = null) : edit(text)"
        >
          {{ text.title }}
          <i class="fa text-gray-400" :class="editing?.id === text.id ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
        </button>
        <form v-if="editing && editing.id === text.id" class="px-5 py-4 sm:px-6" @submit.prevent="save">
          <label class="block text-sm font-medium text-gray-700">
            Rubrik
            <input v-model.trim="editing.title" required maxlength="255" :class="field" />
          </label>
          <label class="mt-4 block text-sm font-medium text-gray-700">
            Text
            <textarea v-model="editing.body" required maxlength="20000" rows="18" :class="field"></textarea>
          </label>
          <div class="mt-4 flex gap-3">
            <Button :disabled="saving">Spara</Button>
            <Button v-if="!text.id" type="secondary" @click.prevent="editing = null">Avbryt</Button>
            <Button v-else type="danger" :disabled="saving" @click.prevent="remove(text)">Ta bort</Button>
          </div>
        </form>
      </li>
      <li v-if="listed.length === 0" class="px-5 py-4 text-sm text-gray-500 sm:px-6">Inga texter har lagts in än.</li>
    </ul>
  </div>
</template>

<script setup>
import { computed, nextTick, ref } from 'vue'
import axios from 'axios'
import { useToast } from 'vue-toast-notification'
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import Button from '@/components/ui/Button.vue'

const props = defineProps({
  configured: { type: Boolean, required: true },
  initialTexts: { type: Array, required: true },
})

const field =
  'mt-1 block w-full rounded-md border-0 px-3 py-2 text-base font-normal text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-gkk sm:text-sm'

const message = ref('')
const reply = ref(null)
const notes = ref([])
const change = ref('')
// What is being written: 'write' or 'change'
const busy = ref(null)
const failed = ref(false)
const answer = ref(null)

/** Asks for a new draft, or for a change of the one that is shown, which may have been edited by hand. */
async function write(changeTo) {
  busy.value = changeTo ? 'change' : 'write'
  failed.value = false
  try {
    const { data } = await axios.post('/admin/email-replies/draft', {
      message: message.value,
      ...(changeTo && { draft: reply.value, change: changeTo }),
    })
    reply.value = data.reply
    notes.value = data.notes
    change.value = ''
    await nextTick()
    answer.value.scrollIntoView({ behavior: 'smooth' })
  } catch (error) {
    if (error.response?.status !== 503) {
      throw error
    }

    failed.value = true
  } finally {
    busy.value = null
  }
}

async function copy() {
  await navigator.clipboard.writeText(reply.value)
  useToast().success('Svaret är kopierat.')
}

const texts = ref(props.initialTexts)
const editing = ref(null)
const saving = ref(false)
// The new one is first in the list until it is saved.
const listed = computed(() => (editing.value && !editing.value.id ? [editing.value, ...texts.value] : texts.value))

function edit(text) {
  editing.value = { ...text }
}

function save() {
  const { id, title, body } = editing.value

  return update(() =>
    id
      ? axios.put(`/admin/email-replies/texts/${id}`, { title, body })
      : axios.post('/admin/email-replies/texts', { title, body }),
  )
}

function remove({ id, title }) {
  if (window.confirm(`Vill du ta bort ”${title}”?`)) {
    return update(() => axios.delete(`/admin/email-replies/texts/${id}`))
  }
}

async function update(request) {
  saving.value = true
  try {
    const { data } = await request()
    texts.value = data
    editing.value = null
  } finally {
    saving.value = false
  }
}
</script>

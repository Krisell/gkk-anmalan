<template>
  <section class="mt-4 rounded-2xl bg-white p-5 shadow-xs ring-1 ring-gray-900/5 sm:p-6">
    <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
      <span
        class="flex size-11 shrink-0 items-center justify-center rounded-xl"
        :class="published ? 'bg-green-50 text-green-700' : 'bg-gkk/5 text-gkk'"
      >
        <Megaphone class="size-5" stroke-width="2" />
      </span>
      <div class="min-w-48 flex-1">
        <h2 class="font-semibold text-gray-900">Kallelse</h2>
        <p class="text-sm text-gray-500">{{ summary }}</p>
      </div>
      <Button
        v-if="!published && !open"
        class="disabled:cursor-not-allowed disabled:opacity-50"
        :disabled="!dateIsSaved"
        @click="open = true"
      >
        {{ notice?.complete ? 'Fortsätt med kallelsen' : 'Skapa kallelse' }}
      </Button>
      <a v-if="published" :href="notice.url" target="_blank" :class="linkClass">
        <FileText class="size-4" /> Visa / spara som PDF
      </a>
    </div>

    <div v-if="published" class="mt-4 flex flex-wrap gap-2">
      <input
        :value="notice.url"
        readonly
        aria-label="Direktlänk till kallelsen"
        :class="inputClass"
        class="min-w-48 flex-1"
        @focus="$event.target.select()"
      />
      <Button type="secondary" @click="copy">Kopiera länk</Button>
      <Button type="secondary" class="disabled:opacity-50" :disabled="busy" @click="unpublish">Avpublicera</Button>
    </div>

    <form v-else-if="open" class="mt-5 space-y-4 border-t border-gray-100 pt-5" @submit.prevent="preview">
      <div class="grid gap-4 sm:grid-cols-[8rem_1fr]">
        <label class="block">
          <span :class="labelClass">Starttid</span>
          <input v-model="form.time" type="time" required :class="inputClass" />
        </label>
        <label class="block">
          <span :class="labelClass">Plats</span>
          <input
            v-model="form.location"
            required
            maxlength="255"
            placeholder="t.ex. Konferensrummet på Friskis och Svettis i Majorna"
            :class="inputClass"
          />
        </label>
      </div>
      <label class="block">
        <span :class="labelClass">Var handlingarna finns (hel mening)</span>
        <input v-model="form.documents_location" required maxlength="255" :class="inputClass" />
      </label>
      <label class="block">
        <span :class="labelClass">Frågor av väsentlig betydelse (en per rad)</span>
        <textarea
          v-model="form.matters"
          rows="3"
          placeholder="t.ex. Förslag om ändring av stadgarna, 3 kap 1 §"
          :class="inputClass"
        ></textarea>
        <span class="mt-1 block text-sm text-gray-500">
          Stadgeändringar, nedläggning, sammanslagning och andra större frågor måste stå här för att mötet ska få
          besluta om dem. Lämna annars tomt.
        </span>
      </label>
      <p class="text-sm text-gray-500">
        Föredragningslistan, sista dag för motioner och reglerna för rösträtt läggs till automatiskt enligt stadgarna.
      </p>

      <div class="grid gap-4 border-t border-gray-100 pt-4 sm:grid-cols-2">
        <label class="block">
          <span :class="labelClass">Mapp i Dokument</span>
          <select v-model="folderId" :class="inputClass">
            <option v-for="folder in folders" :key="folder.id" :value="folder.id">{{ folder.name }}</option>
          </select>
        </label>
        <label class="block">
          <span :class="labelClass">Namn på dokumentet</span>
          <input v-model="documentName" maxlength="255" :class="inputClass" />
        </label>
      </div>
      <p v-if="!folders.length" class="text-sm text-amber-800">
        Det finns ingen mapp som medlemmarna kan se. Skapa en under
        <Link href="/admin/documents" class="underline">Dokument</Link> först.
      </p>
      <p v-if="late" class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900 ring-1 ring-amber-200">
        Enligt stadgarna ska kallelsen skickas senast tre veckor före mötet, och den dagen har passerat.
      </p>

      <div class="flex flex-wrap justify-end gap-2">
        <Button type="secondary" class="disabled:opacity-50" :disabled="busy || !dateIsSaved">
          Spara och förhandsgranska
        </Button>
        <!-- A plain button, so that Enter in a field never publishes. -->
        <button
          type="button"
          class="inline-flex items-center rounded-md border border-transparent bg-gkk px-4 py-2 text-sm leading-5 font-medium text-white transition hover:bg-gkk-light disabled:cursor-not-allowed disabled:opacity-50"
          :disabled="busy || !dateIsSaved || !folderId || !documentName.trim()"
          @click="publish($event.target.form)"
        >
          Publicera
        </button>
      </div>
    </form>
  </section>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import axios from 'axios'
import moment from 'moment'
import { computed, reactive, ref } from 'vue'
import { FileText, Megaphone } from 'lucide-vue-next'
import { useToast } from 'vue-toast-notification'
import Button from './ui/Button.vue'
import { annualMeetingFolder } from '../modules/AnnualMeeting.js'

const props = defineProps({
  year: { type: Number, required: true },
  // The saved date of the meeting, which is the one the notice is for.
  date: { type: String, default: null },
  dateIsSaved: Boolean,
  notice: { type: Object, default: null },
  folders: { type: Array, default: () => [] },
})
const emit = defineEmits(['change'])

const labelClass = 'mb-1 block text-sm font-medium text-gray-700'
const inputClass =
  'block w-full rounded-lg border-0 px-3 py-2 text-gray-900 ring-1 ring-gray-300 ring-inset placeholder:text-gray-400 focus:ring-2 focus:ring-gkk sm:text-sm'
const linkClass =
  'inline-flex items-center gap-2 rounded-md bg-gkk px-4 py-2 text-sm leading-5 font-medium text-white transition hover:bg-gkk-light'

const toast = useToast()
const open = ref(false)
const busy = ref(false)
const form = reactive({
  time: props.notice?.time ?? '10:00',
  location: props.notice?.location ?? '',
  documents_location:
    props.notice?.documents_location ??
    'De publiceras på föreningens hemsida under Dokument och på Discord, och anslås i klubblokalen.',
  matters: (props.notice?.matters ?? []).join('\n'),
})
const folderId = ref(annualMeetingFolder(props.folders)?.id ?? null)
const documentName = ref(`Kallelse till årsmöte ${props.year}`)

const published = computed(() => !!props.notice?.published_at)
const late = computed(() => props.date && moment().isAfter(moment(props.date).subtract(3, 'weeks'), 'day'))
const summary = computed(() => {
  if (published.value) {
    const folder = props.folders.find(({ id }) => id === props.notice.document_folder_id)

    return `Publicerad ${props.notice.published_at}${folder ? ` under Dokument i mappen ”${folder.name}”` : ''}. Mötesdatumet är låst.`
  }
  if (!props.dateIsSaved) {
    return 'Spara mötesdatumet för att kunna skapa kallelsen.'
  }

  return props.notice?.complete
    ? 'Ett utkast är sparat men inte publicerat.'
    : 'Skapa en formell kallelse med föredragningslista enligt stadgarna.'
})

async function run(request) {
  busy.value = true
  try {
    const { data } = await request()
    emit('change', data)

    return true
  } catch (error) {
    toast.error(error.response?.data?.message || 'Något gick fel. Försök igen.', { position: 'top' })

    return false
  } finally {
    busy.value = false
  }
}

const url = (path = '') => `/admin/annual-meeting/${props.year}/notice${path}`
const save = () => run(() => axios.put(url(), { ...form, matters: form.matters.split('\n') }))

async function preview() {
  // Open the tab before awaiting, so popup blockers see it as a direct result of the click.
  const tab = window.open('', '_blank')
  if (await save()) {
    tab.location = `/arsmote/${props.year}/kallelse`
  } else {
    tab.close()
  }
}

async function publish(element) {
  if (!element.reportValidity() || !(await save())) {
    return
  }
  const data = { document_folder_id: folderId.value, name: documentName.value.trim() }
  if (await run(() => axios.post(url('/publish'), data))) {
    open.value = false
    toast.success('Kallelsen är publicerad under Dokument.', { position: 'top' })
  }
}

async function unpublish() {
  if (window.confirm('Ta bort kallelsen från Dokument? Direktlänken slutar också att fungera.')) {
    await run(() => axios.delete(url('/publish')))
  }
}

async function copy() {
  await navigator.clipboard.writeText(props.notice.url)
  toast.success('Länken är kopierad.', { position: 'top' })
}
</script>

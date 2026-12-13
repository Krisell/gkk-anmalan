<template>
  <div class="flex flex-wrap items-center gap-2 pr-4 pb-2.5 pl-12 sm:pr-5 sm:pl-13">
    <span
      v-for="document in documents"
      :key="document.id"
      class="inline-flex max-w-full items-center gap-1 rounded-lg bg-gkk/5 py-1 pr-1 pl-2.5 text-sm text-gkk"
    >
      <FileText class="size-4 shrink-0" stroke-width="2" />
      <a :href="document.url" target="_blank" rel="noopener" class="truncate hover:underline">{{ document.name }}</a>
      <button
        type="button"
        class="flex size-6 shrink-0 cursor-pointer items-center justify-center rounded-md text-gkk/60 hover:bg-gkk/10 hover:text-gkk"
        :aria-label="`Ta bort ${document.name}`"
        @click="remove(document)"
      >
        <X class="size-4" />
      </button>
    </span>
    <button
      type="button"
      class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-dashed border-gray-300 px-2.5 py-1 text-sm font-medium text-gkk transition hover:border-gkk/40 hover:bg-gkk/5"
      @click="openUpload"
    >
      <Upload class="size-4" stroke-width="2" /> Ladda upp
      <span class="sr-only">till {{ task.title }}</span>
    </button>

    <Modal ref="modal" :title="task.title" size="lg">
      <form :id="formId" class="space-y-4 text-left" @submit.prevent="add">
        <label class="block">
          <span :class="labelClass">Fil</span>
          <input
            ref="file"
            type="file"
            required
            class="block w-full text-sm text-gray-700 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-gkk/10 file:px-3 file:py-2 file:font-medium file:text-gkk"
          />
        </label>
        <label class="block">
          <span :class="labelClass">Namn</span>
          <input v-model="name" required maxlength="255" :class="inputClass" />
        </label>
        <label class="block">
          <span :class="labelClass">Mapp i Dokument</span>
          <select v-model="folderId" required :class="inputClass">
            <option v-for="folder in folders" :key="folder.id" :value="folder.id">{{ folder.name }}</option>
          </select>
        </label>
        <p class="text-sm text-gray-500">
          Filen syns direkt för medlemmarna under Dokument, och på årsmötets sida när kallelsen är publicerad. Uppgiften
          bockas av.
        </p>
      </form>
      <template #footer="{ close }">
        <div class="mt-6 flex justify-center gap-2">
          <Button type="secondary" @click="close">Avbryt</Button>
          <Button :form="formId" class="disabled:opacity-50" :disabled="busy">{{
            busy ? 'Laddar upp …' : 'Lägg till'
          }}</Button>
        </div>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import axios from 'axios'
import { computed, ref, useId } from 'vue'
import { FileText, Upload, X } from 'lucide-vue-next'
import { useToast } from 'vue-toast-notification'
import Button from './ui/Button.vue'
import Modal from './ui/Modal.vue'
import FirebaseFileUpload from '../modules/FirebaseFileUpload.js'
import { annualMeetingFolder } from '../modules/AnnualMeeting.js'

// The documents uploaded for one task, such as the annual report.
const props = defineProps({
  year: { type: Number, required: true },
  task: { type: Object, required: true },
  documents: { type: Array, default: () => [] },
  folders: { type: Array, default: () => [] },
  jwt: { type: String, default: '' },
})
const emit = defineEmits(['change'])

const labelClass = 'mb-1 block text-sm font-medium text-gray-700'
const inputClass =
  'block w-full rounded-lg border-0 px-3 py-2 text-gray-900 ring-1 ring-gray-300 ring-inset focus:ring-2 focus:ring-gkk sm:text-sm'

const formId = useId()
const toast = useToast()
const modal = ref(null)
const file = ref(null)
const name = ref('')
const folderId = ref(null)
const busy = ref(false)
const url = computed(() => `/admin/annual-meeting/${props.year}/documents`)

function openUpload() {
  name.value = props.documents.length ? '' : props.task.upload(props.year)
  folderId.value = annualMeetingFolder(props.folders)?.id ?? null
  modal.value.show()
}

async function add() {
  const chosen = file.value.files[0]
  busy.value = true
  try {
    const uploaded = await FirebaseFileUpload.upload(props.jwt, chosen, chosen.name.split('.').pop().toLowerCase())
    const { data } = await axios.post(url.value, {
      name: name.value.trim(),
      url: uploaded,
      document_folder_id: folderId.value,
      task_key: props.task.key,
    })
    emit('change', data)
    modal.value.close()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Det gick inte att ladda upp filen. Ladda om sidan och försök igen.', {
      position: 'top',
    })
  } finally {
    busy.value = false
  }
}

async function remove(document) {
  if (!window.confirm(`Ta bort ”${document.name}” från årsmötet och från Dokument?`)) {
    return
  }
  try {
    const { data } = await axios.delete(`${url.value}/${document.id}`)
    emit('change', data)
  } catch {
    toast.error('Det gick inte att ta bort filen. Försök igen.', { position: 'top' })
  }
}
</script>

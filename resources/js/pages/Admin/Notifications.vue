<template>
  <div class="mx-auto max-w-4xl px-4 sm:px-6">
    <Breadcrumbs class="mb-6" title="Notiser" />

    <section class="rounded-2xl bg-white p-5 shadow-xs ring-1 ring-gray-900/5 sm:p-6">
      <h2 class="text-base font-semibold text-gray-900">Skicka en notis</h2>
      <p class="mt-1 text-sm text-gray-500">
        De som du väljer ser den under klockan på Insidan, och på mobilen om de har slagit på notiser.
      </p>
      <form class="mt-4 grid gap-4 sm:grid-cols-2" @submit.prevent="send">
        <MemberPicker v-model="form.user_ids" class="sm:col-span-2" :members="members" />
        <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
          Öppnar sidan
          <select v-model="form.url" :class="field">
            <option v-for="(name, url) in pages" :key="url" :value="url">{{ name }}</option>
          </select>
        </label>
        <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
          Rubrik
          <input v-model.trim="form.title" required maxlength="100" :class="field" />
        </label>
        <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
          Text
          <textarea v-model.trim="form.body" required maxlength="300" rows="2" :class="field"></textarea>
        </label>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 sm:col-span-2">
          <Button type="primary" :disabled="busy || form.user_ids.length === 0">{{ sendLabel }}</Button>
          <p v-if="result" role="status" class="text-sm text-gray-700">{{ result }}</p>
        </div>
      </form>
    </section>

    <h2 class="mb-3 mt-8 text-base font-semibold text-gray-900">Skickade</h2>
    <ul
      v-if="sent.length > 0"
      data-testid="sent"
      class="divide-y divide-gray-100 overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-900/5"
    >
      <li
        v-for="notification in sent"
        :key="notification.id"
        class="gap-x-6 px-5 py-4 sm:flex sm:flex-wrap sm:justify-between sm:px-6"
      >
        <div class="min-w-0 sm:flex-1">
          <Link :href="notification.url" class="font-semibold text-gray-900 hover:text-gkk hover:underline">{{
            notification.title
          }}</Link>
          <span
            v-if="notification.is_test"
            class="ml-2 inline-flex rounded-full bg-gray-100 px-2 text-xs font-semibold leading-5 text-gray-600"
            >Test</span
          >
          <p class="mt-0.5 text-sm text-gray-600">{{ notification.body }}</p>
          <p class="mt-1 text-xs text-gray-400">
            {{ formatDateTime(notification.sent_at) }}
            <template v-if="notification.sent_by"> · Av {{ notification.sent_by }}</template>
          </p>
        </div>
        <dl class="mt-2 shrink-0 text-sm text-gray-600 sm:mt-0 sm:text-right">
          <dt class="sr-only">Till</dt>
          <dd class="font-medium text-gray-900">
            <button
              v-if="notification.members > 1"
              type="button"
              class="text-gkk underline"
              :aria-expanded="notification.id in recipients"
              @click="toggleRecipients(notification)"
            >
              {{ notification.members }} medlemmar
            </button>
            <template v-else>{{ notification.member ?? '1 medlem' }}</template>
          </dd>
          <dd>{{ onDevices(notification) }}</dd>
          <dd>{{ readBy(notification) }}</dd>
        </dl>
        <ul
          v-if="recipients[notification.id]"
          data-testid="recipients"
          class="mt-3 max-h-60 w-full divide-y divide-gray-100 overflow-y-auto rounded-md text-sm ring-1 ring-gray-200"
        >
          <li
            v-for="recipient in recipients[notification.id]"
            :key="recipient.id"
            class="flex justify-between gap-4 px-3 py-2"
          >
            <span class="text-gray-900">{{ recipient.name }}</span>
            <span class="shrink-0 text-gray-500">
              {{ recipient.on_device ? 'På mobilen · ' : '' }}{{ recipient.read ? 'Läst' : 'Inte läst' }}
            </span>
          </li>
        </ul>
      </li>
    </ul>
    <p v-else class="text-sm text-gray-500">Inga notiser har skickats än.</p>
    <p class="mt-3 text-xs text-gray-400">
      Läst betyder att medlemmen har öppnat notisen eller listan med notiser, eller sidan för tävlingen eller eventet
      som den handlar om. Notiser sparas i ett halvår.
    </p>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, reactive, ref } from 'vue'
import axios from 'axios'
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import Button from '@/components/ui/Button.vue'
import MemberPicker from '@/components/MemberPicker.vue'
import { notificationsChanged } from '@/modules/unreadNotifications.js'
import { formatDateTime } from '@/utils/date.js'

const props = defineProps({
  initialSent: { type: Array, required: true },
  members: { type: Array, required: true },
  pages: { type: Object, required: true },
})

const field =
  'mt-1 block w-full rounded-md border-0 px-3 py-2 text-base font-normal text-gray-900 ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-gkk sm:text-sm'

const sent = ref(props.initialSent)
const busy = ref(false)
const result = ref('')
// Of the notifications that are expanded in the list, by the id of the notification
const recipients = ref({})

// The link in the settings of a member in Konton
const chosen = Number(new URLSearchParams(window.location.search).get('member'))
const form = reactive({
  user_ids: props.members.some(({ id }) => id === chosen) ? [chosen] : [],
  title: 'Test från GKK',
  body: 'Det här är en testnotis.',
  url: Object.keys(props.pages)[0],
})

const sendLabel = computed(() => {
  if (busy.value) {
    return 'Skickar ...'
  }

  return form.user_ids.length > 1 ? `Skicka till ${form.user_ids.length} medlemmar` : 'Skicka'
})

async function send() {
  const count = form.user_ids.length
  if (count > 1 && !window.confirm(`Vill du skicka ”${form.title}” till ${count} medlemmar?`)) {
    return
  }

  busy.value = true
  result.value = ''
  try {
    const { data } = await axios.post('/admin/notifications', form)
    sent.value = data.sent
    recipients.value = {}
    // Admins often try it on themselves.
    notificationsChanged()
    result.value = describe(data)
  } finally {
    busy.value = false
  }
}

function describe({ members, on_devices: onDevices, devices }) {
  if (members > 1) {
    const onPhones =
      onDevices > 0 ? `${onDevices} av dem får den på mobilen, och` : 'Ingen av dem får den på mobilen, men'

    return `Skickad till ${members} medlemmar. ${onPhones} alla ser den under klockan på Insidan.`
  }

  const { first_name: name } = props.members.find(({ id }) => id === form.user_ids[0])

  return devices > 0
    ? `Skickad till ${name}, på ${devices} ${devices === 1 ? 'enhet' : 'enheter'}.`
    : `${name} får den inte på mobilen, men ser den under klockan på Insidan.`
}

async function toggleRecipients({ id }) {
  if (id in recipients.value) {
    delete recipients.value[id]
  } else {
    const { data } = await axios.get(`/admin/notifications/${id}/members`)
    recipients.value[id] = data
  }
}

function onDevices({ members, on_devices: count }) {
  if (members === 1) {
    return count ? 'På mobilen' : 'Inte på mobilen'
  }

  return `${count} på mobilen`
}

function readBy({ members, read_by: count }) {
  if (members === 1) {
    return count ? 'Läst' : 'Inte läst'
  }

  return `${count} har läst`
}
</script>

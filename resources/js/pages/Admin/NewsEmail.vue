<template>
  <div class="container mx-auto max-w-3xl px-4 sm:px-6">
    <Breadcrumbs class="mb-6" title="Gör epostutskick" :items="crumbs" />

    <div v-if="registration" class="bg-blue-50 border border-blue-100 text-blue-900 text-sm rounded-md px-4 py-3 mb-6">
      <p class="font-medium mb-1">Skicka ett mail om {{ registration.name }}</p>
      <p class="text-blue-800">
        Justera vid behov titel och innehåll nedan – ändringarna gäller endast detta utskick. De som inte har svarat är
        valda från början.
      </p>
    </div>
    <div v-else class="bg-blue-50 border border-blue-100 text-blue-900 text-sm rounded-md px-4 py-3 mb-6">
      <p class="font-medium mb-1">Skicka denna nyhet som epost</p>
      <p class="text-blue-800">
        Justera vid behov titel och innehåll nedan – ändringarna gäller endast detta utskick och påverkar inte nyheten
        på webbsidan. Vill du även uppdatera nyheten gör du det
        <Link v-if="item && item.id" :href="`/admin/news/${item.id}`" class="underline">här</Link>
        <span v-else>på sidan för redigering av nyheten</span> först.
      </p>
    </div>

    <input
      :placeholder="registration ? 'Mailets titel' : 'Nyhetens titel'"
      class="appearance-none rounded-md relative block w-full px-3 py-2 mb-4 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-hidden focus:border-gkk focus:ring-gkk focus:z-10 sm:text-sm sm:leading-5"
      v-model="item.title"
    />
    <input v-if="item" id="news-content" :value="item.body" type="hidden" name="content" />
    <trix-editor
      ref="editor"
      @trix-change="change"
      class="bg-white trix-content"
      style="min-height: 300px"
      input="news-content"
    ></trix-editor>

    <div v-if="item && item.id" class="mt-6 border border-gray-200 rounded-md bg-white overflow-hidden">
      <button
        type="button"
        class="w-full flex items-center justify-between gap-3 text-left px-4 py-3 hover:bg-gray-50 transition-colors"
        :class="{ 'border-b border-gray-200': sendoutOpen }"
        @click="toggleSendoutPanel"
      >
        <span class="flex items-center gap-3">
          <i class="fa fa-paper-plane text-gkk"></i>
          <span class="flex flex-col gap-x-3 sm:flex-row sm:items-center">
            <span class="font-medium">Skicka som mail</span>
            <span class="text-xs text-gray-500">Förhandsgranska, gör provutskick eller skicka till medlemmar</span>
          </span>
        </span>
        <i class="fa text-gray-400" :class="sendoutOpen ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
      </button>

      <div v-if="sendoutOpen" class="px-4 py-5">
        <div class="flex flex-wrap gap-2 mb-2">
          <Button type="secondary" @click="showPreview">Se färdigt mail i webbläsaren</Button>
          <Button type="secondary" @click="testSend">Gör provutskick till endast dig själv</Button>
        </div>

        <p v-if="status === 'test-successful'" class="text-sm text-green-700 mb-2">Testmail skickat!</p>
        <p v-if="status === 'send-successful'" class="text-sm text-green-700 mb-2">{{ sendMessage }}</p>
        <div v-if="status === 'send-incomplete'" class="text-sm text-red-700 mb-2">
          <p>{{ sendMessage }} De som inte fick mailet är valda i listan, så att du kan försöka igen:</p>
          <p class="max-h-32 overflow-y-auto">{{ failedNames }}</p>
        </div>
        <p v-if="status === 'send-failed'" class="text-sm text-red-700 mb-2">
          Utskicket avbröts. Listan visar vilka som har fått mailet, och de som är kvar är valda. Utskicket kan ha
          fortsatt en stund ändå, så vänta en minut och klicka på ”Uppdatera lista” innan du försöker igen.
        </p>

        <div class="border-t border-gray-200 my-5"></div>

        <div class="flex items-center justify-between mb-3">
          <h3 class="font-medium">Mottagare</h3>
          <button
            class="text-xs text-gray-500 hover:text-gkk inline-flex items-center gap-1"
            :disabled="loadingRecipients"
            @click="loadRecipients"
          >
            <i class="fa fa-refresh" :class="{ 'fa-spin': loadingRecipients }"></i>
            Uppdatera lista
          </button>
        </div>

        <p v-if="recipientsFailed" class="text-sm text-red-700">
          Mottagarna kunde inte hämtas. Klicka på ”Uppdatera lista” för att försöka igen.
        </p>
        <div v-else-if="!recipientsLoaded" class="text-sm text-gray-500">Hämtar mottagare ...</div>

        <div v-if="recipientsLoaded && !recipientsFailed">
          <p class="text-xs text-gray-600 mb-3">
            {{ selectedCount }} av {{ recipients.length }} aktiva medlemmar valda. {{ alreadySentCount }} har redan fått
            detta mail<template v-if="registration"> och {{ answeredCount }} har svarat</template>.
            <template v-if="notifiedCount > 0">{{ notifiedCount }} får notiser.</template>
          </p>

          <div class="flex flex-wrap gap-3 mb-3 text-xs">
            <button class="text-gkk underline" @click="selectAll">Markera alla</button>
            <button class="text-gkk underline" @click="selectNone">Avmarkera alla</button>
            <button class="text-gkk underline" @click="selectUnsent">
              Markera endast de som inte {{ registration ? 'svarat eller fått det' : 'fått det' }}
            </button>
            <button v-if="notifiedCount > 0" class="text-gkk underline" @click="selectUnnotified">
              Markera endast de som inte svarat, fått det eller får notiser
            </button>
          </div>

          <div class="border rounded-sm max-h-80 overflow-y-auto bg-white">
            <label
              v-for="recipient in recipients"
              :key="recipient.id"
              class="flex items-center justify-between px-3 py-2 border-b last:border-b-0 hover:bg-gray-50 cursor-pointer text-sm"
            >
              <span class="flex items-center gap-2">
                <input type="checkbox" :value="recipient.id" v-model="selectedIds" />
                <span>{{ recipient.name }}</span>
                <span class="text-xs text-gray-500">{{ recipient.email }}</span>
              </span>
              <span class="text-right text-xs text-gray-500">
                <span v-if="recipient.gets_notifications" class="ml-2">Får notiser</span>
                <span v-if="recipient.answered" class="ml-2">Har svarat</span>
                <span v-if="recipient.sent_at" class="ml-2">Skickat {{ formatSentAt(recipient.sent_at) }}</span>
              </span>
            </label>
          </div>

          <Button class="mt-4" :disabled="selectedCount === 0 || sending" @click="confirmAndSend">
            {{ sending ? 'Skickar ...' : `Skicka till ${selectedCount} mottagare` }}
          </Button>
        </div>
      </div>
    </div>

    <AppWindow v-if="previewHtml" title="Förhandsvisning av mailet" @close="previewHtml = null">
      <iframe :srcdoc="previewHtml" sandbox="" title="Mailet" class="h-full w-full bg-white"></iframe>
    </AppWindow>
  </div>
</template>

<script>
import { loadTrix } from '@/modules/trix.js'
import { Link } from '@inertiajs/vue3'
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import moment from 'moment'
import PostRedirect from '@/modules/PostRedirect'
import AppWindow from '@/components/ui/AppWindow.vue'
import Button from '@/components/ui/Button.vue'

export default {
  components: { AppWindow, Link, Breadcrumbs, Button },
  props: {
    item: { type: Object, required: true },
    // The event or competition the email is about. Without one it is about a news item.
    registration: { type: Object, default: null },
  },
  data() {
    return {
      status: '',
      // The email as it will look, in the installed app
      previewHtml: null,
      sendMessage: '',
      failedNames: '',
      recipients: [],
      selectedIds: [],
      recipientsLoaded: false,
      recipientsFailed: false,
      loadingRecipients: false,
      sendoutOpen: false,
      sending: false,
    }
  },
  computed: {
    emailUrl() {
      return this.registration
        ? `/admin/${this.registration.type}/${this.item.id}/email`
        : `/admin/news/email/${this.item.id}`
    },
    crumbs() {
      if (!this.registration) {
        return []
      }

      const { type, name } = this.registration

      return [
        {
          name: type === 'events' ? 'Admin - Funktionärsanmälningar' : 'Admin - Tävlingsanmälan',
          href: `/admin/${type}`,
        },
        { name, href: `/admin/${type}/${this.item.id}` },
      ]
    },
    answeredCount() {
      return this.recipients.filter((r) => r.answered).length
    },
    notifiedCount() {
      return this.recipients.filter((r) => r.gets_notifications).length
    },
    selectedCount() {
      return this.selectedIds.length
    },
    alreadySentCount() {
      return this.recipients.filter((r) => r.sent_at).length
    },
  },
  mounted() {
    loadTrix()
  },
  methods: {
    change(event) {
      const html = event.target.value
      this.item.body = html
    },
    testSend() {
      this.status = ''
      axios
        .post('/admin/news/email/test', {
          title: this.item.title,
          body: this.item.body,
        })
        .then(() => {
          this.status = 'test-successful'
        })
    },
    async showPreview() {
      this.status = ''

      const url = '/admin/news/email/preview'
      const data = { title: this.item.title, body: this.item.body }
      if (this.isInstalledApp) {
        this.previewHtml = (await axios.post(url, data)).data
      } else {
        PostRedirect.send({ open: true, url, data })
      }
    },
    toggleSendoutPanel() {
      this.sendoutOpen = !this.sendoutOpen
      if (this.sendoutOpen && !this.recipientsLoaded) {
        this.loadRecipients()
      }
    },
    loadRecipients() {
      const isFirstLoad = !this.recipientsLoaded
      this.loadingRecipients = true
      return axios
        .get(`${this.emailUrl}/recipients`)
        .then((response) => {
          const previouslySentAt = new Map(this.recipients.map((r) => [r.id, r.sent_at]))
          this.recipients = response.data.recipients
          this.recipientsLoaded = true
          this.recipientsFailed = false
          if (isFirstLoad) {
            this.selectUnsent()
          } else {
            // Those who have got the email since the last time should not get it again when the admin tries again
            this.selectedIds = this.recipients
              .filter((r) => this.selectedIds.includes(r.id) && r.sent_at === previouslySentAt.get(r.id))
              .map((r) => r.id)
          }
        })
        .catch(() => {
          // An old list could make the admin send the email twice to the same members, so it is hidden
          this.recipientsFailed = true
        })
        .finally(() => {
          this.loadingRecipients = false
        })
    },
    selectAll() {
      this.selectedIds = this.recipients.map((r) => r.id)
    },
    selectNone() {
      this.selectedIds = []
    },
    selectUnsent() {
      this.selectedIds = this.recipients.filter((r) => !r.sent_at && !r.answered).map((r) => r.id)
    },
    selectUnnotified() {
      this.selectUnsent()
      const notified = new Set(this.recipients.filter((r) => r.gets_notifications).map((r) => r.id))
      this.selectedIds = this.selectedIds.filter((id) => !notified.has(id))
    },
    formatSentAt(date) {
      return moment(date).locale('sv').format('YYYY-MM-DD HH:mm')
    },
    confirmAndSend() {
      const sentAlready = this.recipients.filter((r) => r.sent_at && this.selectedIds.includes(r.id)).length
      let message = `Vill du skicka mailet till ${this.selectedCount} mottagare?`
      if (sentAlready > 0) {
        message += ` ${sentAlready} av dem har redan fått detta mail tidigare.`
      }
      if (!window.confirm(message)) {
        return
      }
      this.send()
    },
    send() {
      this.sending = true
      this.status = ''
      axios
        .post(`${this.emailUrl}/send`, {
          title: this.item.title,
          body: this.item.body,
          user_ids: this.selectedIds,
        })
        .then((response) => {
          const failed = response.data.failed
          this.sendMessage = response.data.message
          this.failedNames = failed.map((r) => r.name).join(', ')
          this.status = failed.length > 0 ? 'send-incomplete' : 'send-successful'
          this.selectedIds = failed.map((r) => r.id)
        })
        .catch(() => {
          this.status = 'send-failed'
        })
        .then(() => this.loadRecipients())
        .finally(() => {
          this.sending = false
        })
    },
  },
}
</script>

<style></style>

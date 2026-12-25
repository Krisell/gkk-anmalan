<template>
  <div
    class="mx-auto max-w-[52rem] px-4 sm:px-6"
    :class="{ 'xl:max-w-[72rem]': showAgenda, 'minutes-focus': focusMode }"
  >
    <header class="mb-7">
      <div class="mb-3 flex items-center justify-between text-sm text-slate-500">
        <Link href="/admin/minutes" class="inline-flex items-center gap-2 hover:text-gkk"
          ><ArrowLeft :size="16" /> Mötesprotokoll</Link
        >
        <button
          class="inline-flex cursor-pointer items-center gap-2 py-2 hover:text-gkk"
          :aria-pressed="focusMode"
          @click="focusMode = !focusMode"
        >
          <component :is="focusMode ? 'Minimize' : 'Maximize'" :size="15" />
          {{ focusMode ? 'Avsluta fokusläge' : 'Fokusläge' }}
        </button>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <div class="mr-auto min-w-0 max-sm:w-full">
          <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-3xl font-bold tracking-tight text-gkk wrap-anywhere">{{ heading }}</h1>
            <span
              v-if="workflowState.status === 'draft'"
              class="rounded-full bg-amber-100/70 px-2.5 py-1 text-xs font-medium text-amber-900"
              >Utkast</span
            >
          </div>
          <p class="mt-1.5 text-sm text-slate-500 wrap-anywhere">{{ meetingSummary }}</p>
        </div>
        <div class="max-sm:order-last max-sm:ml-auto">
          <MinutesMenu label="Protokollalternativ" :actions="documentActions" />
        </div>
        <MinutesWorkflow
          v-if="id"
          :minutes-id="id"
          :initial-workflow="workflowState"
          :folders="folders"
          :adjuster="adjusterNames"
          :annual="annual"
          :default-document-name="documentName"
          :save="saveForReview"
          @change="workflowState = $event"
        />
      </div>
      <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs">
        <button
          v-if="!showAgenda"
          class="flex cursor-pointer items-center gap-2 py-1 text-gkk"
          @click="showAgenda = true"
        >
          <PanelLeftOpen :size="16" />Visa dagordningen
        </button>
        <p
          v-if="!locked"
          role="status"
          class="ml-auto flex items-center gap-1.5"
          :class="saveFailed || conflict ? 'text-red-700' : 'text-slate-500'"
        >
          <Check
            v-if="id && !dirty && !saving && !saveFailed && !conflict"
            :size="15"
            class="text-emerald-700 motion-safe:animate-[pulse_1s_1]"
          />
          {{ saveStatus }}
        </p>
      </div>
    </header>
    <section
      v-if="conflict"
      role="alert"
      class="sticky top-20 z-10 mb-6 rounded-lg bg-amber-50 p-4 text-sm text-amber-900 shadow-md ring-1 ring-amber-300"
    >
      <template v-if="conflict.version">
        <p class="font-semibold">
          {{ conflict.updated_by || 'Någon annan' }} har sparat protokollet medan du hade det öppet
        </p>
        <p class="mt-1">
          Dina senaste ändringar är inte sparade, men finns kvar här på sidan. Jämför med den sparade versionen och välj
          vilken som ska gälla.
        </p>
      </template>
      <p v-else class="font-semibold">{{ conflict.message }} Dina senaste ändringar är inte sparade.</p>
      <div class="mt-3 flex flex-wrap gap-2">
        <a :href="`/admin/minutes/${id}/print`" target="_blank" class="px-2 py-2 font-medium underline"
          >Visa den sparade versionen</a
        >
        <Button type="secondary" @click="discard">Släng mina ändringar</Button>
        <Button v-if="conflict.version" @click="overwrite">Spara min version ändå</Button>
      </div>
    </section>

    <div class="xl:flex xl:items-start xl:gap-8">
      <MinutesAgenda
        v-if="showAgenda"
        :items="agenda"
        :disabled="locked"
        @move="moveTo"
        @collapse="showAgenda = false"
      />

      <div class="min-w-0 flex-1">
        <p
          v-if="copiedFrom && !id"
          class="mb-4 rounded-md bg-blue-50 px-4 py-2 text-sm text-blue-800 ring-1 ring-blue-200"
        >
          <i class="fa fa-files-o mr-2"></i>Kopia av {{ copiedFrom }}. Datum, nummer och plats följer på senaste mötet.
        </p>

        <!-- Approved minutes are locked, so what the adjuster approved is what gets published. -->
        <fieldset :disabled="locked" class="min-w-0 rounded-2xl border border-slate-200 bg-white px-5 sm:px-10 mb-12">
          <details class="card" :open="!minutes.id">
            <summary>Mötesinformation</summary>
            <div class="grid grid-cols-2 sm:grid-cols-6 gap-3 [&>label]:min-w-0">
              <label v-if="!annual" class="col-span-2 sm:col-span-4">
                <span class="label">Typ av möte</span>
                <input v-model="form.meeting_type" list="meeting-types" class="field" />
                <datalist id="meeting-types">
                  <option value="Styrelsemöte" />
                  <option value="Extra styrelsemöte" />
                  <option value="Konstituerande styrelsemöte" />
                </datalist>
              </label>
              <label v-if="!annual">
                <span class="label">Nummer</span>
                <input v-model.number="form.number" type="number" min="1" class="field" />
              </label>
              <label>
                <span class="label">Verksamhetsår</span>
                <input v-model.number="form.year" type="number" class="field" />
              </label>
              <label class="col-span-2">
                <span class="label">Datum</span>
                <input v-model="form.date" type="date" class="field" @change="dateChanged" />
              </label>
              <label>
                <span class="label">Start</span>
                <input v-model="form.start_time" type="time" class="field" />
              </label>
              <label>
                <span class="label">Slut</span>
                <input v-model="form.end_time" type="time" class="field" />
              </label>
              <label class="col-span-2">
                <span class="label">Plats</span>
                <input v-model="form.location" class="field" placeholder="t.ex. Discord (distans)" />
              </label>
            </div>
          </details>
          <details class="card" :open="!minutes.id">
            <summary>
              Deltagare
              <span class="ml-auto text-sm font-normal text-slate-500">{{ presentNames.length }} närvarande</span>
            </summary>
            <p class="text-xs text-gray-500 mb-3">
              Klicka på ett namn för att växla mellan närvarande och frånvarande.
            </p>
            <div class="flex flex-wrap gap-2 mb-3">
              <span
                v-for="(attendee, index) in form.attendees"
                :key="attendee.name + index"
                class="inline-flex items-center rounded-full text-sm ring-1"
                :class="
                  attendee.present
                    ? 'bg-slate-50 text-slate-700 ring-slate-200'
                    : 'bg-gray-100 text-gray-500 ring-gray-300 line-through'
                "
              >
                <button class="pl-3 pr-1 py-1 cursor-pointer" @click="attendee.present = !attendee.present">
                  <i class="fa mr-1" :class="attendee.present ? 'fa-check text-emerald-700' : 'fa-times'"></i
                  >{{ attendee.name }}
                </button>
                <button
                  class="pr-3 pl-1 py-1 text-gray-400 hover:text-gray-700 cursor-pointer"
                  :aria-label="`Ta bort ${attendee.name}`"
                  @click="form.attendees.splice(index, 1)"
                >
                  ×
                </button>
              </span>
            </div>
            <form class="flex gap-2" @submit.prevent="addAttendee">
              <input
                v-model="newAttendee"
                list="member-names"
                class="field min-w-0 flex-1"
                placeholder="Välj medlem eller skriv ett namn"
                @input="addIfMember"
              />
              <datalist id="member-names">
                <option v-for="name in selectableMembers" :key="name" :value="name" />
              </datalist>
              <Button type="secondary">Lägg till</Button>
            </form>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4">
              <label v-if="annual">
                <span class="label">Antal röstberättigade</span>
                <input v-model.number="form.voter_count" type="number" min="0" class="field" />
              </label>
              <label v-for="role in roles" :key="role.key">
                <span class="label">{{ role.label }}</span>
                <input v-model="form[role.key]" list="attendee-names" class="field" />
              </label>
              <datalist id="attendee-names">
                <option v-for="name in presentNames" :key="name" :value="name" />
              </datalist>
            </div>
          </details>
          <details v-if="!annual" class="card" :open="!minutes.id || !!minutes.actions?.length">
            <summary>
              Åtgärdslista
              <span class="ml-auto text-sm font-normal text-slate-500"
                >{{ form.actions.filter((a) => !a.done).length }} kvar</span
              >
            </summary>
            <MinutesActions v-model:actions="form.actions" :names="presentNames" @add="addAction" />
          </details>
          <section class="py-7">
            <h2 class="mb-5 text-xs font-semibold tracking-widest text-slate-500 uppercase">Dagordning</h2>
            <ol class="space-y-4 mb-6 text-sm leading-6 text-slate-600">
              <li
                v-for="(item, index) in standardItems"
                :id="`agenda-standard-${index}`"
                :key="item.title"
                class="flex scroll-mt-24 gap-2"
              >
                <span class="w-10 shrink-0 text-slate-500 tabular-nums">§ {{ index + 1 }}</span>
                <span
                  ><span class="font-semibold">{{ item.title }}</span> — {{ item.body }}</span
                >
              </li>
            </ol>

            <div
              v-for="(item, index) in form.items"
              :id="`agenda-item-${item.uid}`"
              :key="item.uid"
              class="scroll-mt-20 border-t border-slate-100 py-6"
            >
              <div class="flex items-start gap-2 mb-2">
                <span class="w-10 shrink-0 pt-1 text-sm text-slate-500 tabular-nums"
                  >§ {{ standardItems.length + index + 1 }}</span
                >
                <textarea
                  v-model="item.title"
                  rows="1"
                  class="item-title"
                  placeholder="Rubrik"
                  :aria-label="`Rubrik för punkt ${standardItems.length + index + 1}`"
                  @keydown.enter.prevent
                />
                <MinutesMenu
                  v-if="!locked"
                  :label="`Alternativ för punkt ${standardItems.length + index + 1}`"
                  :actions="[
                    { label: 'Flytta upp', disabled: index === 0, run: () => move(index, -1) },
                    { label: 'Flytta ned', disabled: index === form.items.length - 1, run: () => move(index, 1) },
                    { label: 'Ta bort punkt', danger: true, run: () => removeItem(index) },
                  ]"
                />
              </div>
              <RichTextEditor
                document-mode
                min-height="44px"
                :editable="!locked"
                v-model="item.body"
                :jwt="jwt"
                placeholder="Vad som sades och beslutades …"
              />
            </div>

            <div v-if="!locked" class="flex justify-end border-t border-gray-200 py-3">
              <Button type="secondary" @click="addItem"><i class="fa fa-plus mr-2"></i>Lägg till punkt</Button>
            </div>

            <div v-if="!annual" id="agenda-other" class="scroll-mt-20 border-t border-slate-100 py-6">
              <div class="flex items-center gap-2 mb-2">
                <span class="w-10 shrink-0 text-slate-500 tabular-nums"
                  >§ {{ standardItems.length + form.items.length + 1 }}</span
                >
                <span class="text-lg font-semibold">Övrigt</span>
              </div>
              <RichTextEditor
                document-mode
                min-height="44px"
                :editable="!locked"
                v-model="form.other_business"
                :jwt="jwt"
                placeholder="Lämna tomt för ”Inga övriga frågor.”"
              />
            </div>

            <div v-if="!annual" id="agenda-next-meeting" class="scroll-mt-20 border-t border-gray-200 pt-4">
              <div class="flex items-center gap-2 mb-2">
                <span class="w-10 shrink-0 text-slate-500 tabular-nums"
                  >§ {{ standardItems.length + form.items.length + 2 }}</span
                >
                <span class="text-lg font-semibold">Nästa möte</span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <label>
                  <span class="label">Datum och tid</span>
                  <input v-model="form.next_meeting_at" type="datetime-local" step="900" class="field" />
                </label>
                <label>
                  <span class="label">Plats</span>
                  <input v-model="form.next_meeting_location" class="field" />
                </label>
                <label>
                  <span class="label">Notering (valfri)</span>
                  <input v-model="form.next_meeting_note" class="field" placeholder="t.ex. Styrelsedag" />
                </label>
              </div>
            </div>
          </section>
        </fieldset>
      </div>
    </div>
  </div>
</template>

<script>
import { refresh } from '@/modules/refresh.js'
import { Link, router } from '@inertiajs/vue3'
import axios from 'axios'
import { ArrowLeft, Check, Maximize, Minimize, PanelLeftOpen } from 'lucide-vue-next'
import Button from '@/components/ui/Button.vue'
import RichTextEditor from '@/components/ui/RichTextEditor.vue'
import MinutesMenu from '@/components/Minutes/MinutesMenu.vue'
import MinutesActions from '@/components/Minutes/MinutesActions.vue'
import MinutesAgenda from '@/components/Minutes/MinutesAgenda.vue'
import MinutesWorkflow from '@/components/Minutes/MinutesWorkflow.vue'
import { remembered } from '@/modules/remembered.js'

let uid = 0
const withUid = (item) => ({ uid: ++uid, title: item.title || '', body: item.body || '' })
const actionWithUid = (action) => ({
  uid: ++uid,
  text: action.text || '',
  responsible: action.responsible || '',
  due: action.due || '',
  done: !!action.done,
  from: action.from || null,
})

const AUTOSAVE_DELAY = 2000
const RETRY_DELAY = 10000

export default {
  components: {
    Link,
    ArrowLeft,
    Check,
    Maximize,
    Minimize,
    PanelLeftOpen,
    Button,
    MinutesActions,
    MinutesAgenda,
    MinutesWorkflow,
    RichTextEditor,
    MinutesMenu,
  },
  props: ['minutes', 'workflow', 'folders', 'nextNumbers', 'members', 'copiedFrom', 'jwt'],
  setup() {
    // Shown from the start where it fits beside the form (Tailwind's xl).
    return { showAgenda: remembered('minutes-agenda', window.matchMedia('(min-width: 1280px)').matches) }
  },
  data() {
    const minutes = this.minutes
    return {
      id: minutes.id || null,
      focusMode: false,

      version: minutes.version || 1,
      form: {
        kind: minutes.kind || 'board',
        meeting_type: minutes.meeting_type || 'Styrelsemöte',
        year: minutes.year,
        number: minutes.number,
        date: minutes.date,
        start_time: minutes.start_time || '',
        end_time: minutes.end_time || '',
        location: minutes.location || '',
        chair: minutes.chair || '',
        secretary: minutes.secretary || '',
        adjuster: minutes.adjuster || '',
        second_adjuster: minutes.second_adjuster || '',
        vote_counters: minutes.vote_counters || '',
        voter_count: minutes.voter_count ?? '',
        actions: (minutes.actions || []).map(actionWithUid),
        attendees: (minutes.attendees || []).map((attendee) => ({ ...attendee })),
        items: (minutes.items || []).map(withUid),
        other_business: minutes.other_business || '',
        next_meeting_at: minutes.next_meeting_at || '',
        next_meeting_location: minutes.next_meeting_location || '',
        next_meeting_note: minutes.next_meeting_note || '',
      },
      workflowState: this.workflow || { status: 'draft' },
      newAttendee: '',
      saving: false,
      savedSnapshot: null,
      // Set when the minutes were saved by someone else, or locked, since they were opened here.
      conflict: null,
      saveFailed: false,
    }
  },
  computed: {
    annual() {
      return this.form.kind === 'annual'
    },
    heading() {
      if (this.annual) {
        return `Årsmöte ${this.form.year}`
      }
      return this.id ? `${this.form.meeting_type} ${this.form.number}` : 'Nytt protokoll'
    },
    meetingSummary() {
      const { date, start_time, end_time, location } = this.form
      const day = date && new Date(date + 'T12:00').toLocaleDateString('sv-SE', { dateStyle: 'long' })
      return [day, [start_time, end_time].filter(Boolean).join('–'), location].filter(Boolean).join(' · ')
    },
    documentActions() {
      return [
        !this.locked && { label: 'Spara', run: this.save },
        this.id && !this.annual && { label: 'Kopiera', run: () => router.visit(`/admin/minutes/new?copy=${this.id}`) },
        this.id && { label: 'Skriv ut / PDF', run: this.saveAndPrint },
      ].filter(Boolean)
    },
    documentName() {
      return this.annual
        ? `Protokoll årsmöte ${this.form.year}`
        : `${this.form.meeting_type} ${this.form.number}, ${this.form.year} (${this.form.date})`
    },
    roles() {
      return [
        { key: 'chair', label: 'Mötesordförande' },
        { key: 'secretary', label: 'Sekreterare' },
        { key: 'adjuster', label: this.annual ? 'Protokolljusterare 1' : 'Protokolljusterare' },
        ...(this.annual
          ? [
              { key: 'second_adjuster', label: 'Protokolljusterare 2' },
              { key: 'vote_counters', label: 'Rösträknare' },
            ]
          : []),
      ]
    },
    // Empty until every adjuster that is needed has been chosen.
    adjusterNames() {
      const names = this.annual ? [this.form.adjuster, this.form.second_adjuster] : [this.form.adjuster]
      return names.every((name) => name.trim()) ? names.join(' och ') : ''
    },
    untitled() {
      return this.form.items.some((item) => !item.title.trim())
    },
    saveStatus() {
      if (this.conflict) {
        return 'Inte sparat'
      }
      if (this.saving) {
        return 'Sparar …'
      }
      if (this.saveFailed) {
        return 'Det gick inte att spara automatiskt'
      }
      if (this.dirty) {
        return this.untitled ? 'Sparas när alla punkter har en rubrik' : 'Ändringar sparas strax …'
      }
      return this.id ? 'Alla ändringar är sparade' : 'Sparas automatiskt när du börjar skriva'
    },
    locked() {
      return ['approved', 'published'].includes(this.workflowState.status)
    },
    selectableMembers() {
      const added = new Set(this.form.attendees.map((attendee) => attendee.name))
      return (this.members || []).filter((name) => !added.has(name))
    },
    presentNames() {
      return this.form.attendees.filter((attendee) => attendee.present).map((attendee) => attendee.name)
    },
    standardItems() {
      const name = (value) => value || '…'
      if (this.annual) {
        return [
          {
            title: 'Fastställande av röstlängd',
            body: `Röstlängden fastställdes till ${name(this.form.voter_count)} röstberättigade.`,
          },
          {
            title: 'Val av ordförande och sekreterare för mötet',
            body: `${name(this.form.chair)} valdes till mötesordförande och ${name(this.form.secretary)} till sekreterare.`,
          },
          {
            title: 'Val av protokolljusterare och rösträknare',
            body: `${name(this.form.adjuster)} och ${name(this.form.second_adjuster)} valdes till protokolljusterare. Rösträknare: ${name(this.form.vote_counters)}.`,
          },
        ]
      }
      return [
        { title: 'Mötets öppnande', body: `Mötesordförande ${name(this.form.chair)} öppnar mötet.` },
        {
          title: 'Sekreterare och protokolljusterare',
          body: `${name(this.form.secretary)} väljs till sekreterare och ${name(this.form.adjuster)} till protokolljusterare.`,
        },
        { title: 'Godkännande av föregående mötesprotokoll', body: 'Föregående mötesprotokoll godkändes.' },
        { title: 'Fastställande av dagordning', body: 'Dagordningen fastställdes.' },
      ]
    },
    // Every item on the agenda, in order, with the id of its element below.
    agenda() {
      return [
        ...this.standardItems.map((item, index) => ({ id: `agenda-standard-${index}`, title: item.title })),
        ...this.form.items.map((item) => ({ id: `agenda-item-${item.uid}`, title: item.title, movable: true })),
        ...(this.annual
          ? []
          : [
              { id: 'agenda-other', title: 'Övrigt' },
              { id: 'agenda-next-meeting', title: 'Nästa möte' },
            ]),
      ]
    },
    payload() {
      return {
        ...this.form,
        start_time: this.form.start_time || null,
        end_time: this.form.end_time || null,
        next_meeting_at: this.form.next_meeting_at || null,
        voter_count: this.form.voter_count === '' ? null : this.form.voter_count,
        items: this.form.items.map(({ title, body }) => ({ title, body })),
        // A row that is added but not written yet is left out.
        actions: this.form.actions
          .filter((action) => action.text.trim())
          .map(({ text, responsible, due, done, from }) => ({ text, responsible, due: due || null, done, from })),
      }
    },
    snapshot() {
      return JSON.stringify(this.payload)
    },
    dirty() {
      return this.snapshot !== this.savedSnapshot
    },
  },
  watch: {
    snapshot() {
      this.scheduleAutosave()
    },
  },
  mounted() {
    this.savedSnapshot = this.snapshot
    window.addEventListener('beforeunload', this.warnIfDirty)
    this.removeVisitListener = router.on('before', this.confirmLeaving)
    window.addEventListener('keydown', this.shortcut)
  },
  unmounted() {
    clearTimeout(this.autosaveTimer)
    window.removeEventListener('beforeunload', this.warnIfDirty)
    this.removeVisitListener()
    this.left = true
    window.removeEventListener('keydown', this.shortcut)
  },
  methods: {
    dateChanged() {
      const year = Number((this.form.date || '').substring(0, 4))
      if (year && year !== this.form.year) {
        this.form.year = year
        this.form.number = this.nextNumbers[year] || 1
      }
    },
    addAttendee() {
      const name = this.newAttendee.trim()
      if (name && !this.form.attendees.some((attendee) => attendee.name === name)) {
        this.form.attendees.push({ name, present: true })
      }
      this.newAttendee = ''
    },
    addIfMember(event) {
      // Picking a member from the list adds them straight away; anything else is added with Enter or the button.
      if (event.inputType === 'insertReplacementText' || !event.inputType) {
        if (this.members?.includes(this.newAttendee)) {
          this.addAttendee()
        }
      }
    },
    addItem() {
      const item = withUid({})
      this.form.items.push(item)
      this.$nextTick(() => document.querySelector(`#agenda-item-${item.uid} textarea`)?.focus())
    },
    removeItem(index) {
      const item = this.form.items[index]
      if (item.title || item.body) {
        if (!window.confirm(`Ta bort punkten ”${item.title || 'utan rubrik'}”?`)) {
          return
        }
      }
      this.form.items.splice(index, 1)
    },
    move(index, direction) {
      const items = this.form.items
      const [item] = items.splice(index, 1)
      items.splice(index + direction, 0, item)
    },
    moveTo(from, to) {
      const items = this.form.items
      items.splice(to, 0, ...items.splice(from, 1))
    },
    addAction() {
      this.form.actions.push(actionWithUid({}))
    },
    // Saves a while after the last change. New minutes are created this way too.
    scheduleAutosave(delay = AUTOSAVE_DELAY) {
      clearTimeout(this.autosaveTimer)
      this.autosaveTimer = setTimeout(() => this.autosave(), delay)
    },
    async autosave() {
      if (!this.dirty || this.locked || this.conflict || this.untitled) {
        return
      }
      try {
        await this.persist()
      } catch (error) {
        this.saveFailed = !this.conflict
        // Only worth trying again by itself when the server couldn't be reached or failed.
        if (!error.response || error.response.status >= 500) {
          this.scheduleAutosave(RETRY_DELAY)
        }
      }
    },
    // Sends one save at a time, so that each is made to the version the one before it resulted in.
    async persist() {
      while (this.inFlight) {
        await this.inFlight.catch(() => {})
      }
      if (this.conflict) {
        throw new Error('The minutes have been changed by someone else.')
      }
      this.inFlight = this.send()
      try {
        await this.inFlight
      } finally {
        this.inFlight = null
      }
    },
    async send() {
      const { payload, snapshot } = this
      this.saving = true
      try {
        const { data } = this.id
          ? await axios.put(`/admin/minutes/${this.id}`, { ...payload, version: this.version })
          : await axios.post('/admin/minutes', payload)
        if (!this.id) {
          this.id = data.id
          // Saving may finish after the page has been left.
          if (!this.left) {
            router.replace({
              url: `/admin/minutes/${data.id}`,
              preserveState: true,
              preserveScroll: true,
              // The history has the page as it was before it was saved, and going back to that would create a copy.
              onSuccess: () => router.clearHistory(),
            })
          }
        }
        this.version = data.version
        this.savedSnapshot = snapshot
        this.saveFailed = false
      } catch (error) {
        if (error.response?.status === 409) {
          this.conflict = error.response.data
        }
        throw error
      } finally {
        this.saving = false
      }
    },
    async save() {
      if (this.locked) {
        return true
      }
      if (this.untitled) {
        this.$toast.error('Alla punkter behöver en rubrik.')
        return false
      }

      clearTimeout(this.autosaveTimer)
      try {
        await this.persist()
        this.$toast.success('Protokollet är sparat.')
        return true
      } catch (error) {
        const errors = error.response?.data?.errors
        this.$toast.error(
          this.conflict
            ? 'Protokollet är inte sparat. Välj först vilken version som ska gälla.'
            : errors
              ? Object.values(errors)[0][0]
              : 'Det gick inte att spara. Försök igen.',
        )
        return false
      }
    },
    async saveForReview() {
      // The template for annual meetings has "…" where the decisions go.
      const unfilled = [...this.standardItems, ...this.form.items].some((item) => item.body.includes('…'))
      if (
        this.annual &&
        unfilled &&
        !window.confirm('Det finns fortfarande ”…” kvar i protokollet. Vill du skicka det ändå?')
      ) {
        return false
      }
      return this.save()
    },
    overwrite() {
      this.version = this.conflict.version
      this.conflict = null
      return this.save()
    },
    discard() {
      if (window.confirm('Släng dina ändringar och öppna den sparade versionen?')) {
        // Nothing to warn about when leaving.
        this.savedSnapshot = this.snapshot
        refresh()
      }
    },
    async saveAndPrint() {
      // Open the tab before awaiting, so popup blockers see it as a direct result of the click.
      const tab = window.open('', '_blank')
      if (this.locked || (await this.save())) {
        tab.location = `/admin/minutes/${this.id}/print`
      } else {
        tab.close()
      }
    },
    warnIfDirty(event) {
      if (this.dirty) {
        event.preventDefault()
        event.returnValue = ''
      }
    },
    // The same question for links within the app, which the browser does not ask about.
    confirmLeaving() {
      return !this.dirty || window.confirm('Du har ändringar som inte är sparade. Vill du lämna sidan ändå?')
    },
    shortcut(event) {
      if ((event.metaKey || event.ctrlKey) && event.key === 's') {
        event.preventDefault()
        this.save()
      }
    },
  },
}
</script>

<style scoped>
@reference '../../../css/main.css';

.card {
  @apply border-b border-slate-100 py-4;
}
summary {
  @apply flex items-center gap-3 cursor-pointer text-sm font-semibold text-slate-700 hover:text-gkk;
}
summary::before {
  content: '';
  @apply size-2 rotate-45 border-t border-r border-slate-400 transition-transform;
}
details[open] summary {
  @apply mb-4;
}
details[open] summary::before {
  @apply rotate-135;
}
.item-title {
  field-sizing: content;
  @apply min-w-0 flex-1 resize-none border-0 bg-transparent p-0 py-1 text-lg font-semibold leading-7 text-slate-900 focus:ring-0 focus:shadow-[0_1px_0_var(--color-gkk)];
}
.label {
  @apply block text-xs font-medium text-gray-600 mb-1;
}
.field {
  @apply block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-xs hover:border-gray-400 focus:border-gkk focus:ring-1 focus:ring-gkk focus:outline-hidden;
}
</style>
<style>
#app > div:has(.minutes-focus) > div:first-child {
  display: none;
}
#app > div:has(.minutes-focus),
#app > div:has(.minutes-focus) > main,
#app main > div:has(.minutes-focus) {
  margin: 0;
}
.minutes-focus {
  padding-top: 1.5rem;
}
</style>

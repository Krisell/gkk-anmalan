<template>
  <div class="container mx-auto max-w-3xl px-4 sm:px-0" :class="{ 'xl:max-w-5xl xl:px-4': showAgenda }">
    <Breadcrumbs class="mb-6" :title="heading">
      <div class="flex gap-2 ml-auto">
        <Button v-if="id && !annual" type="secondary" @click="location(`/admin/minutes/new?copy=${id}`)">
          <i class="fa fa-files-o mr-2"></i>Kopiera
        </Button>
        <Button v-if="id" type="secondary" @click="saveAndPrint"><i class="fa fa-print mr-2"></i>Skriv ut / PDF</Button>
        <Button v-if="!locked" @click="save"><i class="fa fa-floppy-o mr-2"></i>Spara</Button>
      </div>
    </Breadcrumbs>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
      <ToggleButton v-model="showAgenda">
        <span class="ml-3 text-sm font-medium text-gray-700">Visa dagordningen</span>
      </ToggleButton>
      <p
        v-if="!locked"
        role="status"
        class="text-sm"
        :class="saveFailed ? 'font-medium text-red-700' : 'text-gray-500'"
      >
        {{ saveStatus }}
      </p>
    </div>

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

    <div class="xl:flex xl:items-start xl:gap-6">
      <MinutesAgenda v-if="showAgenda" :items="agenda" :disabled="locked" @move="moveTo" />

      <div class="min-w-0 flex-1">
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

        <p
          v-if="copiedFrom && !id"
          class="mb-4 rounded-md bg-blue-50 px-4 py-2 text-sm text-blue-800 ring-1 ring-blue-200"
        >
          <i class="fa fa-files-o mr-2"></i>Kopia av {{ copiedFrom }}. Datum, nummer och plats följer på senaste mötet.
        </p>

        <!-- Approved minutes are locked, so what the adjuster approved is what gets published. -->
        <fieldset :disabled="locked" class="min-w-0">
          <section class="card">
            <h2 class="card-title">Mötet</h2>
            <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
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
            <p v-if="!annual" class="text-xs text-gray-500 mt-2">
              {{ form.meeting_type }} {{ form.number }}, verksamhetsåret {{ form.year }}
            </p>
          </section>

          <section class="card">
            <h2 class="card-title">Deltagare</h2>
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
                    ? 'bg-green-50 text-green-800 ring-green-300'
                    : 'bg-gray-100 text-gray-500 ring-gray-300 line-through'
                "
              >
                <button class="pl-3 pr-1 py-1 cursor-pointer" @click="attendee.present = !attendee.present">
                  <i class="fa mr-1" :class="attendee.present ? 'fa-check' : 'fa-times'"></i>{{ attendee.name }}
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
                class="field flex-1"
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
          </section>

          <section v-if="!annual" class="card">
            <h2 class="card-title">Åtgärdslista</h2>
            <MinutesActions v-model:actions="form.actions" :names="presentNames" @add="addAction" />
          </section>

          <section class="card">
            <h2 class="card-title">Dagordning</h2>

            <ol class="space-y-1 mb-4 text-sm text-gray-500">
              <li
                v-for="(item, index) in standardItems"
                :id="`agenda-standard-${index}`"
                :key="item.title"
                class="flex scroll-mt-24 gap-2"
              >
                <span class="w-6 shrink-0 font-semibold">{{ index + 1 }}.</span>
                <span
                  ><span class="font-semibold">{{ item.title }}</span> — {{ item.body }}</span
                >
              </li>
            </ol>

            <div
              v-for="(item, index) in form.items"
              :id="`agenda-item-${item.uid}`"
              :key="item.uid"
              class="scroll-mt-20 border-t border-gray-200 py-4"
            >
              <div class="flex items-center gap-2 mb-2">
                <span class="w-6 shrink-0 font-semibold text-gkk">{{ standardItems.length + index + 1 }}.</span>
                <input v-model="item.title" class="field flex-1 font-semibold" placeholder="Rubrik" />
                <button class="icon-button" :disabled="index === 0" aria-label="Flytta upp" @click="move(index, -1)">
                  <i class="fa fa-arrow-up"></i>
                </button>
                <button
                  class="icon-button"
                  :disabled="index === form.items.length - 1"
                  aria-label="Flytta ned"
                  @click="move(index, 1)"
                >
                  <i class="fa fa-arrow-down"></i>
                </button>
                <button class="icon-button" aria-label="Ta bort punkt" @click="removeItem(index)">
                  <i class="fa fa-trash-o"></i>
                </button>
              </div>
              <RichTextEditor
                :editable="!locked"
                v-model="item.body"
                :jwt="jwt"
                placeholder="Vad som sades och beslutades …"
              />
            </div>

            <div class="flex justify-end border-t border-gray-200 py-3">
              <Button type="secondary" @click="addItem"><i class="fa fa-plus mr-2"></i>Lägg till punkt</Button>
            </div>

            <div v-if="!annual" id="agenda-other" class="scroll-mt-20 border-t border-gray-200 py-4">
              <div class="flex items-center gap-2 mb-2">
                <span class="w-6 shrink-0 font-semibold text-gkk"
                  >{{ standardItems.length + form.items.length + 1 }}.</span
                >
                <span class="font-semibold">Övrigt</span>
              </div>
              <RichTextEditor
                :editable="!locked"
                v-model="form.other_business"
                :jwt="jwt"
                placeholder="Lämna tomt för ”Inga övriga frågor.”"
              />
            </div>

            <div v-if="!annual" id="agenda-next-meeting" class="scroll-mt-20 border-t border-gray-200 pt-4">
              <div class="flex items-center gap-2 mb-2">
                <span class="w-6 shrink-0 font-semibold text-gkk"
                  >{{ standardItems.length + form.items.length + 2 }}.</span
                >
                <span class="font-semibold">Nästa möte</span>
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

        <div class="flex justify-end gap-2 mb-12">
          <Button v-if="id" type="secondary" @click="saveAndPrint"
            ><i class="fa fa-print mr-2"></i>Skriv ut / PDF</Button
          >
          <Button v-if="!locked" @click="save"><i class="fa fa-floppy-o mr-2"></i>Spara</Button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios'
import Breadcrumbs from '../ui/Breadcrumbs.vue'
import Button from '../ui/Button.vue'
import RichTextEditor from '../ui/RichTextEditor.vue'
import ToggleButton from '../ui/ToggleButton.vue'
import MinutesActions from './MinutesActions.vue'
import MinutesAgenda from './MinutesAgenda.vue'
import MinutesWorkflow from './MinutesWorkflow.vue'
import { remembered } from '../../modules/remembered.js'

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
  components: { Breadcrumbs, Button, MinutesActions, MinutesAgenda, MinutesWorkflow, RichTextEditor, ToggleButton },
  props: ['minutes', 'workflow', 'folders', 'nextNumbers', 'members', 'copiedFrom', 'jwt'],
  setup() {
    // Shown from the start where it fits beside the form (Tailwind's xl).
    return { showAgenda: remembered('minutes-agenda', window.matchMedia('(min-width: 1280px)').matches) }
  },
  data() {
    const minutes = this.minutes
    return {
      id: minutes.id || null,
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
    window.addEventListener('keydown', this.shortcut)
  },
  unmounted() {
    clearTimeout(this.autosaveTimer)
    window.removeEventListener('beforeunload', this.warnIfDirty)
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
      this.form.items.push(withUid({}))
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
          window.history.replaceState(null, '', `/admin/minutes/${data.id}`)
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
        window.location.reload()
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
  @apply bg-white rounded-lg shadow-sm ring-1 ring-gray-900/5 p-4 sm:p-6 mb-6;
}
.card-title {
  @apply text-lg font-semibold text-gkk mb-3;
}
.label {
  @apply block text-xs font-medium text-gray-600 mb-1;
}
.field {
  @apply block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-xs hover:border-gray-400 focus:border-gkk focus:ring-1 focus:ring-gkk focus:outline-hidden;
}
.icon-button {
  @apply w-8 h-8 rounded-md text-gray-500 hover:bg-gray-100 hover:text-gkk cursor-pointer disabled:opacity-30 disabled:cursor-default;
}
</style>

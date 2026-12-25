<template>
  <div class="container mx-auto px-4 sm:px-6">
    <Breadcrumbs
      class="mb-6"
      :items="[{ name: 'Admin - Tävlingsanmälan', href: '/admin/competitions' }]"
      :title="competition.name"
    >
      <button
        type="button"
        class="text-lg text-gray-400 hover:text-gkk transition-colors"
        aria-label="Kopiera epostadresserna för alla anmälda"
        v-tooltip="'Kopiera epostadresserna för alla anmälda'"
        @click="copyEmails"
      >
        <i class="fa fa-clipboard" aria-hidden="true"></i>
      </button>
      <Link
        :href="`/admin/competitions/${competition.id}/email`"
        class="text-lg text-gray-400 hover:text-gkk transition-colors"
        aria-label="Skicka mail till medlemmar"
        v-tooltip="'Skicka mail till medlemmar'"
      >
        <i class="fa fa-envelope-o" aria-hidden="true"></i>
      </Link>
    </Breadcrumbs>
    <div class="rounded-lg border border-gray-200 bg-white shadow-sm mb-6">
      <div class="px-4 py-5 sm:p-6">
        <div>
          <label for="location" class="block text-sm leading-5 font-medium text-gray-700">Filtrering</label>
          <select
            v-model="showFilter"
            class="mt-1 form-select block w-full pl-3 pr-10 py-2 text-base leading-6 border-gray-300 focus:outline-hidden focus:border-gkk focus:ring-gkk sm:text-sm sm:leading-5 rounded-sm border"
          >
            <option value="all">Visa alla</option>
            <option value="1">Visa endast de som tackat ja ({{ countYes }} st)</option>
            <option value="0">Visa endast de som tackat nej ({{ countNo }} st)</option>
          </select>
        </div>
      </div>
    </div>
    <div class="flex flex-col">
      <div>
        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
          <table data-testid="competition-table" class="min-w-full">
            <thead>
              <tr>
                <th
                  class="w-2 px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                ></th>
                <th
                  @click="sortBy('first_name')"
                  class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                >
                  Anmäld
                </th>
                <th
                  class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                >
                  Vill tävla
                </th>
                <th
                  @click="sortBy('gender')"
                  class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                >
                  Kön
                </th>
                <th
                  @click="sortBy('events')"
                  class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                >
                  Gren
                </th>
                <th
                  @click="sortBy('weight_class')"
                  class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                >
                  Viktklass
                </th>
                <th
                  class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                >
                  Kommentar
                </th>
              </tr>
            </thead>
            <tbody class="bg-white">
              <tr
                v-for="registration in sortedRegistrations"
                :key="registration.id"
                :data-testid="`registration-${registration.id}`"
              >
                <td class="text-center">
                  <i @click="editRegistration(registration)" class="fa fa-pencil cursor-pointer"></i>
                </td>

                <td class="px-2 py-2 whitespace-no-wrap border-b border-gray-200">
                  <div class="flex items-center">
                    <div class="ml-4">
                      <div class="text-sm leading-5 font-medium text-gray-900">
                        {{ registration.user.first_name }} {{ registration.user.last_name }}
                        <span
                          v-if="ageCategoryOf(registration)"
                          class="ml-1 px-2 rounded-full text-xs font-semibold bg-blue-100 text-blue-800"
                          :title="`Född ${registration.user.birth_year}, kan tävla som ${ageCategoryOf(registration).label}`"
                        >
                          {{ ageCategoryOf(registration).short }}
                        </span>
                      </div>
                      <div
                        v-for="warning in ageWarnings(registration)"
                        :key="warning"
                        class="text-xs leading-5 text-red-700"
                      >
                        <i class="fa fa-exclamation-triangle"></i> {{ warning }}
                      </div>
                    </div>
                  </div>
                </td>

                <td class="px-6 py-2 whitespace-no-wrap border-b border-gray-200">
                  <div class="flex items-center">
                    <div class="ml-4">
                      <div class="text-sm leading-5 text-gray-500">{{ registration.status == 1 ? 'Ja' : 'Nej' }}</div>
                      <div class="text-xs leading-5 text-gray-500 whitespace-nowrap">
                        {{ dateString(registration.created_at) }}
                      </div>
                    </div>
                  </div>
                </td>

                <td class="px-6 py-2 whitespace-no-wrap border-b border-gray-200">
                  <div class="text-sm leading-5 text-gray-500">{{ registration.gender }}</div>
                </td>

                <td class="px-6 py-2 whitespace-no-wrap border-b border-gray-200">
                  <div class="text-sm leading-5 text-gray-500">{{ eventsString(registration.events) }}</div>
                </td>

                <td class="px-6 py-2 whitespace-no-wrap border-b border-gray-200">
                  <div class="text-sm leading-5 text-gray-500">
                    {{ registration.status == 1 ? weightClassString(registration.weight_class) : '' }}
                  </div>
                </td>

                <td class="px-6 py-2 whitespace-no-wrap border-b border-gray-200">
                  <div class="text-sm leading-5 text-gray-500">{{ registration.comment }}</div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="mb-2 mt-6 flex justify-center">
      <Button @click="addUser">Lägg till tävlande</Button>
    </div>

    <div class="text-center mt-4" v-tooltip="'Hämta Excel-fil'">
      <svg
        role="button"
        tabindex="0"
        aria-label="Hämta Excel-fil"
        @click="excel"
        @keydown.enter="excel"
        class="mx-auto cursor-pointer"
        xmlns="http://www.w3.org/2000/svg"
        x="0px"
        y="0px"
        width="60"
        height="60"
        viewBox="0 0 100 100"
        style="fill: #000000"
      >
        <path
          fill="#a0d2a1"
          d="M69.307,81.575h-39c-6.6,0-12-5.4-12-12v-39c0-6.6,5.4-12,12-12h39c6.6,0,12,5.4,12,12v39C81.307,76.175,75.907,81.575,69.307,81.575z"
        ></path>
        <path
          fill="#1f212b"
          d="M69.307,82.575h-39c-7.18,0-13-5.82-13-13v-39c0-7.18,5.82-13,13-13h39c7.18,0,13,5.82,13,13v39C82.307,76.755,76.487,82.575,69.307,82.575z M19.307,30.575v39c0,6.075,4.925,11,11,11h39c6.075,0,11-4.925,11-11v-39c0-6.075-4.925-11-11-11h-39C24.232,19.575,19.307,24.5,19.307,30.575z"
        ></path>
        <path
          fill="#fdfcee"
          d="M67.186,76.575H33.428c-5.566,0-10.121-4.554-10.121-10.121V32.696c0-5.566,4.554-10.121,10.121-10.121h33.759c5.566,0,10.121,4.554,10.121,10.121v33.759C77.307,72.02,72.753,76.575,67.186,76.575z"
        ></path>
        <path
          fill="#1f212b"
          d="M66.47 77.575H33.144c-5.985 0-10.837-4.852-10.837-10.837V33.413c0-5.986 4.852-10.838 10.838-10.838h33.662c.276 0 .5.224.5.5s-.224.5-.5.5H33.144c-5.433 0-9.837 4.404-9.837 9.837v33.326c0 5.433 4.404 9.837 9.837 9.837H66.47c5.433 0 9.837-4.404 9.837-9.837V48.075c0-.276.224-.5.5-.5s.5.224.5.5v18.663C77.307 72.723 72.455 77.575 66.47 77.575zM76.807 45.5c-.276 0-.5-.224-.5-.5v-4c0-.276.224-.5.5-.5s.5.224.5.5v4C77.307 45.276 77.083 45.5 76.807 45.5zM76.807 39.5c-.276 0-.5-.224-.5-.5v-2c0-.276.224-.5.5-.5s.5.224.5.5v2C77.307 39.276 77.083 39.5 76.807 39.5z"
        ></path>
        <path
          fill="#a0d2a1"
          d="M62.929 61.878L55.331 61.878 50.148 54.548 44.702 61.878 37.071 61.878 46.539 49.971 38.894 39.558 46.602 39.558 50.183 45.22 53.998 39.558 61.842 39.558 53.827 49.971 62.929 61.878"
        ></path>
        <path
          fill="#1f212b"
          d="M62.929,62.379h-7.598c-0.162,0-0.314-0.079-0.408-0.211l-4.785-6.769l-5.035,6.777c-0.094,0.127-0.243,0.202-0.401,0.202h-7.631c-0.192,0-0.367-0.11-0.45-0.283s-0.061-0.378,0.059-0.528l9.23-11.607l-7.418-10.106c-0.112-0.152-0.128-0.354-0.043-0.521c0.085-0.168,0.258-0.274,0.446-0.274h7.708c0.171,0,0.331,0.088,0.422,0.232l3.172,5.017l3.388-5.028c0.093-0.138,0.248-0.221,0.415-0.221h7.843c0.19,0,0.364,0.108,0.449,0.279c0.084,0.171,0.063,0.375-0.052,0.525l-7.781,10.11l8.869,11.603c0.115,0.151,0.135,0.354,0.051,0.525C63.293,62.27,63.12,62.379,62.929,62.379z M55.59,61.379h6.328L53.43,50.275c-0.137-0.18-0.137-0.43,0.001-0.608l7.395-9.609h-6.562L50.597,45.5c-0.094,0.141-0.252,0.235-0.422,0.221c-0.169-0.003-0.325-0.09-0.415-0.232l-3.434-5.431h-6.445l7.06,9.618c0.134,0.182,0.129,0.431-0.011,0.607l-8.823,11.096h6.344l5.296-7.129c0.095-0.129,0.246-0.204,0.407-0.202c0.16,0.002,0.31,0.08,0.402,0.211L55.59,61.379z"
        ></path>
      </svg>
    </div>

    <div class="w-full text-center mt-4">
      <Button @click="powerliftingLive" type="secondary" class="mx-auto">
        <div class="w-full text-center">Exportera lyftare till Powerlifting Live</div>
      </Button>
    </div>

    <LinkButton to="/admin/competitions" text="Tillbaka till alla tävlingar" />

    <Modal ref="editRegistrationModal" title="Redigera anmälan">
      <div class="flex items-center">
        <div class="w-full text-center mt-2">
          <div class="text-sm leading-5 font-medium text-gray-900">
            {{ registrationToEdit.user.first_name }} {{ registrationToEdit.user.last_name }}
          </div>
          <div class="text-sm leading-5 text-gray-500 whitespace-nowrap">
            {{ dateString(registrationToEdit.created_at) }}
          </div>
        </div>
      </div>
      <div>
        <!-- Events -->
        <label for="location" class="block text-sm leading-5 font-medium text-gray-700">Gren</label>
        <div class="mt-4">
          <div v-if="hasEvent('ksl')" class="flex mb-2 items-center">
            <ToggleButton v-model="registrationToEdit.events.ksl" />
            <div class="ml-2 text-sm text-gray-700">Klassisk Styrkelyft</div>
          </div>

          <div v-if="hasEvent('kbp')" class="flex mb-2 items-center">
            <ToggleButton v-model="registrationToEdit.events.kbp" />
            <div class="ml-2 text-sm text-gray-700">Klassisk Bänkpress</div>
          </div>

          <div v-if="hasEvent('sl')" class="flex mb-2 items-center">
            <ToggleButton v-model="registrationToEdit.events.sl" />
            <div class="ml-2 text-sm text-gray-700">Styrkelyft (utrustat)</div>
          </div>

          <div v-if="hasEvent('bp')" class="flex mb-2 items-center">
            <ToggleButton v-model="registrationToEdit.events.bp" />
            <div class="ml-2 text-sm text-gray-700">Bänkpress (utrustat)</div>
          </div>
        </div>

        <label for="weight-class" class="block text-sm leading-5 font-medium text-gray-700">Viktklass</label>
        <select
          v-model="registrationToEdit.weight_class"
          id="weight-class"
          class="mt-1 mb-4 form-select block w-full pl-3 pr-10 py-2 text-base leading-6 border-gray-300 focus:outline-hidden focus:border-gkk focus:ring-gkk sm:text-sm sm:leading-5 border rounded-sm"
        >
          <option v-for="weightClass in weightClassOptions" :key="weightClass" :value="weightClass">
            {{ weightClassString(weightClass) }}
          </option>
        </select>

        <label for="location" class="block text-sm leading-5 font-medium text-gray-700">Anmäld</label>
        <select
          v-model="registrationToEdit.status"
          id="location"
          class="mt-1 form-select block w-full pl-3 pr-10 py-2 text-base leading-6 border-gray-300 focus:outline-hidden focus:border-gkk focus:ring-gkk sm:text-sm sm:leading-5 border rounded-sm"
        >
          <option value="1">Ja</option>
          <option value="0">Nej</option>
        </select>
      </div>
      <div class="mt-2">
        <textarea
          v-model="registrationToEdit.comment"
          rows="5"
          placeholder="Ev. ytterligare info"
          class="form-textarea block w-full transition duration-150 ease-in-out sm:text-sm sm:leading-5 rounded-sm border p-2"
        ></textarea>
      </div>

      <template #footer="{ close }">
        <div class="flex gap-2 items-center justify-center mt-4">
          <Button @click="close" type="secondary">Stäng</Button>
          <Button @click="confirmEditRegistration">Uppdatera</Button>
        </div>
      </template>
    </Modal>

    <Modal ref="addUserModal" title="Lägg till tävlande">
      <div>
        <label for="user" class="block text-sm leading-5 font-medium text-gray-700">Välj tävlande</label>
        <select
          v-model="userToAdd"
          id="user"
          class="mt-1 form-select block w-full pl-3 pr-10 py-2 text-base leading-6 border-gray-300 focus:outline-hidden focus:border-gkk focus:ring-gkk sm:text-sm sm:leading-5 border rounded-sm"
        >
          <option value="">Välj tävlande</option>
          <option v-for="lifter in remainingUsers" :key="lifter.key" :value="lifter.id">
            {{ lifter.first_name }} {{ lifter.last_name }}
          </option>
        </select>
      </div>
      <div class="mt-4">
        <label for="events" class="block text-sm leading-5 font-medium text-gray-700">Gren</label>
        <div v-if="hasEvent('ksl')" class="flex mb-2 items-center">
          <ToggleButton v-model="newUserEvents.ksl" />
          <div class="ml-2 text-sm text-gray-700">Klassisk Styrkelyft</div>
        </div>
        <div v-if="hasEvent('kbp')" class="flex mb-2 items-center">
          <ToggleButton v-model="newUserEvents.kbp" />
          <div class="ml-2 text-sm text-gray-700">Klassisk Bänkpress</div>
        </div>
        <div v-if="hasEvent('sl')" class="flex mb-2 items-center">
          <ToggleButton v-model="newUserEvents.sl" />
          <div class="ml-2 text-sm text-gray-700">Styrkelyft (utrustat)</div>
        </div>
        <div v-if="hasEvent('bp')" class="flex mb-2 items-center">
          <ToggleButton v-model="newUserEvents.bp" />
          <div class="ml-2 text-sm text-gray-700">Bänkpress (utrustat)</div>
        </div>
      </div>
      <template #footer="{ close }">
        <div class="flex gap-2 items-center justify-center mt-4">
          <Button @click="close" type="secondary">Stäng</Button>
          <Button @click="confirmAddUser">Lägg till</Button>
        </div>
      </template>
    </Modal>
  </div>
</template>

<script>
import { Link, router } from '@inertiajs/vue3'
import { REFRESH_AFTER_SAVE } from '@/modules/refresh.js'
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import LinkButton from '@/components/ui/LinkButton.vue'
import Modal from '@/components/ui/Modal.vue'
import Button from '@/components/ui/Button.vue'
import PowerliftingLive from '@/modules/PowerliftingLive.js'
import ToggleButton from '@/components/ui/ToggleButton.vue'
import { formatWeightClass } from '@/live/format.js'
import { ageCategory, ageCategoryWarnings } from '@/utils/ageCategories.js'

// Same options as the member signup form in Competition.vue.
const MALE_WEIGHT_CLASSES = ['¯\\_(ツ)_/¯', '53', '59', '66', '74', '83', '93', '105', '120', '120+']
const FEMALE_WEIGHT_CLASSES = ['¯\\_(ツ)_/¯', '43', '47', '52', '57', '63', '69', '76', '84', '84+']

export default {
  components: { Link, Breadcrumbs, Button, Modal, LinkButton, ToggleButton },
  props: ['competition', 'remainingUsers'],
  data() {
    return {
      registrationToEdit: null,
      showFilter: '1',
      sortKey: '',
      sortOrder: 1,
      userToAdd: '',
      newUserEvents: {
        ksl: false,
        kbp: false,
        sl: false,
        bp: false,
      },
    }
  },
  computed: {
    sortedRegistrations() {
      const lifters = this.filteredRegistrations.map((registration) => {
        return {
          ...registration,
          first_name: registration.user.first_name,
          last_name: registration.user.last_name,
        }
      })

      return lifters.sort((a, b) => {
        if (!a[this.sortKey] || !b[this.sortKey]) {
          return 0
        }

        return (
          this.sortOrder * String(a[this.sortKey]).localeCompare(String(b[this.sortKey]), undefined, { numeric: true })
        )
      })
    },
    filteredRegistrations() {
      if (this.showFilter === 'all') {
        return this.competition.registrations
      }

      return this.competition.registrations.filter((registration) => registration.status == this.showFilter)
    },
    weightClassOptions() {
      const classes = this.registrationToEdit.gender === 'Kvinnor' ? FEMALE_WEIGHT_CLASSES : MALE_WEIGHT_CLASSES
      const current = this.registrationToEdit.weight_class
      // Keep a stored value that isn't in the list (e.g. from the other gender) selectable.
      return current && !classes.includes(current) ? [current, ...classes] : classes
    },
    countYes() {
      return this.competition.registrations.filter((registration) => registration.status == 1).length
    },
    countNo() {
      return this.competition.registrations.filter((registration) => registration.status == 0).length
    },
  },
  methods: {
    async addUser() {
      this.$refs.addUserModal.show()
    },
    confirmAddUser() {
      router.post(
        `/admin/competitions/${this.competition.id}/registrations`,
        { user_id: this.userToAdd, events: JSON.stringify(this.newUserEvents) },
        REFRESH_AFTER_SAVE,
      )
    },
    dateString(date) {
      return date.substr(0, 10)
    },
    eventsString(events) {
      return Object.entries(JSON.parse(events))
        .filter(([event, status]) => status)
        .map(([event]) => event.toUpperCase())
        .join(', ')
    },
    weightClassString(weightClass) {
      // Only numeric classes get a sign and unit; the "don't know" option is shown as is.
      return /^\d/.test(weightClass ?? '') ? formatWeightClass(weightClass) : weightClass
    },
    competitionYear() {
      return Number((this.competition.date ?? '').slice(0, 4)) || new Date().getFullYear()
    },
    ageCategoryOf(registration) {
      return ageCategory(registration.user.birth_year, this.competitionYear())
    },
    ageWarnings(registration) {
      if (registration.status != 1) {
        return []
      }

      return ageCategoryWarnings({
        birthYear: registration.user.birth_year,
        year: this.competitionYear(),
        comment: registration.comment,
      })
    },
    hasEvent(event) {
      return JSON.parse(this.competition.events)[event]
    },
    sortBy(key) {
      if (this.sortKey === key) {
        this.sortOrder *= -1
      }

      this.sortKey = key
    },
    editRegistration(registration) {
      this.registrationToEdit = JSON.parse(JSON.stringify(registration))
      this.registrationToEdit.events = JSON.parse(this.registrationToEdit.events)
      this.$refs.editRegistrationModal.show()
    },
    confirmEditRegistration() {
      router.post(
        `/competitions/${this.competition.id}/registrations/${this.registrationToEdit.id}`,
        this.registrationToEdit,
        REFRESH_AFTER_SAVE,
      )
    },
    powerliftingLive() {
      PowerliftingLive.download(this.competition.registrations)
    },
    excel() {
      import(/* webpackChunkName: "zipcelx" */ 'zipcelx').then(({ default: zipcelx }) => {
        zipcelx({
          filename: 'gkk',
          sheet: {
            data: [
              [{ value: this.competition.name, type: 'string' }],
              [], // Empty row
              [
                { value: 'Namn', type: 'string' },
                { value: 'Datum', type: 'string' },
                { value: 'Vill tävla', type: 'string' },
                { value: 'Kön', type: 'string' },
                { value: 'Gren', type: 'string' },
                { value: 'Viktklass', type: 'string' },
                { value: 'Kommentar', type: 'string' },
              ],
              ...this.filteredRegistrations.map((registration) => {
                return [
                  { value: `${registration.user.first_name} ${registration.user.last_name}`, type: 'string' },
                  { value: this.dateString(registration.created_at), type: 'string' },
                  { value: registration.status == 1 ? 'Ja' : 'Nej', type: 'string' },
                  { value: registration.gender, type: 'string' },
                  { value: this.eventsString(registration.events), type: 'string' },
                  { value: this.weightClassString(registration.weight_class), type: 'string' },
                  { value: registration.comment, type: 'string' },
                ]
              }),
            ],
          },
        })
      })
    },
    copyEmails() {
      navigator.clipboard.writeText(
        this.filteredRegistrations
          .map((registration) => registration.user.email)
          .sort((a, b) => a.localeCompare(b))
          .join('; '),
      )
    },
  },
}
</script>

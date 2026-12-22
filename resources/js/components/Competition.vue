<template>
  <div class="max-w-6xl mx-auto px-4 pt-6">
    <div class="flex items-start justify-between gap-4 flex-wrap mb-6">
      <Breadcrumbs :items="[{ name: 'Tävlingsanmälan', href: '/competitions' }]" :title="competition.name" />
      <AdministrateButton v-if="isAdmin" :path="`/admin/competitions/${competition.id}`" />
    </div>

    <div class="max-w-lg mx-auto">
      <div class="bg-white rounded-xl border border-gray-100 shadow-xs mb-6 p-4 flex items-stretch gap-4">
        <DateBlock :date="competition.date" :end-date="competition.end_date" />
        <div class="flex-1 min-w-0 flex flex-col justify-center gap-1.5">
          <h3 class="text-base font-semibold text-gkk">{{ competition.name }}</h3>
          <div class="flex items-center gap-1.5 text-sm text-gray-600">
            <i class="fa fa-calendar-o text-gray-400"></i>
            <span>{{ plainDateString }}</span>
          </div>
          <div v-if="competition.description" class="flex items-start gap-1.5 text-sm text-gray-600">
            <i class="fa fa-users text-gray-400 mt-1"></i>
            <span class="whitespace-pre-wrap">{{ competition.description }}</span>
          </div>
          <div v-if="competition.pdf_url || competition.link_url" class="flex flex-wrap gap-2 mt-1">
            <a
              v-if="competition.pdf_url"
              :href="competition.pdf_url"
              target="_blank"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-gray-200 text-xs font-medium text-gray-700 bg-white hover:bg-gray-50"
            >
              <i class="fa fa-file-pdf-o text-red-500"></i>
              <span>PDF-inbjudan</span>
            </a>
            <a
              v-if="competition.link_url"
              :href="competition.link_url"
              target="_blank"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-gray-200 text-xs font-medium text-gray-700 bg-white hover:bg-gray-50"
            >
              <i class="fa fa-external-link text-gkk"></i>
              <span>Länk till tävling</span>
            </a>
          </div>
        </div>
      </div>

      <div v-if="passedLastRegistration" class="mt-2">
        <div v-if="!this.registration">
          <h3 class="text-amber-700 text-base font-medium text-center">Sista anmälningsdatum har passerat</h3>
        </div>

        <div v-if="this.registration && this.registration.status == 0">
          <h3 class="text-amber-700 text-base font-medium text-center">
            Sista anmälningsdatum har passerat, och du har anmält att du inte vill/kan delta.
          </h3>
        </div>

        <div v-if="this.registration && this.registration.status == 1">
          <h3 class="text-green-700 text-base font-medium text-center">
            Sista anmälningsdatum har passerat, och du är anmäld.
          </h3>
          <h3 class="text-gkk text-base text-center">{{ gender }}, {{ weightClass[gender] }} kg</h3>
          <h3 class="text-gkk text-base text-center">{{ eventsString }}</h3>
          <h3 class="text-gkk text-base text-center">{{ comment }}</h3>
        </div>
      </div>
      <div v-else>
        <form class="rounded-xl border border-gray-100 bg-white p-4 shadow-xs sm:p-6">
          <div>
            <div class="flex items-center">
              <input
                id="gender-women"
                value="Kvinnor"
                v-model="gender"
                type="radio"
                class="form-radio h-5 w-5 text-gkk focus:ring-gkk transition duration-150 ease-in-out"
              />
              <label for="gender-women" class="cursor-pointer pl-3">
                <span class="block text-sm leading-5 font-medium text-gray-700">Damer</span>
              </label>
            </div>
            <div class="mt-4 flex items-center">
              <input
                id="gender-men"
                value="Män"
                v-model="gender"
                type="radio"
                class="form-radio h-5 w-5 text-gkk focus:ring-gkk transition duration-150 ease-in-out"
              />
              <label for="gender-men" class="cursor-pointer pl-3">
                <span class="block text-sm leading-5 font-medium text-gray-700">Herrar</span>
              </label>
            </div>
          </div>

          <div class="flex mb-2 mt-6">
            <svg
              v-tooltip="
                'Mästerskap har i regel klassfast anmälan, medan serie-tävlingar inte har viktklasser. Gruppindelningen görs ofta baserat på viktklass, så välj gärna en uppskattning, men det är också helt OK att välja ¯\\_(ツ)_/¯'
              "
              class="w-5 h-5 text-gray-400"
              fill="none"
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <h4 class="ml-2 text-sm font-medium text-gray-700">Viktklass (kg)</h4>
          </div>
          <h4 class="text-sm text-gray-500">
            Vid mästerskap krävs anmälan till viktklass, men inte vid seritävling. Se infosymbolen ovan.
          </h4>

          <select
            v-model="weightClass['Män']"
            v-show="gender === 'Män'"
            class="mt-1 block form-select w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-xs focus:outline-hidden focus:border-gkk focus:ring-gkk transition duration-150 ease-in-out sm:text-sm sm:leading-5"
          >
            <option>¯\_(ツ)_/¯</option>
            <option>53</option>
            <option>59</option>
            <option>66</option>
            <option>74</option>
            <option>83</option>
            <option>93</option>
            <option>105</option>
            <option>120</option>
            <option>120+</option>
          </select>

          <select
            v-model="weightClass['Kvinnor']"
            v-show="gender === 'Kvinnor'"
            class="mt-1 block form-select w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-xs focus:outline-hidden focus:border-gkk focus:ring-gkk transition duration-150 ease-in-out sm:text-sm sm:leading-5"
          >
            <option>¯\_(ツ)_/¯</option>
            <option>43</option>
            <option>47</option>
            <option>52</option>
            <option>57</option>
            <option>63</option>
            <option>69</option>
            <option>76</option>
            <option>84</option>
            <option>84+</option>
          </select>

          <div class="mt-4">
            <div v-if="hasEvent('ksl')" class="flex mb-2 items-center">
              <ToggleButton v-model="events.ksl" />
              <div class="ml-2 text-sm font-medium text-gray-700">Klassisk Styrkelyft</div>
            </div>

            <div v-if="hasEvent('kbp')" class="flex mb-2 items-center">
              <ToggleButton v-model="events.kbp" />
              <div class="ml-2 text-sm font-medium text-gray-700">Klassisk Bänkpress</div>
            </div>

            <div v-if="hasEvent('sl')" class="flex mb-2 items-center">
              <ToggleButton v-model="events.sl" />
              <div class="ml-2 text-sm font-medium text-gray-700">Styrkelyft (utrustat)</div>
            </div>

            <div v-if="hasEvent('bp')" class="flex mb-2 items-center">
              <ToggleButton v-model="events.bp" />
              <div class="ml-2 text-sm font-medium text-gray-700">Bänkpress (utrustat)</div>
            </div>
          </div>

          <div class="mt-2">
            <textarea
              v-model="comment"
              rows="5"
              placeholder="Ev. kommentar/ytterligare info."
              class="form-textarea block w-full transition duration-150 ease-in-out focus:border-gkk focus:ring-gkk sm:text-sm sm:leading-5 p-2 border border-gray-300 rounded-md"
            ></textarea>
          </div>
          <div class="mt-4 flex flex-col justify-center items-center">
            <Button v-if="registration && wantsToCompete" style="margin-bottom: 10px" @click.prevent="register(true)"
              ><i class="fa fa-check-circle-o" style="margin-right: 10px"></i>Ja, jag vill tävla</Button
            >
            <Button
              type="secondary"
              v-if="!registration || !wantsToCompete"
              style="margin-bottom: 10px"
              @click.prevent="register(true)"
              >Ja, jag vill tävla</Button
            >

            <Modal ref="registrationInformationModal" wide :title="`Information om avgifter och funktionärskrav`">
              <template #footer="{ close }">
                <div class="flex gap-2 items-center justify-center mt-4">
                  <Button @click="close">Ok</Button>
                </div>
              </template>
            </Modal>

            <Message v-if="wantsToCompete" info class="mt-2 mb-4">
              <h3 class="text-base font-semibold">Information om tävlingsavgifter</h3>
              <p class="mt-2">
                Medlem betalar aldrig tävlingsavgifter direkt till arrangör utan alltid via GKK. Till vissa större
                tävlingar beslutar GKK att bekosta avgiften för sina medlemmar. Sådana beslut tas per tävling och i
                relation till aktuellt budgetutrymme, så enskild medlem ska vara beredd att bekosta samtliga
                tävlingsstarter.
              </p>
              <p class="mt-2">
                Vid utebliven start från tävling ska medlem betala in anmälningskostnaden till GKK, även i de fall GKK
                beslutat att föreningen står för avgiften. Giltigt undantag från denna regel är t.ex akut sjukdom/skada
                eller händelse.
              </p>
              <p class="mt-2">
                Vid SM-tävlingar gäller dessutom straffavgift från SSF vid utebliven start utan att arrangör har
                meddelats. Det är därför mycket viktigt att meddela arrangören (direkt) om tävlingsstart uteblir, och
                vid eventuell straffavgift bekostar medlemmen detta genom insättning till GKK, som betalar arrangören.
              </p>

              <h3 class="text-base font-semibold mt-6">Information om funktionärskrav</h3>
              <p v-if="simultaneousEvent">
                Om du tävlar på hemmaplan förväntas du också anmäla dig som funktionär och hjälpa till exempelvis med
                framplock eller efter eget tävlande. Du kan
                <a target="_blank" class="underline text-gkk" :href="`/events/${simultaneousEvent.id}`"
                  >anmäla dig som funktionär till {{ simultaneousEvent.name }} här</a
                >. Naturligtvis kommer du inte bli satt på fysisk krävande uppgifter före eget tävlande.
              </p>
              <p class="mt-3">
                Kom ihåg att
                <a target="_blank" class="underline text-gkk" href="/profile">gällande medlemsavtal</a> ställer krav på
                tävlingsaktiva medlemmar.
              </p>
            </Message>

            <Button type="danger" v-if="registration && !wantsToCompete" class="mb-4" @click.prevent="register(false)"
              ><i class="fa fa-check-circle-o" style="margin-right: 10px"></i>Jag vill inte tävla</Button
            >
            <Button
              type="secondary"
              v-if="!registration || wantsToCompete"
              class="mb-4"
              @click.prevent="register(false)"
              >Jag vill inte tävla</Button
            >

            <Button v-if="justSaved" secondary disabled style="margin-bottom: 10px">Sparat!</Button>
            <Button v-else-if="wantsToCompete !== null" secondary style="margin-bottom: 10px" @click.prevent="save"
              >Spara</Button
            >
          </div>
          <div v-if="registrationStatus === 'error'">
            <Message danger style="margin-top: 20px" v-if="registrationErrorReason === 'no_helper_status'">
              Du kan inte anmäla dig till tävlingar eftersom du inte har hjälpt till som funktionär det senaste året.
              Kontakta styrelsen för mer information.
            </Message>
            <Message danger style="margin-top: 20px" v-else-if="registrationErrorReason === 'server_error'">
              Kunde inte skicka på grund av ett serverfel. Försök igen om en stund eller kontakta föreningen.
            </Message>
            <Message danger style="margin-top: 20px" v-else>
              Kunde inte skicka, kontrollera inmatning och anslutning.
            </Message>
          </div>
        </form>
      </div>

      <div class="mt-16" v-if="competition.publish_list_value && competition.publish_list_value.length > 0">
        <h3 class="mb-3 text-base font-semibold text-gkk text-center">Följande medlemmar har tackat ja</h3>
        <table class="min-w-full text-sm" v-if="competition.publish_list">
          <thead>
            <tr>
              <th
                class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-center text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
              >
                Namn
              </th>
              <th
                class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-center text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
              >
                Viktklass
              </th>
              <th
                class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-center text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
              >
                Gren
              </th>
            </tr>
          </thead>
          <tbody class="bg-white text-center">
            <tr v-for="registration in competition.publish_list_value" :key="registration.id">
              <td class="px-2 py-2 whitespace-no-wrap border-b border-gray-200">
                {{ registration.user.first_name }} {{ registration.user.last_name }}
              </td>
              <td class="px-2 py-2 whitespace-no-wrap border-b border-gray-200">
                {{ registration.weight_class }}
              </td>
              <td class="px-2 py-2 whitespace-no-wrap border-b border-gray-200">
                {{ eventsToString(registration.events) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script>
import Breadcrumbs from './ui/Breadcrumbs.vue'
import Button from './ui/Button.vue'
import Date from '../modules/Date.js'
import Message from './Message.vue'
import ToggleButton from './ui/ToggleButton.vue'
import DateBlock from './DateBlock.vue'
import AdministrateButton from './AdministrateButton.vue'

export default {
  components: { Breadcrumbs, Message, Button, ToggleButton, DateBlock, AdministrateButton },
  props: ['competition', 'user', '_registration'],
  data() {
    return {
      justSaved: false,
      registrationStatus: '',
      registrationErrorReason: '',
      registration: this._registration,
      simultaneousEvent: null,
      comment: this._registration ? this._registration.comment : '',
      wantsToCompete: this._registration ? this._registration.status == 1 : null,
      weightClass: {
        Män: '93',
        Kvinnor: '63',
      },
      events: {
        ksl: false,
        kbp: false,
        sl: false,
        bp: false,
      },
      gender: this.user.gender ? this.user.gender : 'Kvinnor',
    }
  },
  mounted() {
    if (this.registration) {
      this.events = JSON.parse(this.registration.events)
    }

    if (this.user.weight_class) {
      this.weightClass[this.gender] = this.user.weight_class
    }
  },

  computed: {
    isAdmin() {
      return this.user && ['admin', 'superadmin'].includes(this.user.role)
    },
    dateString() {
      if (this.competition.end_date) {
        return `${Date.string(this.competition.date)} – ${Date.string(this.competition.end_date)}<br>(${
          this.competition.date
        } – ${this.competition.end_date})`
      }

      return `${Date.string(this.competition.date)} (${this.competition.date})`
    },
    plainDateString() {
      if (this.competition.end_date) {
        return `${Date.string(this.competition.date)} – ${Date.string(this.competition.end_date)}`
      }

      return Date.string(this.competition.date)
    },
    eventsString() {
      return Object.entries(this.events)
        .map(([key, value]) => {
          return value ? key.toUpperCase() : ''
        })
        .filter((_) => _.length)
        .join(', ')
    },
    passedLastRegistration() {
      if (!this.competition.last_registration_at) {
        return false
      }

      return new window.Date().setHours(0, 0, 0, 0) > new window.Date(this.competition.last_registration_at)
    },
    helperCount() {
      if (!this.user || !this.user.event_registrations) {
        return 0
      }
      return this.presentLastYear(this.user.event_registrations)
    },
  },
  methods: {
    eventsToString(events) {
      return Object.entries(JSON.parse(events))
        .filter(([event, status]) => status)
        .map(([event]) => event.toUpperCase())
        .join(', ')
    },
    hasEvent(event) {
      return JSON.parse(this.competition.events)[event]
    },
    presentLastYear(registrations) {
      return registrations.filter(
        (registration) => registration.presence_confirmed && Date.withinAYear(registration.event.date),
      ).length
    },
    save() {
      this.register(this.wantsToCompete)
    },
    register(wantsToCompete) {
      this.registrationStatus = ''
      this.registrationErrorReason = ''

      // Check if user has helped as function official in the last year
      if (wantsToCompete && this.helperCount === 0 && !this.user.explicit_registration_approval) {
        this.registrationStatus = 'error'
        this.registrationErrorReason = 'no_helper_status'
        return
      }

      window
        .axios({
          method: 'post',
          url: `/competitions/${this.competition.id}/registrations`,
          data: {
            status: wantsToCompete,
            comment: this.comment,
            events: JSON.stringify(this.events),
            gender: this.gender,
            weight_class: this.weightClass[this.gender],
          },
        })
        .then((response) => {
          this.wantsToCompete = wantsToCompete
          this.registration = response.data.registration
          this.simultaneousEvent = response.data.simultaneousEvent
          this.registrationStatus = 'completed'

          this.justSaved = true
          setTimeout(() => (this.justSaved = false), 2000)
        })
        .catch((err) => {
          this.registrationStatus = 'error'
          if (err.response && err.response.status === 403) {
            this.registrationErrorReason = 'no_helper_status'
          } else if (err.response && err.response.status >= 500) {
            this.registrationErrorReason = 'server_error'
          }
        })
    },
  },
}
</script>

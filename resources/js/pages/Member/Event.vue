<template>
  <div class="max-w-6xl mx-auto px-4 pt-6">
    <div class="flex items-start justify-between gap-4 flex-wrap mb-6">
      <Breadcrumbs :items="[{ name: 'Funktionärsanmälan', href: '/events' }]" :title="event.name" />
      <AdministrateButton v-if="isAdmin" :path="`/admin/events/${event.id}`" />
    </div>

    <div class="max-w-lg mx-auto">
      <div class="bg-white rounded-xl border border-gray-100 shadow-xs mb-6 p-4 flex items-stretch gap-4">
        <DateBlock :date="event.date" :end-date="event.end_date" />
        <div class="flex-1 min-w-0 flex flex-col justify-center gap-1.5">
          <h3 class="text-base font-semibold text-gkk">{{ event.name }}</h3>
          <div class="flex items-center gap-1.5 text-sm text-gray-600">
            <i class="fa fa-calendar-o text-gray-400"></i>
            <span>{{ dateString }}</span>
          </div>
          <div v-if="event.description" class="flex items-start gap-1.5 text-sm text-gray-600">
            <i class="fa fa-info-circle text-gray-400 mt-1"></i>
            <span class="whitespace-pre-wrap">{{ event.description }}</span>
          </div>
        </div>
      </div>

      <div v-if="passedLastRegistration" class="mt-2">
        <div v-if="!this.registration">
          <h3 class="text-amber-700 text-base font-medium text-center">Sista anmälningsdatum har passerat.</h3>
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
          <h3 class="text-gkk text-base text-center">{{ comment }}</h3>
        </div>
      </div>

      <div v-else>
        <form class="rounded-xl border border-gray-100 bg-white p-4 shadow-xs sm:p-6">
          <div>
            <textarea
              v-model="comment"
              rows="5"
              placeholder="Ev. kommentar/ytterligare info."
              class="form-textarea block w-full transition duration-150 ease-in-out focus:border-gkk focus:ring-gkk sm:text-sm sm:leading-5 p-2 border border-gray-300 rounded-md"
            ></textarea>
          </div>
          <div class="mt-4 flex flex-col justify-center items-center">
            <Button v-if="registration && canHelp" style="margin-bottom: 10px" @click.prevent="register(true)"
              ><i class="fa fa-check-circle-o" style="margin-right: 10px"></i>Jag kan delta</Button
            >
            <Button
              type="secondary"
              v-if="!registration || !canHelp"
              style="margin-bottom: 10px"
              @click.prevent="register(true)"
              >Jag kan delta</Button
            >

            <Button
              type="danger"
              v-if="registration && !canHelp"
              style="margin-bottom: 30px"
              @click.prevent="register(false)"
              ><i class="fa fa-check-circle-o" style="margin-right: 10px"></i>Jag kan inte delta</Button
            >
            <Button
              type="secondary"
              v-if="!registration || canHelp"
              style="margin-bottom: 30px"
              @click.prevent="register(false)"
              >Jag kan inte delta</Button
            >

            <Button v-if="justSaved" type="secondary" disabled style="margin-bottom: 10px">Sparat!</Button>
            <Button v-else type="secondary" style="margin-bottom: 10px" @click.prevent="save">Spara</Button>
          </div>
          <div v-if="registrationStatus === 'error'">
            <Message danger style="margin-top: 20px" v-if="registrationErrorReason === 'server_error'">
              Kunde inte skicka på grund av ett serverfel. Försök igen om en stund eller kontakta föreningen.
            </Message>
            <Message danger style="margin-top: 20px" v-else>
              Kunde inte skicka, kontrollera inmatning och anslutning.
            </Message>
          </div>
          <div v-if="registrationStatus === 'completed'">
            <Message v-if="!canHelp" info style="margin-top: 20px">Synd, men tack för informationen!</Message>
            <Message v-else success style="margin-top: 20px">Grymt, vi ses där!</Message>
          </div>
        </form>
      </div>

      <div class="mt-16" v-if="event.publish_list_value && event.publish_list_value.length > 0">
        <h3 class="mb-3 text-base font-semibold text-gkk text-center">Följande medlemmar har tackat ja</h3>
        <table class="min-w-full text-sm" v-if="event.publish_list">
          <thead>
            <tr>
              <th
                class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-center text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
              >
                Namn
              </th>
            </tr>
          </thead>
          <tbody class="bg-white text-center">
            <tr v-for="registration in event.publish_list_value" :key="registration.id">
              <td class="px-2 py-2 whitespace-no-wrap border-b border-gray-200">
                {{ registration.user.first_name }} {{ registration.user.last_name }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script>
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import Date from '@/modules/Date.js'
import DateBlock from '@/components/DateBlock.vue'
import Message from '@/components/Message.vue'
import Button from '@/components/ui/Button.vue'
import AdministrateButton from '@/components/AdministrateButton.vue'

export default {
  components: { Breadcrumbs, DateBlock, Message, Button, AdministrateButton },
  props: ['event', 'user', 'initialRegistration'],
  data() {
    return {
      justSaved: false,
      registrationStatus: '',
      registrationErrorReason: '',
      registration: this.initialRegistration,
      comment: this.initialRegistration ? this.initialRegistration.comment : '',
      canHelp: this.initialRegistration ? this.initialRegistration.status == 1 : null,
    }
  },
  computed: {
    isAdmin() {
      return this.user && ['admin', 'superadmin'].includes(this.user.role)
    },
    dateString() {
      if (this.event.end_date) {
        return `${Date.string(this.event.date)} – ${Date.string(this.event.end_date)}`
      }

      return Date.string(this.event.date)
    },
    passedLastRegistration() {
      if (!this.event.last_registration_at) {
        return false
      }

      return new window.Date().setHours(0, 0, 0, 0) > new window.Date(this.event.last_registration_at)
    },
  },
  methods: {
    save() {
      this.register(this.canHelp)
    },
    register(canHelp) {
      this.registrationStatus = ''
      this.registrationErrorReason = ''

      window
        .axios({
          method: 'post',
          url: `/events/${this.event.id}/registrations`,
          data: {
            status: canHelp,
            comment: this.comment,
          },
        })
        .then((response) => {
          this.canHelp = canHelp
          this.registration = response.data
          this.registrationStatus = 'completed'

          this.justSaved = true
          setTimeout(() => (this.justSaved = false), 2000)

          console.log(response)
        })
        .catch((err) => {
          this.registrationStatus = 'error'
          if (err.response && err.response.status >= 500) {
            this.registrationErrorReason = 'server_error'
          }
        })
    },
  },
}
</script>

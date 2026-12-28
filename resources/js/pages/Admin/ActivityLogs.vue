<template>
  <div class="container mx-auto px-4 sm:px-6">
    <Breadcrumbs class="mb-6" title="Aktivitetslogg" />

    <!-- Filters -->
    <div class="flex flex-col items-center mb-6">
      <div class="mb-4 flex w-full flex-wrap justify-center gap-4 sm:w-auto">
        <div class="flex w-full flex-col gap-2 sm:w-auto">
          <label class="text-sm font-medium text-gray-700">Händelse</label>
          <select
            v-model="filters.action"
            class="rounded-md border-0 py-1.5 pl-3 pr-10 text-gray-900 sm:text-sm/6 ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-gkk"
          >
            <option value="">Alla händelser</option>
            <option v-for="action in availableActions" :key="action" :value="action">{{ actionLabel(action) }}</option>
          </select>
        </div>
      </div>

      <!-- Search -->
      <div class="relative w-full rounded-md shadow-xs sm:w-64">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
          <i class="fa fa-search text-gray-400"></i>
        </div>
        <div
          v-if="search.length > 0"
          @click="search = ''"
          class="cursor-pointer absolute inset-y-0 right-0 flex items-center pr-3"
        >
          <i class="fa fa-times text-gray-400"></i>
        </div>
        <input
          v-model="search"
          class="block w-full rounded-md border-0 py-1.5 pl-10 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-gkk sm:text-sm/6"
          placeholder="Sök namn"
        />
      </div>
    </div>

    <!-- Table -->
    <div class="flex flex-col">
      <div>
        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
          <table class="min-w-full">
            <thead>
              <tr>
                <th
                  class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                >
                  Datum
                </th>
                <th
                  class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                >
                  Utförd av
                </th>
                <th
                  class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                >
                  Händelse
                </th>
                <th
                  class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                >
                  Medlem
                </th>
                <th
                  class="px-6 py-3 border-b border-gray-200 bg-gray-50 text-left text-xs leading-4 font-medium text-gray-500 uppercase tracking-wider"
                >
                  Detaljer
                </th>
              </tr>
            </thead>
            <tbody class="bg-white">
              <tr v-for="log in filteredLogs" :key="log.id">
                <td class="px-6 py-4 whitespace-no-wrap border-b border-gray-200 text-sm text-gray-500">
                  {{ dateTimeString(log.created_at) }}
                </td>
                <td class="px-6 py-4 whitespace-no-wrap border-b border-gray-200 text-sm text-gray-900">
                  <span v-if="log.performer">{{ log.performer.first_name }} {{ log.performer.last_name }}</span>
                  <span v-else class="text-gray-400">-</span>
                </td>
                <td class="px-6 py-4 whitespace-no-wrap border-b border-gray-200">
                  <span
                    class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                    :class="actionClass(log.action)"
                  >
                    {{ actionLabel(log.action) }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-no-wrap border-b border-gray-200 text-sm text-gray-900">
                  <span v-if="log.user">{{ log.user.first_name }} {{ log.user.last_name }}</span>
                  <span v-else class="text-gray-400">-</span>
                </td>
                <td class="px-6 py-4 whitespace-no-wrap border-b border-gray-200 text-sm text-gray-500">
                  {{ taskDetails(log) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import CompetitionAdminTasks from '@/modules/CompetitionAdminTasks.js'
import { describeLog, LOG_ACTIONS } from '@/utils/yearPlan.js'

export default {
  components: { Breadcrumbs },
  props: {
    initialLogs: {
      type: Array,
      required: true,
    },
    user: {
      type: Object,
      required: true,
    },
  },
  data() {
    return {
      logs: this.initialLogs,
      search: '',
      filters: {
        action: '',
      },
    }
  },
  computed: {
    availableActions() {
      return [...new Set(this.logs.map((l) => l.action))].sort()
    },
    filteredLogs() {
      let filtered = this.logs

      if (this.filters.action) {
        filtered = filtered.filter((l) => l.action === this.filters.action)
      }

      if (this.search) {
        const searchLower = this.search.toLowerCase()
        filtered = filtered.filter((l) => {
          const performedBy = l.performer ? `${l.performer.first_name} ${l.performer.last_name}`.toLowerCase() : ''
          const affectedUser = l.user ? `${l.user.first_name} ${l.user.last_name}`.toLowerCase() : ''
          const competitionName = (this.taskData(l)?.competition_name || '').toLowerCase()
          const yearPlan = l.action in LOG_ACTIONS ? this.taskDetails(l).toLowerCase() : ''
          return (
            performedBy.includes(searchLower) ||
            affectedUser.includes(searchLower) ||
            competitionName.includes(searchLower) ||
            yearPlan.includes(searchLower)
          )
        })
      }

      return filtered
    },
  },
  methods: {
    dateTimeString(date) {
      if (!date) return ''
      return date.replace('T', ' ').substring(0, 16)
    },
    actionLabel(action) {
      const labels = {
        'account-promotion': 'Befordran',
        'account-demotion': 'Degradering',
        impersonation: 'Inloggning som medlem',
        'account-batch-creation': 'Kontoskapande',
        'explicit-registration-approval-update': 'Tävlingsundantag',
        'ren-vinnare-education-update': 'Ren Vinnare-utbildning',
        'background-check-update': 'Bakgrundskontroll',
        'cleaning-exemption-update': 'Undantag från städning',
        'notification-sent': 'Notis skickad',
        'email-reply-text-created': 'Mejlsvar: text tillagd',
        'email-reply-text-updated': 'Mejlsvar: text ändrad',
        'email-reply-text-deleted': 'Mejlsvar: text borttagen',
        'event-registration': 'Evenemangsregistrering',
        'competition-registration': 'Tävlingsregistrering',
        'payment-update': 'Betalningsuppdatering',
        'result-creation': 'Resultat skapat',
        'result-deletion': 'Resultat borttaget',
        'competition-admin-task-created': 'Tävlingsuppgift skapad',
        'competition-admin-task-updated': 'Tävlingsuppgift uppdaterad',
        ...LOG_ACTIONS,
      }
      return labels[action] || action
    },
    actionClass(action) {
      const classes = {
        'account-promotion': 'bg-green-100 text-green-800',
        'account-demotion': 'bg-red-100 text-red-800',
        impersonation: 'bg-amber-100 text-amber-800',
        'account-batch-creation': 'bg-blue-100 text-blue-800',
        'explicit-registration-approval-update': 'bg-purple-100 text-purple-800',
        'ren-vinnare-education-update': 'bg-yellow-100 text-yellow-800',
        'background-check-update': 'bg-yellow-100 text-yellow-800',
        'cleaning-exemption-update': 'bg-yellow-100 text-yellow-800',
        'notification-sent': 'bg-blue-100 text-blue-800',
        'event-registration': 'bg-indigo-100 text-indigo-800',
        'competition-registration': 'bg-indigo-100 text-indigo-800',
        'payment-update': 'bg-orange-100 text-orange-800',
        'result-creation': 'bg-teal-100 text-teal-800',
        'result-deletion': 'bg-red-100 text-red-800',
        'competition-admin-task-created': 'bg-blue-100 text-blue-800',
        'competition-admin-task-updated': 'bg-blue-100 text-blue-800',
        'year-plan-completed': 'bg-green-100 text-green-800',
        'year-plan-deleted': 'bg-red-100 text-red-800',
      }
      if (!classes[action] && action in LOG_ACTIONS) return 'bg-blue-100 text-blue-800'
      return classes[action] || 'bg-gray-100 text-gray-800'
    },
    taskData(log) {
      if (!log.action.startsWith('competition-admin-task-')) {
        return null
      }

      return typeof log.data === 'string' ? JSON.parse(log.data) : log.data
    },
    taskDetails(log) {
      if (log.action in LOG_ACTIONS) return describeLog(JSON.parse(log.data))

      const data = this.taskData(log)
      if (!data) {
        return log.data || '-'
      }

      const task = CompetitionAdminTasks.typeLabel(data.type)
      const status = CompetitionAdminTasks.statusLabel(data.status)

      return `${data.competition_name || `Tävling #${data.competition_id}`} – ${task}: ${status}`
    },
  },
}
</script>

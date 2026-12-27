<template>
  <div class="container mx-auto px-4 sm:px-6">
    <Breadcrumbs class="mb-6" title="Betalningsverktyg" />

    <!-- Generate Membership Payments -->
    <ToolCard
      title="Generera medlemsavgifter"
      description="Skapar betalningsposter för alla aktiva medlemmar som saknar medlemsavgift."
    >
      <div class="flex gap-4 items-end mb-4">
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">År</label>
          <select v-model="memberships.year" class="input-field">
            <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
          </select>
        </div>
        <button @click="preview('memberships')" :disabled="memberships.loading" class="btn-secondary">
          <i v-if="memberships.loading" class="fa fa-spinner fa-spin mr-1"></i>
          Förhandsgranska
        </button>
      </div>
      <PreviewResult :tool="memberships" @execute="execute('memberships')" />
    </ToolCard>

    <!-- Generate License Payments -->
    <ToolCard
      title="Generera licensavgifter"
      description="Skapar SSF-licensbetalningar för tävlingsregistrerade användare, för alla årets tävlingar eller en av dem."
    >
      <div class="flex flex-wrap gap-4 items-end mb-4">
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">År</label>
          <select v-model="licenses.year" @change="changeLicenseYear" class="input-field">
            <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
          </select>
        </div>
        <div class="flex flex-col gap-1">
          <label for="license-competition" class="text-sm font-medium text-gray-700">Tävling</label>
          <select
            id="license-competition"
            v-model="licenses.competition_id"
            @change="resetTool('licenses')"
            class="input-field"
          >
            <option value="">Alla tävlingar {{ licenses.year }}</option>
            <option v-for="c in licenseCompetitions" :key="c.id" :value="c.id">{{ c.name }} ({{ c.date }})</option>
          </select>
        </div>
        <button @click="preview('licenses')" :disabled="licenses.loading" class="btn-secondary">
          <i v-if="licenses.loading" class="fa fa-spinner fa-spin mr-1"></i>
          Förhandsgranska
        </button>
      </div>
      <PreviewResult :tool="licenses" @execute="execute('licenses')" />
    </ToolCard>

    <!-- Create Competition Payments -->
    <ToolCard title="Skapa tävlingsavgifter" description="Skapar betalningsposter för registrerade tävlingsdeltagare.">
      <div class="flex flex-wrap gap-4 items-end mb-4">
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Tävling</label>
          <select v-model="competitionPayments.competition_id" class="input-field">
            <option value="">Välj tävling...</option>
            <option v-for="c in competitions" :key="c.id" :value="c.id">
              {{ c.name }}{{ c.date ? ` (${c.date})` : '' }}
            </option>
          </select>
        </div>
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Senioravgift (SEK)</label>
          <input v-model="competitionPayments.senior_amount" type="number" class="input-field w-32" placeholder="0" />
        </div>
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Junioravgift (SEK)</label>
          <input v-model="competitionPayments.junior_amount" type="number" class="input-field w-32" placeholder="0" />
        </div>
        <button
          @click="preview('competitionPayments')"
          :disabled="
            competitionPayments.loading ||
            !competitionPayments.competition_id ||
            !competitionPayments.senior_amount ||
            !competitionPayments.junior_amount
          "
          class="btn-secondary"
        >
          <i v-if="competitionPayments.loading" class="fa fa-spinner fa-spin mr-1"></i>
          Förhandsgranska
        </button>
      </div>
      <PreviewResult :tool="competitionPayments" @execute="execute('competitionPayments')" />
    </ToolCard>

    <!-- Sync Fortnox Customers -->
    <ToolCard
      title="Synka Fortnox-kunder"
      description="Skapar kundposter i Fortnox för aktiva användare som saknar kundnummer."
    >
      <div class="flex gap-4 items-end mb-4">
        <button @click="preview('syncCustomers')" :disabled="syncCustomers.loading" class="btn-secondary">
          <i v-if="syncCustomers.loading" class="fa fa-spinner fa-spin mr-1"></i>
          Förhandsgranska
        </button>
      </div>
      <PreviewResult :tool="syncCustomers" @execute="executeBatched('syncCustomers')" />
      <StreamProgress :tool="syncCustomers" />
    </ToolCard>

    <!-- Create Fortnox Invoices -->
    <ToolCard title="Skapa Fortnox-fakturor" description="Skapar fakturor i Fortnox från betalningsposter.">
      <div class="flex gap-4 items-end mb-4">
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Betalningstyp</label>
          <select v-model="createInvoices.type" class="input-field">
            <option value="MEMBERSHIP">Medlemsavgift</option>
            <option value="SSFLICENSE">Tävlingslicens</option>
            <option value="COMPETITION">Tävlingsavgift</option>
            <option value="OTHER">Övrig avgift</option>
          </select>
        </div>
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">År</label>
          <select v-model="createInvoices.year" class="input-field">
            <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
          </select>
        </div>
        <button @click="preview('createInvoices')" :disabled="createInvoices.loading" class="btn-secondary">
          <i v-if="createInvoices.loading" class="fa fa-spinner fa-spin mr-1"></i>
          Förhandsgranska
        </button>
      </div>
      <PreviewResult :tool="createInvoices" @execute="executeBatched('createInvoices')" />
      <StreamProgress :tool="createInvoices" />
    </ToolCard>

    <!-- Email Invoices -->
    <ToolCard
      title="Skicka fakturor via email"
      description="Skickar skapade fakturor som inte har emailats via Fortnox."
    >
      <div class="flex gap-4 items-end mb-4">
        <button @click="preview('emailInvoices')" :disabled="emailInvoices.loading" class="btn-secondary">
          <i v-if="emailInvoices.loading" class="fa fa-spinner fa-spin mr-1"></i>
          Förhandsgranska
        </button>
      </div>
      <PreviewResult :tool="emailInvoices" @execute="executeBatched('emailInvoices')" />
      <StreamProgress :tool="emailInvoices" />
    </ToolCard>

    <!-- Verify Payments -->
    <ToolCard
      title="Verifiera betalningar"
      description="Kontrollerar Fortnox för betalda fakturor och uppdaterar status."
    >
      <div class="flex gap-4 items-end mb-4">
        <button @click="preview('verifyPayments')" :disabled="verifyPayments.loading" class="btn-secondary">
          <i v-if="verifyPayments.loading" class="fa fa-spinner fa-spin mr-1"></i>
          Förhandsgranska
        </button>
      </div>
      <PreviewResult :tool="verifyPayments" @execute="executeBatched('verifyPayments')" />
      <StreamProgress :tool="verifyPayments" />
    </ToolCard>

    <!-- Remind Unpaid Fees -->
    <ToolCard
      title="Påminn om obetalda avgifter"
      description="Skickar påminnelsemail för fakturor som skickats för mer än 30 dagar sedan."
    >
      <div class="flex gap-4 items-end mb-4">
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Betalningstyp</label>
          <select v-model="remindUnpaid.type" class="input-field">
            <option value="ALL">Alla typer</option>
            <option value="MEMBERSHIP">Medlemsavgift</option>
            <option value="SSFLICENSE">Tävlingslicens</option>
            <option value="COMPETITION">Tävlingsavgift</option>
            <option value="OTHER">Övrig avgift</option>
          </select>
        </div>
        <button @click="preview('remindUnpaid')" :disabled="remindUnpaid.loading" class="btn-secondary">
          <i v-if="remindUnpaid.loading" class="fa fa-spinner fa-spin mr-1"></i>
          Förhandsgranska
        </button>
      </div>
      <PreviewResult :tool="remindUnpaid" @execute="execute('remindUnpaid')" />
      <div
        v-if="remindUnpaid.previewData && remindUnpaid.previewData.items && remindUnpaid.previewData.items.length > 0"
        class="mt-4"
      >
        <div class="max-h-64 overflow-y-auto">
          <table class="min-w-full text-sm">
            <thead>
              <tr class="bg-gray-50">
                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Namn</th>
                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Typ</th>
                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">År</th>
                <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">Belopp</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, i) in remindUnpaid.previewData.items" :key="i" class="border-t border-gray-200">
                <td class="px-3 py-2">{{ item.user }}</td>
                <td class="px-3 py-2 text-gray-500">{{ item.email }}</td>
                <td class="px-3 py-2">{{ item.type }}</td>
                <td class="px-3 py-2">{{ item.year }}</td>
                <td class="px-3 py-2 text-right">{{ item.amount }} kr</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </ToolCard>
  </div>
</template>

<script>
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import PreviewResult from '@/components/PaymentTools/PreviewResult.vue'
import StreamProgress from '@/components/PaymentTools/StreamProgress.vue'
import ToolCard from '@/components/PaymentTools/ToolCard.vue'

const defaultToolState = () => ({
  loading: false,
  executing: false,
  previewData: null,
  result: null,
  error: null,
  progress: null,
})

export default {
  components: { Breadcrumbs, ToolCard, PreviewResult, StreamProgress },
  props: {
    competitions: { type: Array, required: true },
  },
  data() {
    const currentYear = new Date().getFullYear()
    return {
      memberships: { ...defaultToolState(), year: currentYear },
      licenses: { ...defaultToolState(), year: currentYear, competition_id: '' },
      competitionPayments: { ...defaultToolState(), competition_id: '', senior_amount: '', junior_amount: '' },
      syncCustomers: { ...defaultToolState(), streamLog: [] },
      createInvoices: { ...defaultToolState(), type: 'MEMBERSHIP', year: currentYear, streamLog: [] },
      emailInvoices: { ...defaultToolState(), streamLog: [] },
      verifyPayments: { ...defaultToolState(), streamLog: [] },
      remindUnpaid: { ...defaultToolState(), type: 'ALL' },
    }
  },
  computed: {
    yearOptions() {
      const y = new Date().getFullYear()
      return [y + 1, y, y - 1]
    },
    licenseCompetitions() {
      return this.competitions.filter((competition) => competition.date?.startsWith(`${this.licenses.year}-`))
    },
    csrfToken() {
      const el = document.querySelector('meta[name="csrf-token"]')
      return el ? el.getAttribute('content') : ''
    },
  },
  methods: {
    resetTool(name) {
      const tool = this[name]
      tool.previewData = null
      tool.result = null
      tool.error = null
      tool.progress = null
      if (tool.streamLog) tool.streamLog = []
    },

    // The preview is cleared when the choice changes, so that what is run is always what was previewed.
    changeLicenseYear() {
      this.licenses.competition_id = ''
      this.resetTool('licenses')
    },

    async preview(name) {
      const tool = this[name]
      this.resetTool(name)
      tool.loading = true

      const endpoints = {
        memberships: '/admin/payment-tools/generate-memberships/preview',
        licenses: '/admin/payment-tools/generate-licenses/preview',
        competitionPayments: '/admin/payment-tools/competition-payments/preview',
        syncCustomers: '/admin/payment-tools/sync-customers/preview',
        createInvoices: '/admin/payment-tools/create-invoices/preview',
        emailInvoices: '/admin/payment-tools/email-invoices/preview',
        verifyPayments: '/admin/payment-tools/verify-payments/preview',
        remindUnpaid: '/admin/payment-tools/remind-unpaid/preview',
      }

      const params = this.getParams(name)

      try {
        const response = await fetch(endpoints[name], {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken, Accept: 'application/json' },
          body: JSON.stringify(params),
        })
        const data = await response.json()

        if (!response.ok) {
          tool.error = data.error || 'Ett fel uppstod.'
        } else {
          tool.previewData = data
        }
      } catch (e) {
        tool.error = 'Kunde inte ansluta till servern.'
      } finally {
        tool.loading = false
      }
    },

    async execute(name) {
      const tool = this[name]
      tool.executing = true
      tool.result = null
      tool.error = null

      const endpoints = {
        memberships: '/admin/payment-tools/generate-memberships/execute',
        licenses: '/admin/payment-tools/generate-licenses/execute',
        competitionPayments: '/admin/payment-tools/competition-payments/execute',
        remindUnpaid: '/admin/payment-tools/remind-unpaid/execute',
      }

      const params = this.getParams(name)

      try {
        const response = await fetch(endpoints[name], {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken, Accept: 'application/json' },
          body: JSON.stringify(params),
        })
        const data = await response.json()

        if (!response.ok) {
          tool.error = data.error || 'Ett fel uppstod.'
        } else {
          tool.result = data
          tool.previewData = null
        }
      } catch (e) {
        tool.error = 'Kunde inte ansluta till servern.'
      } finally {
        tool.executing = false
      }
    },

    async executeBatched(name) {
      const tool = this[name]
      tool.executing = true
      tool.result = null
      tool.error = null
      tool.progress = null
      tool.streamLog = []

      const endpoints = {
        syncCustomers: '/admin/payment-tools/sync-customers/execute',
        createInvoices: '/admin/payment-tools/create-invoices/execute',
        emailInvoices: '/admin/payment-tools/email-invoices/execute',
        verifyPayments: '/admin/payment-tools/verify-payments/execute',
      }

      const params = this.getParams(name)
      let processed = 0
      let paidCount = 0

      try {
        while (true) {
          const response = await fetch(endpoints[name], {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken, Accept: 'application/json' },
            body: JSON.stringify(params),
          })
          const data = await response.json()

          if (!response.ok) {
            tool.error = data.error || 'Ett fel uppstod.'
            return
          }

          if (!data.processed) break

          processed++
          if (data.paid) paidCount++
          params.after_id = data.id

          tool.progress = {
            current: processed,
            total: processed + data.remaining,
            message: data.message,
          }
          tool.streamLog.push({ status: data.status, message: data.message })

          if (data.remaining === 0) break
        }

        const paidSuffix = name === 'verifyPayments' ? ` ${paidCount} markerade som betalda.` : ''
        const failures = tool.streamLog.filter((entry) => entry.status === 'error')
        const failedSuffix = failures.length > 0 ? ` ${failures.length} misslyckades.` : ''
        tool.result = { message: `Klart! ${processed} poster behandlade.${paidSuffix}${failedSuffix}`, failures }
        tool.previewData = null
      } catch (e) {
        tool.error = 'Anslutningen avbröts.'
      } finally {
        tool.executing = false
      }
    },

    getParams(name) {
      switch (name) {
        case 'memberships':
          return { year: this.memberships.year }
        case 'licenses':
          return { year: this.licenses.year, competition_id: this.licenses.competition_id || null }
        case 'competitionPayments':
          return {
            competition_id: this.competitionPayments.competition_id,
            senior_amount: this.competitionPayments.senior_amount,
            junior_amount: this.competitionPayments.junior_amount,
          }
        case 'createInvoices':
          return { type: this.createInvoices.type, year: this.createInvoices.year }
        case 'remindUnpaid':
          return { type: this.remindUnpaid.type }
        default:
          return {}
      }
    },
  },
}
</script>

<style scoped>
@reference '../../../css/main.css';

.input-field {
  @apply rounded-md border-0 py-1.5 px-3 text-gray-900 ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-gkk text-sm;
}
.btn-secondary {
  @apply px-4 py-2 bg-gray-600 hover:bg-gray-700 disabled:bg-gray-400 text-white text-sm font-medium rounded-md transition-colors duration-200;
}
</style>

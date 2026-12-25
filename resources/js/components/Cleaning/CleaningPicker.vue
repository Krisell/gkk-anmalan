<template>
  <section>
    <h2 class="text-lg font-semibold text-gray-900">Välj när du vill städa</h2>
    <p class="mb-4 mt-1 text-sm text-gray-600">
      <template v-if="!picking.open">
        Det gick att välja till och med {{ picking.lastDay }}. Nu slumpas resten, och sedan visas hela schemat här.
      </template>
      <template v-else-if="picking.exempt">
        Du är undantagen från städningen och behöver inte välja. Andra kan välja till och med {{ picking.lastDay }}.
      </template>
      <template v-else>
        Du kan välja, byta och ångra till och med {{ picking.lastDay }}. {{ picking.seats }} platser i varje grupp går
        att välja, och resten slumpas. Väljer du ingen period får du en slumpad.
      </template>
    </p>

    <ul class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-xs">
      <li
        v-for="period in picking.periods"
        :key="period.id"
        :data-testid="`pick-${period.id}`"
        class="flex flex-wrap items-center gap-x-6 gap-y-2 border-b border-gray-100 px-4 py-3 last:border-b-0"
        :class="{ 'bg-gkk/5': isOwn(period) }"
      >
        <div class="w-44 shrink-0">
          <div class="text-sm font-semibold text-gray-900">Vecka {{ period.weeks }}</div>
          <div class="text-xs text-gray-500">{{ period.dates }}</div>
        </div>
        <div class="flex min-w-0 flex-1 basis-72 flex-wrap items-center gap-2">
          <span
            v-for="cleaner in period.cleaners"
            :key="cleaner.id"
            class="inline-flex items-center rounded-full border px-3 py-1 text-sm"
            :class="
              cleaner.id === user.id ? 'border-gkk bg-gkk text-white' : 'border-gray-200 bg-gray-100 text-gray-700'
            "
          >
            {{ cleaner.name }}
          </span>
          <template v-if="picking.open && !picking.exempt">
            <button
              v-if="isOwn(period)"
              type="button"
              class="cursor-pointer text-sm font-medium text-gkk hover:underline disabled:opacity-60"
              :disabled="busy"
              @click="change('delete', '/cleaning/pick')"
            >
              Ångra
            </button>
            <template v-else>
              <button
                v-for="seat in freeSeats(period)"
                :key="seat"
                type="button"
                class="cursor-pointer rounded-full border border-dashed border-gkk/50 px-3 py-1 text-sm text-gkk hover:bg-gkk/10 disabled:opacity-60"
                :aria-label="`Välj vecka ${period.weeks}, plats ${seat}`"
                :disabled="busy"
                @click="change('post', `/cleaning/periods/${period.id}/pick`)"
              >
                Ledig plats
              </button>
              <span v-if="freeSeats(period) === 0" class="text-xs text-gray-500">Inga platser kvar att välja</span>
            </template>
          </template>
        </div>
      </li>
    </ul>
  </section>
</template>

<script setup>
import { getCurrentInstance, ref } from 'vue'
import axios from 'axios'

const props = defineProps({
  initialPicking: { type: Object, required: true },
  user: { type: Object, required: true },
})

const toast = getCurrentInstance().appContext.config.globalProperties.$toast

const picking = ref(props.initialPicking)
const busy = ref(false)

const isOwn = (period) => period.cleaners.some((cleaner) => cleaner.id === props.user.id)
const freeSeats = (period) => Math.max(0, picking.value.seats - period.cleaners.length)

async function change(method, url) {
  busy.value = true
  try {
    picking.value = (await axios({ method, url })).data.picking
  } catch (error) {
    // Someone else took the seat, or the picking has closed. The answer has the periods as they are now.
    const { message, picking: current } = error.response?.status === 409 ? error.response.data : {}
    if (current) picking.value = current
    toast.error(message ?? 'Kunde inte spara. Ladda om sidan och försök igen.')
  } finally {
    busy.value = false
  }
}
</script>

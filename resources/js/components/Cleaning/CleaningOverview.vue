<template>
  <div class="mx-auto mt-6 max-w-6xl space-y-4 px-4">
    <section
      v-if="invitation"
      class="flex flex-wrap items-start gap-4 rounded-xl border bg-white p-4 shadow-xs"
      :class="invitation.own ? 'border-gray-100' : 'border-gkk/30 ring-1 ring-gkk/20'"
    >
      <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gkk/10 text-gkk">
        <i class="fa fa-calendar" aria-hidden="true"></i>
      </div>
      <div class="min-w-0 flex-1 basis-60">
        <h2 class="font-semibold text-gray-900">
          {{ invitation.own ? `Du har valt att städa vecka ${invitation.own.weeks}` : 'Välj när du vill städa' }}
        </h2>
        <p class="text-sm text-gray-500">
          <template v-if="invitation.own">Du kan byta till och med {{ invitation.lastDay }}.</template>
          <template v-else>
            Välj en period till och med {{ invitation.lastDay }}. Väljer du ingen får du en slumpad.
          </template>
        </p>
      </div>
      <Link href="/cleaning" class="text-sm font-medium text-gkk hover:underline">
        {{ invitation.own ? 'Byt period' : 'Välj period' }}
      </Link>
    </section>

    <section
      v-if="period"
      class="flex flex-wrap items-start gap-4 rounded-xl border bg-white p-4 shadow-xs"
      :class="isOwnTurn ? 'border-gkk/30 ring-1 ring-gkk/20' : 'border-gray-100'"
    >
      <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gkk/10 text-gkk">
        <i class="fa fa-refresh" aria-hidden="true"></i>
      </div>
      <div class="min-w-0 flex-1 basis-60">
        <h2 class="font-semibold text-gray-900">
          <template v-if="isOwnTurn">Det är din tur att städa klubblokalen</template>
          <template v-else>{{ period.started ? 'Städar klubblokalen nu' : 'Städar klubblokalen härnäst' }}</template>
        </h2>
        <p class="text-sm text-gray-500">Vecka {{ period.weeks }} · {{ period.dates }}</p>
        <p class="mt-2 text-sm text-gray-900">{{ period.cleaners.map((cleaner) => cleaner.name).join(', ') }}</p>
        <p v-if="own && !isOwnTurn" class="mt-2 text-sm text-gray-500">
          Din nästa tur: vecka {{ own.weeks }} ({{ own.dates }})
        </p>
      </div>
      <Link href="/cleaning" class="text-sm font-medium text-gkk hover:underline">
        {{ isOwnTurn && period.started ? 'Kryssa i vad ni har gjort' : 'Visa städschemat' }}
      </Link>
    </section>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps({
  cleaning: { type: Object, required: true },
  user: { type: Object, required: true },
})

const period = computed(() => props.cleaning.period)
const own = computed(() => props.cleaning.own)
const invitation = computed(() => props.cleaning.invitation)
const isOwnTurn = computed(() => own.value !== null && own.value.id === period.value?.id)
</script>

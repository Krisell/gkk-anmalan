<template>
  <div class="mx-auto mt-6 max-w-6xl px-4">
    <section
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
      <a href="/cleaning" class="text-sm font-medium text-gkk hover:underline">Visa städschemat</a>
    </section>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  cleaning: { type: Object, required: true },
  user: { type: Object, required: true },
})

const period = computed(() => props.cleaning.period)
const own = computed(() => props.cleaning.own)
const isOwnTurn = computed(() => own.value?.id === period.value.id)
</script>

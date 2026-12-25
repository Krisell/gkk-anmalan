<template>
  <div class="container mx-auto max-w-3xl px-4 pb-12">
    <Breadcrumbs class="mb-6" title="Städschema" />

    <CleaningChecklist v-if="own" class="mb-10" :period="own" :supplies="supplies" />
    <CleaningPicker v-if="picking" class="mb-10" :initial-picking="picking" :user="user" />

    <p v-if="periods.length === 0 && !picking && !own" class="text-sm text-gray-600">
      Det finns inget städschema just nu.
    </p>
    <section v-if="periods.length">
      <h2 v-if="picking || own" class="mb-1 text-lg font-semibold text-gray-900">Nuvarande schema</h2>
      <p class="mb-4 text-sm text-gray-600">
        Varje grupp har två veckor på sig och bestämmer själva vilken dag de städar. Kan du inte städa när det är din
        tur? Du ansvarar själv för att byta tillfälle med någon annan.
      </p>

      <ul class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-xs">
        <li
          v-for="period in periods"
          :key="period.id"
          class="flex flex-wrap gap-x-6 gap-y-1 border-b border-gray-100 px-4 py-3 last:border-b-0"
          :class="{ 'bg-gkk/5': isOwn(period) }"
        >
          <div class="w-52 shrink-0">
            <div class="text-sm font-semibold text-gray-900">
              Vecka {{ period.weeks }}
              <span v-if="period.started" class="ml-1 rounded-full bg-gkk px-2 py-0.5 text-xs font-medium text-white"
                >Nu</span
              >
              <span v-if="isOwn(period)" class="ml-1 rounded-full bg-gkk/10 px-2 py-0.5 text-xs font-medium text-gkk"
                >Din tur</span
              >
            </div>
            <div class="text-xs text-gray-500">{{ period.dates }}</div>
          </div>
          <div class="min-w-0 flex-1 basis-60 text-sm text-gray-700">
            {{ period.cleaners.map((cleaner) => cleaner.name).join(', ') }}
            <CleaningTaskStatus v-if="!isOwn(period)" class="mt-1" :period="period" />
          </div>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup>
import CleaningChecklist from '@/components/Cleaning/CleaningChecklist.vue'
import CleaningPicker from '@/components/Cleaning/CleaningPicker.vue'
import CleaningTaskStatus from '@/components/Cleaning/CleaningTaskStatus.vue'
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'

const props = defineProps({
  periods: { type: Array, required: true },
  own: { type: Object, default: null },
  picking: { type: Object, default: null },
  supplies: { type: String, required: true },
  user: { type: Object, required: true },
})

const isOwn = (period) => period.cleaners.some((cleaner) => cleaner.id === props.user.id)
</script>

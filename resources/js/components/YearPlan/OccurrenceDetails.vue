<template>
  <div class="text-left text-sm text-gray-700">
    <p class="flex items-center gap-2">
      <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: category.color }" aria-hidden="true"></span>
      {{ category.name }} · {{ source ? source.name : item.repeats_yearly ? 'Varje år' : `Bara ${occurrence.year}` }}
    </p>
    <p class="mt-2 text-base font-medium text-gray-900">
      {{ describeWhen(occurrence, occurrence.year) }}
      <span v-if="occurrence.approximate" class="font-normal text-gray-500">(ungefär)</span>
    </p>
    <p v-if="occurrence.done" class="mt-2 text-green-700">
      <i class="fa fa-check-circle mr-1" aria-hidden="true"></i>Klart {{ formatDateTime(occurrence.done.at) }}
      <template v-if="occurrence.done.by">av {{ occurrence.done.by }}</template>
    </p>
    <p v-else-if="isOverdue(occurrence, today)" class="mt-2 font-medium text-[#c7453d]">
      <i class="fa fa-exclamation-circle mr-1" aria-hidden="true"></i>Tiden har gått ut
    </p>
    <p v-if="item.remind_days_before && !occurrence.done" class="mt-2 text-gray-500">
      <i class="fa fa-bell-o mr-1" aria-hidden="true"></i>Påminnelse {{ item.remind_days_before }} dagar innan
    </p>
    <p v-if="item.description" class="mt-2 whitespace-pre-line">{{ item.description }}</p>

    <Button
      v-if="canBeDone(occurrence)"
      class="mt-4"
      :type="occurrence.done ? 'secondary' : 'primary'"
      :disabled="busy"
      @click="$emit('toggle')"
    >
      {{ occurrence.done ? 'Markera som inte klart' : `Markera som klart ${occurrence.year}` }}
    </Button>

    <form
      v-if="item.repeats_yearly"
      class="mt-4 rounded-lg bg-gray-50 p-3"
      @submit.prevent="$emit('decide', { starts_on: from, ends_on: to || from })"
    >
      <h4 class="mb-2 font-medium text-gray-900">
        {{ occurrence.decided ? `Beslutat datum ${occurrence.year}` : `Bestäm datum för ${occurrence.year}` }}
      </h4>
      <DateRange v-model:from="from" v-model:to="to" />
      <div class="mt-3 flex flex-wrap gap-2">
        <Button :disabled="busy">Spara datum</Button>
        <Button v-if="occurrence.decided" type="secondary" :disabled="busy" @click.prevent="$emit('undecide')">
          Ta bort datumet
        </Button>
      </div>
    </form>

    <template v-if="source">
      <p class="mt-4 rounded-lg bg-gray-50 p-3 text-gray-600">
        Hämtas automatiskt från {{ source.name }}. Ändra datumet där, så ändras det även här.
      </p>
      <div class="mt-5 flex justify-end">
        <Button @click="router.visit(item.url)">{{ source.open }}</Button>
      </div>
    </template>
    <div v-else-if="confirming" class="mt-5 flex flex-wrap items-center justify-end gap-2">
      <span class="mr-auto">
        {{ item.repeats_yearly ? 'Ta bort för alla år?' : 'Ta bort?' }}
      </span>
      <Button type="secondary" @click="confirming = false">Nej</Button>
      <Button type="danger" :disabled="busy" @click="$emit('remove')">Ja, ta bort</Button>
    </div>
    <div v-else class="mt-5 flex justify-end gap-2">
      <Button type="secondary" @click="confirming = true">Ta bort</Button>
      <Button type="secondary" @click="$emit('edit')">Redigera</Button>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import DateRange from './DateRange.vue'
import Button from '@/components/ui/Button.vue'
import { formatDateTime, toDateString } from '@/utils/date.js'
import { canBeDone, categoryOf, describeWhen, isOverdue, SOURCES } from '@/utils/yearPlan.js'

const props = defineProps({
  occurrence: { type: Object, required: true },
  busy: Boolean,
})

defineEmits(['decide', 'undecide', 'edit', 'remove', 'toggle'])

const today = toDateString(new Date())
const item = computed(() => props.occurrence.item)
/** Only for what comes from elsewhere on the site, which can't be changed here. */
const source = computed(() => SOURCES[item.value.source])
const category = computed(() => categoryOf(item.value))
const from = ref(props.occurrence.decided ? props.occurrence.starts_on : '')
const to = ref(props.occurrence.decided ? props.occurrence.ends_on : '')
const confirming = ref(false)
</script>

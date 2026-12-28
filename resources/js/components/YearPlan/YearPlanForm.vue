<template>
  <form class="space-y-4 text-left" @submit.prevent="submit">
    <label class="block">
      <span :class="labelClass">Vad</span>
      <input v-model="form.title" required maxlength="255" placeholder="T.ex. Klubbmästerskap" :class="inputClass" />
    </label>
    <label class="block">
      <span :class="labelClass">Kategori</span>
      <select v-model="form.category" :class="[inputClass, 'pr-9']">
        <option v-for="category in CATEGORIES" :key="category.key" :value="category.key">{{ category.name }}</option>
      </select>
    </label>

    <fieldset>
      <legend :class="labelClass">Återkommer</legend>
      <div class="flex flex-wrap gap-x-5 gap-y-1 text-sm">
        <label><input v-model="form.repeats_yearly" type="radio" :value="true" class="mr-2 text-gkk" />Varje år</label>
        <label
          ><input v-model="form.repeats_yearly" type="radio" :value="false" class="mr-2 text-gkk" />Bara ett år</label
        >
      </div>
    </fieldset>

    <fieldset>
      <legend :class="labelClass">När</legend>
      <div class="mb-3 flex flex-wrap gap-x-5 gap-y-1 text-sm">
        <label><input v-model="form.approximate" type="radio" :value="true" class="mr-2 text-gkk" />Ungefär</label>
        <label><input v-model="form.approximate" type="radio" :value="false" class="mr-2 text-gkk" />Exakt datum</label>
      </div>
      <div v-if="form.approximate" class="space-y-2">
        <div v-for="end in ['from', 'to']" :key="end" class="flex items-center gap-2">
          <span class="w-9 text-sm text-gray-600">{{ end === 'from' ? 'Från' : 'Till' }}</span>
          <select
            v-model="parts[`${end}Part`]"
            :aria-label="end === 'from' ? 'Från del' : 'Till del'"
            :class="[inputClass, 'pr-9']"
          >
            <option v-for="(part, index) in PARTS" :key="part.name" :value="index">{{ part.name }}</option>
          </select>
          <select
            v-model="parts[`${end}Month`]"
            :aria-label="end === 'from' ? 'Från månad' : 'Till månad'"
            :class="[inputClass, 'pr-9']"
          >
            <option v-for="month in 12" :key="month" :value="month">{{ getSwedishMonthName(month - 1) }}</option>
          </select>
        </div>
        <label v-if="!form.repeats_yearly" class="flex items-center gap-2">
          <span class="w-9 text-sm text-gray-600">År</span>
          <input v-model.number="approximateYear" type="number" min="2000" max="2099" required :class="inputClass" />
        </label>
        <p class="text-xs text-gray-500">Visas som: {{ describeWhen({ ...dates, approximate: true }, shownYear) }}</p>
      </div>
      <template v-else>
        <DateRange v-model:from="form.starts_on" v-model:to="form.ends_on" />
        <p v-if="form.repeats_yearly" class="mt-1 text-xs text-gray-500">Samma dag och månad gäller varje år.</p>
      </template>
    </fieldset>

    <label class="block">
      <span :class="labelClass">Viktig deadline</span>
      <select v-model="form.remind_days_before" :class="[inputClass, 'pr-9']">
        <option :value="null">Nej, påminn inte</option>
        <option v-for="option in reminders" :key="option.days" :value="option.days">
          Påminn {{ option.name }} innan
        </option>
      </select>
      <span v-if="form.remind_days_before" class="mt-1 block text-xs text-gray-500">
        Alla administratörer får en notis {{ form.approximate ? 'före periodens början' : 'före datumet' }}, och en till
        dagen före sista dagen om det inte är avbockat.
      </span>
    </label>

    <label class="block">
      <span :class="labelClass">Beskrivning</span>
      <textarea v-model="form.description" rows="3" maxlength="5000" :class="inputClass"></textarea>
    </label>

    <div class="flex justify-end gap-2">
      <Button type="secondary" @click.prevent="$emit('cancel')">Avbryt</Button>
      <Button :disabled="busy">{{ item ? 'Spara' : 'Lägg till' }}</Button>
    </div>
  </form>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import DateRange from './DateRange.vue'
import Button from '@/components/ui/Button.vue'
import { getSwedishMonthName } from '@/utils/date.js'
import { approximateDates, approximateParts, CATEGORIES, describeWhen, PARTS } from '@/utils/yearPlan.js'

const props = defineProps({
  item: { type: Object, default: null },
  year: { type: Number, required: true },
  month: { type: Number, required: true },
  busy: Boolean,
})

const emit = defineEmits(['save', 'cancel'])

const labelClass = 'mb-1.5 block text-sm font-medium text-gray-700'
const inputClass =
  'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-gkk focus:outline-hidden focus:ring-1 focus:ring-gkk'

const { item } = props
const form = reactive({
  title: item?.title ?? '',
  category: item?.category ?? CATEGORIES[0].key,
  description: item?.description ?? '',
  repeats_yearly: item?.repeats_yearly ?? true,
  approximate: item?.approximate ?? true,
  starts_on: item && !item.approximate ? item.starts_on : '',
  ends_on: item && !item.approximate ? item.ends_on : '',
  remind_days_before: item?.remind_days_before ?? null,
})
const reminders = [
  { days: 3, name: '3 dagar' },
  { days: 7, name: '1 vecka' },
  { days: 14, name: '2 veckor' },
  { days: 30, name: '30 dagar' },
]
// Another number can come from the import.
if (form.remind_days_before && !reminders.some(({ days }) => days === form.remind_days_before)) {
  reminders.push({ days: form.remind_days_before, name: `${form.remind_days_before} dagar` })
}
const parts = reactive(
  item ? approximateParts(item) : { fromPart: 0, fromMonth: props.month, toPart: 2, toMonth: props.month },
)
const approximateYear = ref(item && !item.repeats_yearly ? Number(item.starts_on.slice(0, 4)) : props.year)

const shownYear = computed(() => (form.repeats_yearly ? props.year : approximateYear.value))
const dates = computed(() =>
  form.approximate
    ? approximateDates(shownYear.value, parts)
    : { starts_on: form.starts_on, ends_on: form.ends_on || form.starts_on },
)

const submit = () => emit('save', { ...form, ...dates.value })
</script>

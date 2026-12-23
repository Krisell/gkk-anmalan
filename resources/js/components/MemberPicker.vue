<template>
  <fieldset>
    <legend class="text-sm font-medium text-gray-700">Till</legend>
    <input
      v-model="search"
      type="search"
      aria-label="Sök medlem"
      placeholder="Sök medlem"
      class="mt-1 block w-full rounded-md border-0 px-3 py-2 text-base text-gray-900 ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-gkk sm:text-sm"
      @keydown.enter.prevent
    />
    <div class="mt-2 max-h-60 overflow-y-auto rounded-md bg-white ring-1 ring-gray-300">
      <label
        v-for="member in found"
        :key="member.id"
        class="flex cursor-pointer items-center gap-3 border-b border-gray-100 px-3 py-2 text-sm last:border-b-0 hover:bg-gray-50"
      >
        <input v-model="selected" type="checkbox" :value="member.id" />
        <span class="flex-1 text-gray-900">{{ nameOf(member) }}</span>
        <span v-if="member.has_notifications" class="text-xs text-gray-500">Notiser på</span>
      </label>
      <p v-if="found.length === 0" class="px-3 py-2 text-sm text-gray-500">Ingen medlem heter så.</p>
    </div>
    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs">
      <button type="button" class="text-gkk underline" @click="selected = members.map(({ id }) => id)">
        Markera alla
      </button>
      <button type="button" class="text-gkk underline" @click="selected = withNotifications">
        Markera endast de med notiser på
      </button>
      <button type="button" class="text-gkk underline" @click="selected = []">Avmarkera alla</button>
    </div>
    <p class="mt-2 text-sm text-gray-600" data-testid="selected">{{ summary }}</p>
  </fieldset>
</template>

<script setup>
import { computed, ref } from 'vue'

const MOST_NAMES = 5

const props = defineProps({ members: { type: Array, required: true } })
/** The ids of the members */
const selected = defineModel({ type: Array, required: true })

const search = ref('')

const nameOf = ({ first_name: first, last_name: last }) => `${first} ${last}`

const found = computed(() => {
  const words = search.value.toLowerCase().split(/\s+/)

  return props.members.filter((member) => words.every((word) => nameOf(member).toLowerCase().includes(word)))
})

const withNotifications = computed(() => props.members.filter((member) => member.has_notifications).map(({ id }) => id))

// Says who they are, since those who are selected may not be among the ones that the search shows.
const summary = computed(() => {
  const count = selected.value.length
  if (count === 0) {
    return 'Ingen vald'
  }

  const chosen = `${count} av ${props.members.length} valda`
  if (count > MOST_NAMES) {
    return chosen
  }

  const names = props.members.filter(({ id }) => selected.value.includes(id)).map(nameOf)

  return `${chosen}: ${names.join(', ')}`
})
</script>

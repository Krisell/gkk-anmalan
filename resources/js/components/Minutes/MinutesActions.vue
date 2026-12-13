<template>
  <div>
    <p class="mb-3 text-xs text-gray-500">
      Det som ska göras till nästa gång. Åtgärder som inte är klara följer med till nästa styrelsemöte. Listan syns i
      protokollet.
    </p>
    <ul class="space-y-3">
      <li
        v-for="(action, index) in actions"
        :key="action.uid"
        class="grid grid-cols-[auto_1fr_auto] items-start gap-x-3 gap-y-2 border-t border-gray-200 pt-3 first:border-t-0 first:pt-0"
      >
        <input
          v-model="action.done"
          type="checkbox"
          class="mt-2 size-5 rounded border-gray-300 text-gkk focus:ring-gkk"
          :aria-label="`Klar: ${action.text || 'ny åtgärd'}`"
        />
        <div class="grid min-w-0 gap-2 sm:grid-cols-[1fr_11rem_9.5rem]">
          <input
            v-model="action.text"
            maxlength="500"
            aria-label="Åtgärd"
            placeholder="Vad ska göras?"
            :class="[fieldClass, { 'text-gray-400 line-through': action.done }]"
          />
          <input
            v-model="action.responsible"
            maxlength="255"
            list="action-names"
            aria-label="Ansvarig"
            placeholder="Ansvarig"
            :class="fieldClass"
          />
          <input v-model="action.due" type="date" aria-label="Klart senast" :class="fieldClass" />
          <p v-if="action.from" class="text-xs text-gray-500 sm:col-span-3">Från {{ action.from }}</p>
        </div>
        <button
          type="button"
          class="mt-1 size-8 cursor-pointer rounded-md text-gray-500 hover:bg-gray-100 hover:text-gkk"
          aria-label="Ta bort åtgärd"
          @click="actions.splice(index, 1)"
        >
          <i class="fa fa-trash-o"></i>
        </button>
      </li>
    </ul>
    <datalist id="action-names">
      <option v-for="name in names" :key="name" :value="name" />
    </datalist>
    <div class="mt-3 flex justify-end">
      <Button type="secondary" @click.prevent="$emit('add')"><i class="fa fa-plus mr-2"></i>Lägg till åtgärd</Button>
    </div>
  </div>
</template>

<script setup>
import Button from '../ui/Button.vue'

const actions = defineModel('actions', { type: Array, required: true })

defineProps({
  // Suggestions for who is responsible.
  names: { type: Array, default: () => [] },
})
defineEmits(['add'])

const fieldClass =
  'block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-xs hover:border-gray-400 focus:border-gkk focus:ring-1 focus:ring-gkk focus:outline-hidden'
</script>

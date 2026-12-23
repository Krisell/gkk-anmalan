<template>
  <Dialog open class="relative z-[70]" :aria-label="title" @close="$emit('close')">
    <DialogPanel class="fixed inset-0 flex flex-col bg-gray-100">
      <div class="flex items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 py-3">
        <Button type="secondary" @click="$emit('close')">Stäng</Button>
        <slot name="actions" />
      </div>
      <div class="flex-1 overflow-y-auto">
        <slot />
      </div>
    </DialogPanel>
  </Dialog>
</template>

<script setup>
import { Dialog, DialogPanel } from '@headlessui/vue'
import Button from './Button.vue'

/** Shows something on top of the page in the installed app, instead of in a new window that has no way back. */
defineProps({ title: { type: String, required: true } })
defineEmits(['close'])
</script>

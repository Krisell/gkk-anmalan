<template>
  <Menu as="div" class="relative shrink-0">
    <MenuButton
      :aria-label="label"
      class="grid size-9 cursor-pointer place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-gkk"
    >
      <Ellipsis :size="20" />
    </MenuButton>
    <MenuItems
      class="absolute right-0 z-20 mt-1 w-44 rounded-xl bg-white p-1.5 text-sm text-slate-700 shadow-lg ring-1 ring-slate-200 focus:outline-none"
    >
      <MenuItem
        v-for="action in actions"
        :key="action.label"
        v-slot="{ active }"
        as="template"
        :disabled="action.disabled"
      >
        <button
          type="button"
          class="block w-full cursor-pointer rounded-lg px-3 py-2 text-left disabled:opacity-40"
          :class="{ 'bg-slate-100': active, 'text-red-700': action.danger }"
          :disabled="action.disabled"
          @click="action.run"
        >
          {{ action.label }}
        </button>
      </MenuItem>
    </MenuItems>
  </Menu>
</template>
<script setup>
import { Menu, MenuButton, MenuItems, MenuItem } from '@headlessui/vue'
import { Ellipsis } from 'lucide-vue-next'
defineProps({ label: String, actions: Array })
</script>

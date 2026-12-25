<template>
  <div>
    <p
      v-if="eyebrow"
      class="text-sm font-semibold uppercase tracking-[0.2em]"
      :class="dark ? 'text-gkk-lightest' : 'text-gkk-light'"
    >
      {{ eyebrow }}
    </p>
    <h2
      class="text-3xl font-bold tracking-tight sm:text-4xl"
      :class="[dark ? 'text-white' : 'text-gray-900', { 'mt-2': eyebrow }]"
    >
      {{ title }}
    </h2>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, required: true },
  eyebrow: { type: String, default: null },
  dark: { type: Boolean, default: false },
})
</script>

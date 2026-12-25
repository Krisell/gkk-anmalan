<template>
  <section class="mx-auto max-w-lg px-4 py-24 text-center">
    <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">Sidan kunde inte laddas</h1>
    <p class="mt-4 text-lg leading-relaxed text-gray-600">Kontrollera din anslutning och försök igen.</p>
    <Button class="mt-8" @click="reload">Försök igen</Button>
  </section>
</template>

<script setup>
import Button from './ui/Button.vue'

const reload = () => window.location.reload()
</script>

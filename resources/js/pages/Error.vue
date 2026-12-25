<template>
  <section
    class="relative isolate flex min-h-[calc(100svh-14rem)] items-center justify-center overflow-x-clip px-4 py-16 text-center"
  >
    <div
      class="absolute left-1/2 top-1/3 -z-10 h-[28rem] w-[28rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-gkk/10 blur-3xl"
    ></div>
    <div class="max-w-lg">
      <p class="text-sm font-semibold uppercase tracking-[0.2em] text-gkk-light">Fel {{ status }}</p>
      <h1 class="mt-3 text-4xl font-extrabold tracking-tight text-gray-900 sm:text-5xl">{{ title }}</h1>
      <p class="mt-4 text-lg leading-relaxed text-gray-600">{{ text }}</p>
      <div class="mt-8 flex flex-wrap justify-center gap-4">
        <a
          v-if="!isInstalledApp"
          href="/"
          class="inline-flex items-center gap-2 rounded-full bg-gkk px-6 py-3 font-semibold text-white shadow-lg shadow-gkk/20 transition hover:-translate-y-0.5 hover:bg-gkk-light"
          >Till startsidan</a
        >
        <Link
          href="/insidan"
          class="inline-flex items-center gap-2 rounded-full px-6 py-3 font-semibold text-gkk ring-1 ring-gkk/25 transition hover:bg-gkk/5"
          >Till Insidan</Link
        >
      </div>
    </div>
  </section>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
  status: { type: Number, required: true },
  title: { type: String, required: true },
  text: { type: String, required: true },
})
</script>

<template>
  <slot />
  <!-- A way back in the installed app, since these pages have no menu. A browser has its own, and a screen that shows the
       page in a frame must not have it. The same as resources/views/components/app-back.blade.php. -->
  <Link
    v-if="isInstalledApp && !isInFrame"
    id="app-back"
    href="/insidan"
    class="fixed bottom-[calc(16px+env(safe-area-inset-bottom))] left-4 z-[100] cursor-pointer rounded-full bg-gkk px-4.5 py-2.5 text-[15px] leading-tight font-semibold text-white shadow-lg print:hidden"
    @click.capture="goBack"
    >← Tillbaka</Link
  >
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

const isInFrame = window !== window.top

function goBack(event) {
  if (window.history.length > 1) {
    event.preventDefault()
    event.stopImmediatePropagation()
    window.history.back()
  }
}
</script>

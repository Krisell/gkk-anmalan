<template>
  <Link
    :href="path"
    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-gkk/10 text-gkk text-[10px] font-semibold uppercase tracking-wider hover:bg-gkk/20"
  >
    <i class="fa fa-lock"></i>
    Admin
  </Link>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
  path: String,
})
</script>

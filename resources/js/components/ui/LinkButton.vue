<template>
  <div class="flex mt-4 w-full">
    <Button @click="router.visit(to)" class="mx-auto">
      <div class="w-full text-center">
        {{ text }}
      </div>
    </Button>
  </div>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import Button from './Button.vue'

defineProps({
  to: String,
  text: String,
})
</script>

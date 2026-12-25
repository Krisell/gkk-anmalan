<template>
  <!-- Room for the menu on the left, which only those who are logged in have. -->
  <div class="mt-24 mb-8 page-transition" :class="{ 'md:ml-[240px]': page.props.auth.user }">
    <slot />
  </div>
</template>

<script setup>
import { usePage } from '@inertiajs/vue3'

const page = usePage()
</script>

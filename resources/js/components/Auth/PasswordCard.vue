<template>
  <!-- The forgotten password pages, in the same style as the login card -->
  <div class="relative isolate flex justify-center overflow-x-clip px-4 pb-12 pt-4 sm:pt-8">
    <div
      class="absolute left-1/2 top-1/3 -z-10 h-[28rem] w-[28rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-gkk/10 blur-3xl"
    ></div>

    <div class="w-full max-w-md">
      <div class="overflow-hidden rounded-3xl bg-white shadow-xl shadow-gkk/10 ring-1 ring-gray-900/5">
        <div class="p-6 sm:p-8">
          <h1 class="text-2xl font-bold tracking-tight text-gray-900">{{ title }}</h1>
          <p class="mt-1 text-sm text-gray-500">{{ intro }}</p>

          <div class="mt-6 space-y-5">
            <AuthMessage v-if="status" kind="success">{{ status }}</AuthMessage>
            <AuthMessage v-for="message in form.errors" :key="message" kind="error">{{ message }}</AuthMessage>

            <form class="space-y-5" @submit.prevent="$emit('submit')">
              <slot />
              <AuthButton :disabled="form.processing">{{ button }}</AuthButton>
            </form>
          </div>
        </div>

        <div class="border-t border-gray-100 bg-gray-50/60 px-6 py-5 text-center text-sm text-gray-500 sm:px-8">
          <Link href="/login" class="font-semibold text-gkk hover:underline">Tillbaka till inloggningen</Link>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import AuthButton from './AuthButton.vue'
import AuthMessage from './AuthMessage.vue'

defineProps({
  title: { type: String, required: true },
  intro: { type: String, required: true },
  button: { type: String, required: true },
  form: { type: Object, required: true },
  status: { type: String, default: null },
})
defineEmits(['submit'])
</script>

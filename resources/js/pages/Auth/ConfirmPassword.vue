<template>
  <PasswordCard
    title="Bekräfta lösenord"
    intro="Skriv ditt lösenord för att fortsätta."
    button="Bekräfta lösenord"
    :form="form"
    @submit="form.post('/password/confirm', { onError: () => form.reset() })"
  >
    <AuthField
      id="password"
      v-model="form.password"
      label="Lösenord"
      name="password"
      type="password"
      autocomplete="current-password"
      focused
    />
  </PasswordCard>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3'
import AuthField from '@/components/Auth/AuthField.vue'
import PasswordCard from '@/components/Auth/PasswordCard.vue'

const form = useForm({ password: '' })
</script>

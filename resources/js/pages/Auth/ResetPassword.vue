<template>
  <PasswordCard
    title="Återställ lösenord"
    intro="Välj ett nytt lösenord för ditt konto."
    button="Återställ lösenord"
    :form="form"
    @submit="submit"
  >
    <AuthField id="email" v-model="form.email" label="Epost" name="email" type="email" autocomplete="email" />
    <AuthField
      id="password"
      v-model="form.password"
      label="Nytt lösenord"
      name="password"
      type="password"
      autocomplete="new-password"
    />
    <AuthField
      id="password_confirmation"
      v-model="form.password_confirmation"
      label="Bekräfta lösenord"
      name="password_confirmation"
      type="password"
      autocomplete="new-password"
    />
  </PasswordCard>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3'
import AuthField from '@/components/Auth/AuthField.vue'
import PasswordCard from '@/components/Auth/PasswordCard.vue'

const props = defineProps({
  token: { type: String, required: true },
  email: { type: String, default: null },
})

const form = useForm({ token: props.token, email: props.email ?? '', password: '', password_confirmation: '' })

const submit = () => form.post('/password/reset', { onError: () => form.reset('password', 'password_confirmation') })
</script>

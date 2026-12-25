<template>
  <PasswordCard
    title="Glömt lösenordet?"
    intro="Skriv din epostadress, så skickar vi en länk där du kan välja ett nytt lösenord."
    button="Skicka länk för att återställa lösenord"
    :form="form"
    :status="status"
    @submit="form.post('/password/email')"
  >
    <AuthField id="email" v-model="form.email" label="Epost" name="email" type="email" autocomplete="email" focused />
  </PasswordCard>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3'
import AuthField from '@/components/Auth/AuthField.vue'
import PasswordCard from '@/components/Auth/PasswordCard.vue'

defineProps({ status: { type: String, default: null } })

const form = useForm({ email: '' })
</script>

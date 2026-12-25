<template>
  <AuthCard>
    <div class="p-6 sm:p-8 lg:flex lg:flex-1 lg:flex-col lg:justify-center">
      <h1 class="text-2xl font-bold tracking-tight text-gray-900">Skapa konto</h1>
      <p class="mt-1 text-sm text-gray-500">För dig som är medlem i GKK.</p>

      <form class="mt-6 space-y-5" @submit.prevent="submit">
        <AuthMessage v-if="form.hasErrors" kind="error">
          <ul class="space-y-1">
            <li v-for="error in form.errors" :key="error">{{ error }}</li>
          </ul>
        </AuthMessage>
        <AuthMessage v-else-if="emailWithoutAccount">
          Det finns inget konto med adressen {{ emailWithoutAccount }} än. Skapa ett här, eller
          <Link href="/login" class="font-semibold text-gkk hover:underline">logga in</Link> med den adress du
          registrerade dig med.
        </AuthMessage>

        <div class="grid gap-5 sm:grid-cols-2">
          <AuthField
            id="first_name"
            v-model="form.first_name"
            label="Förnamn"
            name="first_name"
            type="text"
            autocomplete="given-name"
          />
          <AuthField
            id="last_name"
            v-model="form.last_name"
            label="Efternamn"
            name="last_name"
            type="text"
            autocomplete="family-name"
          />
        </div>

        <AuthField
          id="birth_year"
          v-model="form.birth_year"
          label="Födelseår"
          name="birth_year"
          type="text"
          inputmode="numeric"
          maxlength="4"
          placeholder="4 siffror, ex. 2003"
        />
        <AuthField
          id="register_email"
          v-model="form.email"
          label="Epost"
          name="email"
          type="email"
          autocomplete="email"
        />

        <div class="grid gap-5 sm:grid-cols-2">
          <AuthField
            id="register_password"
            v-model="form.password"
            label="Lösenord"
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
        </div>

        <AuthMessage>
          Innan du kan börja använda ditt konto kommer det behöva godkännas av administratören. När du registrerar dig
          skickas automatiskt en epostnotis till administratören.
        </AuthMessage>

        <AuthButton :disabled="form.processing">Skapa konto</AuthButton>
      </form>
    </div>

    <template #after>
      <p>
        Inte medlem i GKK än?
        <Link href="/medlem" class="font-semibold text-gkk hover:underline">Läs om medlemskap</Link>
      </p>
    </template>
  </AuthCard>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import AuthButton from '@/components/Auth/AuthButton.vue'
import AuthCard from '@/components/Auth/AuthCard.vue'
import AuthField from '@/components/Auth/AuthField.vue'
import AuthMessage from '@/components/Auth/AuthMessage.vue'

const props = defineProps({
  // What is already known about the person, from the link they followed.
  prefill: { type: Object, required: true },
  // Set when they tried to sign in with Google, but there is no account with that address.
  emailWithoutAccount: { type: String, default: null },
})

const form = useForm({
  first_name: props.prefill.firstName ?? '',
  last_name: props.prefill.lastName ?? '',
  birth_year: '',
  email: props.prefill.email ?? props.emailWithoutAccount ?? '',
  password: '',
  password_confirmation: '',
})

const submit = () => form.post('/register', { onError: () => form.reset('password', 'password_confirmation') })
</script>

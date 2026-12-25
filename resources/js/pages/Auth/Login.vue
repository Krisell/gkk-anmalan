<template>
  <AuthCard>
    <div class="p-6 sm:p-8 lg:flex lg:flex-1 lg:flex-col lg:justify-center">
      <h1 class="text-2xl font-bold tracking-tight text-gray-900">Välkommen tillbaka</h1>
      <p class="mt-1 text-sm text-gray-500">Logga in för att komma till Insidan.</p>

      <form class="mt-6 space-y-5" @submit.prevent="submit">
        <AuthMessage v-if="form.hasErrors || page.props.errors.email" kind="error"
          >Kunde inte logga in med dessa användaruppgifter.</AuthMessage
        >

        <AuthField
          id="email"
          v-model="form.email"
          label="Epost"
          name="email"
          type="email"
          autocomplete="email"
          focused
        />

        <div class="relative">
          <AuthField
            id="password"
            v-model="form.password"
            label="Lösenord"
            name="password"
            type="password"
            autocomplete="current-password"
          />
          <!-- After the input in the DOM, so Tab goes email → password, but shown beside the label. -->
          <Link href="/password/reset" class="absolute top-0 right-0 text-sm font-medium text-gkk hover:underline"
            >Glömt lösenordet?</Link
          >
        </div>

        <AuthButton :disabled="form.processing">Logga in</AuthButton>
      </form>

      <div class="my-6 flex items-center gap-4 text-xs font-medium uppercase tracking-wider text-gray-400">
        <span class="h-px flex-1 bg-gray-200"></span>
        eller
        <span class="h-px flex-1 bg-gray-200"></span>
      </div>

      <GoogleLogin />
      <AuthMessage v-if="page.props.errors.google" kind="error" class="mt-3">{{
        page.props.errors.google
      }}</AuthMessage>
    </div>

    <div class="border-t border-gray-100 bg-gray-50/60 px-6 py-5 text-center text-sm text-gray-500 sm:px-8">
      Har du inget konto än?
      <Link href="/register" class="font-semibold text-gkk hover:underline">Skapa konto</Link>
    </div>
  </AuthCard>
</template>

<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3'
import AuthButton from '@/components/Auth/AuthButton.vue'
import AuthCard from '@/components/Auth/AuthCard.vue'
import AuthField from '@/components/Auth/AuthField.vue'
import AuthMessage from '@/components/Auth/AuthMessage.vue'
import GoogleLogin from '@/components/Auth/GoogleLogin.vue'
import { isInstalledApp } from '@/modules/installedApp.js'

const page = usePage()

// The app keeps the member signed in.
const form = useForm({ email: '', password: '', remember: isInstalledApp() })

const submit = () => form.post('/login', { onError: () => form.reset('password') })
</script>

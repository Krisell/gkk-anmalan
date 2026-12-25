<template>
  <div class="relative isolate overflow-x-clip flex justify-center px-4 pb-12 pt-4 sm:pt-8">
    <div
      class="absolute left-1/2 top-1/3 -z-10 h-[28rem] w-[28rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-gkk/10 blur-3xl"
    ></div>

    <div class="grid w-full max-w-md gap-6 lg:max-w-5xl lg:grid-cols-2 lg:gap-x-8">
      <aside
        class="relative isolate hidden overflow-hidden rounded-3xl bg-gkk p-10 text-white shadow-xl shadow-gkk/20 lg:flex lg:flex-col lg:justify-end"
      >
        <img
          src="https://goteborg-kraftsportklubb.web.app/img/bjorn_och_klas-min.jpeg"
          alt=""
          class="landing-hero-image absolute inset-0 -z-20 h-full w-full object-cover"
        />
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-gkk via-gkk/80 to-gkk/30"></div>

        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-white">Insidan</p>
        <h2 class="mt-2 text-3xl font-bold tracking-tight">Allt för dig som medlem, på ett ställe</h2>
        <ul class="mt-8 space-y-4">
          <li v-for="[icon, feature] in features" :key="icon" class="flex items-center gap-3">
            <span
              class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20 backdrop-blur-sm"
            >
              <i class="fa" :class="icon"></i>
            </span>
            <span class="text-white/90">{{ feature }}</span>
          </li>
        </ul>
      </aside>

      <div
        class="overflow-hidden rounded-3xl bg-white shadow-xl shadow-gkk/10 ring-1 ring-gray-900/5 lg:flex lg:min-h-[721px] lg:flex-col"
      >
        <nav
          class="grid grid-cols-2 gap-1 border-b border-gray-100 bg-gray-50 p-1.5"
          aria-label="Logga in eller skapa konto"
        >
          <Link
            v-for="tab in tabs"
            :key="tab.href"
            :href="tab.href"
            :aria-current="$page.component === tab.page ? 'page' : null"
            class="flex items-center justify-center gap-2 rounded-2xl px-4 py-2.5 text-sm font-semibold transition"
            :class="
              $page.component === tab.page
                ? 'bg-white text-gkk shadow-sm ring-1 ring-gray-900/5'
                : 'text-gray-500 hover:bg-white/60 hover:text-gkk'
            "
          >
            <i class="fa" :class="tab.icon"></i> {{ tab.label }}
          </Link>
        </nav>

        <slot />
      </div>

      <div v-if="$slots.after" class="text-center text-sm text-gray-500 lg:col-start-2">
        <slot name="after" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

const tabs = [
  { page: 'Auth/Login', href: '/login', label: 'Logga in', icon: 'fa-sign-in' },
  { page: 'Auth/Register', href: '/register', label: 'Skapa konto', icon: 'fa-user-plus' },
]

const features = [
  ['fa-trophy', 'Anmäl dig till tävlingar'],
  ['fa-users', 'Ta funktionärsuppdrag'],
  ['fa-file-text-o', 'Hitta protokoll och dokument'],
  ['fa-user-circle-o', 'Håll din profil uppdaterad'],
]
</script>

<template>
  <div class="mx-auto max-w-4xl px-4 py-10 sm:py-14">
    <div class="text-center">
      <img src="/img/app/icon-192.png" alt="" class="mx-auto h-20 w-20 rounded-2xl shadow-md ring-1 ring-gray-900/5" />
      <h1 class="mt-5 text-3xl font-bold tracking-tight text-gkk">Installera GKK-appen</h1>
      <p class="mx-auto mt-2 max-w-md text-gray-600">
        För dig som är medlem: Insidan som en app på mobilen. Du loggar in en gång och är sedan inloggad.
      </p>

      <Button v-if="canInstall" class="mt-6" @click="install">Installera appen</Button>
      <p v-if="installed" role="status" class="mt-6 font-semibold text-green-700">
        Klart! Öppna GKK från hemskärmen och logga in.
      </p>
    </div>

    <div class="mt-10 grid gap-6 md:grid-cols-2">
      <section
        v-for="platform in platforms"
        :key="platform.name"
        class="rounded-2xl bg-white p-6 shadow-xs ring-1 ring-gray-900/5"
      >
        <h2 class="flex items-center gap-2.5 text-lg font-bold text-gkk">
          <i class="fa text-2xl" :class="platform.icon" aria-hidden="true"></i>
          {{ platform.name }}
        </h2>
        <ol class="mt-5 flex flex-col gap-5">
          <li v-for="(step, index) in platform.steps" :key="step.title" class="flex gap-4">
            <span
              class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gkk text-sm font-bold text-white"
              >{{ index + 1 }}</span
            >
            <div class="min-w-0 pt-1">
              <p class="font-semibold text-gray-900">{{ step.title }}</p>
              <p v-if="step.text" class="mt-0.5 text-sm text-gray-600">{{ step.text }}</p>
            </div>
          </li>
        </ol>
        <p class="mt-6 border-t border-gray-100 pt-4 text-sm text-gray-500">{{ platform.note }}</p>
      </section>
    </div>

    <div class="mt-10 hidden flex-col items-center text-center md:flex">
      <img v-if="qrCode" :src="qrCode" alt="QR-kod till den här sidan" class="h-40 w-40 rounded-xl bg-white p-2" />
      <p class="mt-2 text-sm text-gray-500">Skanna koden med mobilen för att öppna sidan där</p>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import Button from './ui/Button.vue'

const iphone = {
  name: 'iPhone',
  icon: 'fa-apple',
  steps: [
    { title: 'Öppna den här sidan i Safari' },
    {
      title: 'Tryck på ••• och sedan Dela',
      text: 'I äldre iOS finns dela-knappen, en fyrkant med en pil uppåt, direkt längst ner på skärmen.',
    },
    { title: 'Välj Lägg till på hemskärmen', text: 'Syns det inte? Tryck på Visa mer eller bläddra nedåt.' },
    { title: 'Tryck på Lägg till', text: 'Öppna sedan GKK från hemskärmen och logga in.' },
  ],
  note: 'Det går också i Chrome, Edge och Firefox: tryck på dela-knappen och följ stegen från 3.',
}

const android = {
  name: 'Android',
  icon: 'fa-android',
  steps: [
    { title: 'Öppna den här sidan i Chrome' },
    {
      title: 'Tryck på Installera appen här på sidan',
      text: 'Finns inte knappen? Tryck på ⋮ och välj Installera eller Lägg till på startskärmen.',
    },
    { title: 'Tryck på Installera', text: 'Öppna sedan GKK från startskärmen och logga in.' },
  ],
  note: 'Det går också i Samsung Internet.',
}

const platforms = /Android/.test(navigator.userAgent) ? [android, iphone] : [iphone, android]

// The browser's own question about installing the app. An iPhone has none, so there it can only be done by hand.
const canInstall = ref(Boolean(window.installPrompt))
const installed = ref(false)
window.addEventListener('installable', () => (canInstall.value = true))
window.addEventListener('appinstalled', () => (installed.value = true))

async function install() {
  // It can only be asked once. If the answer is no, the browser says when it can be asked again.
  canInstall.value = false
  await window.installPrompt.prompt()
}

const qrCode = ref(null)
onMounted(async () => {
  const { default: QRCode } = await import('qrcode')
  qrCode.value = await QRCode.toDataURL(`${window.location.origin}/app`, { margin: 1, width: 320 })
})
</script>

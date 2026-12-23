<template>
  <section class="overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-900/5" data-testid="notifications">
    <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-4 sm:px-6">
      <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gkk/5 text-gkk">
        <i class="fa fa-bell-o"></i>
      </span>
      <div>
        <h2 class="text-base font-semibold text-gray-900">Notiser</h2>
        <p class="text-sm text-gray-500">På mobilen eller datorn, om nya tävlingar och funktionärsanmälningar</p>
      </div>
    </header>

    <div class="px-5 py-5 text-sm text-gray-700 sm:px-6">
      <p v-if="state === 'unsupported' && isIos">
        Öppna GKK från hemskärmen för att få notiser.
        <a href="/app" class="font-semibold text-gkk hover:underline">Så installerar du appen</a>
      </p>
      <p v-else-if="state === 'unsupported'">Den här webbläsaren stöder inte notiser.</p>
      <p v-else-if="state === 'blocked'">
        Notiser från GKK är blockerade. Tillåt dem i enhetens inställningar och ladda om sidan.
      </p>
      <template v-else-if="state">
        <p class="mb-3">Du får {{ state === 'on' ? 'notiser' : 'inga notiser' }} på den här enheten.</p>
        <div class="flex flex-wrap gap-2">
          <Button v-if="state === 'off'" :disabled="busy" @click="run(() => turnOn(publicKey))">Slå på notiser</Button>
          <template v-else>
            <Button type="secondary" :disabled="busy" @click="test">Skicka ett test</Button>
            <Button type="secondary" :disabled="busy" @click="run(turnOff)">Stäng av</Button>
          </template>
        </div>
      </template>
      <p v-if="message" role="status" class="mt-3">{{ message }}</p>
    </div>
  </section>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import Button from './ui/Button.vue'
import { sendTest, status, turnOff, turnOn } from '../modules/pushNotifications.js'
import { notificationsChanged } from '../modules/unreadNotifications.js'

defineProps({ publicKey: { type: String, required: true } })

const isIos = 'standalone' in navigator
const state = ref(null)
const busy = ref(false)
const message = ref('')

onMounted(async () => {
  state.value = await status()
})

async function run(change) {
  busy.value = true
  message.value = ''
  try {
    state.value = await change()
  } catch (error) {
    message.value = 'Det gick inte att ändra. Försök igen.'
    throw error
  } finally {
    busy.value = false
  }
}

async function test() {
  busy.value = true
  message.value = ''
  try {
    await sendTest()
    message.value = 'Två notiser är skickade till dina enheter.'
    notificationsChanged()
  } catch (error) {
    message.value = 'Testet kunde inte skickas. Stäng av notiserna, slå på dem igen och försök på nytt.'
    throw error
  } finally {
    busy.value = false
  }
}
</script>

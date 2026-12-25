<template>
  <div class="mx-auto max-w-2xl px-4 sm:px-6">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
      <Breadcrumbs title="Notiser" />
      <Link
        v-if="isAdmin"
        href="/admin/notifications"
        class="inline-flex items-center gap-1 rounded-full bg-gkk/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-gkk hover:bg-gkk/20"
      >
        <i class="fa fa-lock"></i>
        Admin
      </Link>
    </div>

    <ul
      v-if="notifications.length > 0"
      class="divide-y divide-gray-100 overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-900/5"
    >
      <li v-for="notification in notifications" :key="notification.id">
        <Link
          :href="notification.url"
          class="pressable flex gap-3 px-4 py-4 transition-colors hover:bg-gray-50 sm:px-5"
          :class="{ 'bg-gkk/5': notification.unread }"
        >
          <span
            class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full"
            :class="notification.unread ? 'bg-red-600' : 'bg-gray-200'"
            :role="notification.unread ? 'img' : null"
            :aria-label="notification.unread ? 'Ny' : null"
          ></span>
          <span class="min-w-0 flex-1">
            <span class="block font-semibold text-gray-900">{{ notification.title }}</span>
            <span class="mt-0.5 block text-sm text-gray-600">{{ notification.body }}</span>
            <time class="mt-1 block text-xs text-gray-400" :datetime="notification.sent_at">
              {{ formatDateTime(notification.sent_at) }}
            </time>
          </span>
          <i class="fa fa-angle-right self-center text-lg text-gray-300" aria-hidden="true"></i>
        </Link>
      </li>
    </ul>
    <div v-else class="rounded-2xl bg-white px-6 py-12 text-center shadow-xs ring-1 ring-gray-900/5">
      <i class="fa fa-bell-o text-3xl text-gray-300" aria-hidden="true"></i>
      <p class="mt-3 font-semibold text-gray-900">Inga notiser än</p>
      <p class="mt-1 text-sm text-gray-500">Här ser du när det finns en ny tävling eller funktionärsanmälan.</p>
    </div>

    <!-- To get them on the phone too -->
    <PushNotifications v-if="pushKey" class="mt-6" :public-key="pushKey" />
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import PushNotifications from '@/components/PushNotifications.vue'
import { formatDateTime } from '@/utils/date.js'

defineProps({
  notifications: { type: Array, required: true },
  isAdmin: Boolean,
  // Missing for a member who can't get notifications on their phone yet.
  pushKey: { type: String, default: null },
})
</script>

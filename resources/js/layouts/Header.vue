<template>
  <div>
    <nav
      class="keep-navbar fixed inset-x-0 top-0 z-50 border-b border-gray-900/5 bg-white/90 shadow-sm backdrop-blur-md"
    >
      <div class="relative mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
        <!-- The landing page is not in Vue, so it is an ordinary link. -->
        <component
          :is="isInstalledApp ? 'Link' : 'a'"
          :href="isInstalledApp ? '/insidan' : '/'"
          class="relative flex shrink-0 items-center gap-3 lg:w-[88px] 2xl:absolute 2xl:right-full 2xl:top-1/2"
          aria-label="Göteborg Kraftsportklubb"
        >
          <img
            class="h-10 w-10 rounded-full lg:absolute lg:left-0 lg:-top-[22px] lg:h-[88px] lg:w-[88px] lg:max-w-none 2xl:left-auto 2xl:right-0 lg:ring-4 lg:ring-white transition-transform duration-300 lg:hover:scale-105"
            src="https://goteborg-kraftsportklubb.web.app/img/logo-min.png"
            alt="GKK logo"
          />
          <span class="text-sm font-bold leading-tight text-gkk lg:hidden">Göteborg<br />Kraftsportklubb</span>
        </component>

        <div data-cy="navbar" class="hidden items-center gap-1 lg:flex 2xl:-ml-3.5">
          <component
            :is="link.as"
            v-for="link in publicLinks"
            :key="link.href"
            :href="link.href"
            class="rounded-full px-3.5 py-2 text-sm font-medium transition-colors duration-200"
            :class="link.current ? 'bg-gkk/10 text-gkk' : 'text-gray-600 hover:bg-gray-100 hover:text-gkk'"
            >{{ link.name }}</component
          >
        </div>

        <div class="ml-auto flex items-center gap-2 sm:gap-3">
          <button
            v-if="user"
            @click="logout"
            class="hidden text-sm font-medium text-gray-500 transition-colors hover:text-gkk sm:block"
          >
            Logga ut
          </button>
          <div v-if="!isInstalledApp" data-cy="inside" class="shrink-0">
            <Link
              class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold shadow-sm transition duration-200"
              :class="
                !isSite
                  ? 'bg-gkk text-white ring-2 ring-gkk/20 ring-offset-2'
                  : 'bg-gkk text-white hover:-translate-y-0.5 hover:bg-gkk-light hover:shadow-md'
              "
              href="/insidan"
            >
              <i class="fa" :class="user ? 'fa-user-circle' : 'fa-lock'"></i>
              <span :class="{ 'sr-only sm:not-sr-only': getsNotifications }">Insidan</span>
            </Link>
          </div>
          <Link
            v-if="getsNotifications"
            href="/notifications"
            class="relative flex h-10 w-10 items-center justify-center rounded-full transition-colors hover:bg-gray-100 hover:text-gkk"
            :class="isIn('/notifications') ? 'bg-gkk/10 text-gkk' : 'text-gray-600'"
            :aria-label="unread > 0 ? `Notiser, ${unread} ${unread === 1 ? 'ny' : 'nya'}` : 'Notiser'"
          >
            <i class="fa fa-bell-o text-lg"></i>
            <span
              v-if="unread > 0"
              class="absolute right-0.5 top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-bold leading-none text-white ring-2 ring-white"
              aria-hidden="true"
              >{{ unread > 9 ? '9+' : unread }}</span
            >
          </Link>
          <button
            v-if="isInstalledApp"
            @click="reload"
            class="flex h-10 w-10 items-center justify-center rounded-full text-gray-600 transition-colors hover:bg-gray-100 hover:text-gkk"
            aria-label="Ladda om"
          >
            <i class="fa fa-refresh text-lg" :class="{ 'fa-spin': reloading }"></i>
          </button>
          <button
            v-if="!isInstalledApp || user"
            @click="navIsOpen = !navIsOpen"
            class="flex h-10 w-10 items-center justify-center rounded-full text-gray-600 transition-colors hover:bg-gray-100 hover:text-gkk lg:hidden"
            :aria-expanded="navIsOpen"
            aria-label="Meny"
          >
            <span class="menu-icon" :class="{ 'menu-icon-open': navIsOpen }"
              ><span></span><span></span><span></span
            ></span>
          </button>
        </div>
      </div>

      <transition name="dropdown" :duration="{ enter: 700, leave: 220 }">
        <div
          v-if="navIsOpen"
          class="absolute inset-x-0 top-full max-h-[calc(100dvh-64px)] overflow-y-auto rounded-b-2xl bg-white px-4 pb-6 pt-3 shadow-xl lg:hidden"
        >
          <template v-if="showInsideNav || (isInstalledApp && user)">
            <div class="md:hidden">
              <div class="mb-1 px-4 pt-1 text-[11px] font-semibold uppercase tracking-wider text-gray-400">Insidan</div>
              <Link
                v-for="(tab, index) in memberTabs"
                :key="tab.href"
                :style="{ '--row': index }"
                :href="tab.href"
                class="pressable flex items-center gap-3 rounded-xl px-4 py-3 text-base font-medium transition-colors"
                :class="tab.current ? 'bg-gkk/10 text-gkk' : 'text-gray-700 hover:bg-gray-50'"
              >
                <i
                  class="fa w-5 text-center"
                  :class="[`fa-${tab.icon}`, tab.current ? 'text-gkk' : 'text-gray-400']"
                ></i>
                {{ tab.name }}
              </Link>

              <template v-if="isAdmin">
                <div class="mb-1 mt-4 px-4 text-[11px] font-semibold uppercase tracking-wider text-gray-400">Admin</div>
                <Link
                  v-for="(tab, index) in adminTabs"
                  :key="tab.href"
                  :style="{ '--row': memberTabs.length + index }"
                  :href="tab.href"
                  class="pressable flex items-center gap-3 rounded-xl px-4 py-3 text-base font-medium transition-colors"
                  :class="tab.current ? 'bg-gkk/10 text-gkk' : 'text-gray-700 hover:bg-gray-50'"
                >
                  <i
                    class="fa w-5 text-center"
                    :class="[`fa-${tab.icon}`, tab.current ? 'text-gkk' : 'text-gray-400']"
                  ></i>
                  {{ tab.name }}
                </Link>
                <button
                  v-if="!impersonating"
                  :style="{ '--row': memberTabs.length + adminTabs.length }"
                  class="menu-row flex w-full items-center gap-3 rounded-xl px-4 py-3 text-base font-medium text-gray-700 transition-colors hover:bg-gray-50"
                  @click="viewAsMember"
                >
                  <i class="fa fa-eye w-5 text-center text-gray-400"></i>
                  Visa som medlem
                </button>
              </template>

              <div
                v-if="publicLinks.length"
                class="mb-1 mt-4 border-t border-gray-100 px-4 pt-4 text-[11px] font-semibold uppercase tracking-wider text-gray-400"
              >
                Hemsidan
              </div>
            </div>
          </template>

          <component
            :is="link.as"
            v-for="(link, index) in publicLinks"
            :key="link.href"
            :style="{ '--row': index }"
            :href="link.href"
            class="pressable flex items-center justify-between rounded-xl px-4 py-3 text-base font-medium transition-colors"
            :class="link.current ? 'bg-gkk/10 text-gkk' : 'text-gray-700 hover:bg-gray-50'"
          >
            {{ link.name }}
            <i class="fa fa-angle-right text-lg" :class="link.current ? 'text-gkk' : 'text-gray-300'"></i>
          </component>

          <div v-if="user" class="mt-4 flex items-center justify-between gap-3 border-t border-gray-100 px-4 pt-4">
            <span class="truncate text-sm text-gray-500">{{ user.email }}</span>
            <button @click="logout" class="shrink-0 text-base font-medium text-gray-500 hover:text-gkk">
              Logga ut
            </button>
          </div>
        </div>
      </transition>
    </nav>

    <transition name="fade">
      <div
        v-if="navIsOpen"
        class="fixed inset-0 z-40 bg-gray-900/30 backdrop-blur-[2px] lg:hidden"
        @click="navIsOpen = false"
      ></div>
    </transition>

    <div v-if="showInsideNav" class="fixed top-[64px] z-10 hidden md:block">
      <!-- Sidebar -->
      <nav
        class="keep-sidebar fixed top-[64px] h-[calc(100vh-64px)] w-[240px] bg-white border-r border-gray-200 flex flex-col overflow-y-auto"
        aria-label="Tabs"
      >
        <div class="flex-1 pt-16 pb-4">
          <!-- Regular links -->
          <div class="px-3 mb-2">
            <div class="text-[10px] font-semibold uppercase tracking-wider text-gray-400 px-3 mb-2">Medlem</div>
            <Link
              v-for="tab in memberTabs"
              :key="tab.name"
              :href="tab.href"
              class="pressable flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors mb-0.5"
              :class="tab.current ? 'bg-gkk/10 text-gkk' : 'text-gray-700 hover:bg-gray-100'"
            >
              <i class="fa w-5 text-center" :class="[`fa-${tab.icon}`, tab.current ? 'text-gkk' : 'text-gray-400']"></i>
              <span>{{ tab.name }}</span>
            </Link>
          </div>

          <!-- Admin links -->
          <div v-if="isAdmin" class="px-3 mt-4">
            <div class="text-[10px] font-semibold uppercase tracking-wider text-gray-400 px-3 mb-2">Admin</div>
            <Link
              v-for="tab in adminTabs"
              :key="tab.name"
              :href="tab.href"
              class="pressable flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors mb-0.5"
              :class="tab.current ? 'bg-gkk/10 text-gkk' : 'text-gray-700 hover:bg-gray-100'"
            >
              <i class="fa w-5 text-center" :class="[`fa-${tab.icon}`, tab.current ? 'text-gkk' : 'text-gray-400']"></i>
              <span>{{ tab.name }}</span>
            </Link>
            <button
              v-if="!impersonating"
              class="flex w-full items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100"
              @click="viewAsMember"
            >
              <i class="fa fa-eye w-5 text-center text-gray-400"></i>
              <span>Visa som medlem</span>
            </button>
          </div>
        </div>

        <!-- User info at bottom -->
        <div v-if="user" class="border-t border-gray-200 px-4 py-3">
          <div class="text-xs text-gray-500 truncate">{{ user.email }}</div>
        </div>
      </nav>
    </div>

    <div
      v-if="banner"
      :data-testid="banner.testId"
      class="fixed inset-x-0 bottom-4 z-50 flex justify-center px-4 pointer-events-none"
    >
      <div
        class="pointer-events-auto flex items-center gap-3 rounded-full bg-amber-500 px-4 py-2 text-sm font-medium text-white shadow-lg"
      >
        <i class="fa" :class="banner.icon"></i>
        <span class="truncate">{{ banner.text }}</span>
        <button
          @click="banner.stop"
          class="shrink-0 rounded-full bg-white/20 px-3 py-1 font-semibold transition-colors hover:bg-white/30"
        >
          {{ banner.stopText }}
        </button>
      </div>
    </div>

    <Modal v-if="isAdmin" ref="impersonationModal" title="Ange epost eller användarid">
      <div class="flex flex-col gap-2 items-center">
        <input
          @keypress.enter="impersonate"
          class="mx-auto border p-2 rounded-sm"
          id="impersonatedUser"
          v-model="impersonatedUser"
        />
      </div>
      <template #footer="{ close }">
        <div class="flex gap-2 items-center justify-center mt-4">
          <Button @click="close" type="secondary">Tillbaka</Button>
          <Button @click="impersonate" type="danger">Aktivera</Button>
        </div>
      </template>
    </Modal>
  </div>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import TypeTrigger from '@krisell/type-trigger'
import Button from '@/components/ui/Button.vue'
import { staySignedIn } from '@/modules/installedApp.js'
import { pageShown, showOnAppIcon, watchUnreadNotifications } from '@/modules/unreadNotifications.js'
import publicLinks from './publicLinks.json'

// `admin` is the page where the same thing is administered.
const memberTabs = [
  { name: 'Start', href: '/insidan', icon: 'newspaper-o' },
  { name: 'Tävlingsanmälan', href: '/competitions', admin: '/admin/competitions', icon: 'th-list' },
  { name: 'Funktionärsanmälan', href: '/events', admin: '/admin/events', icon: 'users' },
  { name: 'Poängtoppen', href: '/points', icon: 'trophy' },
  { name: 'Dokument', href: '/member-documents', admin: '/admin/documents', icon: 'file-o' },
  { name: 'Profil', href: '/profile', icon: 'user-circle' },
]

const adminTabs = [
  { name: 'Rekord', href: '/admin/results', icon: 'trophy' },
  { name: 'Konton', href: '/admin/accounts', icon: 'list-alt' },
  { name: 'Slideshow', href: '/admin/slideshow', icon: 'television' },
  { name: 'Betalningar', href: '/admin/payments', icon: 'credit-card' },
  { name: 'Fortnox', href: '/admin/payment-tools', icon: 'wrench' },
  { name: 'Notiser', href: '/admin/notifications', icon: 'bell' },
  { name: 'Aktivitetslogg', href: '/admin/activity-logs', icon: 'history' },
]

export default {
  // The modal is only for admins, so other visitors don't download it.
  components: { Button, Link, Modal: defineAsyncComponent(() => import('@/components/ui/Modal.vue')) },
  props: ['user', 'isSite', 'impersonating', 'viewingAsMember'],
  data() {
    return {
      navIsOpen: false,
      reloading: false,
      unread: 0,
      impersonatedUser: '',
    }
  },
  computed: {
    path() {
      return this.$page.url.split(/[?#]/)[0]
    },
    publicLinks() {
      // The app is only for Insidan.
      if (this.isInstalledApp) {
        return []
      }

      // The landing page is not in Vue, so it is an ordinary link.
      return publicLinks.map((link) => ({
        ...link,
        as: link.href === '/' ? 'a' : 'Link',
        current: this.path === link.href,
      }))
    },
    memberTabs() {
      return memberTabs.map((tab) => ({ ...tab, current: this.isIn(tab.href) || this.isIn(tab.admin) }))
    },
    adminTabs() {
      return adminTabs.map((tab) => ({ ...tab, current: this.isIn(tab.href) }))
    },
    showInsideNav() {
      return this.user && !this.isSite
    },
    isAdmin() {
      return this.user && ['admin', 'superadmin'].includes(this.user.role)
    },
    getsNotifications() {
      // Not until an admin has accepted the account.
      return this.user && this.user.granted_by != 0
    },
    banner() {
      if (this.impersonating) {
        return {
          testId: 'impersonation-banner',
          icon: 'fa-user-secret',
          text: `Inloggad som ${this.user?.email}`,
          stopText: 'Tillbaka till mitt konto',
          stop: this.stopImpersonating,
        }
      }

      if (this.viewingAsMember) {
        return {
          testId: 'view-as-member-banner',
          icon: 'fa-eye',
          text: 'Visas som medlem',
          stopText: 'Tillbaka till admin',
          stop: this.stopViewingAsMember,
        }
      }

      return null
    },
  },
  watch: {
    // The header stays when another page is opened.
    '$page.url'() {
      this.navIsOpen = false
    },
    // New for each page, also when the numbers in it are the same.
    '$page.props': {
      immediate: true,
      handler({ unreadNotifications, loadedEarly }) {
        this.unread = unreadNotifications

        if (this.getsNotifications && loadedEarly && unreadNotifications > 0) {
          void pageShown((count) => (this.unread = count))
        }
      },
    },
    unread: {
      immediate: true,
      handler(count) {
        // Not the number of the member that an admin looks at the site as
        if (!this.impersonating) {
          void showOnAppIcon(count)
        }
      },
    },
  },
  methods: {
    isIn(href) {
      return this.path === href || this.path.startsWith(`${href}/`)
    },
    reload() {
      // The phone doesn't show that the page is loading. The whole page, so that the app gets the latest version.
      this.reloading = true
      window.location.reload()
    },
    logout() {
      router.post('/logout')
    },
    impersonate() {
      router.post(`/admin/impersonate/${this.impersonatedUser}`)
    },
    stopImpersonating() {
      router.delete('/impersonate')
    },
    viewAsMember() {
      router.post('/admin/view-as-member')
    },
    stopViewingAsMember() {
      router.delete('/view-as-member')
    },
  },
  mounted() {
    if (this.isInstalledApp && this.user && !this.impersonating) {
      void staySignedIn()
    }

    if (this.getsNotifications) {
      this.stopWatching = watchUnreadNotifications((count) => (this.unread = count))
    }

    // The browser may keep the page and show it again as it was, when the visitor goes back.
    window.addEventListener('pagehide', () => (this.navIsOpen = false))

    TypeTrigger.register('imp', () => {
      if (this.isSite || !this.isAdmin || this.impersonating) {
        return
      }

      setTimeout(() => {
        this.$refs.impersonationModal.show()
        document.querySelector('#impersonatedUser').focus()
      }, 100)
    })

    TypeTrigger.register('unimpme', () => {
      if (this.isSite || !this.impersonating) {
        return
      }

      this.stopImpersonating()
    })
  },
  beforeUnmount() {
    this.stopWatching?.()
  },
}
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.25s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

/* The menu rolls down from the navbar, and its rows follow one after the other. */
.dropdown-enter-active {
  transition: clip-path 0.4s cubic-bezier(0.22, 1, 0.36, 1);
}
.dropdown-leave-active {
  transition: clip-path 0.22s ease-in;
}
.dropdown-enter-from,
.dropdown-leave-to {
  clip-path: inset(0 0 100% 0);
}
.dropdown-enter-to,
.dropdown-leave-from {
  /* Leaves room for the shadow */
  clip-path: inset(0 0 -3rem 0);
}
.dropdown-enter-active :is(a, .menu-row) {
  animation: menu-row 0.35s cubic-bezier(0.22, 1, 0.36, 1) calc(60ms + var(--row) * 22ms) both;
}
@keyframes menu-row {
  from {
    opacity: 0;
    transform: translateY(-12px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .dropdown-enter-active,
  .dropdown-leave-active {
    transition: none;
  }
  .dropdown-enter-active :is(a, .menu-row) {
    animation: none;
  }
}
</style>

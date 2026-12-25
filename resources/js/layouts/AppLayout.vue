<template>
  <div class="mt-16" :class="{ 'flex min-h-[calc(100dvh-4rem)] flex-col': isSite }">
    <Header
      :user="page.props.auth.user"
      :impersonating="page.props.impersonating"
      :is-site="isSite"
      :viewing-as-member="page.props.viewingAsMember"
    />

    <main :class="[isSite ? 'flex-1' : 'mt-16', { 'page-transition-subtle': fadesIn }]">
      <slot />
    </main>

    <SiteFooter v-if="isSite && !isInstalledApp" />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import Header from './Header.vue'
import SiteFooter from './SiteFooter.vue'

const page = usePage()

// The public site, with the footer and without the members' menu.
const isSite = computed(() => page.component.startsWith('Site/') || page.component === 'Error')

// The other pages have an entrance animation of their own.
const fadesIn = computed(() => !/^(Maintenance|Member\/|Admin\/)/.test(page.component))
</script>

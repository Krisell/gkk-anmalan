<template>
  <div>
    <Navigation
      :user="user"
      :unanswered="unanswered"
      :admin-tasks="adminTasks"
      :has-pending-payments="hasPendingPayments"
      :helper-registrations="helperRegistrations"
    />
    <CleaningOverview v-if="cleaning" :cleaning="cleaning" :user="user" />
    <News v-if="user && user.granted_by != 0" :user="user" :news="news" :older-count="olderNewsCount" />
  </div>
</template>

<script setup>
import CleaningOverview from '@/components/Cleaning/CleaningOverview.vue'
import Navigation from '@/components/Navigation.vue'
import News from '@/components/News.vue'

defineProps([
  'user',
  'unanswered',
  'adminTasks',
  'hasPendingPayments',
  'helperRegistrations',
  'cleaning',
  'news',
  'olderNewsCount',
])
</script>

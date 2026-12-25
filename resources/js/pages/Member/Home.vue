<template>
  <div>
    <Navigation
      :user="user"
      :unanswered="unanswered"
      :admin-tasks="adminTasks"
      :has-pending-payments="hasPendingPayments"
    />
    <News v-if="user && user.granted_by != 0" :user="user" :news="news" />
  </div>
</template>

<script setup>
import Navigation from '@/components/Navigation.vue'
import News from '@/components/News.vue'

defineProps(['user', 'unanswered', 'adminTasks', 'hasPendingPayments', 'news'])
</script>

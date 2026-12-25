<template>
  <ul
    role="list"
    class="space-y-12 sm:grid sm:grid-cols-2 sm:gap-x-6 sm:gap-y-12 sm:space-y-0 lg:grid-cols-3 lg:gap-x-8"
  >
    <li v-for="photo in photos" :key="photo">
      <img
        loading="lazy"
        style="height: 300px"
        class="object-cover shadow-lg rounded-lg"
        :src="`https://goteborg-kraftsportklubb.web.app/img/${photo}`"
        alt=""
      />
    </li>
  </ul>
</template>

<script setup>
const photos = [
  'bjorn_och_klas-min.jpeg',
  'bjornlyftare-min.jpg',
  'bankpress-min.jpg',
  'tavling-min.jpg',
  'mark-min.jpg',
  'clara-min.jpg',
]
</script>

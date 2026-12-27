<template>
  <ul
    role="list"
    class="space-y-12 sm:grid sm:grid-cols-2 sm:gap-x-6 sm:gap-y-12 sm:space-y-0 lg:grid-cols-3 lg:gap-x-8"
  >
    <li v-for="[photo, description] in photos" :key="photo">
      <img
        loading="lazy"
        style="height: 300px"
        class="object-cover shadow-lg rounded-lg"
        :src="`https://goteborg-kraftsportklubb.web.app/img/${photo}`"
        :alt="description"
      />
    </li>
  </ul>
</template>

<script setup>
const photos = [
  ['bjorn_och_klas-min.jpeg', 'En lyftare och en person i klubbtröja på väg mot stången'],
  ['bjornlyftare-min.jpg', 'En person i klubbtröja lägger armen om en lyftare med magnesium på ryggen'],
  ['bankpress-min.jpg', 'Bänkpress på tävling, med klovare runt lyftaren och domare vid sidan'],
  ['tavling-min.jpg', 'Bänkpress på en av klubbens tävlingar, med klovare och publik runt flaket'],
  ['mark-min.jpg', 'En lyftare står upprätt med stången i marklyft, med domare och publik runt om'],
  ['clara-min.jpg', 'En person i tröja från SM, sedd bakifrån'],
]
</script>

<template>
  <div>
    <PageHero
      image="https://goteborg-kraftsportklubb.web.app/img/bankpress-min.jpg"
      eyebrow="Tunga lyft"
      title="Klubbrekord"
    >
      Bästa GKK-resultatet i varje viktklass och gren.
    </PageHero>

    <div class="pt-6 pb-16">
      <Records :results="results" />
    </div>
  </div>
</template>

<script setup>
import PageHero from '@/components/site/PageHero.vue'
import Records from '@/components/Records.vue'

defineProps({ results: { type: Array, required: true } })
</script>

<template>
  <div class="container mx-auto text-center">
    <img
      class="mx-auto"
      style="height: 150px"
      src="https://goteborg-kraftsportklubb.web.app/img/logo-min.png"
      alt="Göteborg Kraftsportklubb"
    />
    <h3 class="mt-6 text-xl font-thin">
      På grund av inaktivitet har ditt konto inaktiverats. <br />Vänligen kontakta styrelsen via Discord eller
      info@gkk-styrkelyft.se för att återaktivera ditt konto.
    </h3>
    <LinkButton to="/" text="Försök igen" />
  </div>
</template>

<script setup>
import LinkButton from '@/components/ui/LinkButton.vue'
</script>

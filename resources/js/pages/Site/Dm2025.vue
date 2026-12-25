<template>
  <div>
    <div
      style="
        background-image: url(https://goteborg-kraftsportklubb.web.app/img/mark-min.jpg);
        height: 500px;
        background-size: cover;
        background-position-y: center;
        max-height: 50vh;
      "
      class="flex items-center"
    ></div>
    <div class="container mx-auto">
      <div>
        <div class="mx-auto py-12 px-4 max-w-7xl sm:px-6 lg:px-8">
          <div class="space-y-12">
            <div class="space-y-5 sm:space-y-4 md:max-w-xl lg:max-w-3xl xl:max-w-none">
              <div class="flex items-center">
                <h2 class="text-3xl font-extrabold tracking-tight sm:text-4xl">
                  Distriktsmästerskapen i Klassisk Styrkelyft
                </h2>
              </div>
              <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                15-16 november 2025 - Göteborg Kraftsportklubb - Friskis och Svettis i Majorna
              </h2>
              <p class="text-xl leading-normal text-gray-500">
                Distriktsmästerskapen i Klassisk Styrkelyft går av stapeln 15-16 november hos GKK, på Friskis och
                Svettis i Majorna.
              </p>

              <div class="mt-8"></div>
              <p class="mt-4 text-xl leading-normal text-gray-500">
                <b>Tävlingen sker på Eleiko-ställning med ny mjuk dyna.</b>
              </p>
              <p class="mt-4 text-xl leading-normal text-gray-500">
                <b>Plats:</b> Göteborg Kraftsportklubb, Karl Johansgatan 152, 414 51 Göteborg
              </p>
              <p class="text-xl leading-normal text-gray-500"><b>Antal deltagare:</b> TBD</p>
              <p class="text-xl leading-normal text-gray-500"><b>Antal deltagande föreningar: </b> TBD</p>
              <p class="text-xl leading-normal text-gray-500"><b>Entreavgift:</b> Valfri</p>
              <p class="text-xl leading-normal text-gray-500">
                <b>Livestream:</b> <a class="underline" target="_blank" href="#">Länk kommer</a>
              </p>
              <p class="text-xl leading-normal text-gray-500">
                <b>Kiosk:</b> På Friskis finns att köpa enklare förtäring såsom mackor, korv och dryck. Restauranger och
                livsmedelsaffär finns 5-10 minuter gång från lokalen.
              </p>
            </div>
            <PhotoGrid />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import PhotoGrid from '@/components/site/PhotoGrid.vue'
</script>

<template>
  <footer class="border-t border-gray-900/10 bg-slate-900 text-white/80">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
      <div class="grid gap-10 md:grid-cols-12">
        <div class="md:col-span-5">
          <div class="flex items-center gap-4">
            <img
              src="https://goteborg-kraftsportklubb.web.app/img/logo-min.png"
              alt="Göteborg Kraftsportklubb"
              class="h-14 w-14 rounded-full bg-white p-0.5 ring-2 ring-white/20"
            />
            <div>
              <div class="text-xl font-bold tracking-tight text-white">Göteborg Kraftsportklubb</div>
              <div class="text-xs font-semibold uppercase tracking-[0.18em] text-gkk-lightest">
                Styrkelyft sedan 1933
              </div>
            </div>
          </div>
        </div>

        <div class="md:col-span-3">
          <h3 class="text-xs font-semibold uppercase tracking-[0.2em] text-gkk-lightest">Utforska</h3>
          <ul class="mt-4 space-y-2.5 text-sm">
            <li><Link href="/styrkelyft" class="transition hover:text-white">Styrkelyft</Link></li>
            <li><Link href="/gkk" class="transition hover:text-white">Om GKK & styrelsen</Link></li>
            <li><Link href="/medlem" class="transition hover:text-white">Medlemskap & provträning</Link></li>
            <li><Link href="/traning" class="transition hover:text-white">Träning & träningsprogram</Link></li>
            <li><Link href="/klubbrekord" class="transition hover:text-white">Klubbrekord</Link></li>
            <li><Link href="/dokument" class="transition hover:text-white">Dokument & länkar</Link></li>
          </ul>
        </div>

        <div class="md:col-span-4">
          <h3 class="text-xs font-semibold uppercase tracking-[0.2em] text-gkk-lightest">Hitta & kontakta oss</h3>
          <ul class="mt-4 space-y-3 text-sm">
            <li class="flex items-start gap-3">
              <i class="fa fa-map-marker mt-1 w-4 text-center text-gkk-lightest"></i>
              <span
                >Friskis & Svettis Majorna<br /><span class="text-white/60"
                  >Karl Johansgatan 152, 414 51 Göteborg</span
                ></span
              >
            </li>
            <li class="flex items-center gap-3">
              <i class="fa fa-envelope w-4 text-center text-gkk-lightest"></i>
              <a href="mailto:info@gkk-styrkelyft.se" class="transition hover:text-white">info@gkk-styrkelyft.se</a>
            </li>
            <li class="flex items-center gap-3">
              <i class="fa fa-instagram w-4 text-center text-gkk-lightest"></i>
              <a
                href="https://www.instagram.com/goteborgkk/"
                target="_blank"
                rel="noopener noreferrer"
                class="transition hover:text-white"
                >@goteborgkk</a
              >
            </li>
          </ul>
        </div>
      </div>

      <div
        class="mt-12 flex flex-wrap items-center justify-between gap-4 border-t border-white/10 pt-6 text-xs text-white/50"
      >
        <span>© Göteborg Kraftsportklubb · Org.nr 802456-7672</span>
        <Link
          href="/insidan"
          class="inline-flex items-center gap-1.5 font-medium text-white/70 transition hover:text-white"
        >
          <i class="fa fa-lock text-[11px]"></i> Medlemswebben Insidan
        </Link>
      </div>
    </div>
  </footer>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
</script>

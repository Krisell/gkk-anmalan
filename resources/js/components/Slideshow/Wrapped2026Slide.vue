<template>
  <div ref="viewport" class="wrapped relative overflow-hidden bg-gkk text-white">
    <!-- The club's backdrop, as on the DM and GM slides: soft light from above, a warm glow from below and a faint
         weight plate, here turning slowly on the right. -->
    <div
      class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,rgba(255,255,255,0.16),transparent_55%),radial-gradient(ellipse_at_bottom_right,rgba(246,201,69,0.22),transparent_55%)]"
    ></div>
    <svg
      class="wrapped-plate absolute -right-[28vh] -top-[30vh] h-[90vh] w-[90vh] text-white/[0.07]"
      viewBox="0 0 200 200"
      fill="none"
      stroke="currentColor"
      aria-hidden="true"
    >
      <circle cx="100" cy="100" r="98" stroke-width="2" />
      <circle cx="100" cy="100" r="84" stroke-width="1" />
      <circle cx="100" cy="100" r="66" stroke-width="1" />
      <circle cx="100" cy="100" r="16" stroke-width="7" />
      <path d="M100 4v14M100 182v14M4 100h14M182 100h14" stroke-width="3" />
    </svg>

    <div class="relative flex h-full flex-col px-[5vw] py-[4.5vh]">
      <header class="flex items-center gap-[2vw]">
        <div
          class="flex h-[17vh] w-[17vh] shrink-0 items-center justify-center rounded-full bg-white p-[1vh] shadow-2xl shadow-black/30"
        >
          <img class="h-full w-full object-contain" :src="LOGO" alt="Göteborg Kraftsportklubb" />
        </div>
        <div class="min-w-0 flex-1">
          <div
            class="inline-flex items-center gap-[0.7vw] whitespace-nowrap rounded-full bg-amber-300 px-[1.3vw] py-[0.8vh] text-[min(1.2vw,2.1vh)] font-bold uppercase tracking-[0.18em] text-gkk"
          >
            <span class="h-[0.9vh] w-[0.9vh] rounded-full bg-gkk"></span>
            GKK Wrapped
          </div>
          <h1 class="mt-[1.6vh] text-[min(5vw,8.8vh)] font-extrabold leading-[0.9] tracking-tight">
            <span class="text-amber-300">{{ YEAR }}</span> i siffror
          </h1>
        </div>
        <div class="shrink-0 self-end pb-[1vh] text-right">
          <p class="text-[min(1.9vw,3.3vh)] font-semibold leading-tight">Tack för ett starkt år!</p>
          <div class="ml-auto mt-[1.4vh] h-[0.6vh] min-h-1 w-[6vw] rounded-full bg-amber-300"></div>
        </div>
      </header>

      <!-- Eight tiles, each number counting up when the slide comes on screen. -->
      <ul :key="cycle" class="mt-[4vh] grid min-h-0 flex-1 grid-cols-4 grid-rows-2 gap-[1.4vw]">
        <li
          v-for="(item, index) in NUMBERS"
          :key="item.key"
          class="wrapped-tile flex min-h-0 flex-col justify-between rounded-[2.4vh] p-[1.8vw]"
          :class="
            item.accent ? 'bg-amber-300 text-gkk shadow-2xl shadow-black/25' : 'bg-white/[0.08] ring-1 ring-white/15'
          "
          :style="{ animationDelay: `${index * 90}ms` }"
        >
          <component
            :is="ICONS[item.key]"
            class="h-[4.4vh] w-[4.4vh] shrink-0"
            :class="item.accent ? 'text-gkk/70' : 'text-amber-300'"
            stroke-width="2"
          />
          <div>
            <div class="text-[min(5.6vw,10vh)] font-extrabold leading-none tracking-tight tabular-nums">
              {{ formatNumber(shown[item.key] ?? 0) }}
            </div>
            <div class="mt-[1vh] text-[min(1.7vw,3vh)] font-bold leading-tight">{{ item.label }}</div>
            <div
              class="mt-[0.6vh] text-[min(1.15vw,2vh)] leading-snug"
              :class="item.accent ? 'text-gkk/75' : 'text-white/60'"
            >
              {{ item.note }}
            </div>
          </div>
        </li>
      </ul>

      <p class="mt-[2.5vh] text-[min(1vw,1.7vh)] text-white/50">
        Källa: data.styrkelyft.se och klubbens klubbrekord, till och med {{ SNAPSHOT_DATE }}.
      </p>
    </div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue'
import { CalendarDays, Flame, Medal, Star, Trophy, UserPlus, Users, Weight } from 'lucide-vue-next'
import { NUMBERS, SNAPSHOT_DATE, YEAR, countUp, formatNumber } from './wrapped2026.js'

const ICONS = {
  members: UserPlus,
  lifters: Users,
  starts: Medal,
  competitions: CalendarDays,
  pbs: Flame,
  debuts: Star,
  records: Trophy,
  kilos: Weight,
}

const LOGO = 'https://goteborg-kraftsportklubb.web.app/img/logo-min.png'

const COUNT_MS = 1800

// Changes every time the slide comes on, so that its tiles animate in again.
const cycle = ref(0)
const shown = ref({})

// The numbers count up each time the slide comes on screen (the slideshow hides the others with display: none, which
// an IntersectionObserver sees).
const viewport = useTemplateRef('viewport')
let frame = null
let observer = null

// Counts every number up from zero, starting just after its tile has come in.
function count() {
  cancelAnimationFrame(frame)
  cycle.value++
  const started = performance.now() + 300
  const tick = (now) => {
    const progress = (now - started) / COUNT_MS
    shown.value = Object.fromEntries(NUMBERS.map((item) => [item.key, countUp(item.value, progress)]))
    if (progress < 1) {
      frame = requestAnimationFrame(tick)
    }
  }
  frame = requestAnimationFrame(tick)
}

onMounted(() => {
  observer = new IntersectionObserver(([entry]) => {
    cancelAnimationFrame(frame)
    if (entry.isIntersecting) {
      count()
    }
  })
  observer.observe(viewport.value)
})

onBeforeUnmount(() => {
  observer?.disconnect()
  cancelAnimationFrame(frame)
})
</script>

<style scoped>
.wrapped-plate {
  animation: wrapped-spin 120s linear infinite;
}

.wrapped-tile {
  animation: wrapped-in 700ms cubic-bezier(0.2, 0.9, 0.3, 1.15) both;
}

@keyframes wrapped-in {
  from {
    opacity: 0;
    transform: translateY(4vh) scale(0.96);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes wrapped-spin {
  to {
    transform: rotate(360deg);
  }
}
</style>

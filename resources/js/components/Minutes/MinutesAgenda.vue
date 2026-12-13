<template>
  <nav
    ref="list"
    aria-label="Dagordning"
    class="mb-6 rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-900/5 xl:sticky xl:top-24 xl:mb-0 xl:max-h-[calc(100dvh-7.5rem)] xl:w-60 xl:shrink-0 xl:overflow-y-auto"
  >
    <h2 class="mb-2 px-2 font-semibold text-gkk">Dagordning</h2>
    <ol class="text-sm">
      <li v-for="(item, index) in items" :key="item.id">
        <button
          type="button"
          class="flex w-full cursor-pointer gap-2 rounded-md px-2 py-1.5 text-left transition hover:bg-gkk/5 hover:text-gkk"
          :class="item.id === current ? 'bg-gkk/10 font-semibold text-gkk' : 'text-gray-700'"
          :aria-current="item.id === current ? 'true' : undefined"
          @click="scrollTo(item.id)"
        >
          <span class="w-5 shrink-0 text-right tabular-nums opacity-60">{{ index + 1 }}.</span>
          <span class="min-w-0 break-words" :class="{ 'text-gray-400 italic': !item.title.trim() }">{{
            item.title.trim() || 'Utan rubrik'
          }}</span>
        </button>
      </li>
    </ol>
  </nav>
</template>

<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue'

// Each item's id is the id of its element on the page.
const props = defineProps({
  items: { type: Array, required: true },
})

// Just below the fixed header, and the scroll margin that a clicked item stops at.
const REACHED_AT = 120

const list = ref(null)
const current = ref(null)

// The current item is the last one that has reached the top of the window. The last items may be too far down to
// ever get there, so at the bottom of the page it is the last one.
function updateCurrent() {
  const atBottom = window.scrollY > 0 && window.innerHeight + window.scrollY >= document.body.scrollHeight - 2
  const reached = props.items.filter(
    (item) => document.getElementById(item.id)?.getBoundingClientRect().top < REACHED_AT,
  )
  current.value = (atBottom ? props.items : reached).at(-1)?.id ?? null
}

const scrollBehavior = () => (window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth')

function scrollTo(id) {
  document.getElementById(id)?.scrollIntoView({ behavior: scrollBehavior(), block: 'start' })
}

// Keeps the current item in the middle of a list too long for the window. Only the list itself is scrolled, as
// scrollIntoView would move the page too.
watch(
  current,
  () => {
    const item = list.value?.querySelector('[aria-current]')
    const listBox = list.value?.getBoundingClientRect()
    const itemBox = item?.getBoundingClientRect()
    const top = item ? itemBox.top + itemBox.height / 2 - (listBox.top + listBox.height / 2) : -list.value?.scrollTop
    list.value?.scrollBy({ top, behavior: scrollBehavior() })
  },
  { flush: 'post' },
)

onMounted(() => {
  updateCurrent()
  window.addEventListener('scroll', updateCurrent, { passive: true })
})
onUnmounted(() => window.removeEventListener('scroll', updateCurrent))
</script>

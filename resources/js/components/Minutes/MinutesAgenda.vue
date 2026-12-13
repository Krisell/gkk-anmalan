<template>
  <nav
    ref="list"
    aria-label="Dagordning"
    class="mb-6 xl:sticky xl:top-24 xl:mb-0 xl:max-h-[calc(100dvh-7.5rem)] xl:w-68 xl:shrink-0 xl:overflow-y-auto"
  >
    <div class="sticky top-0 z-10 mb-2 flex items-center justify-between bg-gray-50 px-2 py-2">
      <h2 class="text-xs font-semibold uppercase tracking-widest text-slate-500">Dagordning</h2>
      <button
        class="grid size-8 cursor-pointer place-items-center rounded-lg text-slate-500 hover:bg-slate-200"
        aria-label="Dölj dagordningen"
        @click="emit('collapse')"
      >
        <PanelLeftClose :size="17" />
      </button>
    </div>
    <ol ref="rows" class="text-[13px] leading-5">
      <li
        v-for="(item, index) in items"
        :key="item.id"
        class="group relative rounded-md"
        :class="{ movable: item.movable }"
      >
        <button
          type="button"
          class="flex w-full cursor-pointer gap-2 rounded-md px-2 py-1.5 text-left transition hover:bg-gkk/5 hover:text-gkk"
          :class="
            item.id === current
              ? 'bg-gkk/7 font-semibold text-gkk shadow-[inset_3px_0_var(--color-gkk)]'
              : 'text-slate-600'
          "
          :aria-current="item.id === current ? 'true' : undefined"
          @click="scrollTo(item.id)"
        >
          <span class="w-5 shrink-0 text-right tabular-nums opacity-60">{{ index + 1 }}.</span>
          <span class="min-w-0 break-words" :class="{ 'text-gray-400 italic': !item.title.trim() }">{{
            item.title.trim() || 'Utan rubrik'
          }}</span>
          <GripVertical
            v-if="item.movable && !disabled"
            class="ml-auto size-4 shrink-0 self-center text-slate-400 pointer-fine:opacity-0 group-hover:opacity-100 group-focus-within:opacity-100"
            aria-hidden="true"
          />
        </button>
      </li>
    </ol>
  </nav>
</template>

<script setup>
import Sortable from 'sortablejs'
import { onMounted, onUnmounted, ref, watch } from 'vue'
import { GripVertical, PanelLeftClose } from 'lucide-vue-next'

// Each item's id is the id of its element on the page. Items that are movable can be dragged among themselves.
const props = defineProps({
  items: { type: Array, required: true },
  disabled: Boolean,
})
// From and to are places among the movable items.
const emit = defineEmits(['move', 'collapse'])

// Just below the fixed header, and the scroll margin that a clicked item stops at.
const REACHED_AT = 120

const list = ref(null)
const rows = ref(null)
let sortable = null
const current = ref(null)
let bottomTarget = null
let wasAtBottom = false

// The current item is the last one that has reached the top of the window. The last items may be too far down to
// ever get there, so at the bottom of the page it is the last one.
function updateCurrent() {
  const atBottom =
    window.scrollY > 0 && window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2
  const reached = props.items.filter(
    (item) => document.getElementById(item.id)?.getBoundingClientRect().top < REACHED_AT,
  )
  // Several headings can share the same final scroll position on a short document.
  if (wasAtBottom && !atBottom) bottomTarget = null
  wasAtBottom = atBottom
  if (atBottom && bottomTarget && document.getElementById(bottomTarget)?.getBoundingClientRect().top >= 0) {
    current.value = bottomTarget
    return
  }
  current.value = (atBottom ? props.items : reached).at(-1)?.id ?? null
}

const scrollBehavior = () => (window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth')

function scrollTo(id) {
  const target = document.getElementById(id)
  if (!target) return
  bottomTarget = id
  if (wasAtBottom) current.value = id
  target.scrollIntoView({ behavior: scrollBehavior(), block: 'start' })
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

watch(
  () => props.disabled,
  (disabled) => sortable?.option('disabled', disabled),
)

onMounted(() => {
  // Sortable moves the row in the DOM; it is put back right away and the items are reordered instead, so that Vue stays
  // in charge of the DOM.
  sortable = Sortable.create(rows.value, {
    draggable: '.movable',
    disabled: props.disabled,
    forceFallback: true,
    fallbackTolerance: 4,
    // On touch screens a row is held before it is dragged, so that the page can still be scrolled.
    delay: 200,
    delayOnTouchOnly: true,
    animation: 150,
    ghostClass: 'agenda-ghost',
    onEnd: ({ item, from, oldIndex, oldDraggableIndex, newDraggableIndex }) => {
      item.remove()
      from.insertBefore(item, from.children[oldIndex] ?? null)
      if (oldDraggableIndex !== newDraggableIndex) {
        emit('move', oldDraggableIndex, newDraggableIndex)
      }
    },
  })
  updateCurrent()
  window.addEventListener('scroll', updateCurrent, { passive: true })
})
onUnmounted(() => {
  window.removeEventListener('scroll', updateCurrent)
  sortable?.destroy()
})
</script>

<style scoped>
.agenda-ghost {
  opacity: 0.4;
}
</style>

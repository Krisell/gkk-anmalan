import { ref, watch } from 'vue'

/** A ref whose value is kept in this browser between visits, for view settings such as a toggle. */
export function remembered(key, fallback) {
  const value = ref(fallback)

  // Storage can be blocked or hold something unreadable. The setting then just isn't remembered.
  try {
    value.value = JSON.parse(localStorage.getItem(key)) ?? fallback
  } catch {}

  watch(value, (changed) => {
    try {
      localStorage.setItem(key, JSON.stringify(changed))
    } catch {}
  })

  return value
}

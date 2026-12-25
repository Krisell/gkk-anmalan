import AppLayout from './AppLayout.vue'
import InsideLayout from './InsideLayout.vue'
import ScreenLayout from './ScreenLayout.vue'

/**
 * The layout of a page, given by the folder it is in. The layouts stay in place when going from one page to another, so
 * the menu is not drawn again.
 */
export function layoutFor(name) {
  if (name.startsWith('Screens/')) {
    return ScreenLayout
  }

  return name.startsWith('Member/') || name.startsWith('Admin/') ? [AppLayout, InsideLayout] : AppLayout
}

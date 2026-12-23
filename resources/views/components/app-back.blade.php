{{-- A way back from the pages without a menu, in the installed app. A browser has its own, and the screens that show
     these pages (also in frames) must not have it. The styles are inline, since not all of the pages have the site's. --}}
<a id="app-back" href="/insidan" hidden style="position: fixed; left: 16px; bottom: calc(16px + env(safe-area-inset-bottom)); z-index: 100; padding: 10px 18px; border-radius: 999px; background: #314270; color: #fff; font: 600 15px/1.2 system-ui, sans-serif; text-decoration: none; box-shadow: 0 2px 10px rgb(0 0 0 / 0.35)">← Tillbaka</a>
<style>@media print { #app-back { display: none; } }</style>
<script>
  if (window === window.top && (window.matchMedia('(display-mode: standalone)').matches || navigator.standalone)) {
    const back = document.getElementById('app-back')
    back.hidden = false
    back.addEventListener('click', (event) => {
      if (history.length > 1) {
        event.preventDefault()
        history.back()
      }
    })
  }
</script>

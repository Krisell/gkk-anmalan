<!doctype html>
<html lang="sv">
<head>
    @include('partials.head', ['head' => $page['props']['head']])
    @if ($page['component'] === 'Site/InstallApp')
    <script>
      // Browsers that let a page install the app say so with this event, often before the page's other scripts have loaded.
      window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault()
        window.installPrompt = event
        window.dispatchEvent(new Event('installable'))
      })
    </script>
    @endif
    @php $file = "resources/js/pages/{$page['component']}.vue"; @endphp
    {{-- Hands the page's own code to app.js, which would otherwise ask for it once it has started. The browser would then
         show an empty page for a moment (see `blocking` in AppServiceProvider). --}}
    <script type="module">
      import component from '{{ Vite::asset($file) }}'
      window.firstPage = { name: @js($page['component']), component }
    </script>
    @vite(['resources/css/main.css', $file, 'resources/js/app.js'])
</head>
<body class="bg-gray-50 h-full min-h-full">
@inertia
</body>
</html>

<!doctype html>
<html lang="sv">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">

    <meta property="og:locale" content="sv" />
    <meta property="og:type" content="website" />
    <meta property="og:title" content="@hasSection('title')@yield('title') – @endif{{ 'Göteborg Kraftsportklubb' }}" />
    <meta property="og:description" content="@yield('description', 'Styrkelyft i Göteborg')" />
    <meta property="og:site_name" content="Göteborg Kraftsportklubb" />
    <meta property="og:image" content="https://goteborg-kraftsportklubb.web.app/img/bjorn_och_klas-min.jpeg" />
    <meta property="og:image:secure_url" content="https://goteborg-kraftsportklubb.web.app/img/bjorn_och_klas-min.jpeg" />
    <meta property="og:image:width" content="1500" />
    <meta property="og:image:height" content="827" />
    <meta property="og:image:alt" content="Lyftare går in på flaket" />
    <meta property="og:image:type" content="image/jpeg" />

    <x-app-splash />
    {{-- Lets the site be installed as an app from the phone's browser. --}}
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/img/app/apple-touch-icon.png?v=2">
    <meta name="apple-mobile-web-app-title" content="GKK">
    <link rel="icon" type="image/png" href="https://goteborg-kraftsportklubb.web.app/img/favicon.png">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') – @endif{{ 'Göteborg Kraftsportklubb' }}</title>
    <meta name="description" content="@yield('description', 'Styrkelyft i Göteborg')">
    {{-- Only on the public pages. A shared link to a member page is redirected to the login page, and link previews could
         then replace the link with the login page's address. --}}
    @hasSection('description')
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:url" content="@yield('canonical', url()->current())" />
    @endif
    {{-- For the navbar, so that it doesn't flicker when the page changes. --}}
    <link rel="preload" as="image" href="https://goteborg-kraftsportklubb.web.app/img/logo-min.png">
    <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset('node_modules/font-awesome/fonts/fontawesome-webfont.woff2') }}" crossorigin>
    @vite(['resources/css/main.css', 'resources/js/app.js', ...App\Support\PageCode::in($__env->yieldContent('content'))])

    @yield('head')
</head>
<body class="bg-gray-50 h-full min-h-full">
@yield('css')

<div id="app" class="mt-16 @if (!empty($site)) flex min-h-[calc(100dvh-4rem)] flex-col @endif">
<gkk-header 
    :user='@json(auth()->user())' 
    :unread-notifications='@json(auth()->user()?->unreadNotifications()->count() ?? 0)'
    :loaded-early='@json(request()->prefetch())'
    :site='@json($site ?? '')' 
    :view='@json($view ?? '')'
    :impersonating='@json(session()->has('original_impersonating_user'))'
    :viewing-as-member='@json(session()->has(App\Http\Middleware\ViewAsMemberMiddleware::SESSION_KEY))'
></gkk-header>

<main class="{{ !empty($site) ? 'flex-1' : 'mt-16' }} @yield('main-class', 'page-transition-subtle')">
@yield('content')
</main>

@if (!empty($site))
<div v-if="!isInstalledApp"><x-site-footer /></div>
@endif

</div>
</body>
</html>

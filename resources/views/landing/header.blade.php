{{-- The same as resources/js/layouts/Header.vue, for a page without Vue. landing.js opens and closes the menu on phones, and updates the bell. --}}
@php
  $user = auth()->user();
  $unread = $user?->unreadNotifications()->count() ?? 0;
  // Not until an admin has accepted the account.
  $getsNotifications = $user && $user->granted_by != 0;
  $links = json_decode(file_get_contents(resource_path('js/layouts/publicLinks.json')), true);
@endphp

<div>
  <nav class="keep-navbar fixed inset-x-0 top-0 z-50 border-b border-gray-900/5 bg-white/90 shadow-sm backdrop-blur-md">
    <div class="relative mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
      <a href="/" class="relative flex shrink-0 items-center gap-3 lg:w-[88px] 2xl:absolute 2xl:right-full 2xl:top-1/2" aria-label="Göteborg Kraftsportklubb">
        <img
          class="h-10 w-10 rounded-full lg:absolute lg:left-0 lg:-top-[22px] lg:h-[88px] lg:w-[88px] lg:max-w-none 2xl:left-auto 2xl:right-0 lg:ring-4 lg:ring-white transition-transform duration-300 lg:hover:scale-105"
          src="https://goteborg-kraftsportklubb.web.app/img/logo-min.png"
          alt="GKK logo"
        >
        <span class="text-sm font-bold leading-tight text-gkk lg:hidden">Göteborg<br>Kraftsportklubb</span>
      </a>

      <div data-cy="navbar" class="hidden items-center gap-1 lg:flex 2xl:-ml-3.5">
        @foreach ($links as $link)
          <a href="{{ $link['href'] }}" class="rounded-full px-3.5 py-2 text-sm font-medium transition-colors duration-200 {{ $link['href'] === '/' ? 'bg-gkk/10 text-gkk' : 'text-gray-600 hover:bg-gray-100 hover:text-gkk' }}">{{ $link['name'] }}</a>
        @endforeach
      </div>

      <div class="ml-auto flex items-center gap-2 sm:gap-3">
        @if ($user)
          <form method="post" action="/logout" class="hidden sm:block">
            @csrf
            <button class="text-sm font-medium text-gray-500 transition-colors hover:text-gkk">Logga ut</button>
          </form>
        @endif
        <div data-cy="inside" class="shrink-0">
          <a href="/insidan" class="inline-flex items-center gap-2 rounded-full bg-gkk px-4 py-2 text-sm font-semibold text-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:bg-gkk-light hover:shadow-md">
            <i class="fa {{ $user ? 'fa-user-circle' : 'fa-lock' }}"></i>
            <span class="{{ $getsNotifications ? 'sr-only sm:not-sr-only' : '' }}">Insidan</span>
          </a>
        </div>
        @if ($getsNotifications)
          <a id="bell" href="/notifications" class="relative flex h-10 w-10 items-center justify-center rounded-full text-gray-600 transition-colors hover:bg-gray-100 hover:text-gkk" aria-label="{{ $unread > 0 ? "Notiser, {$unread} ".($unread === 1 ? 'ny' : 'nya') : 'Notiser' }}">
            <i class="fa fa-bell-o text-lg"></i>
            <span @if ($unread === 0) hidden @endif class="absolute right-0.5 top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-bold leading-none text-white ring-2 ring-white" aria-hidden="true">{{ $unread > 9 ? '9+' : $unread }}</span>
          </a>
        @endif
        <button id="menu-button" type="button" class="flex h-10 w-10 items-center justify-center rounded-full text-gray-600 transition-colors hover:bg-gray-100 hover:text-gkk lg:hidden" aria-expanded="false" aria-controls="menu" aria-label="Meny">
          <span class="menu-icon"><span></span><span></span><span></span></span>
        </button>
      </div>
    </div>

    <div id="menu" hidden class="landing-menu absolute inset-x-0 top-full max-h-[calc(100dvh-64px)] overflow-y-auto rounded-b-2xl bg-white px-4 pb-6 pt-3 shadow-xl lg:hidden">
      @foreach ($links as $link)
        <a href="{{ $link['href'] }}" class="pressable flex items-center justify-between rounded-xl px-4 py-3 text-base font-medium transition-colors {{ $link['href'] === '/' ? 'bg-gkk/10 text-gkk' : 'text-gray-700 hover:bg-gray-50' }}">
          {{ $link['name'] }}
          <i class="fa fa-angle-right text-lg {{ $link['href'] === '/' ? 'text-gkk' : 'text-gray-300' }}"></i>
        </a>
      @endforeach

      @if ($user)
        <div class="mt-4 flex items-center justify-between gap-3 border-t border-gray-100 px-4 pt-4">
          <span class="truncate text-sm text-gray-500">{{ $user->email }}</span>
          <form method="post" action="/logout" class="shrink-0">
            @csrf
            <button class="text-base font-medium text-gray-500 hover:text-gkk">Logga ut</button>
          </form>
        </div>
      @endif
    </div>
  </nav>

  <div id="menu-backdrop" hidden class="fixed inset-0 z-40 bg-gray-900/30 backdrop-blur-[2px] lg:hidden"></div>

  @php
    $banner = match (true) {
        session()->has('original_impersonating_user') => ['impersonation-banner', '/impersonate', 'fa-user-secret', "Inloggad som {$user?->email}", 'Tillbaka till mitt konto'],
        session()->has(App\Http\Middleware\ViewAsMemberMiddleware::SESSION_KEY) => ['view-as-member-banner', '/view-as-member', 'fa-eye', 'Visas som medlem', 'Tillbaka till admin'],
        default => null,
    };
  @endphp
  @if ($banner)
    @php [$testId, $action, $icon, $text, $stop] = $banner; @endphp
    <div data-testid="{{ $testId }}" class="fixed inset-x-0 bottom-4 z-50 flex justify-center px-4 pointer-events-none">
      <form method="post" action="{{ $action }}" class="pointer-events-auto flex items-center gap-3 rounded-full bg-amber-500 px-4 py-2 text-sm font-medium text-white shadow-lg">
        @csrf
        @method('delete')
        <i class="fa {{ $icon }}"></i>
        <span class="truncate">{{ $text }}</span>
        <button class="shrink-0 rounded-full bg-white/20 px-3 py-1 font-semibold transition-colors hover:bg-white/30">{{ $stop }}</button>
      </form>
    </div>
  @endif
</div>

@props(['title', 'intro'])

@php
  // Laravel's own messages are in English.
  $swedish = [
    trans('passwords.sent') => 'Vi har skickat ett mejl med en länk för att återställa lösenordet.',
    trans('passwords.reset') => 'Ditt lösenord är återställt.',
    trans('passwords.throttled') => 'Vänta en stund innan du försöker igen.',
    trans('passwords.token') => 'Länken är ogiltig eller har gått ut. Begär en ny länk och försök igen.',
    trans('passwords.user') => 'Vi hittar inget konto med den epostadressen.',
  ];
@endphp

{{-- The forgotten password pages, in the same style as the login card --}}
<div class="relative isolate flex justify-center overflow-x-clip px-4 pb-12 pt-4 sm:pt-8">
  <div class="absolute left-1/2 top-1/3 -z-10 h-[28rem] w-[28rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-gkk/10 blur-3xl"></div>

  <div class="w-full max-w-md">
    <div class="overflow-hidden rounded-3xl bg-white shadow-xl shadow-gkk/10 ring-1 ring-gray-900/5">
      <div class="p-6 sm:p-8">
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">{{ $title }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $intro }}</p>

        {{-- v-pre: the page is compiled by Vue, so user-provided values must not be treated as template code --}}
        <div v-pre class="mt-6 space-y-5">
          @if (session('status'))
            <div role="status" class="flex gap-3 rounded-xl bg-green-50 p-4 text-sm text-green-800 ring-1 ring-green-200">
              <i class="fa fa-check-circle mt-0.5"></i>
              <span>{{ $swedish[session('status')] ?? session('status') }}</span>
            </div>
          @endif

          @foreach ($errors->all() as $message)
            <div role="alert" class="flex gap-3 rounded-xl bg-red-50 p-4 text-sm text-red-700 ring-1 ring-red-200">
              <i class="fa fa-exclamation-circle mt-0.5"></i>
              <span>{{ $swedish[$message] ?? $message }}</span>
            </div>
          @endforeach

          {{ $slot }}
        </div>
      </div>

      <div class="border-t border-gray-100 bg-gray-50/60 px-6 py-5 text-center text-sm text-gray-500 sm:px-8">
        <a href="/login" class="font-semibold text-gkk hover:underline">Tillbaka till inloggningen</a>
      </div>
    </div>
  </div>
</div>

@extends('layouts.app')

@section('head')
<meta name="robots" content="noindex">
@endsection

@section('content')
<x-password-card title="Återställ lösenord" intro="Välj ett nytt lösenord för ditt konto.">
  <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
    @csrf

    <input type="hidden" name="token" value="{{ $token }}">

    <x-password-input name="email" label="Epost" type="email" autocomplete="email" :value="$email ?? old('email')" />
    <x-password-input name="password" label="Nytt lösenord" type="password" autocomplete="new-password" />
    <x-password-input name="password_confirmation" label="Bekräfta lösenord" type="password" autocomplete="new-password" />

    <button type="submit" class="w-full rounded-xl bg-gkk px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-gkk/20 transition hover:-translate-y-0.5 hover:bg-gkk-light focus:outline-none focus:ring-2 focus:ring-gkk focus:ring-offset-2">Återställ lösenord</button>
  </form>
</x-password-card>
@endsection

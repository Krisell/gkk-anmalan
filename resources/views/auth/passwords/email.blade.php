@extends('layouts.app')

@section('content')
<x-password-card title="Glömt lösenordet?" intro="Skriv din epostadress, så skickar vi en länk där du kan välja ett nytt lösenord.">
  <form action="{{ route('password.email') }}" method="POST" class="space-y-5">
    @csrf

    <x-password-input name="email" label="Epost" type="email" autocomplete="email" autofocus :value="old('email')" />

    <button type="submit" class="w-full rounded-xl bg-gkk px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-gkk/20 transition hover:-translate-y-0.5 hover:bg-gkk-light focus:outline-none focus:ring-2 focus:ring-gkk focus:ring-offset-2">Skicka länk för att återställa lösenord</button>
  </form>
</x-password-card>
@endsection

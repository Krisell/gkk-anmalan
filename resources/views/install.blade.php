@extends('layouts.app', ['site' => 'install'])

@section('title', 'Installera appen')
@section('description', 'Så lägger du GKK på mobilens hemskärm, på iPhone och Android')

@section('head')
<script>
  // Browsers that let a page install the app say so with this event, often before the page's other scripts have loaded.
  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault()
    window.installPrompt = event
    window.dispatchEvent(new Event('installable'))
  })
</script>
@endsection

@section('content')
<gkk-install-app first-name="{{ auth()->user()?->first_name }}"></gkk-install-app>
@endsection

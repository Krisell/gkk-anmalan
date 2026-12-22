@extends('layouts.app')
@section('title', 'Lag-SM 2024')
@section('description', 'Göteborg Kraftsportklubb tog medalj i alla fyra tävlingsklasser i Lag-SM 2024: herrar och damer i klassisk styrkelyft och klassisk bänkpress.')
{{-- The page is also served at /lagsm. --}}
@section('canonical', url('/lag-sm'))

@section('content')
<div style="background-image: url(https://goteborg-kraftsportklubb.web.app/img/bjorn_och_klas-min.jpeg); 
height: 500px;
background-size: cover;
background-position-y: center; max-height: 50vh;" class="flex items-center">
</div>
<div class="container mx-auto">
    <div>
      <lag-s-m></lag-s-m>
    </div>
</div>

@endsection

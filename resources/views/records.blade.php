@extends('layouts.app')
@section('title', 'Klubbrekord')
@section('description', 'Klubbrekorden i Göteborg Kraftsportklubb: det bästa resultatet i varje viktklass och gren, för kvinnor och män.')

@section('content')
<x-page-hero image="https://goteborg-kraftsportklubb.web.app/img/bankpress-min.jpg" eyebrow="Tunga lyft" title="Klubbrekord">
  Bästa GKK-resultatet i varje viktklass och gren.
</x-page-hero>

<div class="pt-6 pb-16">
  <gkk-records :results='@json($results)'></gkk-records>
</div>
@endsection

@extends('layouts.app')
@section('title', "Årsmöte {$meeting->year}")
@section('description', "Kallelse och handlingar till årsmötet i Göteborg Kraftsportklubb {$meeting->when()}.")

@section('content')
<div class="mx-auto max-w-3xl px-4 pt-10 pb-20 sm:px-6 sm:pt-16">
  @unless ($meeting->notice_published_at)
    <p class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
      Bara administratörer kan se sidan tills kallelsen är publicerad.
    </p>
  @endunless

  <section class="relative overflow-hidden rounded-3xl bg-gkk p-6 text-white shadow-xl shadow-gkk/20 sm:p-10">
    <div class="absolute -right-12 -top-12 h-48 w-48 rounded-full bg-white/5"></div>
    <div class="relative">
      <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Årsmöte {{ $meeting->year }}</h1>
      <p class="mt-4 flex items-start gap-3 text-lg"><i class="fa fa-calendar mt-1.5 w-5 text-center"></i> {{ \Illuminate\Support\Str::ucfirst($meeting->when()) }}</p>
      @if ($meeting->location)
        <p class="mt-1 flex items-start gap-3 text-lg"><i class="fa fa-map-marker mt-1.5 w-5 text-center"></i> {{ $meeting->location }}</p>
      @endif
    </div>
  </section>

  <h2 class="mt-10 text-xl font-bold text-gray-900">Handlingar</h2>
  <ul class="mt-4 divide-y divide-gray-100 overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-900/5">
    @if ($meeting->noticeIsComplete())
      <li>
        <a href="{{ $meeting->noticeUrl() }}" class="flex items-center gap-4 px-5 py-4 font-medium text-gray-900 transition hover:bg-gkk/5 hover:text-gkk">
          <i class="fa fa-bullhorn w-5 text-center text-gkk"></i> Kallelse och föredragningslista
        </a>
      </li>
    @endif
    @foreach ($meeting->documents as $item)
      <li>
        <a href="{{ $item->document->url }}" target="_blank" rel="noopener" class="flex items-center gap-4 px-5 py-4 font-medium text-gray-900 transition hover:bg-gkk/5 hover:text-gkk">
          <i class="fa fa-file-text-o w-5 text-center text-gkk"></i> <span class="min-w-0 break-words">{{ $item->document->name }}</span>
        </a>
      </li>
    @endforeach
  </ul>
  @if ($meeting->date->isFuture())
    <p class="mt-4 text-sm text-gray-500">
      Alla handlingar ska finnas här senast den {{ $meeting->documentsDeadline()->locale('sv')->isoFormat('D MMMM YYYY') }}.
    </p>
  @endif
</div>
@endsection

<!doctype html>
<html lang="sv">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $minutes->title() }} – Göteborg Kraftsportklubb</title>
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/png" href="https://goteborg-kraftsportklubb.web.app/img/favicon.png">
    @include('print.styles')
</head>
<body>
<x-app-back />
@yield('toolbar')

<main class="page">
    <h1>Göteborg Kraftsportklubb</h1>
    <h2>{{ $minutes->title() }}</h2>

    <div class="meta">
        <p>Datum: {{ $minutes->date->format('Y-m-d') }}</p>
        @if ($minutes->timeSpan())
            <p>Tid: {{ $minutes->timeSpan() }}</p>
        @endif
        @if ($minutes->location)
            <p>Plats: {{ $minutes->location }}</p>
        @endif
    </div>

    <div class="attendance">
        <p>Närvarande: {{ implode(', ', $minutes->presentNames()) }}</p>
        {{-- Who didn't come is only of interest when everyone was expected, as at a board meeting. --}}
        @unless ($minutes->isAnnual())
            <p>Frånvarande: {{ implode(', ', $minutes->absentNames()) }}</p>
        @endunless
    </div>

    @foreach ($minutes->numberedItems() as $item)
        <section class="item">
            <h3>{{ $item['number'] }}. {{ $item['title'] }}</h3>
            {{-- Bodies are HTML written by admins in the editor, like news items. --}}
            <div class="body">{!! $item['body'] !!}</div>
        </section>
    @endforeach

    @if ($minutes->actions)
        <section class="actions-list">
            <h3>Åtgärdslista</h3>
            <table>
                <thead><tr><th>Åtgärd</th><th>Ansvarig</th><th>Klart senast</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($minutes->actions as $action)
                        <tr>
                            <td>{{ $action['text'] }}</td>
                            <td>{{ $action['responsible'] ?? '' }}</td>
                            <td>{{ $action['due'] ?? '' }}</td>
                            <td>{{ $action['done'] ? 'Klar' : 'Pågår' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    @if ($minutes->approved_at)
        <p class="approval">Justerat {{ $minutes->approved_at->format('Y-m-d') }} av {{ $minutes->approved_by_name }}.</p>
    @endif
</main>
</body>
</html>

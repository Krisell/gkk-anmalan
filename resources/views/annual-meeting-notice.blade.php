@php
    $day = fn ($date) => $date->locale('sv')->isoFormat('D MMMM YYYY');
@endphp
<!doctype html>
<html lang="sv">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kallelse till årsmöte {{ $meeting->year }} – Göteborg Kraftsportklubb</title>
    <meta name="description" content="Medlemmarna i Göteborg Kraftsportklubb kallas till ordinarie årsmöte {{ $meeting->when() }}. Här finns tid, plats och förslag till föredragningslista.">
    <link rel="icon" type="image/png" href="https://goteborg-kraftsportklubb.web.app/img/favicon.png">
    @include('print.styles')
    <style>
        .letterhead { display: flex; align-items: center; gap: 14pt; padding-bottom: 12pt; margin-bottom: 18pt; border-bottom: 2px solid #314270; }
        .letterhead img { width: 54pt; height: 54pt; }
        .letterhead h1 { font-size: 19pt; line-height: 1.2; color: #314270; }
        .letterhead p { margin: 0; color: #555; }
        .facts { display: grid; grid-template-columns: max-content minmax(0, 1fr); gap: 3pt 14pt; margin: 14pt 0; }
        .facts dt { font-weight: bold; }
        .facts dd { margin: 0; }
        .facts dd::first-letter { text-transform: uppercase; }
        .page h2 { font-size: 12pt; margin: 18pt 0 5pt; color: #314270; break-after: avoid; }
        .page > p { margin: 0 0 6pt; }
        .page ol, .page ul { margin: 0; padding-left: 20pt; }
        .page li { margin-bottom: 3pt; break-inside: avoid; }
        .page ol ol { list-style: lower-alpha; margin-top: 3pt; }
        .signature { margin-top: 22pt !important; break-inside: avoid; }
        .draft { max-width: 210mm; margin: 24px auto 0; padding: 12px 20px; background: #fffbeb; color: #92400e; border-radius: 8px; border: 1px solid #fde68a; }
        @media (max-width: 600px) { .page { margin: 0; padding: 24px 18px; } }
        /* Tighter than on screen, so that it fits on a single page. */
        @page { margin: 12mm 18mm; }
        @media print {
            .draft { display: none; }
            body { font-size: 10pt; line-height: 1.35; }
            .letterhead { padding-bottom: 7pt; margin-bottom: 10pt; }
            .letterhead img { width: 44pt; height: 44pt; }
            .facts { margin: 8pt 0; }
            .page h2 { font-size: 11pt; margin: 9pt 0 2pt; }
            .page > p { margin-bottom: 3pt; }
            .page li { margin-bottom: 1pt; }
            .page ol ol { margin-top: 1.5pt; }
            .signature { margin-top: 11pt !important; }
        }
    </style>
</head>
<body>
<x-app-back />
<div class="toolbar">
    @if ($isAdmin)
        <a href="/admin/annual-meeting">← Årsmöte</a>
    @endif
    <a href="{{ $meeting->pageUrl() }}">Alla handlingar</a>
    <button onclick="window.print()">Skriv ut / spara som PDF</button>
</div>
@unless ($meeting->notice_published_at)
    <p class="draft"><strong>Utkast.</strong> Kallelsen är inte publicerad, så bara administratörer kan se den.</p>
@endunless

<main class="page">
    <header class="letterhead">
        <img src="/img/gkk-logo.png" alt="">
        <div>
            <h1>Kallelse till årsmöte {{ $meeting->year }}</h1>
            <p>Göteborg Kraftsportklubb</p>
        </div>
    </header>

    <p>Medlemmarna i Göteborg Kraftsportklubb kallas härmed till ordinarie årsmöte.</p>

    <dl class="facts">
        <dt>Tid</dt><dd>{{ $meeting->when() }}</dd>
        <dt>Plats</dt><dd>{{ $meeting->location }}</dd>
    </dl>

    @if ($meeting->matters)
        <h2>Frågor av väsentlig betydelse</h2>
        <p>Utöver de årliga ärendena ska mötet behandla:</p>
        <ul>
            @foreach ($meeting->matters as $matter)
                <li>{{ $matter }}</li>
            @endforeach
        </ul>
    @endif

    <h2>Förslag till föredragningslista</h2>
    <ol>
        @foreach (\App\Models\AnnualMeeting::AGENDA as $item)
            <li>
                {{ $item['title'] }}
                @isset($item['items'])
                    <ol>
                        @foreach ($item['items'] as $subitem)
                            <li>{{ $subitem }}</li>
                        @endforeach
                    </ol>
                @endisset
            </li>
        @endforeach
    </ol>

    <h2>Handlingar</h2>
    <p>
        Verksamhetsberättelse, årsbokslut, revisorernas berättelse, verksamhetsplan med budget samt styrelsens förslag och
        inkomna motioner med styrelsens yttrande finns tillgängliga senast den {{ $day($meeting->documentsDeadline()) }}.
        {{ \Illuminate\Support\Str::ucfirst(rtrim($meeting->documents_location, '. ')) }}.
    </p>

    <h2>Motioner</h2>
    <p>Förslag från medlemmar ska ha kommit in till styrelsen senast den {{ $day($meeting->motionDeadline()) }}.</p>

    <h2>Rösträtt</h2>
    <p>
        Rösträtt har den medlem som har beviljats medlemskap senast den {{ $day($meeting->membershipDeadline()) }} och vars
        medlemsavgift finns på klubbens konto senast vid årsmötet.
        Övriga medlemmar har yttrande- och förslagsrätt. Den som har förhinder får företrädas av ett ombud. Ett ombud får
        bara företräda en medlem.
    </p>

    <p class="signature">
        @if ($meeting->notice_published_at)
            Göteborg den {{ $day($meeting->notice_published_at) }}<br>
        @endif
        <strong>Styrelsen, Göteborg Kraftsportklubb</strong>
    </p>
</main>
</body>
</html>

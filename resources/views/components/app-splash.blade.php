{{-- What the installed app shows while it starts, instead of a white screen. An iPhone only uses an image that is exactly
     as big as its screen (made by bin/app-splash.mjs), only fetches it when the app is installed, and only if the page has
     Apple's own tag. Android makes its own from the icon and the colour in public/manifest.json. --}}
<meta name="apple-mobile-web-app-capable" content="yes">
@foreach (json_decode(file_get_contents(public_path('img/app/splash/sizes.json'))) as [$width, $height, $scale])
<link rel="apple-touch-startup-image" href="/img/app/splash/{{ $width }}x{{ $height }}-{{ $scale }}.png" media="(device-width: {{ $width }}px) and (device-height: {{ $height }}px) and (-webkit-device-pixel-ratio: {{ $scale }}) and (orientation: portrait)">
@endforeach

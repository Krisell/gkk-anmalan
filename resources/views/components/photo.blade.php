{{-- A photo from public/img/photos in several widths, so that a phone doesn't download the one for a computer. The browser
     picks one from `sizes`, which says how wide the photo is shown. --}}
@props(['name', 'widths', 'sizes', 'alt' => ''])

@php $file = fn (int $width) => "/img/photos/{$name}-{$width}.webp"; @endphp
<img
  src="{{ $file(max($widths)) }}"
  srcset="{{ collect($widths)->map(fn (int $width) => "{$file($width)} {$width}w")->join(', ') }}"
  sizes="{{ $sizes }}"
  alt="{{ $alt }}"
  {{ $attributes }}
>

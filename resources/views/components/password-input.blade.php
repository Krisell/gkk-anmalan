@props(['name', 'label'])

<div>
  <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-gray-700">{{ $label }}</label>
  <input id="{{ $name }}" name="{{ $name }}" required {{ $attributes->merge(['class' => 'block w-full rounded-xl border-gray-300 px-4 py-3 text-gray-900 shadow-sm focus:border-gkk focus:ring-gkk sm:text-sm']) }}>
</div>

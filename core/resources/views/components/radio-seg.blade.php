{{-- Segmented buttons that fill a hidden input (works inside table filters and forms). --}}
@props(['name', 'options' => [], 'value' => null, 'chips' => false, 'counts' => []])
<div {{ $attributes->merge(['class' => $chips ? 'chips' : 'seg']) }} data-radio="{{ $name }}" role="radiogroup">
  @foreach ($options as $k => $label)
    <button type="button" class="{{ $chips ? 'chip' : '' }} {{ (string) $value === (string) $k ? 'on' : '' }}" data-value="{{ $k }}" role="radio" aria-checked="{{ (string) $value === (string) $k ? 'true' : 'false' }}">{!! $label !!}@isset($counts[$k]) <span class="muted">{{ bn($counts[$k]) }}</span>@endisset</button>
  @endforeach
  <input type="hidden" name="{{ $name }}" value="{{ $value }}">
</div>

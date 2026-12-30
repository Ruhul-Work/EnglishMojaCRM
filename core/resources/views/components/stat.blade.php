@props(['icon', 'label', 'value', 'tone' => '', 'sub' => null, 'href' => null])
@if($href)<a href="{{ $href }}" {{ $attributes->merge(['class' => 'card stat link-card']) }}>@else<div {{ $attributes->merge(['class' => 'card stat']) }}>@endif
  <div class="ic {{ $tone }}">{!! icon($icon) !!}</div>
  <div class="label">{{ $label }}</div>
  <div class="mid">{{ $value }}</div>
  @if($sub)<div class="sm">{{ $sub }}</div>@endif
@if($href)</a>@else</div>@endif

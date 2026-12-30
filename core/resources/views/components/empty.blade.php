@props(['title', 'sub' => null, 'icon' => 'inbox'])
<div class="empty"><div class="eic">{!! icon($icon) !!}</div><b>{{ $title }}</b>{{ $sub }}{{ $slot }}</div>

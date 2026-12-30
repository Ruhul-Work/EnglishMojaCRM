@props(['name' => 'q', 'placeholder' => 'খুঁজুন'])
<div class="search">{!! icon('search') !!}<input class="input" type="search" name="{{ $name }}" value="{{ request($name) }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}"></div>

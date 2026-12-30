@props(['key', 'sort' => null, 'dir' => 'asc', 'class' => ''])
@php $on = $sort === $key; @endphp
<th class="sort {{ $class }} {{ $on ? 'on' : '' }}" data-sort="{{ $key }}" aria-sort="{{ $on ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}">{{ $slot }}<span class="arr">{{ $on ? ($dir === 'asc' ? '▲' : '▼') : '' }}</span></th>

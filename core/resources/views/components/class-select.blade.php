{{-- EM-07/08: teacher class category with inline "+ নতুন ক্যাটাগরি" and an "✎ সম্পাদনা" link (handled in app.js). --}}
@props(['name' => 'classLevel', 'value' => null])
@php
  $names = \App\Models\ClassCategory::names();
  $u = auth()->user();
  $canAdd = $u->can('partners.create') || $u->can('partners.update');
  $value = $value ?: ($names[0] ?? '');
@endphp
<div class="field" {{ $attributes }}>
  <span style="display:flex;justify-content:space-between;align-items:center;gap:8px">ক্লাস ক্যাটাগরি @if($u->can('partners.update'))<button type="button" class="link sm" style="font-weight:500" data-cls-edit>{!! icon('edit') !!} সম্পাদনা</button>@endif</span>
  <select class="select" name="{{ $name }}" data-cls @if($canAdd) data-cls-add @endif data-prev="{{ $value }}" aria-label="ক্লাস ক্যাটাগরি">
    @foreach ($names as $n)<option value="{{ $n }}" @selected($n === $value)>{{ $n }}</option>@endforeach
    @if ($canAdd)<option value="__new">+ নতুন ক্যাটাগরি যুক্ত করুন…</option>@endif
  </select>
  <div class="cls-new" hidden><input class="input" maxlength="40" placeholder="নতুন ক্যাটাগরির নাম" aria-label="নতুন ক্যাটাগরির নাম"><button type="button" class="btn btn-dark btn-sm" data-cls-save>যুক্ত</button><button type="button" class="btn btn-soft btn-sm" data-cls-cancel>বাতিল</button></div>
</div>

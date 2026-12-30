{{--
  বিভাগ → জেলা → থানা / উপজেলা.
  $filter=true: every select starts with an "all" option (table filters), upazila optional.
  Form mode: upazila is required and has "+ তালিকায় নেই" (add a new one inline, handled in app.js).
--}}
@props(['division' => null, 'district' => null, 'upazila' => null, 'filter' => false, 'wrap' => false, 'names' => ['division', 'district', 'upazila']])
@php
  $geo = app(\App\Support\Geo::class);
  $divs = $geo->map();
  if (! $filter && ! $division) { $division = array_key_first($divs); }
  $dists = $divs[$division] ?? [];
  if (! $filter && ! in_array($district, $dists, true)) { $district = $dists[0] ?? null; }
  $upzs = $district ? ($geo->upazilas()[$district] ?? []) : [];
  $u = auth()->user();
  $canAdd = ! $filter && $u && ($u->can('partners.create') || $u->can('partners.update') || $u->can('orders.create') || $u->can('courtesy.manage'));
  $upzName = $names[2] ?? 'upazila';
@endphp
@if($wrap)<label class="field"><span>বিভাগ</span>@endif
<select class="select" name="{{ $names[0] }}" data-division aria-label="বিভাগ">
  @if($filter)<option value="">সব বিভাগ</option>@endif
  @foreach (array_keys($divs) as $d)<option @selected($d === $division)>{{ $d }}</option>@endforeach
</select>
@if($wrap)</label><label class="field"><span>জেলা</span>@endif
<select class="select" name="{{ $names[1] }}" data-district data-all="{{ $filter ? 'সব জেলা' : '' }}" aria-label="জেলা" @disabled($filter && ! $division)>
  @if($filter)<option value="">সব জেলা</option>@endif
  @foreach ($dists as $d)<option @selected($d === $district)>{{ $d }}</option>@endforeach
</select>
@if($wrap)</label><div class="field" data-error-for="{{ $upzName }}"><span>থানা / উপজেলা @unless($filter)<em>*</em>@endunless</span>@endif
<select class="select" name="{{ $upzName }}" data-upazila data-all="{{ $filter ? 'সব উপজেলা' : '' }}" @if($canAdd) data-upz-add @endif aria-label="থানা / উপজেলা" @disabled($filter && ! $district) @required(! $filter)>
  <option value="">{{ $filter ? 'সব উপজেলা' : 'থানা / উপজেলা বাছুন' }}</option>
  @foreach ($upzs as $n)<option @selected($n === $upazila)>{{ $n }}</option>@endforeach
  @if($canAdd)<option value="__new">+ তালিকায় নেই — যুক্ত করুন…</option>@endif
</select>
@if($canAdd)<div class="upz-new" hidden><input class="input" maxlength="80" placeholder="থানা / উপজেলার নাম" aria-label="নতুন থানা / উপজেলার নাম"><button type="button" class="btn btn-dark btn-sm" data-upz-save>যুক্ত</button><button type="button" class="btn btn-soft btn-sm" data-upz-cancel>বাতিল</button></div>@endif
@if($wrap)</div>@endif

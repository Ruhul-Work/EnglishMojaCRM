@extends('layouts.app')
@section('title', 'স্টাফ ও রোল')
@php $u = auth()->user(); @endphp
@section('content')
<x-page-head title="স্টাফ ও রোল" sub="কে কী দেখতে ও করতে পারবেন তা এখানে ঠিক করুন। নতুন স্টাফ শুধু অ্যাডমিন যুক্ত করতে পারেন — নিজে রেজিস্ট্রেশনের সুযোগ নেই।">
  @can('roles.manage')<button type="button" class="btn btn-line" data-modal="{{ route('roles.create') }}">{!! icon('shield') !!}নতুন রোল</button>@endcan
  @can('staff.manage')<button type="button" class="btn btn-dark" data-modal="{{ route('staff.create') }}">{!! icon('plus') !!}নতুন স্টাফ</button>@endcan
</x-page-head>

<div class="grid {{ $roles->count() > 2 ? 'g3' : 'g2' }}" style="margin-bottom:20px">
  @foreach ($roles as $r)
    @php $perms = $r->isAdmin() ? array_keys($labels) : $r->permissions->pluck('slug')->all(); $shown = array_slice($perms, 0, 6); @endphp
    <div class="role-card">
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <span class="pill {{ $r->color }}">{{ $r->name }}</span><span class="sm">{{ bn($r->users_count) }} জন স্টাফ{{ $r->is_system ? ' · সিস্টেম রোল' : '' }}</span>
        @can('roles.manage')
          <span style="margin-left:auto;display:flex;gap:6px">
            <button type="button" class="btn btn-sm btn-line" data-modal="{{ route('roles.edit', $r) }}">{!! icon('edit') !!}সম্পাদনা</button>
            @unless ($r->is_system)<button type="button" class="btn btn-sm btn-danger" data-api="DELETE api/roles/{{ $r->id }}" data-confirm="রোল মুছে ফেলবেন?|“{{ $r->name }}” রোলটি মুছে যাবে। এই রোলে কোনো স্টাফ থাকলে আগে তাদের অন্য রোলে সরাতে হবে।|মুছে ফেলুন" data-success="রোল মুছে ফেলা হয়েছে" data-then="reload" aria-label="{{ $r->name }} মুছুন">{!! icon('trash') !!}</button>@endunless
          </span>
        @endcan
      </div>
      @if ($r->description)<h3 style="margin-top:10px;font-size:15px">{{ $r->description }}</h3>@endif
      <ul>
        @if ($r->isAdmin())<li><b>সব পারমিশন</b> — সব কিছু দেখতে ও করতে পারেন</li>@endif
        @foreach ($shown as $s)<li>{{ $labels[$s] ?? $s }}</li>@endforeach
        @if (count($perms) > count($shown))<li class="muted">আরও {{ bn(count($perms) - count($shown)) }}টি পারমিশন</li>@endif
        @if (! $perms)<li class="muted">কোনো পারমিশন দেওয়া হয়নি — শুধু ওভারভিউ ও তালিকা দেখতে পারবেন</li>@endif
      </ul>
    </div>
  @endforeach
</div>

@can('staff.manage')
  <x-table :url="route('staff.table')" name="staff" sort="name" dir="asc" unit=" জন">
    <x-slot:head><div class="card-head"><div class="ring-ic">{!! icon('users') !!}</div><div><h3>স্টাফ</h3><div class="sub">মোবাইল নম্বর বা ইমেইল আর পাসওয়ার্ড দিয়ে লগইন করেন</div></div></div></x-slot:head>
    <x-slot:filters>
      <x-search placeholder="নাম, নম্বর বা ইমেইল" />
      <x-select name="role" :options="$roles->pluck('name', 'id')->all()" all="সব রোল" />
      <x-select name="active" :options="['1' => 'সক্রিয়', '0' => 'নিষ্ক্রিয়']" all="সব অবস্থা" />
    </x-slot:filters>
  </x-table>
@endcan

@can('activity.view')
  <x-table :url="route('staff.activity')" name="activity" sort="date" dir="desc" class="mt" per-page="20">
    <x-slot:head><div class="card-head"><div class="ring-ic">{!! icon('activity') !!}</div><div><h3>অ্যাক্টিভিটি লগ</h3><div class="sub">কে কখন কী করেছেন</div></div></div></x-slot:head>
    <x-slot:filters>
      <x-search placeholder="কাজের বিবরণে খুঁজুন" />
      <x-select name="user" :options="$users->pluck('name', 'id')->all()" all="সব স্টাফ" />
      <label class="date-filter"><span class="sm">থেকে</span><input class="input" type="date" name="from" aria-label="থেকে"></label>
      <label class="date-filter"><span class="sm">পর্যন্ত</span><input class="input" type="date" name="to" aria-label="পর্যন্ত"></label>
    </x-slot:filters>
  </x-table>
@endcan
@endsection

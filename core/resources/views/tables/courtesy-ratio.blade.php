@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'এই ফিল্টারে কেউ নেই' : 'এখনো কাউকে সৌজন্য কপি দেওয়া হয়নি'" icon="gift" />
@else
@php $calls = auth()->user()->can('calls.manage'); @endphp
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><x-th key="name" :sort="$sort" :dir="$dir">শিক্ষক</x-th><x-th key="courtesy" :sort="$sort" :dir="$dir" class="r">সৌজন্য কপি</x-th><x-th key="copies" :sort="$sort" :dir="$dir" class="r">কেনা কপি</x-th><x-th key="ratio" :sort="$sort" :dir="$dir">অনুপাত</x-th><th>অবস্থা</th><th class="r"></th></tr></thead>
  <tbody>
  @foreach ($rows as $p)
    @php
      $r = $p->courtesy_total ? $p->copies_total / $p->courtesy_total : 0;
      $tag = (int) $p->orders_total === 0 ? ['শুধু সৌজন্য নিয়েছেন', 'red'] : ($r < 5 ? ['নজর দিন', 'orange'] : ['ভালো সাড়া', 'green']);
    @endphp
    <tr>
      <td><a class="nm" href="{{ route('partners.show', $p) }}">{{ $p->name }}</a><div class="sm">{{ $p->institution }}</div></td>
      <td class="r">{{ bn($p->courtesy_total) }}</td><td class="r">{{ bn($p->copies_total) }}</td>
      <td style="min-width:150px"><div style="display:flex;gap:8px;align-items:center"><div class="meter" style="flex:1"><i style="width:{{ min(100, $r * 5) }}%"></i></div><b class="en" style="font-size:13px">১:{{ bn(rtrim(rtrim(number_format($r, 1, '.', ''), '0'), '.')) }}</b></div></td>
      <td><span class="pill {{ $tag[1] }}">{{ $tag[0] }}</span></td>
      <td class="r">@if($calls)<a class="btn btn-sm btn-line" href="{{ route('calls.index', ['partner' => $p->id]) }}">{!! icon('phone') !!}যোগাযোগ</a>@endif</td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

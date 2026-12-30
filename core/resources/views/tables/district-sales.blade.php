@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'এই ফিল্টারে কোনো জেলা নেই' : 'এখনো কোনো অর্ডার নেই'" icon="map" />
@else
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>#</th><x-th key="name" :sort="$sort" :dir="$dir">জেলা</x-th><x-th key="partners" :sort="$sort" :dir="$dir" class="r">{{ label('kind', $kind) }}</x-th><x-th key="orders" :sort="$sort" :dir="$dir" class="r">অর্ডার</x-th><x-th key="amount" :sort="$sort" :dir="$dir" class="r">বিক্রি</x-th></tr></thead>
  <tbody>
  @foreach ($rows as $d)
    @php $rank = $offset + $loop->iteration; @endphp
    <tr>
      <td><span class="rank {{ $rank <= 3 && $sort === 'amount' && $dir === 'desc' ? 'top' : '' }}">{{ bn($rank) }}</span></td>
      <td><b>{{ $d->name }}</b><div class="sm">{{ $d->division?->name }} বিভাগ</div></td>
      <td class="r">{{ bn($d->partners_total) }}</td>
      <td class="r">{{ bn($d->orders_total) }}</td>
      <td class="r"><span class="amount">{{ money($d->amount_total) }}</span><div class="sm">{{ bn(round($d->amount_total / $total * 100)) }}%</div></td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

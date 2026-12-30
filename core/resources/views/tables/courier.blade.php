@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'এই ফিল্টারে কোনো অর্ডার নেই' : 'এখনো কোনো অর্ডার নেই'" sub="তারিখ, অবস্থা বা পেমেন্ট বদলে দেখুন।" icon="truck" />
@else
<div class="tbl-wrap"><table class="tbl">
  <thead><tr>
    <x-th key="no" :sort="$sort" :dir="$dir">Invoice</x-th>
    <x-th key="name" :sort="$sort" :dir="$dir">Name</x-th>
    <th>Address</th><th>Phone</th>
    <x-th key="amount" :sort="$sort" :dir="$dir" class="r">Amount</x-th>
    <th>Note</th><th>Lot</th><th>Delivery Type</th><th>Contact Name</th><th>Contact Phone</th>
  </tr></thead>
  <tbody>
  @foreach ($rows as $o)
    @php $x = \App\Tables\CourierTable::row($o); @endphp
    <tr data-href="{{ route('orders.show', $o) }}">
      <td><a class="en" style="font-weight:700;color:inherit" href="{{ route('orders.show', $o) }}">{{ $x['invoice'] }}</a><div class="sm">{{ bdate($o->created_at) }}</div>{!! pill('order', $o->status) !!}</td>
      <td>{{ $x['name'] }}</td>
      <td class="sm" style="min-width:200px;white-space:normal;color:var(--ink-2)">{{ $x['address'] }}</td>
      <td class="en">{{ $x['phone'] }}</td>
      <td class="r"><span class="amount">{{ money($x['amount']) }}</span><div style="margin-top:3px">{!! pill('pay', $o->payState()) !!}</div></td>
      <td class="sm" style="white-space:normal;max-width:220px">{!! $x['note'] !== '' ? e($x['note']) : '<span class="muted">—</span>' !!}</td>
      <td class="sm muted">{{ $x['lot'] ?? '—' }}</td>
      <td class="sm">{{ $x['delivery_type'] }}</td>
      <td class="sm">{{ $x['contact_name'] }}</td>
      <td class="sm en">{{ $x['contact_phone'] }}</td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

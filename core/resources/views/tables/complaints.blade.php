@if ($rows->isEmpty())
  <x-empty :title="! $filtered && $tab === 'active' ? 'কোনো চলমান অভিযোগ নেই' : 'কিছু পাওয়া যায়নি'" sub="নতুন অভিযোগ এলে “নতুন অভিযোগ” চাপুন।" icon="check" />
@else
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><x-th key="date" :sort="$sort" :dir="$dir">তারিখ</x-th><th>পার্টনার</th><th>অভিযোগ</th><x-th key="priority" :sort="$sort" :dir="$dir">অগ্রাধিকার</x-th><th>অবস্থা</th><th>লিখেছেন</th><th class="r"></th></tr></thead>
  <tbody>
  @foreach ($rows as $k)
    <tr>
      <td class="sm" style="white-space:nowrap">{{ bdate($k->created_at) }}</td>
      <td>@if($k->partner)<a class="nm" href="{{ route('partners.show', $k->partner_id) }}">{{ $k->partner->name }}</a><div class="sm">{{ label('kind', $k->partner->kind) }} · <span class="en">{{ $k->partner->phone }}</span></div>@else — @endif</td>
      <td><b>{{ $k->subject }}</b>@if($k->order) <a class="pill blue en" href="{{ route('orders.show', $k->order->order_no) }}">{{ $k->order->order_no }}</a>@endif
        @if($k->detail)<div class="sm cell-note">{{ $k->detail }}</div>@endif
        @php $last = $k->updates->last(); @endphp
        @if ($last)
          <div @class(['sm', 'cell-note']) @if($last->to_status === 'resolved') style="color:var(--green)" @endif>@if($last->to_status === 'resolved'){!! icon('check') !!} @endif সর্বশেষ: {{ $last->note !== '' ? $last->note : label('complaint', $last->to_status) }} — {{ $last->user?->name ?? '—' }}, {{ bdate($last->created_at) }} · {{ bn($k->updates_count) }}টি আপডেট</div>
        @elseif($k->resolution)<div class="sm cell-note" style="color:var(--green)">{!! icon('check') !!} {{ $k->resolution }}</div>@endif
      </td>
      <td>{!! pill('priority', $k->priority) !!}</td>
      <td>{!! pill('complaint', $k->status) !!}@if($k->resolved_at)<div class="sm">{{ bdate($k->resolved_at) }}</div>@endif</td>
      <td class="sm">{{ $k->user?->name ?? '—' }}</td>
      <td class="r"><button type="button" class="btn btn-sm {{ $k->status === 'resolved' ? 'btn-soft' : 'btn-line' }}" data-modal="{{ route('complaints.edit', $k) }}">{{ $k->status === 'resolved' ? 'দেখুন' : 'আপডেট' }}</button></td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'এই ফিল্টারে কেউ নেই' : 'এখনো কোনো অর্ডার নেই'" icon="trophy" />
@else
<div class="top-list">
  @foreach ($rows as $i => $p)
    @php $rank = $offset + $loop->iteration; $due = max(0, (float) $p->due_total); @endphp
    <div class="list-row">
      <span class="rank {{ $rank <= 3 ? 'top' : '' }}">{{ bn($rank) }}</span>
      <div class="grow">
        <a class="t nm" href="{{ route('partners.show', $p) }}">{{ $p->name }}</a>
        <div class="s">{{ $p->institution }} · {{ geo_line($p) }} · {{ bn($p->orders_total) }} অর্ডার · {{ bn($p->copies_total) }} কপি{{ $due ? ' · বকেয়া '.money($due) : '' }}</div>
        <div class="meter {{ $kind === 'teacher' ? 'dark' : '' }}" style="margin-top:6px"><i style="width:{{ $p->amount_total / $max * 100 }}%"></i></div>
      </div>
      <div class="amount">{{ money($p->amount_total) }}</div>
    </div>
  @endforeach
</div>
<div class="sort-row sm muted" style="margin-top:10px">সাজান:
  @foreach (['amount' => 'মোট কেনা', 'orders' => 'অর্ডার', 'copies' => 'কপি', 'due' => 'বকেয়া'] as $k => $l)
    <button type="button" class="chip {{ $sort === $k ? 'on' : '' }}" data-sort-key="{{ $k }}">{{ $l }}{{ $sort === $k ? ($dir === 'asc' ? ' ▲' : ' ▼') : '' }}</button>
  @endforeach
</div>
@endif

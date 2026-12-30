@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'এই ফিল্টারে কিছু নেই' : 'এখনো কোনো স্টক অপারেশন নেই'" sub="অর্ডার প্লেস, সৌজন্য কপি, বাতিল বা রিটার্ন হলে এখানে আসবে।" icon="activity" />
@else
@php $canRetry = auth()->user()->can('orders.update') || auth()->user()->can('books.manage') || auth()->user()->can('stock.sync') || auth()->user()->can('courtesy.manage'); @endphp
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><x-th key="date" :sort="$sort" :dir="$dir">সময়</x-th><th>কাজ</th><th>বই ও কপি</th><th>ফলাফল</th><th class="r"></th></tr></thead>
  <tbody>
  @foreach ($rows as $op)
    <tr>
      <td class="sm">{{ bdatetime($op->created_at) }}<div>{{ $op->user?->name ?? 'সিস্টেম' }}</div></td>
      <td>
        <b>{{ label('stock_reason', $op->reason) }}</b> <span class="pill">{{ $op->kind === 'deduct' ? 'কাটা' : 'ফেরত' }}</span>
        <div class="sm">
          @if ($op->subject_type === 'order' && preg_match('/EM-\d+/', $op->reference, $m))<a class="link en" href="{{ route('orders.show', $m[0]) }}">{{ $op->reference }}</a>@else<span class="en">{{ $op->reference }}</span>@endif
        </div>
        <div class="sm muted en" title="operation_id">{{ $op->operation_id }}</div>
      </td>
      <td class="sm">
        @if ($op->items)
          @foreach ($op->items as $i)<div>{{ $bookTitles[$i['book_id']] ?? ('#'.$i['product_id']) }} <b>× {{ bn((int) $i['quantity'] + (int) ($i['free_quantity'] ?? 0)) }}</b></div>@endforeach
        @else<span class="muted">বাকি সব কপি</span>@endif
      </td>
      <td>
        {!! pill('stock_op', $op->status) !!}
        @if ($op->message)<div @class(['sm op-msg', 'bad' => $op->status === 'failed'])>{{ $op->message }}</div>@endif
        @if ($op->attempts > 1)<div class="sm muted">{{ bn($op->attempts) }} বার চেষ্টা</div>@endif
      </td>
      <td class="r">
        @if ($op->status === 'failed' && $canRetry)
          <button type="button" class="btn btn-sm btn-dark" data-api="POST api/stock/operations/{{ $op->id }}/retry" data-then="tables">{!! icon('refresh') !!}আবার পাঠান</button>
        @endif
      </td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

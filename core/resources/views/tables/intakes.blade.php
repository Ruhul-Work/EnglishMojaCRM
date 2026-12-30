@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'কিছু পাওয়া যায়নি' : ($status === 'waiting' ? 'অপেক্ষায় কোনো অর্ডার রিসিভ নেই' : 'কিছু পাওয়া যায়নি')" sub="কল লগ থেকে “অর্ডার রিসিভ” চাপলে এখানে আসবে।" icon="inbox" />
@else
@php $u = auth()->user(); $canProcess = $u->can('intake.process'); $canOrder = $u->can('orders.create'); $canView = $u->can('orders.view'); @endphp
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>পার্টনার</th><th>বই ও কপি</th><th>নোট</th><x-th key="date" :sort="$sort" :dir="$dir">পাঠিয়েছেন</x-th><th>অবস্থা</th><th class="r">পরবর্তী কাজ</th></tr></thead>
  <tbody>
  @foreach ($rows as $i)
    <tr>
      <td><a class="nm" href="{{ route('partners.show', $i->partner_id) }}">{{ $i->partner?->name }}</a><div class="sm"><span class="en">{{ $i->partner?->phone }}</span> · {{ label('kind', $i->partner?->kind) }} · {{ geo_line($i->partner) }}</div></td>
      <td>@foreach ($i->items as $x)<div>{{ $x->book->title ?? '?' }} <b>× {{ bn($x->qty) }}</b>@if($x->courtesy_qty) <span class="pill blue">+ সৌজন্য {{ bn($x->courtesy_qty) }}</span>@endif</div>@endforeach<div class="sm">মোট {{ bn($i->items->sum('qty')) }} কপি@if($i->items->sum('courtesy_qty')) · সৌজন্য চাওয়া {{ bn($i->items->sum('courtesy_qty')) }} কপি@endif</div></td>
      <td><div class="cell-note">@if($i->note){{ $i->note }}@else<span class="muted">—</span>@endif</div></td>
      <td class="sm">{{ $i->user?->name ?? '—' }}<br>{{ bdatetime($i->created_at) }}</td>
      <td>{!! pill('intake', $i->status) !!}</td>
      <td class="r">
        @if ($i->status === 'waiting')
          @if ($canProcess)
            <div style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap">
              @if($canOrder)<a class="btn btn-sm btn-dark" href="{{ route('orders.create', ['intake' => $i->id]) }}">অর্ডার প্লেস করুন</a>@endif
              <button type="button" class="btn btn-sm btn-danger" data-api="PATCH api/intakes/{{ $i->id }}/reject" data-confirm="অর্ডার রিসিভ বাতিল করবেন?|{{ $i->partner?->name }}-এর এই রিসিভটি বাতিল হিসেবে চিহ্নিত হবে।|বাতিল করুন" data-success="বাতিল করা হয়েছে" data-then="reload">বাতিল</button>
            </div>
          @else<span class="sm">অ্যাডমিন দেখবেন</span>@endif
        @elseif ($i->order)
          @if($canView)<a class="en sm link" href="{{ route('orders.show', $i->order->order_no) }}">{{ $i->order->order_no }}</a>@else<span class="en sm">{{ $i->order->order_no }}</span>@endif
        @else — @endif
      </td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

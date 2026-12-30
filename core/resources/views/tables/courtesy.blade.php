@if ($rows->isEmpty())
  <x-empty title="কোনো সৌজন্য কপি পাওয়া যায়নি" :sub="$filtered ? 'ফিল্টার বদলে দেখুন।' : null" icon="gift" />
@else
@php $canManage = auth()->user()->can('courtesy.manage'); $canOrders = auth()->user()->can('orders.view'); @endphp
<div class="tbl-wrap"><table class="tbl">
  <thead><tr>
    <x-th key="date" :sort="$sort" :dir="$dir">তারিখ</x-th>@unless($compact)<th>শিক্ষক</th>@endunless<th>বই</th><x-th key="copies" :sort="$sort" :dir="$dir" class="r">মোট কপি</x-th><th>অবস্থা</th><th>ট্র্যাকিং</th><th>পাঠিয়েছেন</th>@if($canManage)<th class="r"></th>@endif
  </tr></thead>
  <tbody>
  @foreach ($rows as $c)
    @php $fromOrder = $c->src === 'order'; @endphp
    <tr>
      <td style="white-space:nowrap">{{ bdate($c->sent_on) }}</td>
      @unless($compact)<td><a class="nm" href="{{ route('partners.show', [$c->partner_id, 'tab' => 'courtesy']) }}">{{ $c->partner?->name }}</a><div class="sm">{{ $c->partner?->institution }}</div></td>@endunless
      <td>
        @if ($fromOrder)
          @foreach ($c->orderItems as $i)<div>{{ $i->book->title ?? '?' }} <b>× {{ bn($i->courtesy_qty) }}</b></div>@endforeach
          @if ($canOrders)<a class="pill blue" style="margin-top:4px;text-decoration:none" href="{{ route('orders.show', $c->order_no) }}">অর্ডারের সাথে · {{ $c->order_no }}</a>@else<span class="pill blue" style="margin-top:4px">অর্ডারের সাথে · {{ $c->order_no }}</span>@endif
        @else
          @foreach ($c->items as $i)<div>{{ $i->book->title ?? '?' }} <b>× {{ bn($i->qty) }}</b></div>@endforeach
          @if($c->note)<div class="sm">{{ $c->note }}</div>@endif
          <span class="pill" style="margin-top:4px">আলাদা নমুনা</span>
        @endif
      </td>
      <td class="r"><b>{{ bn((int) $c->copies) }}</b></td>
      <td>
        @if ($fromOrder)
          {!! pill('courtesy', $c->status) !!}<div class="sm">অর্ডারের অবস্থা অনুযায়ী</div>
        @elseif ($canManage)
          <select class="select pill-select" name="status" data-api-change="PATCH api/courtesy/{{ $c->id }}/status" data-success="অবস্থা আপডেট হয়েছে" aria-label="অবস্থা">
            @foreach (\App\Support\Labels::options('courtesy') as $k => $v)<option value="{{ $k }}" @selected($c->status === $k)>{{ $v }}</option>@endforeach
          </select>
        @else{!! pill('courtesy', $c->status) !!}@endif
      </td>
      <td class="sm en">{{ $c->tracking_no ?: '—' }}</td>
      <td class="sm">{{ $c->user?->name ?? '—' }}</td>
      @if($canManage)<td class="r">@unless($fromOrder)<button type="button" class="btn btn-sm btn-line" data-modal="{{ route('courtesy.edit', $c->id) }}">{!! icon('edit') !!}সংশোধন</button>@endunless</td>@endif
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'কোনো অর্ডার পাওয়া যায়নি' : 'এখনো কোনো অর্ডার নেই'" sub="ফিল্টার বদলে দেখুন বা নতুন অর্ডার তৈরি করুন।" icon="list" />
@else
@php $canUpdate = auth()->user()->can('orders.update'); @endphp
<div class="tbl-wrap"><table class="tbl">
  <thead><tr>
    <x-th key="date" :sort="$sort" :dir="$dir">অর্ডার</x-th>
    @unless($compact)<th>পার্টনার</th>@endunless
    <th>বই</th><x-th key="total" :sort="$sort" :dir="$dir" class="r">পরিশোধযোগ্য</x-th><x-th key="due" :sort="$sort" :dir="$dir">পেমেন্ট</x-th><th>অবস্থা</th>
    @unless($compact)<th>তৈরি করেছেন</th>@endunless
    <th class="r">কাজ</th>
  </tr></thead>
  <tbody>
  @foreach ($rows as $o)
    @php $due = $o->dueAmount(); $cz = $o->courtesyCopies(); $show = route('orders.show', $o); @endphp
    <tr data-href="{{ $show }}">
      <td><a class="en" style="font-weight:700;color:inherit" href="{{ $show }}">{{ $o->order_no }}</a><div class="sm">{{ bdate($o->created_at) }}</div>@if($o->revision)<span class="pill orange" style="margin-top:4px">সংশোধিত</span> @endif @if($o->parent)<span class="pill" style="margin-top:4px" title="{{ $o->parent->order_no }}-এর সাথে অতিরিক্ত">+ {{ $o->parent->order_no }}</span> @endif @if($o->intake_id)<span class="pill blue" style="margin-top:4px">রিসিভ থেকে</span>@endif</td>
      @unless($compact)
        <td><a class="nm" href="{{ route('partners.show', $o->partner_id) }}">{{ $o->partner?->name }}</a><div class="sm">{{ label('kind', $o->partner?->kind) }} · {{ geo_line($o) }}</div></td>
      @endunless
      <td class="sm" style="color:var(--ink-2)">@foreach ($o->items as $i){{ $i->book->title ?? '?' }} × {{ bn($i->qty) }}@if(! $loop->last)<br>@endif @endforeach</td>
      <td class="r"><span class="amount">{{ money($o->total) }}</span><div class="sm">{{ bn($o->copies()) }} কপি{{ $cz ? ' + সৌজন্য '.bn($cz) : '' }}</div></td>
      <td>{!! pill('pay', $o->payState()) !!}@if($due > 0)<div class="sm" style="margin-top:3px">বাকি {{ money($due) }}</div>@endif<div class="sm">{{ label('payment', $o->payment_method) }}</div></td>
      <td>
        @if ($canUpdate)@include('orders.partials.status-select', ['then' => 'tables', 'style' => 'min-width:128px'])@else{!! pill('order', $o->status) !!}@endif
      </td>
      @unless($compact)<td class="sm">{{ $o->user?->name ?? '—' }}</td>@endunless
      <td class="r"><div style="display:flex;gap:6px;justify-content:flex-end"><a class="btn btn-sm btn-line" href="{{ $show }}">বিস্তারিত</a>@if($canUpdate && $o->editable())<a class="btn btn-sm btn-soft" href="{{ route('orders.edit', $o) }}" title="সম্পাদনা" aria-label="সম্পাদনা">{!! icon('edit') !!}</a>@endif<a class="btn btn-sm btn-soft" href="{{ route('orders.invoice', $o) }}" title="ইনভয়েস" aria-label="ইনভয়েস">{!! icon('file') !!}</a></div></td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

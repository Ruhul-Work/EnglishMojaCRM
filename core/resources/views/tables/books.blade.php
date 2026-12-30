@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'কোনো বই পাওয়া যায়নি' : 'এখনো কোনো বই নেই'" sub="ফিল্টার বদলান, বা “ওয়েবসাইট থেকে সিঙ্ক” চাপুন।" icon="book" />
@else
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><x-th key="title" :sort="$sort" :dir="$dir">বই</x-th><th>ক্যাটাগরি</th><th>ওয়েবসাইট</th><x-th key="price" :sort="$sort" :dir="$dir" class="r">দাম</x-th><x-th key="stock" :sort="$sort" :dir="$dir" class="r">স্টক</x-th><x-th key="sold" :sort="$sort" :dir="$dir" class="r">বিক্রি (কপি)</x-th><th>অবস্থা</th><th class="r"></th></tr></thead>
  <tbody>
  @foreach ($rows as $b)
    <tr>
      <td><div class="book-cell">@if($b->image_url)<img class="book-thumb" src="{{ $b->image_url }}" alt="" loading="lazy">@else<span class="book-thumb none">{!! icon('book') !!}</span>@endif<b>{{ $b->title }}</b></div></td>
      <td>@if($b->category)<span class="pill">{{ $b->category }}</span>@else<span class="muted">—</span>@endif</td>
      <td class="sm">@if($b->product_id)<span class="en">{{ $b->product_code }}</span><div class="muted">ID {{ $b->product_id }}</div>@else<span class="pill orange st" title="ওয়েবসাইটের কোনো প্রোডাক্টের সাথে মেলেনি — স্টক কাটা যাবে না">লিংক নেই</span>@endif</td>
      <td class="r amount">{{ money($b->price) }}@if($b->mrp && (float) $b->mrp > (float) $b->price)<div class="sm muted"><s>{{ money($b->mrp) }}</s></div>@endif</td>
      <td class="r">
        @if (! $live)
          <span class="pill green st" title="লাইভ স্টক বন্ধ — সব বই স্টকে আছে ধরা হচ্ছে">স্টকে আছে</span>
        @elseif ($b->product_id && $b->stock !== null)
          <b class="{{ $b->stock <= 0 || ! $b->can_order ? 'due' : '' }}">{{ bn($b->stock) }}</b>
          <div class="sm">{!! pill('stock_status', $b->stock_status) !!}</div>
          @if($b->stock_checked_at)<div class="sm muted" title="{{ bdatetime($b->stock_checked_at) }}">{{ $b->stock_checked_at->diffForHumans() }}</div>@endif
        @else<span class="muted">—</span>@endif
      </td>
      <td class="r">{{ bn($b->sold_total) }}</td>
      <td>{!! $b->is_active ? '<span class="pill green st">সক্রিয়</span>' : '<span class="pill st">বন্ধ</span>' !!}</td>
      <td class="r">@can('books.manage')<button type="button" class="btn btn-sm btn-line" data-modal="{{ route('books.edit', $b) }}">{!! icon('edit') !!}সম্পাদনা</button>@endcan</td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

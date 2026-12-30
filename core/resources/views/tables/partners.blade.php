@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'কাউকে পাওয়া যায়নি' : ($kind === 'teacher' ? 'এখনো কোনো শিক্ষক নেই' : 'এখনো কোনো লাইব্রেরি নেই')" sub="ফিল্টার বদলান বা নতুন যুক্ত করুন।" icon="users" />
@else
@php $T = $kind === 'teacher'; @endphp
<div class="tbl-wrap"><table class="tbl">
  <thead><tr>
    <x-th key="name" :sort="$sort" :dir="$dir">নাম</x-th><th>মোবাইল</th><th>{{ $T ? 'প্রতিষ্ঠান' : 'লাইব্রেরি' }}</th>
    @if($T)<th>ক্লাস</th><th>শিক্ষার্থী</th>@endif
    <th>জেলা</th><x-th key="orders" :sort="$sort" :dir="$dir" class="r">অর্ডার</x-th>
    @if($T)<x-th key="courtesy" :sort="$sort" :dir="$dir" class="r">সৌজন্য</x-th>@elseif($money)<x-th key="amount" :sort="$sort" :dir="$dir" class="r">মোট কেনা</x-th>@endif
    @if($money)<x-th key="due" :sort="$sort" :dir="$dir" class="r">বকেয়া</x-th>@endif
    <x-th key="last" :sort="$sort" :dir="$dir">শেষ যোগাযোগ</x-th><x-th key="added" :sort="$sort" :dir="$dir">যুক্ত করেছেন</x-th>
  </tr></thead>
  <tbody>
  @foreach ($rows as $p)
    @php $due = max(0, (float) $p->due_total); $href = route('partners.show', $p); @endphp
    <tr data-href="{{ $href }}">
      <td><a class="nm" href="{{ $href }}">{{ $p->name }}</a>@if(is_new_partner($p))<span class="pill orange st" style="margin-top:3px">নতুন যুক্ত</span>@endif</td>
      <td style="white-space:nowrap"><a class="link en" href="tel:{{ $p->phone }}">{{ $p->phone }}</a><button type="button" class="wa-ic" data-modal="{{ route('partners.whatsapp', $p) }}" title="{{ $p->name }}-কে WhatsApp বার্তা" aria-label="{{ $p->name }}-কে WhatsApp বার্তা">{!! icon('chat') !!}</button></td>
      <td>{{ $p->institution }}</td>
      @if($T)<td>@if($p->class_level)<span class="pill blue">{{ $p->class_level }}</span>@endif</td><td>{{ bn($p->students) }}</td>@endif
      <td>{{ $p->district?->name }}<div class="sm">{{ implode(' · ', array_filter([$p->upazila?->name, $p->district?->division?->name])) }}</div></td>
      <td class="r">{{ bn($p->orders_total) }}<div class="sm">{{ bn($p->copies_total) }} কপি</div></td>
      @if($T)<td class="r">@if($p->courtesy_total){{ bn($p->courtesy_total) }} কপি@else<span class="muted">—</span>@endif</td>@elseif($money)<td class="r amount">{{ money($p->amount_total) }}</td>@endif
      @if($money)<td class="r">@if($due)<span class="amount" style="color:var(--red)">{{ money($due) }}</span>@else<span class="muted">—</span>@endif</td>@endif
      <td class="sm">{{ $p->last_call_at ? bdate($p->last_call_at) : '—' }}</td>
      <td class="sm">{{ $p->addedBy?->name ?? '—' }}<br>{{ bdate($p->created_at) }}</td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

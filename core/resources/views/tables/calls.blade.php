@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'এই ফিল্টারে কোনো যোগাযোগ নেই' : 'এখনো কোনো যোগাযোগ নেই'" :sub="$filtered ? 'ফিল্টার বদলে আবার দেখুন।' : null" icon="phone" />
@else
@php $today = now()->toDateString(); $canCalls = auth()->user()->can('calls.manage'); @endphp
<div class="tbl-wrap"><table class="tbl">
  <thead><tr>
    @unless($compact)<th>নম্বর / নাম</th><th>ধরন</th>@endunless
    <th>মাধ্যম</th><th>নোট</th><x-th key="followup" :sort="$sort" :dir="$dir">ফলো-আপ</x-th><th>কে লিখেছেন</th><x-th key="date" :sort="$sort" :dir="$dir">তারিখ</x-th>
  </tr></thead>
  <tbody>
  @foreach ($rows as $c)
    @php $long = mb_strlen($c->note) > 110; @endphp
    <tr>
      @unless($compact)
        <td><a class="link en" href="tel:{{ $c->partner?->phone }}">{{ $c->partner?->phone }}</a><a class="nm" href="{{ route('partners.show', $c->partner_id) }}">{{ $c->partner?->name }}</a></td>
        <td>{!! pill('kind', $c->partner?->kind, false) !!}</td>
      @endunless
      <td>{{ label('channel', $c->channel) }}<div class="sm">{{ label('direction', $c->direction) }}</div></td>
      <td><div class="cell-note {{ $long ? 'clip' : '' }}">{{ $c->note }}</div>@if($long)<button type="button" class="link sm" data-more>আরও দেখুন</button>@endif</td>
      <td>
        @if ($c->follow_up_on)
          @php $d = $c->follow_up_on->toDateString(); @endphp
          <span class="pill {{ $c->follow_up_done ? 'green' : ($d < $today ? 'red' : 'orange') }}">{{ bdate($c->follow_up_on) }}{{ $c->follow_up_done ? ' ✓' : '' }}</span>
          @if (! $c->follow_up_done && $canCalls)<div style="margin-top:6px"><button type="button" class="btn btn-sm btn-soft" data-api="PATCH api/calls/{{ $c->id }}/done" data-success="ফলো-আপ সম্পন্ন">সম্পন্ন</button></div>@endif
        @else<span class="muted">—</span>@endif
      </td>
      <td class="sm">{{ $c->user?->name ?? '—' }}</td>
      <td class="sm" style="white-space:nowrap">{{ bdatetime($c->created_at) }}</td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

@if ($rows->isEmpty())
  <x-empty title="কোনো স্টাফ পাওয়া যায়নি" icon="users" />
@else
@php $me = auth()->id(); @endphp
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><x-th key="name" :sort="$sort" :dir="$dir">নাম</x-th><th>লগইন</th><th>রোল</th><x-th key="calls" :sort="$sort" :dir="$dir" class="r">কল লগ</x-th><x-th key="intakes" :sort="$sort" :dir="$dir" class="r">অর্ডার রিসিভ</x-th><x-th key="login" :sort="$sort" :dir="$dir">শেষ লগইন</x-th><th>অবস্থা</th><th class="r"></th></tr></thead>
  <tbody>
  @foreach ($rows as $s)
    @php $self = $s->id === $me; @endphp
    <tr>
      <td><b>{{ $s->name }}</b>@if($self) <span class="pill blue">আপনি</span>@endif</td>
      <td>@if($s->username)<b class="en">{{ $s->username }}</b><div class="sm en">{{ $s->phone }}</div>@else<span class="en">{{ $s->phone }}</span>@endif @if($s->email)<div class="sm en">{{ $s->email }}</div>@endif</td>
      <td><span class="pill {{ $s->role?->color }}">{{ $s->role?->name ?? '—' }}</span></td>
      <td class="r">{{ bn($s->calls_total) }}</td>
      <td class="r">{{ bn($s->intakes_total) }}</td>
      <td class="sm" style="white-space:nowrap">{{ $s->last_login_at ? bdatetime($s->last_login_at) : 'কখনো না' }}</td>
      <td>{!! $s->is_active ? '<span class="pill green">সক্রিয়</span>' : '<span class="pill">নিষ্ক্রিয়</span>' !!}</td>
      <td class="r"><div style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap">
        <button type="button" class="btn btn-sm btn-line" data-modal="{{ route('staff.edit', $s) }}">{!! icon('edit') !!}সম্পাদনা</button>
        @unless ($self)
          @if ($s->is_active)
            <button type="button" class="btn btn-sm btn-danger" data-api="PATCH api/staff/{{ $s->id }}/toggle" data-confirm="স্টাফ নিষ্ক্রিয় করবেন?|{{ $s->name }} আর লগইন করতে পারবেন না। এখন লগইন থাকলে সাথে সাথে বের হয়ে যাবেন। তার আগের সব রেকর্ড থেকে যাবে।|নিষ্ক্রিয় করুন" data-success="{{ $s->name }} নিষ্ক্রিয় করা হলো">নিষ্ক্রিয় করুন</button>
          @else
            <button type="button" class="btn btn-sm btn-soft" data-api="PATCH api/staff/{{ $s->id }}/toggle" data-success="{{ $s->name }} সক্রিয় করা হলো">সক্রিয় করুন</button>
          @endif
        @endunless
      </div></td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

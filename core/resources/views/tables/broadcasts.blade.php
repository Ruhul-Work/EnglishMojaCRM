@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'কিছু পাওয়া যায়নি' : 'এখনো কোনো বার্তা পাঠানো হয়নি'" sub="উপরে শিক্ষক বেছে প্রথম বার্তাটি পাঠান।" icon="chat" />
@else
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>শিরোনাম</th><th>ক্লাস</th><th>পাঠানো</th><th>কে পাঠিয়েছেন</th><x-th key="date" :sort="$sort" :dir="$dir">তারিখ</x-th><th class="r"></th></tr></thead>
  <tbody>
  @foreach ($rows as $b)
    @php $done = $b->sent_count >= $b->recipients_count; @endphp
    <tr data-href="{{ route('whatsapp.show', $b) }}">
      <td><b>{{ $b->title }}</b><div class="sm cell-note clip">{{ $b->message }}</div></td>
      <td class="sm">{{ $b->classes ? implode(', ', $b->classes) : 'সব শিক্ষক' }}</td>
      <td><span class="pill {{ $done ? 'green' : 'orange' }}">{{ bn($b->sent_count) }} / {{ bn($b->recipients_count) }}</span></td>
      <td class="sm">{{ $b->user?->name ?? '—' }}</td>
      <td class="sm" style="white-space:nowrap">{{ bdatetime($b->created_at) }}</td>
      <td class="r"><a class="btn btn-sm btn-line" href="{{ route('whatsapp.show', $b) }}">{{ $done ? 'দেখুন' : 'বাকিদের পাঠান' }}</a></td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

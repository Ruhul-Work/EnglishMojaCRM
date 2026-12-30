@if ($rows->isEmpty())
  <x-empty :title="$filtered ? 'এই ফিল্টারে কিছু নেই' : 'এখনো কোনো কাজের রেকর্ড নেই'" icon="activity" />
@else
  @foreach ($rows as $a)
    <div class="act-row"><span class="when">{{ bdatetime($a->created_at) }}</span><span style="min-width:0"><b>{{ $a->user?->name ?? 'সিস্টেম' }}</b> — {{ $a->text }}</span></div>
  @endforeach
@endif

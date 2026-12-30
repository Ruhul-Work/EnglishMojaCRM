@if ($o->isDead())
  @php $h = $o->history->where('status', $o->status)->last(); @endphp
  <div class="banner warn">{!! icon('alert') !!}<div class="grow"><b>{{ $o->status === 'returned' ? 'পার্সেল রিটার্ন হয়েছে' : 'অর্ডারটি বাতিল করা হয়েছে' }}</b><span>{{ bdatetime($h?->created_at ?? $o->updated_at) }}{{ $h?->user ? ' · '.$h->user->name : '' }}@if($h?->note)<br>কারণ: {{ $h->note }}@endif</span></div></div>
@else
  @php
    $keys = ['new', 'processing', 'shipped', 'delivered'];
    $labels = ['অর্ডার গৃহীত', 'প্রসেসিং ও প্যাকেজিং', 'কুরিয়ারে পাঠানো হয়েছে', 'ডেলিভারড'];
    $idx = array_search($o->status, $keys, true);
  @endphp
  <div class="steps">
    @foreach ($keys as $i => $k)
      @php
        $done = $i < $idx || ($i === $idx && $k === 'delivered'); $cur = $i === $idx && $k !== 'delivered';
        $h = $o->history->where('status', $k)->last();
      @endphp
      <div class="step {{ $done || $cur ? 'done' : '' }} {{ $cur ? 'cur' : '' }}">
        <div class="dotc">{!! $done || $cur ? icon('check') : '' !!}</div>
        <div><b>{{ $labels[$i] }}</b><span>{{ $h && $i <= $idx ? bdatetime($h->created_at).' · '.($h->user?->name ?? '—') : ($cur ? 'এখন এই ধাপে' : 'বাকি') }}</span></div>
      </div>
    @endforeach
  </div>
@endif

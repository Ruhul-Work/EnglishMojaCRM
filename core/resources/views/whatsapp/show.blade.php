@extends('layouts.app')
@section('title', $b->title)
@php
  $total = $b->recipients->count(); $sent = $b->recipients->whereNotNull('sent_at')->count();
  $next = $b->recipients->first(fn ($r) => ! $r->sent_at && $r->partner);
  $fill = fn ($p) => $p ? str_replace(['{নাম}', '{প্রতিষ্ঠান}'], [$p->name, $p->institution], $b->message) : $b->message;
  $sample = $next?->partner ?? $b->recipients->first()?->partner;
@endphp
@section('content')
<x-page-head title="শিক্ষক তালিকা" sub="WhatsApp বার্তা পাঠানো চলছে।" />
@include('partners.teacher-tabs', ['on' => 'wa'])

<div class="toolbar" style="margin-bottom:16px">
  <div><h2 style="font-size:19px;font-weight:600">{{ $b->title }}</h2><div class="sm">{{ $b->classes ? implode(', ', $b->classes) : 'সব শিক্ষক' }} · {{ bn($total) }} জন · {{ bdatetime($b->created_at) }} · {{ $b->user?->name ?? '—' }}</div></div>
  <span class="spacer"></span><a class="btn btn-line" href="{{ route('whatsapp.index') }}">{!! icon('plus') !!}নতুন বার্তা</a>
</div>

<div class="grid g-side" id="waQueue" data-bid="{{ $b->id }}" data-message="{{ $b->message }}">
  <div class="card">
    <div class="card-head"><div class="ring-ic">{!! icon('list') !!}</div><div><h3>প্রাপকের তালিকা</h3><div class="sub">“পাঠান” চাপলে বার্তাসহ WhatsApp খুলবে — সেখানে Send চাপুন</div></div><div class="right"><button type="button" class="btn btn-sm btn-line" data-copy-numbers>{!! icon('file') !!}নম্বর কপি</button></div></div>
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>শিক্ষক</th><th>ক্লাস</th><th>নম্বর</th><th>অবস্থা</th><th class="r"></th></tr></thead>
      <tbody>
      @foreach ($b->recipients as $r)
        @continue(! $r->partner)
        <tr>
          <td><a class="nm" href="{{ route('partners.show', $r->partner) }}">{{ $r->partner->name }}</a><div class="sm">{{ $r->partner->institution }}</div></td>
          <td class="sm">{{ $r->partner->class_level }}</td>
          <td class="en sm">{{ $r->partner->phone }}</td>
          <td>@if($r->sent_at)<span class="pill st green">পাঠানো হয়েছে</span><div class="sm">{{ bdatetime($r->sent_at) }}</div>@else<span class="pill st orange">বাকি</span>@endif</td>
          <td class="r"><button type="button" class="btn btn-sm {{ $r->sent_at ? 'btn-soft' : 'btn-wa' }}" data-wa-send="{{ $r->partner->id }}" data-sent="{{ $r->sent_at ? 1 : 0 }}" data-phone="{{ phone_digits($r->partner->phone) }}" data-name="{{ $r->partner->name }}" data-inst="{{ $r->partner->institution }}">{!! icon('chat') !!}{{ $r->sent_at ? 'আবার' : 'পাঠান' }}</button></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  </div>
  <div>
    <div class="card summary">
      <div class="card-head"><div class="ring-ic">{!! icon('chart') !!}</div><h3>অগ্রগতি</h3></div>
      <div class="mid">{{ bn($sent) }} / {{ bn($total) }}</div><div class="label" style="margin-bottom:10px">জনকে পাঠানো হয়েছে</div>
      <div class="progress"><i style="width:{{ $total ? $sent / $total * 100 : 0 }}%"></i></div>
      @if ($next)
        <button type="button" class="btn btn-wa" style="width:100%;height:46px;margin-top:18px" data-next="{{ $next->partner->id }}">{!! icon('chat') !!}পরের জন: {{ $next->partner->name }}</button>
        <p class="label" style="margin-top:8px;text-align:center">WhatsApp-এ Send চাপার পর এখানে ফিরে আবার চাপুন</p>
      @else
        <div class="banner" style="margin:18px 0 0">{!! icon('check') !!}<div class="grow"><b>সবাইকে পাঠানো শেষ</b><span>প্রতিটি শিক্ষকের যোগাযোগের ইতিহাসে এই বার্তা যুক্ত হয়েছে।</span></div></div>
      @endif
      <div class="wa-screen" style="margin-top:16px"><div class="wa-bubble">{{ $fill($sample) }}<span class="tm">✓✓</span></div></div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
  const { $, $$, api, toast, copyText, bn, reload } = CRMjs;
  const box = $('#waQueue'), bid = box.dataset.bid, msg = box.dataset.message;
  const fill = b => msg.replace(/\{নাম\}/g, b.dataset.name).replace(/\{প্রতিষ্ঠান\}/g, b.dataset.inst);
  async function send(b) {
    // Open WhatsApp inside the click so pop-up blockers allow it, then record it.
    window.open('https://wa.me/88' + b.dataset.phone + '?text=' + encodeURIComponent(fill(b)), '_blank', 'noopener');
    if (b.dataset.sent === '1') return;
    try { await api('POST', `api/broadcasts/${bid}/send/${b.dataset.waSend}`, undefined, { parallel: true }); reload(); }
    catch (e) { if (!e.handled) toast(e.message, true); }
  }
  box.addEventListener('click', e => {
    const b = e.target.closest('[data-wa-send]'); if (b) return send(b);
    const n = e.target.closest('[data-next]'); if (n) return send($(`[data-wa-send="${n.dataset.next}"]`, box));
    if (e.target.closest('[data-copy-numbers]')) {
      const nums = $$('[data-wa-send]', box).map(x => '+88' + x.dataset.phone);
      copyText(nums.join('\n')).then(() => toast(`${bn(nums.length)}টি নম্বর কপি হয়েছে — WhatsApp Broadcast লিস্টে বসাতে পারবেন`));
    }
  });
})();
</script>
@endpush

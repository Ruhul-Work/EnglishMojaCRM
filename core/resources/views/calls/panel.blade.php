@php $u = auth()->user(); @endphp
<div class="prof-top">
  <div class="prof-av {{ $p->kind === 'library' ? 'lib' : '' }}" style="width:52px;height:52px;font-size:20px">{{ initials($p->name) }}</div>
  <div style="flex:1;min-width:0">
    <h3 style="font-size:19px">{{ $p->name }} {!! pill('kind', $p->kind, false) !!}@if(is_new_partner($p)) <span class="pill orange st">নতুন যুক্ত</span>@endif</h3>
    <div class="prof-meta"><a class="en link" href="tel:{{ $p->phone }}">{{ $p->phone }}</a><span>{{ $p->institution }}</span><span>{{ geo_line($p) }}</span></div>
  </div>
  <a class="btn btn-sm btn-line" href="{{ route('partners.show', $p) }}">প্রোফাইল</a>
</div>
<div class="stat-strip"><div><b>{{ bn($s->orders) }}</b><span>অর্ডার</span></div><div><b>{{ bn($s->copies) }}</b><span>কেনা কপি</span></div><div><b>{{ bn($s->courtesy) }}</b><span>সৌজন্য কপি</span></div><div><b>{{ bn($s->calls) }}</b><span>যোগাযোগ</span></div></div>

@if ($recent->isNotEmpty())
  <div class="label" style="margin-bottom:2px">শেষ {{ bn($recent->count()) }}টি যোগাযোগ</div>
  @foreach ($recent as $c)
    @php $long = mb_strlen($c->note) > 140; @endphp
    <div class="hist-item">
      <div class="hist-meta"><span class="pill">{{ label('channel', $c->channel) }}</span><span>{{ label('direction', $c->direction) }}</span><span>·</span><span>{{ bdatetime($c->created_at) }}</span><span>·</span><span>{{ $c->user?->name ?? '—' }}</span>
        @if($c->follow_up_on)<span class="pill {{ $c->follow_up_done ? 'green' : 'orange' }}">ফলো-আপ {{ bdate($c->follow_up_on) }}{{ $c->follow_up_done ? ' ✓' : '' }}</span>@endif
      </div>
      <div class="cell-note {{ $long ? 'clip' : '' }}">{{ $c->note }}</div>@if($long)<button type="button" class="link sm" data-more>আরও দেখুন</button>@endif
    </div>
  @endforeach
@endif

<form data-ajax action="api/calls" data-success="কল লগ সংরক্ষণ হয়েছে" style="margin-top:16px;border-top:1px solid var(--line);padding-top:16px;display:grid;gap:14px" autocomplete="off">
  <input type="hidden" name="partnerId" value="{{ $p->id }}">
  <div class="field"><span>মাধ্যম</span>
    <div class="channel-pills">@foreach (\App\Support\Labels::options('channel') as $k => $v)<label><input type="radio" name="channel" value="{{ $k }}" @checked($loop->first)><span>{{ $v }}</span></label>@endforeach</div>
  </div>
  <div class="form-grid">
    <div class="field"><span>ধরন</span><x-radio-seg name="direction" :options="['in' => icon('inc').'ইনকামিং', 'out' => icon('out').'আউটগোয়িং']" value="in" /></div>
    <label class="field"><span>ফলো-আপের তারিখ (ঐচ্ছিক)</span><input class="input" type="date" name="followUp" min="{{ now()->toDateString() }}"></label>
  </div>
  <label class="field"><span>কথোপকথনের নোট <em>*</em></span><textarea class="textarea" name="note" required maxlength="2000" placeholder="কী কথা হলো, কোন বই চাইলেন, পরের পদক্ষেপ কী"></textarea></label>
  <div style="display:flex;gap:10px;flex-wrap:wrap">
    <button class="btn btn-dark">{!! icon('check') !!}কল লগ সংরক্ষণ</button>
    @can('intake.create')<button type="button" class="btn btn-lime" data-modal="{{ route('intakes.create', ['partner' => $p->id]) }}">{!! icon('inbox') !!}অর্ডার রিসিভ</button>@endcan
    @can('orders.create')<a class="btn btn-line" href="{{ route('orders.create', ['partner' => $p->id]) }}">{!! icon('cart') !!}সরাসরি অর্ডার</a>@endcan
    @if ($u->can('courtesy.manage') && $p->kind === 'teacher')<button type="button" class="btn btn-line" data-modal="{{ route('courtesy.create', ['partner' => $p->id]) }}">{!! icon('gift') !!}সৌজন্য কপি দিন</button>@endif
  </div>
</form>

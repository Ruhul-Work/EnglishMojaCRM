@php
  $match = function ($p) {
      $kind = $p->kind === 'library';
      return '<button type="button" class="match" data-caller="'.$p->id.'"><div class="mini-av '.($kind ? 'lib' : '').'">'.e(initials($p->name)).'</div>'
        .'<div class="grow"><div style="font-weight:600">'.e($p->name).' '.pill('kind', $p->kind, false).(is_new_partner($p) ? ' <span class="pill orange st">নতুন যুক্ত</span>' : '').'</div>'
        .'<div class="sm muted"><span class="en">'.e($p->phone).'</span> · '.e($p->institution).' · '.e(geo_line($p)).'</div></div>'
        .'<div class="sm muted right">'.($p->last_call_at ? 'শেষ যোগাযোগ<br>'.bdate($p->last_call_at) : 'নতুন').'</div></button>';
  };
@endphp
@if ($mode === 'recent')
  @if ($rows->isNotEmpty())
    <div class="label" style="padding:4px">সাম্প্রতিক যোগাযোগ</div>
    @foreach ($rows as $p){!! $match($p) !!}@endforeach
  @endif
@elseif ($mode === 'matches')
  <div class="label" style="padding:4px">{{ bn($rows->count()) }}টি মিল পাওয়া গেছে</div>
  @foreach ($rows as $p){!! $match($p) !!}@endforeach
  @if ($hint && auth()->user()->can('partners.create'))
    <div class="newcaller-hint"><span><b class="en">{{ $q }}</b> হুবহু মেলেনি — নতুন কেউ?</span><button type="button" class="btn btn-sm btn-dark" data-show-quick>{!! icon('plus') !!}নতুন হিসেবে যুক্ত করুন</button></div>
  @endif
@elseif ($mode === 'new')
  @can('partners.create')
    @php $k = $kind === 'library' ? 'library' : 'teacher'; @endphp
    <form class="quick-add" data-ajax action="api/partners" data-then="none" autocomplete="off">
      <div class="qa-head"><div class="ring-ic">{!! icon('plus') !!}</div><div><b>নতুন কলার — তালিকায় নেই</b><div class="sm">{!! $phone ? '<span class="en">'.e($phone).'</span> নম্বরটি' : 'নম্বরটি' !!} নতুন পার্টনার হিসেবে যুক্ত করুন। যুক্ত হলেই কল লগ লেখার ফর্ম খুলবে।</div></div></div>
      <div class="field" style="margin-bottom:12px"><span>কে কল দিয়েছেন?</span>
        <x-radio-seg name="kind" :options="['teacher' => icon('users').'শিক্ষক', 'library' => icon('store').'লাইব্রেরি']" :value="$k" />
      </div>
      <input type="hidden" name="source" value="call"><input type="hidden" name="note" value="কল লগ থেকে যুক্ত">
      <div class="form-grid">
        <label class="field"><span>মোবাইল নম্বর <em>*</em></span><input class="input en" name="phone" type="tel" value="{{ $phone }}" placeholder="01XXXXXXXXX" required></label>
        <label class="field"><span data-l="name">{{ $k === 'teacher' ? 'শিক্ষকের নাম' : 'মালিক / যোগাযোগকারীর নাম' }} <em>*</em></span><input class="input" name="name" required maxlength="150"></label>
        <label class="field"><span data-l="inst">{{ $k === 'teacher' ? 'প্রতিষ্ঠানের নাম' : 'লাইব্রেরির নাম' }} <em>*</em></span><input class="input" name="institution" required maxlength="200"></label>
        <x-class-select data-class-field :hidden="$k !== 'teacher'" />
        <x-division-select wrap />
        <div class="qa-actions full"><button class="btn btn-dark">{!! icon('check') !!}যুক্ত করে কল লগ লিখুন</button><button type="button" class="btn btn-line" data-full-form>সব তথ্যসহ ফর্ম</button></div>
      </div>
    </form>
  @else
    <x-empty title="কাউকে পাওয়া যায়নি" sub="নতুন পার্টনার যুক্ত করার অনুমতি আপনার নেই।" icon="search" />
  @endcan
@endif

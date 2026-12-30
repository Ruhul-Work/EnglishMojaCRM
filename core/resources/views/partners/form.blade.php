@php $T = $kind === 'teacher'; @endphp
<div>
  <div class="modal-head">
    <div><h2>{{ $p ? 'তথ্য সম্পাদনা' : ($T ? 'নতুন শিক্ষক যুক্ত করুন' : 'নতুন লাইব্রেরি যুক্ত করুন') }}</h2><p>{{ $p ? $p->name : 'যুক্ত করছেন: '.auth()->user()->name }}</p></div>
    <button type="button" class="icon-btn" data-close aria-label="বন্ধ করুন">{!! icon('x') !!}</button>
  </div>
  <form data-ajax action="{{ $p ? 'api/partners/'.$p->id : 'api/partners' }}" data-then="{{ $then }}" data-success="{{ $p ? 'তথ্য আপডেট হয়েছে' : 'যুক্ত হয়েছে' }}" enctype="multipart/form-data" autocomplete="off">
    @unless($p)<input type="hidden" name="kind" value="{{ $kind }}">@if($then === 'none')<input type="hidden" name="source" value="call">@endif @endunless
    <div class="form-grid">
      <label class="field"><span>{{ $T ? 'শিক্ষকের নাম' : 'মালিক / যোগাযোগকারীর নাম' }} <em>*</em></span><input class="input" name="name" required maxlength="150" value="{{ $p?->name }}" autofocus></label>
      <label class="field"><span>মোবাইল নম্বর <em>*</em></span><input class="input en" name="phone" type="tel" inputmode="tel" required value="{{ $phone }}" placeholder="01XXXXXXXXX"></label>
      <label class="field {{ $T ? '' : 'full' }}"><span>{{ $T ? 'প্রতিষ্ঠানের নাম' : 'লাইব্রেরির নাম' }} <em>*</em></span><input class="input" name="institution" required maxlength="200" value="{{ $p?->institution }}"></label>
      @if ($T)
        <x-class-select :value="$p?->class_level" />
        <label class="field"><span>আনুমানিক শিক্ষার্থী</span><input class="input en" name="students" type="number" min="0" value="{{ $p?->students ?: '' }}"></label>
      @endif
      <x-division-select wrap :division="$p?->district?->division?->name" :district="$p?->district?->name" :upazila="$p?->upazila?->name" />
      <label class="field full"><span>ঠিকানা</span><input class="input" name="address" maxlength="500" value="{{ $p?->address }}" placeholder="বই পাঠানোর ঠিকানা"></label>
      <label class="field full"><span>ইমেইল (ঐচ্ছিক)</span><input class="input en" name="email" type="email" maxlength="150" value="{{ $p?->email }}"></label>
      <label class="field full"><span>কাগজপত্র (ঐচ্ছিক)</span>
        <input class="input" style="padding-top:9px" type="file" name="docs[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" data-max-kb="{{ config('crm.documents.max_kb') }}">
        <small>{{ $T ? 'NID বা প্রতিষ্ঠানের আইডি কার্ড।' : 'ট্রেড লাইসেন্স, NID বা দোকানের ছবি।' }} PDF, ছবি বা Word — প্রতিটি সর্বোচ্চ ৫ MB।</small>
      </label>
      @if ($p && $p->documents->isNotEmpty())
        <div class="field full"><span>আগের কাগজপত্র</span><div>
          @foreach ($p->documents as $d)
            <span class="pill" style="margin:2px"><a href="{{ route('partners.documents.show', [$p, $d]) }}" target="_blank" rel="noopener" style="display:inline-flex;gap:6px;align-items:center;text-decoration:none">{!! icon('file') !!}{{ $d->original_name }}</a>
              @can('partners.update')<button type="button" data-api="DELETE api/partners/{{ $p->id }}/documents/{{ $d->id }}" data-confirm="কাগজপত্র মুছে ফেলবেন?|{{ $d->original_name }} ফাইলটি স্থায়ীভাবে মুছে যাবে।|মুছে ফেলুন" data-success="ফাইল মুছে ফেলা হয়েছে" data-then="modal:{{ route('partners.edit', [$p, 'then' => $then]) }}" title="মুছুন" aria-label="{{ $d->original_name }} মুছুন" style="display:inline-grid;color:var(--red)">{!! icon('x') !!}</button>@endcan
            </span>
          @endforeach
        </div></div>
      @endif
      <label class="field full"><span>নোট</span><textarea class="textarea" name="note" maxlength="2000" style="min-height:70px">{{ $p?->note }}</textarea></label>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-line" data-close>বাতিল</button><button class="btn btn-dark">{!! icon('check') !!}{{ $p ? 'পরিবর্তন সংরক্ষণ' : 'যুক্ত করুন' }}</button></div>
  </form>
</div>

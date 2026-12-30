@php
  $self = $s && $s->id === auth()->id();
  $def = $roles->first(fn ($r) => ! $r->isAdmin()) ?? $roles->first();
@endphp
<div>
  <div class="modal-head"><div><h2>{{ $s ? 'স্টাফের তথ্য সম্পাদনা' : 'নতুন স্টাফ' }}</h2><p>{{ $s ? $s->name : 'নতুন স্টাফ ইউজারনেম, মোবাইল নম্বর বা ইমেইল আর পাসওয়ার্ড দিয়ে লগইন করবেন।' }}</p></div><button type="button" class="icon-btn" data-close aria-label="বন্ধ করুন">{!! icon('x') !!}</button></div>
  <form data-ajax action="{{ $s ? 'api/staff/'.$s->id : 'api/staff' }}" data-method="{{ $s ? 'PUT' : 'POST' }}" data-then="reload" data-success="{{ $s ? 'স্টাফের তথ্য আপডেট হয়েছে' : 'স্টাফ যুক্ত হয়েছে' }}" autocomplete="off">
    <div class="form-grid">
      <label class="field"><span>নাম <em>*</em></span><input class="input" name="name" required maxlength="120" value="{{ $s?->name }}" autofocus></label>
      <label class="field"><span>ইউজারনেম (লগইনের জন্য)</span><input class="input en" name="username" maxlength="30" autocapitalize="none" spellcheck="false" placeholder="যেমন: rahim.ahmed" value="{{ $s?->username }}"><small>ইংরেজি ছোট হাতের অক্ষর, সংখ্যা, . বা _</small></label>
      <label class="field"><span>মোবাইল নম্বর <em>*</em></span><input class="input en" name="phone" type="tel" inputmode="tel" required placeholder="01XXXXXXXXX" value="{{ $s?->phone }}"></label>
      <label class="field"><span>ইমেইল (ঐচ্ছিক)</span><input class="input en" name="email" type="email" maxlength="150" value="{{ $s?->email }}"></label>
      <label class="field"><span>রোল <em>*</em></span>
        @if ($self)
          <input type="hidden" name="roleId" value="{{ $s->role_id }}"><select class="select" disabled><option>{{ $s->role?->name }}</option></select><small>নিজের রোল নিজে পরিবর্তন করা যায় না।</small>
        @else
          <x-select name="roleId" :options="$roles->pluck('name', 'id')->all()" :value="$s?->role_id ?? $def?->id" />
        @endif
      </label>
      <label class="field full"><span>@if($s)নতুন পাসওয়ার্ড (ঐচ্ছিক)@else পাসওয়ার্ড <em>*</em>@endif</span>
        <div style="display:flex;gap:8px"><input class="input en" name="password" type="text" @unless($s) required @endunless minlength="8" autocomplete="new-password" placeholder="{{ $s ? 'বদলাতে না চাইলে খালি রাখুন' : 'কমপক্ষে ৮ অক্ষর' }}"><button type="button" class="btn btn-line" data-genpass>{!! icon('refresh') !!}তৈরি করুন</button></div>
        <small>পাসওয়ার্ডটি স্টাফকে নিরাপদভাবে জানিয়ে দিন। লগইনের পর তিনি নিজে বদলাতে পারবেন।</small>
      </label>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-line" data-close>বাতিল</button><button class="btn btn-dark">{!! icon('check') !!}{{ $s ? 'পরিবর্তন সংরক্ষণ' : 'যুক্ত করুন' }}</button></div>
  </form>
</div>

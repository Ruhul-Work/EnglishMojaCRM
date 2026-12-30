<div>
  <div class="modal-head"><div><h2>{{ $c ? 'সৌজন্য কপি সংশোধন' : 'সৌজন্য কপি পাঠান' }}</h2><p>{{ $c ? 'ভুল শিক্ষক, বই বা কপি সংখ্যা ঠিক করুন। কপি কমালে বা বাড়ালে ওয়েবসাইটের স্টকও সেই অনুযায়ী মিলবে।' : 'শিক্ষককে কোন বই কত কপি দিচ্ছেন তা লিখে রাখুন।' }}</p></div><button type="button" class="icon-btn" data-close aria-label="বন্ধ করুন">{!! icon('x') !!}</button></div>
  <form data-ajax action="{{ $c ? 'api/courtesy/'.$c->id : 'api/courtesy' }}" data-method="{{ $c ? 'PUT' : 'POST' }}" data-success="{{ $c ? 'সৌজন্য কপি আপডেট হয়েছে' : 'সৌজন্য কপি যুক্ত হয়েছে' }}" autocomplete="off">
    <div style="display:grid;gap:16px">
      <div class="field"><span>শিক্ষক <em>*</em></span>
        <div data-picker data-kind="teacher" @if($picked) data-selected="{{ json_encode($picked) }}" @endif><input type="hidden" name="partnerId" value="{{ $picked['id'] ?? '' }}"><div data-picker-view></div></div>
      </div>
      <div class="field" data-error-for="items"><span>বই ও কপি</span>
        <div id="czLines" data-stock="teacher" data-lines="{{ json_encode($lines) }}" data-mode="simple" data-name="items" data-qty="2"></div>
        <button type="button" class="btn btn-sm btn-soft" style="justify-self:start" data-add-line="#czLines">{!! icon('plus') !!}আরেকটি বই</button>
      </div>
      <div class="form-grid three">
        <label class="field"><span>তারিখ</span><input class="input" type="date" name="date" value="{{ $c?->sent_on?->toDateString() ?? now()->toDateString() }}" required></label>
        <label class="field"><span>অবস্থা</span><x-select name="status" :options="\App\Support\Labels::options('courtesy')" :value="$c->status ?? 'preparing'" /></label>
        <label class="field"><span>কুরিয়ার ট্র্যাকিং</span><input class="input en" name="tracking" maxlength="120" placeholder="ঐচ্ছিক" value="{{ $c->tracking_no ?? '' }}"></label>
      </div>
      <label class="field"><span>নোট</span><input class="input" name="note" maxlength="500" placeholder="কেন দেওয়া হলো (ঐচ্ছিক)" value="{{ $c->note ?? '' }}"></label>
    </div>
    <div class="modal-foot">
      @if ($c)
        <button type="button" class="btn btn-danger" style="margin-right:auto" data-api="DELETE api/courtesy/{{ $c->id }}" data-confirm="এন্ট্রি মুছে ফেলবেন?|ভুল এন্ট্রি হলে মুছে ফেলুন। ওয়েবসাইটে স্টক কাটা হয়ে থাকলে তা ফেরত যাবে।|মুছে ফেলুন" data-then="reload">{!! icon('trash') !!}মুছে ফেলুন</button>
      @endif
      <button type="button" class="btn btn-line" data-close>বাতিল</button><button class="btn btn-dark">{!! icon($c ? 'check' : 'gift') !!}{{ $c ? 'আপডেট করুন' : 'সংরক্ষণ করুন' }}</button>
    </div>
  </form>
</div>

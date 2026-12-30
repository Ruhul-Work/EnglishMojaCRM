@php $direct = auth()->user()->can('orders.create'); @endphp
<div>
  <div class="modal-head"><div><h2>অর্ডার রিসিভ</h2><p>{{ $direct ? 'শিক্ষক বা লাইব্রেরি যা চেয়েছেন তা লিখুন — পরের ধাপে দর ঠিক করে অর্ডার প্লেস করবেন।' : 'শিক্ষক বা লাইব্রেরি যা চেয়েছেন তা লিখুন — অ্যাডমিন দর ঠিক করে অর্ডার প্লেস করবেন।' }}</p></div><button type="button" class="icon-btn" data-close aria-label="বন্ধ করুন">{!! icon('x') !!}</button></div>
  <form data-ajax action="api/intakes" data-success="অর্ডার রিসিভ অ্যাডমিনকে পাঠানো হয়েছে" autocomplete="off">
    <div style="display:grid;gap:16px">
      <div class="field"><span>কার অর্ডার <em>*</em></span>
        <div data-picker @if($picked) data-selected="{{ json_encode($picked) }}" @endif><input type="hidden" name="partnerId" value="{{ $picked['id'] ?? '' }}"><div data-picker-view></div></div>
      </div>
      <div class="field" data-error-for="items"><span>বই ও কপি সংখ্যা</span><small style="margin-top:-2px">শিক্ষক সৌজন্য কপি চাইলে “সৌজন্য কপি” ঘরে লিখুন। দেওয়া হবে কি না, কত দেওয়া হবে — অর্ডার প্লেসের সময় ঠিক হবে।</small>
        <div id="intakeLines" data-stock data-lines="[]" data-mode="intake" data-name="items" data-qty="10"></div>
        <button type="button" class="btn btn-sm btn-soft" style="justify-self:start" data-add-line="#intakeLines">{!! icon('plus') !!}আরেকটি বই</button>
      </div>
      <label class="field"><span>নোট (কবে লাগবে, ডেলিভারি, পেমেন্ট ইত্যাদি)</span><textarea class="textarea" name="note" maxlength="1000"></textarea></label>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-line" data-close>বাতিল</button>@if($direct)<button class="btn btn-dark">{!! icon('cart') !!}রিসিভ করে অর্ডার করুন</button>@else<button class="btn btn-dark">{!! icon('inbox') !!}অ্যাডমিনকে পাঠান</button>@endif</div>
  </form>
</div>

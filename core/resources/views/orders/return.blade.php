<div>
  <div class="modal-head"><div><h2>রিটার্ন গ্রহণ — <span class="en">{{ $o->order_no }}</span></h2><p>যে বইগুলো হাতে ফেরত এসেছে তার কপি লিখুন। কপিগুলো englishmoja.com-এর স্টকে যোগ হবে। বিল বা বকেয়া এতে বদলাবে না।</p></div><button type="button" class="icon-btn" data-close aria-label="বন্ধ করুন">{!! icon('x') !!}</button></div>
  <form data-ajax action="api/orders/{{ $o->order_no }}/returns" data-then="reload" autocomplete="off">
    <div class="field" data-error-for="items">
      @foreach ($o->items->unique('book_id') as $i)
        @php $max = $left[$i->book_id] ?? 0; @endphp
        <div class="return-row">
          <div><b>{{ $i->book->title ?? '?' }}</b><div class="sm">অর্ডারে {{ bn($o->items->where('book_id', $i->book_id)->sum('qty')) }} কপি · আরও ফেরত নেওয়া যায় {{ bn($max) }} কপি</div></div>
          <input class="input en" type="number" name="items[{{ $i->book_id }}]" min="0" max="{{ $max }}" value="0" aria-label="ফেরত কপি" @disabled($max <= 0)>
        </div>
      @endforeach
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-line" data-close>বাতিল</button>
      <button class="btn btn-dark">{!! icon('check') !!}রিটার্ন নিশ্চিত করুন</button>
    </div>
  </form>
</div>

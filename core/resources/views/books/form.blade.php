<div>
  <div class="modal-head"><div><h2>{{ $b ? 'বইয়ের তথ্য সম্পাদনা' : 'নতুন বই' }}</h2><p>@if($b)কোড: <span class="en">{{ $b->code }}</span>@else englishmoja.com এর নাম ও দাম দিন।@endif</p></div><button type="button" class="icon-btn" data-close aria-label="বন্ধ করুন">{!! icon('x') !!}</button></div>
  <form data-ajax action="{{ $b ? 'api/books/'.$b->id : 'api/books' }}" data-method="{{ $b ? 'PUT' : 'POST' }}" data-then="reload" data-success="{{ $b ? 'বইয়ের তথ্য আপডেট হয়েছে' : 'নতুন বই যুক্ত হয়েছে' }}" autocomplete="off">
    <div class="form-grid">
      <label class="field full"><span>বইয়ের নাম <em>*</em></span><input class="input" name="title" required maxlength="200" value="{{ $b?->title }}" autofocus></label>
      <label class="field"><span>ক্যাটাগরি</span><input class="input" name="category" list="bookCats" maxlength="80" value="{{ $b?->category }}"><datalist id="bookCats">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist></label>
      <label class="field"><span>দাম (৳) <em>*</em></span><input class="input en" name="price" type="number" min="0" step="1" required value="{{ $b ? (float) $b->price : '' }}"></label>
      @unless ($b)
        <label class="field"><span>কোড (ঐচ্ছিক)</span><input class="input en" name="code" maxlength="60" pattern="[a-z0-9-]+" placeholder="যেমন: sure-60"><small>খালি রাখলে নাম থেকে তৈরি হবে।</small></label>
      @endunless
      <label class="field {{ $b ? 'full' : '' }}"><span>অবস্থা</span><x-select name="active" :options="['1' => 'সক্রিয় — অর্ডারে দেখাবে', '0' => 'বন্ধ — নতুন অর্ডারে দেখাবে না']" :value="! $b || $b->is_active ? '1' : '0'" /></label>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-line" data-close>বাতিল</button><button class="btn btn-dark">{!! icon('check') !!}{{ $b ? 'পরিবর্তন সংরক্ষণ' : 'যুক্ত করুন' }}</button></div>
  </form>
</div>

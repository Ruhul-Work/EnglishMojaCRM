@php
  $tpl = config('crm.wa_templates');
  $fill = fn ($t) => str_replace(['{নাম}', '{প্রতিষ্ঠান}'], [$p->name, $p->institution], $t);
  $canLog = auth()->user()->can('calls.manage');
@endphp
<div id="waOne" data-phone="{{ phone_digits($p->phone) }}">
  <div class="modal-head"><div><h2>{{ $p->name }}-কে WhatsApp বার্তা</h2><p><span class="en">{{ $p->phone }}</span> · {{ $p->institution }}{{ $p->class_level ? ' · '.$p->class_level : '' }}</p></div><button type="button" class="icon-btn" data-close aria-label="বন্ধ করুন">{!! icon('x') !!}</button></div>
  <form data-ajax action="api/calls" data-then="none" data-success="WhatsApp খোলা হয়েছে — যোগাযোগের ইতিহাসে যুক্ত হলো" autocomplete="off">
    <input type="hidden" name="partnerId" value="{{ $p->id }}"><input type="hidden" name="channel" value="whatsapp"><input type="hidden" name="direction" value="out"><input type="hidden" name="note">
    <div style="display:grid;gap:14px">
      <div class="field"><span>টেমপ্লেট</span>
        <div class="seg" data-wa-tpl>@foreach ($tpl as $k => [$label, $text])<button type="button" class="{{ $k === 'general' ? 'on' : '' }}" data-text="{{ $fill($text) }}">{{ $label }}</button>@endforeach</div>
      </div>
      <label class="field"><span>বার্তা</span><textarea class="textarea" name="message" style="min-height:170px" autofocus>{{ $fill($tpl['general'][1]) }}</textarea></label>
      <div class="ph-btns"><select class="select" style="height:30px;width:auto;font-size:13px;border-radius:10px" data-insert-book aria-label="বই যুক্ত করুন"><option value="">+ বইয়ের নাম যুক্ত করুন</option>@foreach (\App\Models\Book::query()->where('is_active', true)->orderBy('sort_order')->get() as $b)<option value="{{ $b->title }} — {{ money($b->price) }}">{{ $b->title }}</option>@endforeach</select></div>
      @if ($last)<p class="sm">শেষ WhatsApp যোগাযোগ: {{ bdatetime($last->created_at) }} — {{ \Illuminate\Support\Str::limit($last->note, 60) }}</p>@endif
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-line" data-close>বাতিল</button><button class="btn btn-wa">{!! icon('chat') !!}WhatsApp-এ পাঠান</button></div>
  </form>
  <script>
  (() => {
    const box = document.getElementById('waOne'), form = box.querySelector('form'), ta = form.message, canLog = {{ $canLog ? 'true' : 'false' }};
    const blank = ta.value.trim();
    const insert = t => { const a = ta.selectionStart ?? ta.value.length, b = ta.selectionEnd ?? a; ta.value = ta.value.slice(0, a) + t + ta.value.slice(b); ta.focus(); ta.selectionStart = ta.selectionEnd = a + t.length; };
    box.querySelector('[data-wa-tpl]').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; box.querySelectorAll('[data-wa-tpl] button').forEach(x => x.classList.toggle('on', x === b)); ta.value = b.dataset.text; });
    box.querySelector('[data-insert-book]').addEventListener('change', e => { if (e.target.value) { insert(e.target.value); e.target.value = ''; } });
    setTimeout(() => { const i = ta.value.indexOf('\n\n'); ta.selectionStart = ta.selectionEnd = i > 0 ? i + 1 : ta.value.length; }, 60);
    window.waOneBefore = (f, fd) => {
      const msg = ta.value.trim();
      if (!msg || msg === blank) { CRMjs.invalid(ta, 'বার্তা লিখুন'); return false; }
      if (/\[বইয়ের নাম\]|\[অফারের বিবরণ\]/.test(msg)) { CRMjs.invalid(ta, 'বন্ধনীর [ ] জায়গায় আসল বইয়ের নাম বা অফার লিখুন'); return false; }
      window.open('https://wa.me/88' + box.dataset.phone + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
      if (!canLog) { CRMjs.closeModal(); return false; }
      fd.set('note', 'WhatsApp বার্তা: ' + msg.replace(/^আসসালামু আলাইকুম[^\n]*\n?/, '').trim().slice(0, 300)); fd.delete('message');
    };
    form.dataset.before = 'waOneBefore';
  })();
  </script>
</div>

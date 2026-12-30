<div>
  <div class="modal-head"><div><h2>নতুন অভিযোগ</h2><p>কার অভিযোগ, কী সমস্যা আর কতটা জরুরি তা লিখুন।</p></div><button type="button" class="icon-btn" data-close aria-label="বন্ধ করুন">{!! icon('x') !!}</button></div>
  <form id="complaintForm" data-ajax action="api/complaints" data-success="অভিযোগ সংরক্ষণ হয়েছে" autocomplete="off">
    <div style="display:grid;gap:16px">
      <div class="field"><span>কার অভিযোগ <em>*</em></span>
        <div data-picker @if($picked) data-selected="{{ json_encode($picked) }}" @endif><input type="hidden" name="partnerId" value="{{ $picked['id'] ?? '' }}"><div data-picker-view></div></div>
      </div>
      <div class="form-grid">
        <label class="field"><span>সংশ্লিষ্ট অর্ডার (ঐচ্ছিক)</span>
          <select class="select" name="orderId" data-orders>
            <option value="">{{ $picked ? ($orders->isEmpty() ? 'এই পার্টনারের কোনো অর্ডার নেই' : 'নির্বাচন করুন') : 'আগে পার্টনার বাছুন' }}</option>
            @foreach ($orders as $o)<option value="{{ $o->order_no }}">{{ $o->order_no }} · {{ bdate($o->created_at) }}</option>@endforeach
          </select>
        </label>
        <div class="field"><span>অগ্রাধিকার</span><x-radio-seg name="priority" :options="\App\Support\Labels::options('priority')" value="medium" /></div>
      </div>
      <label class="field"><span>বিষয় <em>*</em></span><input class="input" name="subject" required maxlength="200" placeholder="যেমন: দুটো বইয়ের কভার ছেঁড়া"></label>
      <label class="field"><span>বিস্তারিত</span><textarea class="textarea" name="detail" maxlength="3000" placeholder="কী হয়েছে, কবে, কোন বই"></textarea></label>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-line" data-close>বাতিল</button><button class="btn btn-dark">{!! icon('check') !!}অভিযোগ সংরক্ষণ</button></div>
  </form>
  <script>
  (() => {
    const form = document.getElementById('complaintForm'), sel = form.querySelector('[data-orders]');
    form.addEventListener('picker:change', async e => {
      const p = e.detail; sel.innerHTML = '<option value="">' + (p ? 'লোড হচ্ছে…' : 'আগে পার্টনার বাছুন') + '</option>'; if (!p) return;
      try {
        const r = await CRMjs.api('GET', 'search/orders?partner=' + p.id);
        sel.innerHTML = '<option value="">' + (r.items.length ? 'নির্বাচন করুন' : 'এই পার্টনারের কোনো অর্ডার নেই') + '</option>' + r.items.map(o => `<option value="${CRMjs.esc(o.id)}">${CRMjs.esc(o.label)}</option>`).join('');
      } catch (err) { if (!err.handled) CRMjs.toast(err.message, true); }
    });
  })();
  </script>
</div>

@php
  $admin = $r?->isAdmin();
  $colors = ['dark' => 'গাঢ়', 'green' => 'সবুজ', 'blue' => 'নীল', 'orange' => 'কমলা', 'red' => 'লাল', 'lime' => 'লাইম'];
  $colorOptions = collect($colors)->map(fn ($l, $k) => '<span class="pill '.$k.'" style="padding:0 6px;min-width:12px">&nbsp;</span>'.$l)->all();
@endphp
<div data-wide>
  <div class="modal-head"><div><h2>{{ $r ? 'রোল ও পারমিশন' : 'নতুন রোল' }}</h2><p>{{ $admin ? 'অ্যাডমিন রোল সবসময় সব পারমিশন পায় — শুধু নাম ও বর্ণনা বদলানো যায়।' : 'এই রোলের স্টাফ কী কী দেখতে ও করতে পারবেন তা বেছে নিন।' }}</p></div><button type="button" class="icon-btn" data-close aria-label="বন্ধ করুন">{!! icon('x') !!}</button></div>
  <form data-ajax action="{{ $r ? 'api/roles/'.$r->id : 'api/roles' }}" data-method="{{ $r ? 'PUT' : 'POST' }}" data-then="reload" data-success="{{ $r ? 'রোল আপডেট হয়েছে' : 'নতুন রোল তৈরি হয়েছে' }}" autocomplete="off">
    <div class="form-grid">
      <label class="field"><span>রোলের নাম <em>*</em></span><input class="input" name="name" required maxlength="80" value="{{ $r?->name }}" placeholder="যেমন: হিসাবরক্ষক" autofocus></label>
      <div class="field"><span>রঙ</span><x-radio-seg name="color" :options="$colorOptions" :value="$r?->color ?? 'green'" /></div>
      <label class="field full"><span>বর্ণনা</span><input class="input" name="description" maxlength="255" value="{{ $r?->description }}" placeholder="এই রোলের কাজ এক লাইনে"></label>
    </div>
    <div class="field" style="margin-top:16px" data-error-for="permissions"><span>পারমিশন</span>
      @foreach ($groups as $g => $ps)
        <div class="perm-group">
          <div class="perm-head"><b>{{ $g }}</b>@unless($admin)<button type="button" class="link sm" data-check-all>সব বাছাই</button>@endunless</div>
          <div class="rcpt" style="max-height:none">
            @foreach ($ps as $p)
              <label><input type="checkbox" name="permissions[]" value="{{ $p->slug }}" @checked(in_array($p->slug, $has, true)) @disabled($admin)><span style="flex:1">{{ $p->name }}</span><span class="sm en">{{ $p->slug }}</span></label>
            @endforeach
          </div>
        </div>
      @endforeach
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-line" data-close>বাতিল</button><button class="btn btn-dark">{!! icon('check') !!}{{ $r ? 'পরিবর্তন সংরক্ষণ' : 'রোল তৈরি করুন' }}</button></div>
  </form>
  <script>
  document.querySelectorAll('#modal [data-check-all]').forEach(b => b.addEventListener('click', () => {
    const boxes = b.closest('.perm-group').querySelectorAll('input[type=checkbox]'); const all = [...boxes].every(i => i.checked);
    boxes.forEach(i => i.checked = !all); b.textContent = all ? 'সব বাছাই' : 'সব বাদ';
  }));
  </script>
</div>

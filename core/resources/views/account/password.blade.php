<div>
  <div class="modal-head"><div><h2>পাসওয়ার্ড পরিবর্তন</h2><p>নতুন পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে। অন্য সব ডিভাইস থেকে লগআউট হয়ে যাবে।</p></div><button type="button" class="icon-btn" data-close aria-label="বন্ধ করুন">{!! icon('x') !!}</button></div>
  <form data-ajax action="api/account/password" data-method="PUT" data-success="পাসওয়ার্ড পরিবর্তন হয়েছে" data-then="none" autocomplete="off">
    <div class="form-grid">
      <label class="field full"><span>বর্তমান পাসওয়ার্ড <em>*</em></span><input class="input" type="password" name="current_password" required autocomplete="current-password" autofocus></label>
      <label class="field"><span>নতুন পাসওয়ার্ড <em>*</em></span><input class="input" type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      <label class="field"><span>আবার লিখুন <em>*</em></span><input class="input" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" data-match="password" data-match-msg="দুটো পাসওয়ার্ড মেলেনি"></label>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-line" data-close>বাতিল</button><button class="btn btn-dark">{!! icon('check') !!}পরিবর্তন করুন</button></div>
  </form>
</div>

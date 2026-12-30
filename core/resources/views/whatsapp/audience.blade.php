@if ($rows->isEmpty())
  <x-empty title="এই ফিল্টারে কোনো শিক্ষক নেই" sub="অন্য ক্লাস বা এলাকা বেছে দেখুন।" icon="users" />
@else
  <label style="background:rgba(255,255,255,.6)"><input type="checkbox" data-all checked><b>সবাই</b><span class="sm" style="margin-left:auto">{{ bn($rows->count()) }} জন</span></label>
  @foreach ($rows as $p)
    <label><input type="checkbox" name="recipients[]" value="{{ $p->id }}" checked data-name="{{ $p->name }}" data-inst="{{ $p->institution }}" data-phone="{{ $p->phone }}"><span style="flex:1;min-width:0"><b>{{ $p->name }}</b> <span class="sm">{{ $p->institution }} · {{ geo_line($p) }}</span></span>@if($p->class_level)<span class="pill blue">{{ $p->class_level }}</span>@endif<span class="en sm">{{ $p->phone }}</span></label>
  @endforeach
@endif

{{-- EM-12: shared report filter — preset, custom date range, partner type, CSV. Vars: $r (ReportRange), $route, $kind (bool), $keep (extra query). --}}
@php $keep ??= []; $kind ??= true; @endphp
<form class="card" method="GET" action="{{ route($route) }}" data-report-bar style="padding:14px 16px;margin-bottom:18px">
  <div class="toolbar" style="margin:0">
    <div class="seg" role="tablist" aria-label="সময়কাল">@foreach (\App\Support\ReportRange::PRESETS as $k => $l)<a class="seg-link {{ $r->preset === $k ? 'on' : '' }}" href="{{ route($route, array_filter(['preset' => $k, 'kind' => $kind ? $r->kind : null] + $keep)) }}">{{ $l }}</a>@endforeach</div>
    <input type="hidden" name="preset" value="{{ $r->preset }}">
    @foreach ($keep as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <label class="sm" style="display:flex;align-items:center;gap:6px">থেকে <input class="input" type="date" name="from" value="{{ $r->from->toDateString() }}" style="min-width:150px"></label>
    <label class="sm" style="display:flex;align-items:center;gap:6px">পর্যন্ত <input class="input" type="date" name="to" value="{{ $r->to->toDateString() }}" style="min-width:150px"></label>
    @if ($kind)
      <select class="select" name="kind" aria-label="ধরন"><option value="">শিক্ষক ও লাইব্রেরি</option>@foreach (\App\Support\ReportRange::KINDS as $k => $l)<option value="{{ $k }}" @selected($r->kind === $k)>{{ $l }}</option>@endforeach</select>
    @endif
    <span class="spacer"></span>
    <a class="btn btn-line" href="{{ route($route, $r->query($keep + ['csv' => 1])) }}">{!! icon('download') !!}Excel/CSV</a>
  </div>
</form>

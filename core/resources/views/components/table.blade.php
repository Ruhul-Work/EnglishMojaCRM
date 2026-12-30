{{-- AJAX table: rows come from $url as JSON {html,total,page,pages,from,to}. Filters are the named fields in the toolbar. --}}
@props(['url', 'name' => 'main', 'export' => null, 'sync' => false, 'sort' => null, 'dir' => null, 'unit' => 'টি', 'perPage' => null, 'plain' => false])
<div {{ $attributes->merge(['class' => ($plain ? '' : 'card ').'ajax-table']) }} data-table="{{ $url }}" data-name="{{ $name }}" data-unit="{{ $unit }}" @if($sync) data-sync @endif @if($export) data-export="{{ $export }}" @endif>
  {{ $head ?? '' }}
  <form class="toolbar" data-filters autocomplete="off" onsubmit="return false">
    {{ $filters ?? '' }}
    <input type="hidden" name="sort" value="{{ request('sort', $sort) }}">
    <input type="hidden" name="dir" value="{{ request('dir', $dir) }}">
    <input type="hidden" name="page" value="{{ max(1, (int) request('page', 1)) }}">
    <input type="hidden" name="per_page" value="{{ in_array((int) request('per_page'), config('crm.per_page')) ? (int) request('per_page') : ($perPage ?? 20) }}">
  </form>
  <div class="tbl-body" data-body aria-live="polite">
    <div class="skel-rows"><i></i><i></i><i></i><i></i><i></i></div>
  </div>
  <div class="tbl-foot" data-foot></div>
</div>

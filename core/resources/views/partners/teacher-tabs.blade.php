@can('whatsapp.send')
  @php $n = \App\Models\Broadcast::query()->count(); @endphp
  <div class="seg" role="tablist" style="margin-bottom:18px">
    <a class="seg-link {{ $on === 'list' ? 'on' : '' }}" href="{{ route('teachers.index') }}" role="tab" aria-selected="{{ $on === 'list' ? 'true' : 'false' }}">{!! icon('users') !!}শিক্ষকের তালিকা</a>
    <a class="seg-link {{ $on === 'wa' ? 'on' : '' }}" href="{{ route('whatsapp.index') }}" data-keep-query="class,division,district" role="tab" aria-selected="{{ $on === 'wa' ? 'true' : 'false' }}">{!! icon('chat') !!}WhatsApp বার্তা@if($n) <span class="pill" style="margin-left:2px">{{ bn($n) }}</span>@endif</a>
  </div>
@endcan

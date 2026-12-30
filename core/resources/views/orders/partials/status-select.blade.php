{{-- EM-09: only the allowed next steps; cancel/return ask for a reason (data-reason → askReason in app.js). --}}
@php
  $next = \App\Models\Order::NEXT[$o->status] ?? [];
  $paidNow = $o->paidAmount();
  $tail = ($o->stock_state === 'deducted' ? ' ওয়েবসাইটে কাটা স্টক ফেরত যাবে।' : '').($paidNow > 0 ? ' ক্লায়েন্ট '.money($paidNow).' দিয়েছেন — ফেরত দিতে হবে।' : '');
  $ask = [
    'cancelled' => $o->order_no.' বাতিল করবেন?|অর্ডারটি বাতিল হবে, বিক্রি ও বকেয়া থেকে বাদ যাবে।'.$tail.'|বাতিল করুন',
    'returned' => $o->order_no.' রিটার্ন হিসেবে চিহ্নিত করবেন?|পার্সেল ফেরত এসেছে — অর্ডারটি বিক্রি ও বকেয়া থেকে বাদ যাবে।'.$tail.'|রিটার্ন করুন',
  ];
@endphp
@if ($next)
  <select class="select" name="status" data-api-change="PATCH api/orders/{{ $o->order_no }}/status" data-then="{{ $then ?? 'tables' }}" aria-label="অর্ডারের অবস্থা" @isset($style) style="{{ $style }}" @endisset>
    <option value="{{ $o->status }}" selected>{{ label('order', $o->status) }}</option>
    @foreach ($next as $k)
      <option value="{{ $k }}" @isset($ask[$k]) data-reason="{{ $ask[$k] }}" @endisset>→ {{ label('order', $k) }}</option>
    @endforeach
  </select>
@else
  {!! pill('order', $o->status) !!}
@endif

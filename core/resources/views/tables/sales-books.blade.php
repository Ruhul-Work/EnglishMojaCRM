@if ($rows->isEmpty())
  <x-empty title="এই সময়ে কোনো বই বিক্রি হয়নি" icon="book" />
@else
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><x-th key="title" :sort="$sort" :dir="$dir">বই</x-th><x-th key="teacher" :sort="$sort" :dir="$dir" class="r">শিক্ষক (কপি)</x-th><x-th key="library" :sort="$sort" :dir="$dir" class="r">লাইব্রেরি (কপি)</x-th><x-th key="amount" :sort="$sort" :dir="$dir" class="r">মোট টাকা</x-th></tr></thead>
  <tbody>
  @foreach ($rows as $b)
    <tr><td><b>{{ $b->title }}</b>@if($b->category)<div class="sm">{{ $b->category }}</div>@endif</td><td class="r">{{ bn($b->teacher_copies) }}</td><td class="r">{{ bn($b->library_copies) }}</td><td class="r amount">{{ money($b->amount_total) }}</td></tr>
  @endforeach
  </tbody>
</table></div>
@endif

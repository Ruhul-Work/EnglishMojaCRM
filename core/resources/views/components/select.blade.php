@props(['name', 'options' => [], 'value' => null, 'all' => null, 'label' => null])
<select class="select" name="{{ $name }}" aria-label="{{ $label ?? $all }}" {{ $attributes }}>
  @if($all !== null)<option value="">{{ $all }}</option>@endif
  @foreach ($options as $k => $l)
    <option value="{{ $k }}" @selected((string) $value === (string) $k)>{{ $l }}</option>
  @endforeach
</select>

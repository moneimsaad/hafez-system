@props(['value', 'dateOnly' => false])
@if($value)
    @php($utcValue = $value->copy()->utc())
    <time datetime="{{ $utcValue->toIso8601String() }}" data-localized-time data-date-only="{{ $dateOnly ? 'true' : 'false' }}">{{ $utcValue->format($dateOnly ? 'Y-m-d' : 'Y-m-d H:i') }}</time>
    <small class="text-muted" data-localized-timezone>UTC</small>
@else
    —
@endif

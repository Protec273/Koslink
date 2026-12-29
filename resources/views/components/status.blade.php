@props(['value'])
<span class="tag {{ $value }}">{{ \App\Models\Booking::STATES[$value] ?? \App\Models\Property::STATES[$value] ?? $value }}</span>

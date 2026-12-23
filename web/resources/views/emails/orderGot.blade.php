@component('mail::message')
@if(!empty($branding['logo']))
<p align="center"><img src="{{ $branding['logo'] }}" alt="{{ $branding['name'] ?? 'Restaurant' }}" width="144"></p>
@endif

# New order received

@if(!empty($branding['tagline']))
<p align="center">{{ $branding['tagline'] }}</p>
@endif

Order ID: {{ $orderId }}

{{ $message }}

Thanks,
{{ $branding['name'] ?? config('app.name') }}
@endcomponent

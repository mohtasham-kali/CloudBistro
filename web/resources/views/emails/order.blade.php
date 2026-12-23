@component('mail::message')
@if(!empty($branding['logo']))
<p align="center"><img src="{{ $branding['logo'] }}" alt="{{ $branding['name'] ?? 'Restaurant' }}" width="144"></p>
@endif

# Order Notification

@if(!empty($branding['tagline']))
<p align="center">{{ $branding['tagline'] }}</p>
@endif

Hello {{ $name }},

Order ID: {{ $orderId }}

{{ $message }}

Thanks,
{{ $branding['name'] ?? config('app.name') }}
@endcomponent

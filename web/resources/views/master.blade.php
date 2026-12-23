<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <!-- REQUIRED META TAGS -->
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- FONTS -->
    <link rel="stylesheet" href="{{ asset('themes/default/fonts/fontawesome/fontawesome.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/default/fonts/lab/lab.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/default/fonts/typography/public/public.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/default/fonts/typography/rubik/rubik.css') }}">

    <!-- CUSTOM STYLE -->
    <link rel="stylesheet" href="{{ asset('themes/default/css/custom.css') }}">
    <meta name="description" content="{{ app(\App\Services\TenantSettings::class)->group('theme')->get('theme_tagline') }}">
    <!-- PAGE TITLE -->
    <title>{{ app(\App\Services\TenantSettings::class)->group('theme')->get('theme_app_name') ?: app(\App\Services\TenantSettings::class)->group('company')->get('company_name') }}</title>

    <!-- FAV ICON -->
    <link rel="icon" type="image" href="{{ $favicon }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- DYNAMIC THEME COLORS (injected from theme settings; overrides app.css :root defaults) --}}
    @php
        $hexToChannels = function ($hex, $fallback) {
            $hex = ltrim((string) $hex, '#');
            if (strlen($hex) === 3) {
                $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
            }
            if (!preg_match('/^[0-9A-Fa-f]{6}$/', $hex)) {
                return $fallback;
            }
            return hexdec(substr($hex, 0, 2)) . ' ' . hexdec(substr($hex, 2, 2)) . ' ' . hexdec(substr($hex, 4, 2));
        };
        $themeSettings = app(\App\Services\TenantSettings::class)->group('theme');
        $themePrimary = $hexToChannels($themeSettings->get('theme_primary_color'), '255 0 107');
        $themeSecondary = $hexToChannels($themeSettings->get('theme_secondary_color'), '31 41 55');
    @endphp
    <style>
        :root {
            --primary: {{ $themePrimary }};
            --secondary: {{ $themeSecondary }};
        }
    </style>

    @if (!blank($analytics))
        @foreach ($analytics as $analytic)
            @if (!blank($analytic->analyticSections))
                @foreach ($analytic->analyticSections as $section)
                    @if ($section->section == \App\Enums\AnalyticSection::HEAD)
                        {!! $section->data !!}
                    @endif
                @endforeach
            @endif
        @endforeach
    @endif
</head>

<body>
    @if(!empty($supportMode))
        <div style="position:sticky;top:0;z-index:99999;background:#172033;color:#fff;padding:10px 18px;display:flex;align-items:center;justify-content:center;gap:14px;font:600 13px/1.4 system-ui">
            <span>SUPPORT MODE — You are viewing this restaurant as a Cloud Bistro Super Admin.</span>
            <form method="post" action="{{ route('platform.support.exit') }}" style="margin:0">@csrf<button type="submit" style="background:#e83e70;color:#fff;border:0;border-radius:7px;padding:7px 12px;font-weight:700;cursor:pointer">Exit support mode</button></form>
        </div>
    @endif
    @if (!blank($analytics))
        @foreach ($analytics as $analytic)
            @if (!blank($analytic->analyticSections))
                @foreach ($analytic->analyticSections as $section)
                    @if ($section->section == \App\Enums\AnalyticSection::BODY)
                        {!! $section->data !!}
                    @endif
                @endforeach
            @endif
        @endforeach
    @endif

    <div id="app">
        <default-component />
    </div>

    @if (!blank($analytics))
        @foreach ($analytics as $analytic)
            @if (!blank($analytic->analyticSections))
                @foreach ($analytic->analyticSections as $section)
                    @if ($section->section == \App\Enums\AnalyticSection::FOOTER)
                        {!! $section->data !!}
                    @endif
                @endforeach
            @endif
        @endforeach
    @endif

    <script>
        const APP_URL = "{{ env('VITE_HOST') }}";
        const APP_KEY = "{{ env('VITE_API_KEY') }}";
        window.TENANT_PUBLIC_ID = @json($tenantPublicId ?? null);
        window.SUPPORT_LOGIN_PAYLOAD = @json($supportLoginPayload ?? null);
        window.RESTAURANT_PORTAL_MODE = @json($restaurantPortalMode ?? false);
        const GOOGLE_TOKEN = "{{ env('VITE_GOOGLE_MAP_KEY') }}";
        const APP_DEMO = "{{ env('VITE_DEMO') }}";
    </script>

    <script src="{{ asset('themes/default/js/drawer.js') }}"></script>
    <script src="{{ asset('themes/default/js/modal.js') }}"></script>
    <script src="{{ asset('themes/default/js/customScript.js') }}"></script>
    <script src="{{ asset('themes/default/js/tabs.js') }}"></script>
    <script src="{{ asset('themes/default/js/dropdown.js') }}"></script>
</body>

</html>

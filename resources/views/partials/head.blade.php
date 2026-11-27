<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="{{ config('umkm.store.tagline') }}">
<meta name="theme-color" content="#1d714e">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><rect width=%22100%22 height=%22100%22 rx=%2224%22 fill=%22%231d714e%22/><text x=%2250%22 y=%2268%22 font-size=%2256%22 text-anchor=%22middle%22>🛍️</text></svg>">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>
    window.__flash = {!! json_encode(array_filter(session()->only(['success', 'error', 'warning', 'info']))) !!};
</script>

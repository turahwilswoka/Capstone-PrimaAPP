@props(['judul' => null, 'bodyClass' => ''])
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#09264B">
    @auth
        <meta name="notifikasi-ringkas" content="{{ route('notifikasi.ringkas', [], false) }}">
        @php($realtime = app(\App\Services\RealtimeNotifier::class))
        @if ($realtime->tersedia())
            <meta name="realtime-url" content="{{ config('presensi.realtime.url') }}">
            <meta name="realtime-token" content="{{ $realtime->token(auth()->id(), auth()->user()->peran->value) }}">
        @endif
    @endauth
    <title>{{ $judul ? $judul.' · ' : '' }}Prima Presence</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-lengkap.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="{{ $bodyClass }}">
    {{ $slot }}
    <x-ui.toast />
</body>
</html>

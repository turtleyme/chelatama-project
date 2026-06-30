<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Chelatama') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#6f7cff] text-zinc-950 antialiased">
    <main class="flex min-h-screen items-center justify-center p-4 sm:p-6 lg:p-10">
        <div class="relative mx-auto flex min-h-[620px] w-full max-w-6xl items-center justify-center overflow-hidden rounded-[22px] border border-white/70 bg-white/95 px-6 py-12 shadow-2xl sm:px-10">
            <div class="pointer-events-none absolute left-8 top-6 flex gap-2 opacity-40">
                <span class="h-3 w-3 rounded-full bg-[#dfe5ff]"></span>
                <span class="h-3 w-3 rounded-full bg-[#dfe5ff]"></span>
                <span class="h-3 w-3 rounded-full bg-[#dfe5ff]"></span>
            </div>
            <div class="pointer-events-none absolute left-1/2 top-5 h-9 w-[36%] -translate-x-1/2 rounded-lg bg-[#f4f7ff]"></div>
            <div class="pointer-events-none absolute -left-24 bottom-[-120px] h-80 w-80 rounded-full bg-[#5f78dd]/15"></div>
            <div class="pointer-events-none absolute -left-12 bottom-28 h-28 w-28 rounded-full bg-[#5f78dd]/15"></div>
            <div class="pointer-events-none absolute -right-28 top-16 h-80 w-80 rounded-full bg-[#5f78dd]/15"></div>

            <a href="/" class="absolute left-8 top-8 z-10 flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-2xl bg-[#eef3ff] text-base font-bold text-[#5f78dd]">C</span>
                <span class="hidden text-sm font-semibold text-[#2f3848] sm:inline">Chelatama</span>
            </a>

            <section class="relative z-10 w-full max-w-md">
                {{ $slot }}
            </section>
        </div>
    </main>
</body>
</html>

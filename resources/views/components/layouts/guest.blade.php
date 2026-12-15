@props(['title' => 'Diário Gastronômico'])

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-background text-on-background font-sans antialiased min-h-screen flex items-center justify-center relative overflow-x-hidden px-4 py-8">
    <div aria-hidden="true" class="fixed inset-0 pointer-events-none z-0 bg-gradient-to-br from-primary-fixed/30 via-background to-secondary-container/40"></div>

    <main class="relative z-10 w-full max-w-[460px] bg-surface-container-lowest/95 backdrop-blur-md floating-card-shadow rounded-2xl border border-outline-variant/40 px-6 py-8 sm:px-10 sm:py-10">
        <div class="mb-6 flex flex-col items-center text-center">
            <span class="material-symbols-outlined text-primary text-[42px] mb-2" style="font-variation-settings: 'FILL' 1;">restaurant</span>
            <span class="font-display text-xl font-bold text-primary tracking-tight">Diário Gastronômico</span>
        </div>

        @if (session('status') && session('status') !== 'verification-link-sent')
            <div role="status" class="mb-5 rounded-lg bg-secondary-container border border-outline-variant/60 px-4 py-3 text-sm text-on-surface text-left">
                {{ session('status') }}
            </div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>

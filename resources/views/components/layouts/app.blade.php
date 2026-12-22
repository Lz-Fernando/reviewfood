@props(['title' => 'Diário Gastronômico', 'activeTab' => 'home'])

@php
    $authUser = auth()->user();
    $activeGroup = $authUser?->activeGroup();
    $partnerNames = $activeGroup
        ? $activeGroup->memberships()
            ->where('status', \App\Enums\GroupMemberStatus::ACTIVE)
            ->with('user:id,name')
            ->get()
            ->pluck('user.name')
            ->filter()
            ->map(fn (string $name) => explode(' ', trim($name))[0])
            ->values()
        : collect();
    $greeting = $partnerNames->count() === 2
        ? 'Olá, ' . $partnerNames->join(' e ')
        : 'Olá, ' . ($partnerNames->first() ?? explode(' ', trim((string) $authUser?->name))[0]);
@endphp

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
<body class="bg-background text-on-background font-sans antialiased min-h-screen flex flex-col pb-24 md:pb-10 overflow-x-hidden">
    <!-- Top App Bar -->
    <header class="sticky top-0 z-40 w-full bg-surface/95 backdrop-blur-md border-b border-outline-variant/30">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-3 min-h-[44px]">
                <span class="w-10 h-10 rounded-full bg-primary-fixed text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1;">restaurant</span>
                </span>
                <div>
                    <p class="font-display text-lg font-bold text-primary leading-tight">Nosso Diário</p>
                    <p class="text-xs text-on-surface-variant">{{ $greeting }}</p>
                </div>
            </a>

            <!-- Desktop Navigation -->
            <nav aria-label="Navegação principal" class="hidden md:flex items-center gap-6 text-sm font-medium">
                <a href="{{ route('home') }}" class="{{ $activeTab === 'home' ? 'text-primary font-semibold' : 'text-secondary hover:text-primary' }} transition-colors">
                    Quero conhecer
                </a>
                <a href="{{ route('restaurants.visited') }}" class="{{ $activeTab === 'visited' ? 'text-primary font-semibold' : 'text-secondary hover:text-primary' }} transition-colors">
                    Visitados
                </a>
                <a href="{{ route('restaurants.favorites') }}" class="{{ $activeTab === 'favorites' ? 'text-primary font-semibold' : 'text-secondary hover:text-primary' }} transition-colors">
                    Favoritos
                </a>
                <a href="{{ route('profile.index') }}" class="{{ $activeTab === 'profile' ? 'text-primary font-semibold' : 'text-secondary hover:text-primary' }} transition-colors">
                    Perfil
                </a>
                <a
                    href="{{ route('restaurants.create') }}"
                    class="min-h-[40px] px-4 py-2 rounded-lg bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition-colors inline-flex items-center gap-1.5"
                >
                    <span class="material-symbols-outlined text-[18px]">add</span>
                    Novo restaurante
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 py-6">
        @if (session('status') && ! in_array(session('status'), ['profile-information-updated', 'password-updated'], true))
            <div role="status" class="mb-6 rounded-xl bg-secondary-container border border-outline-variant/60 px-4 py-3 text-sm text-on-surface">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->has('status') || $errors->has('invitation'))
            <div role="alert" class="mb-6 rounded-xl bg-error-container border border-error/30 px-4 py-3 text-sm text-on-error-container">
                {{ $errors->first('status') ?: $errors->first('invitation') }}
            </div>
        @endif

        {{ $slot }}
    </main>

    <!-- Mobile Bottom Navigation Bar (RF-NAV-002 / RF-NAV-003) -->
    <nav aria-label="Navegação mobile" class="md:hidden fixed bottom-0 left-0 right-0 z-50 bg-surface-container-lowest/95 backdrop-blur-md border-t border-outline-variant/30 bottom-nav-shadow rounded-t-2xl px-2 py-2">
        <div class="grid grid-cols-5 items-center text-center">
            <a href="{{ route('home') }}" class="min-h-[44px] flex flex-col items-center justify-center {{ $activeTab === 'home' ? 'text-primary font-semibold' : 'text-secondary' }}">
                <span class="material-symbols-outlined text-[22px]" @if ($activeTab === 'home') style="font-variation-settings: 'FILL' 1;" @endif>explore</span>
                <span class="text-[11px] mt-0.5 leading-tight">Conhecer</span>
            </a>

            <a href="{{ route('restaurants.visited') }}" class="min-h-[44px] flex flex-col items-center justify-center {{ $activeTab === 'visited' ? 'text-primary font-semibold' : 'text-secondary' }}">
                <span class="material-symbols-outlined text-[22px]" @if ($activeTab === 'visited') style="font-variation-settings: 'FILL' 1;" @endif>restaurant</span>
                <span class="text-[11px] mt-0.5 leading-tight">Visitados</span>
            </a>

            <div class="flex flex-col items-center justify-center -mt-6">
                <a href="{{ route('restaurants.create') }}" aria-label="Cadastrar restaurante" class="w-12 h-12 rounded-full bg-primary text-on-primary shadow-md flex items-center justify-center hover:bg-primary-container transition-colors">
                    <span class="material-symbols-outlined text-[28px]">add</span>
                </a>
                <span class="text-[11px] {{ $activeTab === 'create' ? 'text-primary font-semibold' : 'text-secondary' }} mt-1 leading-tight">Novo</span>
            </div>

            <a href="{{ route('restaurants.favorites') }}" class="min-h-[44px] flex flex-col items-center justify-center {{ $activeTab === 'favorites' ? 'text-primary font-semibold' : 'text-secondary' }}">
                <span class="material-symbols-outlined text-[22px]" @if ($activeTab === 'favorites') style="font-variation-settings: 'FILL' 1;" @endif>favorite</span>
                <span class="text-[11px] mt-0.5 leading-tight">Favoritos</span>
            </a>

            <a href="{{ route('profile.index') }}" class="min-h-[44px] flex flex-col items-center justify-center {{ $activeTab === 'profile' ? 'text-primary font-semibold' : 'text-secondary' }}">
                <span class="material-symbols-outlined text-[22px]" @if ($activeTab === 'profile') style="font-variation-settings: 'FILL' 1;" @endif>person</span>
                <span class="text-[11px] mt-0.5 leading-tight">Perfil</span>
            </a>
        </div>
    </nav>

    <x-confirm-modal />
</body>
</html>

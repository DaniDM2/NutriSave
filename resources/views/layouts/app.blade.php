<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $title ?? config('app.name') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
        @auth
            <header class="border-b border-stone-200 bg-white" x-data="{ open: false }">
                <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3 sm:px-6 sm:py-4">
                    <div class="flex items-center gap-6">
                        <a href="{{ route('dashboard') }}" class="text-sm font-semibold tracking-wide text-emerald-700 uppercase">
                            NutriSave
                        </a>
                        <nav class="hidden items-center gap-6 md:flex" aria-label="Principal">
                            <a href="{{ route('household') }}" class="text-sm font-medium text-stone-600 hover:text-stone-900">
                                Hogar
                            </a>
                            <a href="{{ route('profile') }}" class="text-sm font-medium text-stone-600 hover:text-stone-900">
                                Perfil
                            </a>
                            <a href="{{ route('plan-window') }}" class="text-sm font-medium text-stone-600 hover:text-stone-900">
                                Plan
                            </a>
                        </nav>
                    </div>
                    <div class="hidden items-center gap-4 md:flex">
                        <span class="text-sm font-bold text-stone-700">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="text-sm font-medium text-stone-600 hover:text-stone-900"
                            >
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-lg border border-stone-300 p-2 text-stone-700 md:hidden"
                        x-on:click="open = ! open"
                        x-bind:aria-expanded="open ? 'true' : 'false'"
                        aria-controls="mobile-nav"
                        aria-label="Menú"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M3 5h14a1 1 0 1 1 0 2H3a1 1 0 1 1 0-2Zm0 4h14a1 1 0 1 1 0 2H3a1 1 0 1 1 0-2Zm0 4h14a1 1 0 1 1 0 2H3a1 1 0 1 1 0-2Z" clip-rule="evenodd" />
                        </svg>
                    </button>
                </div>
                <div
                    id="mobile-nav"
                    class="border-t border-stone-200 px-4 py-3 md:hidden"
                    x-show="open"
                    x-cloak
                >
                    <nav class="flex flex-col gap-3" aria-label="Principal">
                        <a href="{{ route('household') }}" class="text-sm font-medium text-stone-600 hover:text-stone-900">
                            Hogar
                        </a>
                        <a href="{{ route('profile') }}" class="text-sm font-medium text-stone-600 hover:text-stone-900">
                            Perfil
                        </a>
                        <a href="{{ route('plan-window') }}" class="text-sm font-medium text-stone-600 hover:text-stone-900">
                            Plan
                        </a>
                    </nav>
                    <div class="mt-3 flex items-center justify-between gap-3 border-t border-stone-200 pt-3">
                        <span class="min-w-0 truncate text-sm font-bold text-stone-700">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="text-sm font-medium text-stone-600 hover:text-stone-900"
                            >
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </div>
            </header>
        @endauth
        {{ $slot }}
        @livewireScripts
    </body>
</html>

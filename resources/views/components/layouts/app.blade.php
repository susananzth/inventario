<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'InvexPyme') }}</title>

    <!-- PWA -->
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#2E5C8A">
    <link rel="icon" href="/icons/icon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
        }
    </script>

    <!-- Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Dark Mode Inline Loader -->
    <script>
        if (localStorage.getItem('darkMode') === 'true' || (!('darkMode' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>
<body class="h-full font-sans antialiased bg-surface text-text" 
    x-data="{ 
        darkMode: localStorage.getItem('darkMode') === 'true' || (!('darkMode' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches),
        sidebarOpen: false,
        toggleDarkMode() {
            this.darkMode = !this.darkMode;
            localStorage.setItem('darkMode', this.darkMode);
            if (this.darkMode) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        }
    }">
    <div class="min-h-screen flex flex-col">
        @auth
            <!-- Mobile sidebar offcanvas/drawer container -->
            <div x-show="sidebarOpen" class="fixed inset-0 z-40 flex lg:hidden" role="dialog" aria-modal="true" style="display: none;">
                <!-- Backdrop -->
                <div x-show="sidebarOpen" 
                     x-transition:enter="transition-opacity ease-linear duration-300" 
                     x-transition:enter-start="opacity-0" 
                     x-transition:enter-end="opacity-100" 
                     x-transition:leave="transition-opacity ease-linear duration-300" 
                     x-transition:leave-start="opacity-100" 
                     x-transition:leave-end="opacity-0" 
                     class="fixed inset-0 bg-black/50" 
                     @click="sidebarOpen = false"></div>

                <!-- Slide-over panel -->
                <div x-show="sidebarOpen" 
                     x-transition:enter="transition ease-in-out duration-300 transform" 
                     x-transition:enter-start="-translate-x-full" 
                     x-transition:enter-end="translate-x-0" 
                     x-transition:leave="transition ease-in-out duration-300 transform" 
                     x-transition:leave-start="translate-x-0" 
                     x-transition:leave-end="-translate-x-full" 
                     class="relative flex-1 flex flex-col max-w-xs w-full bg-surface-elevated border-r border-border">
                    
                    <!-- Close button -->
                    <div class="absolute top-0 right-0 -mr-12 pt-2">
                        <button type="button" @click="sidebarOpen = false" class="ml-1 flex items-center justify-center h-10 w-10 rounded-full focus:outline-none focus:ring-2 focus:ring-inset focus:ring-white">
                            <span class="sr-only">Cerrar menú</span>
                            <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    
                    <!-- Logo Header -->
                    <div class="flex-shrink-0 flex items-center px-6 h-16 border-b border-border">
                        <span class="text-xl font-bold text-brand uppercase tracking-wider font-semibold">InvexPyme</span>
                    </div>
                    
                    <!-- Nav items -->
                    <div class="flex-1 h-0 overflow-y-auto pt-5 pb-4">
                        <nav class="px-3 space-y-1">
                            @foreach(App\Shared\Infrastructure\Navigation\ModuleMenu::getGroupedItems(auth()->user()) as $groupName => $items)
                                <div class="mb-4">
                                    @if($groupName !== '')
                                    <div class="px-3 text-xs font-semibold text-text-muted uppercase tracking-wider mb-2">
                                        {{ $groupName }}
                                    </div>
                                    @endif
                                    @foreach($items as $item)
                                        <a href="{{ route($item['route']) }}" class="group flex items-center px-3 py-2.5 text-base font-medium rounded-lg {{ request()->routeIs($item['route'] . '*') ? 'bg-brand text-white' : 'text-text hover:bg-surface-muted' }} transition-colors">
                                            <span class="mr-4 flex-shrink-0 {{ request()->routeIs($item['route'] . '*') ? 'text-white' : 'text-text-muted group-hover:text-text' }}">
                                                {!! $item['icon'] !!}
                                            </span>
                                            {{ $item['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            @endforeach
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Static sidebar for Desktop -->
            <div class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-surface-elevated border-r border-border">
                <div class="flex-shrink-0 flex items-center px-6 h-16 border-b border-border">
                    <span class="text-xl font-bold text-brand uppercase tracking-wider font-semibold">InvexPyme</span>
                </div>
                <div class="flex-1 flex flex-col overflow-y-auto pt-5 pb-4 nav-container">
                    <nav class="flex-1 px-4 space-y-1">
                        @foreach(App\Shared\Infrastructure\Navigation\ModuleMenu::getGroupedItems(auth()->user()) as $groupName => $items)
                            <div class="mb-4">
                                @if($groupName !== '')
                                <div class="px-4 text-xs font-semibold text-text-muted uppercase tracking-wider mb-2">
                                    {{ $groupName }}
                                </div>
                                @endif
                                @foreach($items as $item)
                                    <a href="{{ route($item['route']) }}" class="group flex items-center px-4 py-2 text-sm font-medium rounded-lg {{ request()->routeIs($item['route'] . '*') ? 'bg-brand text-white shadow-sm' : 'text-text hover:bg-surface-muted hover:text-text' }} transition-colors">
                                        <span class="mr-3 flex-shrink-0 {{ request()->routeIs($item['route'] . '*') ? 'text-white' : 'text-text-muted group-hover:text-text' }} sidebar-icon">
                                            {!! $item['icon'] !!}
                                        </span>
                                        {{ $item['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </nav>
                </div>
            </div>

            <!-- Page Container wrapper for Auth -->
            <div class="flex flex-col flex-1 lg:pl-64">
                <!-- Top navbar header -->
                <nav class="bg-surface-elevated border-b border-border shadow-sm h-16 flex items-center justify-between px-4 sm:px-6 lg:px-8">
                    <!-- Hamburger icon for mobile slider trigger -->
                    <button @click="sidebarOpen = true" type="button" class="lg:hidden p-2 rounded-md text-text-muted hover:text-text hover:bg-surface-muted focus:outline-none focus:ring-2 focus:ring-inset focus:ring-brand">
                        <span class="sr-only">Abrir menú</span>
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    
                    <div class="flex-1 lg:flex-none"></div>

                    <div class="flex items-center gap-4">
                        <!-- Toggle de Modo Oscuro -->
                        <button 
                            @click="toggleDarkMode()" 
                            class="p-2 rounded-lg text-text-muted hover:bg-surface-muted hover:text-text transition-all focus:outline-none"
                            title="Cambiar Modo"
                        >
                            <svg x-show="darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m0-12.728l.707.707m12.728 12.728l.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"></path></svg>
                            <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                        </button>

                        <form method="POST" action="{{ route('ui-mode') }}" class="m-0">
                            @csrf
                            <button type="submit" class="text-xs font-medium text-brand hover:underline bg-transparent border-0 cursor-pointer" title="Cambiar entre menú simple y completo">
                                {{ auth()->user()->isSimpleMode() ? 'Modo avanzado' : 'Modo simple' }}
                            </button>
                        </form>

                        <div class="flex items-center gap-2">
                            <span class="text-xs text-text-muted hidden md:inline">{{ auth()->user()->email }}</span>
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button type="submit" class="text-xs text-danger font-medium hover:underline bg-transparent border-0 cursor-pointer">
                                    Cerrar Sesión
                                </button>
                            </form>
                        </div>
                    </div>
                </nav>

                <!-- Auth main content -->
                <!-- Global alerts -->
                @if(session()->has("success"))
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
                        <div class="bg-success-soft border border-success/20 text-success px-4 py-3 rounded-lg relative" role="alert">
                            <span class="block sm:inline">{{ session("success") }}</span>
                        </div>
                    </div>
                @endif
                @if(session()->has("error"))
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
                        <div class="bg-danger-soft border border-danger/20 text-danger px-4 py-3 rounded-lg relative" role="alert">
                            <span class="block sm:inline">{{ session("error") }}</span>
                        </div>
                    </div>
                @endif
                <main class="flex-1 max-w-7xl w-full mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    {{ $slot }}
                </main>
            </div>
        @else
            <!-- Layout for Guests (Not logged in) -->
            <div class="flex-1 flex flex-col bg-surface">
                <!-- Simple Topbar for Dark Mode Toggle -->
                <nav class="bg-surface-elevated border-b border-border shadow-sm h-16 flex items-center justify-end px-4 sm:px-6 lg:px-8">
                    <button 
                        @click="toggleDarkMode()" 
                        class="p-2 rounded-lg text-text-muted hover:bg-surface-muted hover:text-text transition-all focus:outline-none"
                        title="Cambiar Modo"
                    >
                        <svg x-show="darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m0-12.728l.707.707m12.728 12.728l.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"></path></svg>
                        <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                    </button>
                </nav>
                <!-- Global alerts -->
                @if(session()->has("success"))
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
                        <div class="bg-success-soft border border-success/20 text-success px-4 py-3 rounded-lg relative" role="alert">
                            <span class="block sm:inline">{{ session("success") }}</span>
                        </div>
                    </div>
                @endif
                @if(session()->has("error"))
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
                        <div class="bg-danger-soft border border-danger/20 text-danger px-4 py-3 rounded-lg relative" role="alert">
                            <span class="block sm:inline">{{ session("error") }}</span>
                        </div>
                    </div>
                @endif
                <main class="flex-1 flex flex-col justify-center">
                    {{ $slot }}
                </main>
            </div>
        @endauth
    </div>
</body>
</html>

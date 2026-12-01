<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MONTAÑO TRACTOR PARTES Y SERVICIOS · Sistema POS e Inventario')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.4/dist/jspdf.plugin.autotable.min.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        brand: { DEFAULT: '#ea580c', muted: '#c2410c', dark: '#9a3412' }
                    }
                }
            }
        };
    </script>
    <style>
        [x-cloak] { display: none !important; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(100,116,139,0.35); border-radius: 9999px; }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 font-sans antialiased"
      x-data="globalLayout()" x-init="init()">
<div class="flex h-screen overflow-hidden">
    <!-- Mobile backdrop -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-40 lg:hidden no-print"></div>

    <!-- Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="no-print fixed inset-y-0 left-0 w-64 bg-slate-950 text-slate-200 border-r border-slate-800 flex flex-col z-50 transition-transform duration-200 lg:static lg:translate-x-0 shrink-0">
        <!-- Brand Header -->
        <div class="h-16 px-4 border-b border-slate-800 flex items-center gap-3 shrink-0">
            <img src="{{ asset('assets/montano_logo.png') }}" alt="Montaño Tractor"
                 class="w-9 h-9 object-contain rounded-lg bg-white p-0.5 shrink-0">
            <div class="min-w-0">
                <span class="block font-extrabold text-sm tracking-tight text-white truncate">Montaño Tractor</span>
                <span class="block text-[11px] text-slate-400 truncate">Partes y Servicios</span>
            </div>
        </div>

        <!-- Nav Links -->
        <nav class="flex-1 p-3 space-y-1 overflow-y-auto text-xs font-semibold">
            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('dashboard') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                <span>Tablero</span>
            </a>

            <a href="{{ route('pos') }}"
               class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('pos') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span>POS Mostrador</span>
            </a>

            <a href="{{ route('quotations') }}"
               class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('quotations') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <span class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Cotizaciones PDF</span>
                </span>
                <span class="font-mono text-[10px] opacity-80">Bs</span>
            </a>

            <div class="pt-4 pb-1 px-3 text-[11px] font-semibold text-slate-500">Almacén e inventario</div>

            <a href="{{ route('products') }}"
               class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('products') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <span class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>Catálogo y Ubicación</span>
                </span>
                <span class="font-mono text-[10px] opacity-80">$</span>
            </a>

            <a href="{{ route('inventory') }}"
               class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('inventory') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                <span>Kardex y Traspasos</span>
            </a>

            <a href="{{ route('purchases') }}"
               class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('purchases') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>Compras</span>
            </a>

            <a href="{{ route('sales') }}"
               class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('sales') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                <span>Historial Ventas</span>
            </a>

            <a href="{{ route('customers') }}"
               class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('customers') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>Clientes y Talleres</span>
            </a>

            @if(auth()->user()->isAdmin())
                <div class="pt-4 pb-1 px-3 text-[11px] font-semibold text-slate-500">Administración</div>
                <a href="{{ route('finance') }}"
                   class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('finance') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Finanzas</span>
                </a>
                <a href="{{ route('users') }}"
                   class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('users') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Equipo y Roles</span>
                </a>
                <a href="{{ route('audit') }}"
                   class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('audit') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span>Auditoría</span>
                </a>
                <a href="{{ route('settings') }}"
                   class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition whitespace-nowrap {{ request()->routeIs('settings') ? 'bg-brand text-white' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Configuración</span>
                </a>
            @endif
        </nav>

        <!-- Account Footer -->
        <div class="p-3 border-t border-slate-800 space-y-2 bg-slate-900/50">
            <div class="px-2.5 py-2 rounded-xl bg-slate-900 border border-slate-800 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-brand/20 text-orange-400 flex items-center justify-center font-bold text-xs shrink-0">
                    {{ strtoupper(substr(auth()->user()->full_name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-white truncate">{{ auth()->user()->full_name }}</p>
                    <p class="text-[11px] font-medium {{ auth()->user()->isAdmin() ? 'text-orange-400' : 'text-sky-400' }}">
                        {{ auth()->user()->role_name }}
                    </p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full py-2 px-3 text-xs font-semibold text-rose-400 hover:bg-rose-950/50 rounded-xl transition text-left flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>Cerrar sesión</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Container -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="no-print h-16 px-4 sm:px-6 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button @click="sidebarOpen = true"
                        class="lg:hidden px-3 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-semibold">
                    Menú
                </button>
                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 min-w-0">
                    <span class="font-bold text-slate-900 dark:text-white truncate">{{ $settings['company_name'] ?? 'MONTAÑO TRACTOR PARTES Y SERVICIOS' }}</span>
                    <span class="hidden md:inline" aria-hidden="true">·</span>
                    <span class="hidden md:inline truncate">Catálogo en USD ($) · PDF en Bolivianos (Bs)</span>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <button @click="toggleTheme()"
                        class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition whitespace-nowrap">
                    <span x-text="dark ? 'Modo claro' : 'Modo oscuro'"></span>
                </button>
                <a href="{{ route('quotations') }}"
                   class="px-3.5 py-2 rounded-lg bg-brand hover:bg-brand-muted text-white text-xs font-bold transition whitespace-nowrap">
                    Nueva cotización PDF
                </a>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-4 sm:p-6">
            <div class="max-w-[1440px] mx-auto">
                @yield('content')
            </div>
        </main>
    </div>
</div>

<script>
window.CURRENCY = 'USD';
window.IS_ADMIN = @json(auth()->user()->isAdmin());
window.USER_ROLE = @json(auth()->user()->role_name);
window.USER_NAME = @json(auth()->user()->full_name);
window.EXCHANGE_RATE = Number(@json($settings['exchange_rate'] ?? '6.96')) || 6.96;
window.APP_SETTINGS = @json($settings ?? []);
window.ASSET_URLS = {
    montanoLogo: @json(asset('assets/montano_logo.png')),
    fiatagriLogo: @json(asset('assets/fiatagri_logo.png')),
    brandsStrip: @json(asset('assets/brands_strip.png')),
};

window.money = (val) => `$${Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
window.moneyBs = (val) => `Bs ${Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

window.apiFetch = async (url, options = {}) => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const res = await fetch(url, {
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': token,
            ...(options.headers || {})
        },
        ...options
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.error || data.message || 'Error en la petición');
    return data;
};

function globalLayout() {
    return {
        sidebarOpen: false,
        dark: localStorage.getItem('agro_theme') === 'dark',
        init() {
            if (this.dark) document.documentElement.classList.add('dark');
        },
        toggleTheme() {
            this.dark = !this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            localStorage.setItem('agro_theme', this.dark ? 'dark' : 'light');
        }
    };
}
</script>
@stack('scripts')
</body>
</html>

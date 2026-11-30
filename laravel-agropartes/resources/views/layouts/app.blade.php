<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MONTAÑO TRACTOR PARTES Y SERVICIOS | Sistema POS e Inventario')</title>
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
                    colors: {
                        brand: { DEFAULT: '#ea580c', muted: '#c2410c', dark: '#9a3412' }
                    }
                }
            }
        };
    </script>
    <style>
        [x-cloak] { display: none !important; }
        .corrugated-bar {
            height: 4px;
            background: repeating-linear-gradient(90deg, #ea580c 0 18px, #0f172a 18px 24px);
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(100,116,139,0.35); border-radius: 9999px; }
    </style>
</head>
<body class="bg-slate-100 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased"
      x-data="globalLayout()" x-init="init()">
<div class="flex h-screen overflow-hidden">
    <!-- Mobile backdrop -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-40 lg:hidden"></div>

    <!-- Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 w-68 bg-slate-950 text-slate-100 border-r border-slate-800 flex flex-col z-50 transition-transform lg:static lg:translate-x-0 shrink-0 w-64">
        <div class="corrugated-bar w-full shrink-0"></div>
        <div class="h-16 px-4 border-b border-slate-800/80 flex items-center gap-3">
            <img src="{{ asset('assets/montano_logo.png') }}" alt="Montaño Tractor" class="w-10 h-10 object-contain rounded-lg bg-white p-0.5 shrink-0">
            <div class="min-w-0">
                <h1 class="font-black text-sm tracking-tight uppercase italic leading-none text-white truncate">Montaño Tractor</h1>
                <p class="text-[10px] text-orange-400 font-black uppercase tracking-widest mt-1">USD ($) · Laravel 11</p>
            </div>
        </div>

        <nav class="flex-1 p-3 space-y-1 overflow-y-auto text-[11px] font-bold uppercase tracking-wider">
            <a href="{{ route('dashboard') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <span>Tablero Principal</span>
            </a>
            <a href="{{ route('pos') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('pos') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <span>POS Mostrador</span>
                <span class="px-1.5 py-0.5 text-[9px] rounded bg-white/15 font-black">USD</span>
            </a>
            <a href="{{ route('quotations') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('quotations') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <span>Cotizaciones PDF</span>
                <span class="px-1.5 py-0.5 text-[9px] rounded bg-orange-500/20 text-orange-300 font-black">11505+</span>
            </a>

            <div class="pt-3 pb-1 px-3 text-[9px] text-slate-500 font-black tracking-widest">Almacén & Inventario</div>
            <a href="{{ route('products') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('products') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <span>Catálogo (4,220)</span>
                <span class="px-1.5 py-0.5 text-[9px] rounded bg-emerald-500/20 text-emerald-300 font-black">UBIC</span>
            </a>
            <a href="{{ route('inventory') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('inventory') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <span>Kardex y Traspasos</span>
            </a>
            <a href="{{ route('purchases') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('purchases') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <span>Compras Proveedores</span>
            </a>
            <a href="{{ route('sales') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('sales') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <span>Historial Ventas</span>
            </a>
            <a href="{{ route('finance') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('finance') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <span>Finanzas y Reportes</span>
            </a>
            <a href="{{ route('customers') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('customers') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                <span>Clientes y Talleres</span>
            </a>

            @if(auth()->user()->isAdmin())
                <div class="pt-3 pb-1 px-3 text-[9px] text-slate-500 font-black tracking-widest">Administración</div>
                <a href="{{ route('users') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('users') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                    <span>Equipo / Roles</span>
                </a>
                <a href="{{ route('audit') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('audit') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                    <span>Seguridad / Auditoría</span>
                </a>
                <a href="{{ route('settings') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('settings') ? 'bg-brand text-white shadow-lg shadow-orange-600/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}">
                    <span>Configuración</span>
                </a>
            @endif
        </nav>

        <div class="p-3 border-t border-slate-800 space-y-2 bg-slate-900/60">
            <div class="p-2.5 rounded-xl bg-slate-900 border border-slate-800 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-brand/20 text-orange-400 flex items-center justify-center font-black shrink-0">
                    {{ substr(auth()->user()->full_name, 0, 1) }}
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-white truncate">{{ auth()->user()->full_name }}</p>
                    <p class="text-[10px] uppercase font-black tracking-wider {{ auth()->user()->isAdmin() ? 'text-orange-400' : 'text-sky-400' }}">
                        {{ auth()->user()->role_name }}
                    </p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full py-2 text-[11px] font-black uppercase tracking-widest text-rose-400 hover:bg-rose-950/50 rounded-xl transition">
                    Cerrar Sesión
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Container -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <div class="corrugated-bar w-full shrink-0"></div>
        <header class="h-16 px-4 sm:px-6 bg-white/95 dark:bg-slate-900/95 backdrop-blur border-b border-slate-200 dark:border-slate-800 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button @click="sidebarOpen = true" class="lg:hidden px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-black uppercase">
                    Menú
                </button>
                <div class="min-w-0">
                    <div class="text-xs font-black uppercase tracking-wider text-slate-900 dark:text-white truncate">
                        <span class="text-brand">{{ $settings['company_name'] ?? 'MONTAÑO TRACTOR PARTES Y SERVICIOS' }}</span>
                    </div>
                    <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400 hidden sm:block">
                        Precios siempre en Dólares Americanos ($ USD) · 4,220 Repuestos OEM
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-[10px] font-black uppercase text-emerald-700 dark:text-emerald-300">
                    Moneda: $ USD
                </span>
                <button @click="toggleTheme()" class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-[11px] font-black uppercase hover:border-brand transition">
                    <span x-text="dark ? 'Modo Día' : 'Modo Noche'"></span>
                </button>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-4 sm:p-6">
            <div class="max-w-[1600px] mx-auto">
                @yield('content')
            </div>
        </main>
    </div>
</div>

<!-- Tarjeta Flotante Configurable de Ventas (USD) -->
<div class="fixed bottom-4 right-4 z-30 w-68 sm:w-72 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl overflow-hidden">
    <div class="px-4 py-2.5 bg-slate-950 text-white flex items-center justify-between cursor-pointer" @click="widgetMinimized = !widgetMinimized">
        <span class="text-[10px] font-black uppercase tracking-widest text-orange-400">Resumen Ventas (USD)</span>
        <button type="button" class="text-xs text-slate-300 hover:text-white font-bold" x-text="widgetMinimized ? '+' : '—'"></button>
    </div>
    <div x-show="!widgetMinimized" class="p-3.5 space-y-2.5">
        <select x-model="widgetPeriod" @change="localStorage.setItem('agro_widget_period', widgetPeriod)"
                class="w-full px-2.5 py-1.5 text-xs font-bold bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg">
            <option value="day">Hoy (Día)</option>
            <option value="week">Últimos 7 días (Semana)</option>
            <option value="month">Último Mes (30d)</option>
            <option value="bimonth">Bimestre (60d)</option>
            <option value="quarter">Trimestre (90d)</option>
            <option value="year">Año (365d)</option>
        </select>
        <div class="grid grid-cols-2 gap-2 text-center">
            <div class="p-2 bg-slate-50 dark:bg-slate-800 rounded-xl">
                <p class="text-[9px] uppercase font-bold text-slate-400">Operaciones</p>
                <p class="text-base font-black font-mono" x-text="currentMetric().count"></p>
            </div>
            <div class="p-2 bg-emerald-50 dark:bg-emerald-950/30 rounded-xl">
                <p class="text-[9px] uppercase font-bold text-emerald-600">Total USD</p>
                <p class="text-sm font-black font-mono text-emerald-600" x-text="money(currentMetric().revenue)"></p>
            </div>
        </div>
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
        widgetMinimized: true,
        widgetPeriod: localStorage.getItem('agro_widget_period') || 'day',
        periodMetrics: {},
        async init() {
            if (this.dark) document.documentElement.classList.add('dark');
            try {
                const stats = await window.apiFetch('/api/stats');
                this.periodMetrics = stats.periodMetrics || {};
            } catch (e) {}
        },
        toggleTheme() {
            this.dark = !this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            localStorage.setItem('agro_theme', this.dark ? 'dark' : 'light');
        },
        currentMetric() {
            return this.periodMetrics[this.widgetPeriod] || { count: 0, revenue: 0, avgTicket: 0 };
        }
    };
}
</script>
@stack('scripts')
</body>
</html>

@extends('layouts.app')
@section('title', 'Tablero Principal · MONTAÑO TRACTOR')

@section('content')
<div x-data="dashboardPage()" x-init="load()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white text-balance">
                Tablero Operativo
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Catálogo maestro en Dólares Americanos ($ USD) · Emisión de cotizaciones PDF en Bolivianos (Bs)
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('quotations') }}"
               class="px-4 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
                Nueva cotización PDF
            </a>
            <a href="{{ route('pos') }}"
               class="px-4 py-2 bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
                POS Mostrador
            </a>
            <a href="{{ route('products') }}"
               class="px-4 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-slate-300 rounded-xl text-xs font-semibold transition whitespace-nowrap">
                Ver catálogo
            </a>
        </div>
    </div>

    <!-- Loading Skeleton -->
    <div x-show="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <template x-for="n in 4" :key="n">
            <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 animate-pulse space-y-3">
                <div class="h-3 w-24 bg-slate-200 dark:bg-slate-800 rounded"></div>
                <div class="h-7 w-32 bg-slate-200 dark:bg-slate-800 rounded"></div>
                <div class="h-3 w-28 bg-slate-100 dark:bg-slate-800 rounded"></div>
            </div>
        </template>
    </div>

    <!-- KPI Grid -->
    <div x-show="!loading" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-1">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Recaudación neta (USD)</p>
            <p class="text-2xl font-extrabold font-mono tabular-nums text-emerald-600 dark:text-emerald-400" x-text="money(stats.revenue)"></p>
            <p class="text-xs text-slate-400 tabular-nums" x-text="`${stats.salesCount || 0} operaciones registradas`"></p>
        </div>

        <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-1">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Unidades en almacén</p>
            <p class="text-2xl font-extrabold font-mono tabular-nums text-slate-900 dark:text-white" x-text="Number(stats.totalUnits || 0).toLocaleString()"></p>
            <p class="text-xs text-slate-400 tabular-nums" x-text="`${Number(stats.productsCount || 0).toLocaleString()} repuestos activos`"></p>
        </div>

        <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-1">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Clientes y talleres</p>
            <p class="text-2xl font-extrabold font-mono tabular-nums text-sky-600 dark:text-sky-400" x-text="stats.customersCount || 0"></p>
            <p class="text-xs text-slate-400">Estancias, cooperativas y mecánicos</p>
        </div>

        <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-1">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Repuestos bajo mínimo</p>
            <p class="text-2xl font-extrabold font-mono tabular-nums text-rose-600 dark:text-rose-400" x-text="stats.lowStock || 0"></p>
            <p class="text-xs text-slate-400">Ítems con stock mínimo &gt; 0</p>
        </div>
    </div>

    <!-- Desempeño por Periodo -->
    <div class="p-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Desempeño por periodo (USD)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Resumen de operaciones y ticket promedio según ventana temporal.</p>
            </div>
            <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-xl">
                <template x-for="p in periods" :key="p.key">
                    <button type="button" @click="selectedPeriod = p.key"
                            :class="selectedPeriod === p.key ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition whitespace-nowrap" x-text="p.label"></button>
                </template>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1 border-t border-slate-100 dark:border-slate-800">
            <div class="pt-3">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Operaciones</p>
                <p class="text-2xl font-extrabold font-mono tabular-nums mt-1 text-slate-900 dark:text-white" x-text="activePeriod().count"></p>
            </div>
            <div class="pt-3">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total recaudado (USD)</p>
                <p class="text-2xl font-extrabold font-mono tabular-nums mt-1 text-emerald-600 dark:text-emerald-400" x-text="money(activePeriod().revenue)"></p>
            </div>
            <div class="pt-3">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Ticket promedio</p>
                <p class="text-2xl font-extrabold font-mono tabular-nums mt-1 text-amber-600 dark:text-amber-400" x-text="money(activePeriod().avgTicket)"></p>
            </div>
        </div>
    </div>

    <!-- Inventario por Marca -->
    <div class="p-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Distribución de inventario por marca</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Conteo de códigos y stock físico agrupado por fabricante.</p>
            </div>
            <a href="{{ route('products') }}" class="text-xs font-semibold text-brand hover:underline whitespace-nowrap">Explorar todo el catálogo</a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-3">
            <template x-for="b in (stats.brandBreakdown || []).slice(0, 14)" :key="b.brand">
                <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 space-y-1">
                    <p class="text-[11px] font-bold text-brand truncate" x-text="b.brand"></p>
                    <p class="text-lg font-extrabold font-mono tabular-nums text-slate-900 dark:text-white" x-text="`${Number(b.parts_count).toLocaleString()}`"></p>
                    <p class="text-[11px] text-slate-500 tabular-nums" x-text="`${Number(b.total_units || 0).toLocaleString()} uds`"></p>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function dashboardPage() {
    return {
        loading: true,
        stats: {},
        selectedPeriod: 'month',
        periods: [
            { key: 'day', label: 'Día' },
            { key: 'week', label: 'Semana' },
            { key: 'month', label: 'Mes' },
            { key: 'bimonth', label: 'Bimestre' },
            { key: 'quarter', label: 'Trimestre' },
            { key: 'year', label: 'Año' },
        ],
        async load() {
            this.loading = true;
            try {
                this.stats = await window.apiFetch('/api/stats');
            } finally {
                this.loading = false;
            }
        },
        activePeriod() {
            return (this.stats.periodMetrics && this.stats.periodMetrics[this.selectedPeriod]) || { count: 0, revenue: 0, avgTicket: 0 };
        }
    };
}
</script>
@endpush

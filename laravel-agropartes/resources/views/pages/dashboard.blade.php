@extends('layouts.app')
@section('title', 'Tablero Principal · MONTAÑO TRACTOR')

@section('content')
<div x-data="dashboardPage()" x-init="load()" class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black uppercase italic tracking-tight">Tablero Operativo · Montaño Tractor</h2>
            <p class="text-xs text-slate-500">Catálogo de 4,220 repuestos OEM en Dólares Americanos ($ USD), ubicaciones y cotizaciones PDF.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('quotations') }}" class="px-5 py-2.5 bg-brand hover:bg-brand-muted text-white rounded-xl text-xs font-black uppercase tracking-wider shadow">
                Nueva Cotización PDF
            </a>
            <a href="{{ route('pos') }}" class="px-5 py-2.5 bg-slate-900 dark:bg-slate-800 text-white rounded-xl text-xs font-black uppercase tracking-wider">
                POS Mostrador
            </a>
            <a href="{{ route('products') }}" class="px-5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-black uppercase tracking-wider">
                Catálogo (4,220)
            </a>
        </div>
    </div>

    <!-- KPIs principales -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Recaudación Neta (USD)</p>
            <p class="text-2xl font-black font-mono mt-1 text-emerald-600" x-text="money(stats.revenue)"></p>
            <p class="text-[11px] text-slate-400 mt-1" x-text="`${stats.salesCount || 0} operaciones registradas`"></p>
        </div>
        <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Unidades en Almacén</p>
            <p class="text-2xl font-black font-mono mt-1" x-text="Number(stats.totalUnits || 0).toLocaleString()"></p>
            <p class="text-[11px] text-slate-400 mt-1" x-text="`${Number(stats.productsCount || 0).toLocaleString()} códigos activos`"></p>
        </div>
        <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Clientes y Talleres</p>
            <p class="text-2xl font-black font-mono mt-1 text-sky-600" x-text="stats.customersCount || 0"></p>
            <p class="text-[11px] text-slate-400 mt-1">Estancias, cooperativas y mecánicos</p>
        </div>
        <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-widest text-rose-500">Repuestos Bajo Mínimo</p>
            <p class="text-2xl font-black font-mono mt-1 text-rose-600" x-text="stats.lowStock || 0"></p>
            <p class="text-[11px] text-slate-400 mt-1">Excluye ítems con mínimo = 0</p>
        </div>
    </div>

    <!-- Tarjeta de Ventas Configurable -->
    <div class="p-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-black uppercase tracking-wider">Desempeño por Periodo (USD)</h3>
                <p class="text-xs text-slate-400">Selecciona día, semana, mes, bimestre, trimestre o año.</p>
            </div>
            <div class="flex flex-wrap gap-1.5">
                <template x-for="p in periods" :key="p.key">
                    <button @click="selectedPeriod = p.key"
                            :class="selectedPeriod === p.key ? 'bg-brand text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                            class="px-3 py-1.5 rounded-lg text-[10px] font-black uppercase" x-text="p.label"></button>
                </template>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70">
                <p class="text-[10px] font-black uppercase text-slate-400">Operaciones</p>
                <p class="text-2xl font-black font-mono mt-1" x-text="activePeriod().count"></p>
            </div>
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30">
                <p class="text-[10px] font-black uppercase text-emerald-600">Total USD</p>
                <p class="text-2xl font-black font-mono text-emerald-600 mt-1" x-text="money(activePeriod().revenue)"></p>
            </div>
            <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30">
                <p class="text-[10px] font-black uppercase text-amber-600">Ticket Promedio</p>
                <p class="text-2xl font-black font-mono text-amber-600 mt-1" x-text="money(activePeriod().avgTicket)"></p>
            </div>
        </div>
    </div>

    <!-- Inventario por Marca -->
    <div class="p-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
        <h3 class="text-sm font-black uppercase tracking-wider">Inventario por Marca de Tractor</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-3">
            <template x-for="b in (stats.brandBreakdown || []).slice(0, 14)" :key="b.brand">
                <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <p class="text-[10px] font-black uppercase text-brand truncate" x-text="b.brand"></p>
                    <p class="text-xl font-black font-mono mt-1" x-text="`${Number(b.parts_count).toLocaleString()} ítems`"></p>
                    <p class="text-[11px] text-slate-500 font-bold" x-text="`${Number(b.total_units || 0).toLocaleString()} uds`"></p>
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
            this.stats = await window.apiFetch('/api/stats');
        },
        activePeriod() {
            return (this.stats.periodMetrics && this.stats.periodMetrics[this.selectedPeriod]) || { count: 0, revenue: 0, avgTicket: 0 };
        }
    };
}
</script>
@endpush

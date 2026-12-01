@extends('layouts.app')
@section('title', 'Auditoría y Seguridad · MONTAÑO TRACTOR')

@section('content')
<div x-data="auditPage()" x-init="load()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Registro de Auditoría y Seguridad
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Trazabilidad de cotizaciones, cambios de catálogo, migraciones masivas, traspasos y ajustes administrativos.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <input type="text" x-model="search" placeholder="Filtrar acción, usuario o detalle..."
                   class="w-full sm:w-72 px-3.5 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-xs focus:ring-2 focus:ring-brand/25 focus:border-brand outline-none">
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-semibold text-slate-500">
                <tr>
                    <th class="p-3.5">Fecha y hora</th>
                    <th class="p-3.5">Usuario</th>
                    <th class="p-3.5">Acción</th>
                    <th class="p-3.5">Entidad</th>
                    <th class="p-3.5">Detalles</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <template x-for="l in filtered()" :key="l.id">
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                        <td class="p-3.5 font-mono text-slate-400 whitespace-nowrap" x-text="new Date(l.created_at).toLocaleString()"></td>
                        <td class="p-3.5 font-semibold text-slate-900 dark:text-white" x-text="l.user_name"></td>
                        <td class="p-3.5">
                            <span class="px-2 py-0.5 rounded-md bg-orange-50 dark:bg-orange-950/40 text-brand font-mono font-bold text-[10px]" x-text="l.action"></span>
                        </td>
                        <td class="p-3.5 font-mono text-slate-500" x-text="l.entity"></td>
                        <td class="p-3.5 text-slate-700 dark:text-slate-300" x-text="l.details"></td>
                    </tr>
                </template>
                <tr x-show="filtered().length === 0">
                    <td colspan="5" class="p-10 text-center text-xs text-slate-400">No hay eventos de auditoría que coincidan con el filtro.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function auditPage() {
    return {
        logs: [],
        search: '',
        async load() {
            this.logs = await window.apiFetch('/api/audit');
        },
        filtered() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.logs;
            return this.logs.filter(l =>
                (l.user_name || '').toLowerCase().includes(q) ||
                (l.action || '').toLowerCase().includes(q) ||
                (l.entity || '').toLowerCase().includes(q) ||
                (l.details || '').toLowerCase().includes(q)
            );
        }
    };
}
</script>
@endpush

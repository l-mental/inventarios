@extends('layouts.app')
@section('title', 'Finanzas y Reportes · MONTAÑO TRACTOR')

@section('content')
<div x-data="financePage()" x-init="load()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Finanzas, Rentabilidad y Gastos
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Estado de resultados en USD ($), gastos operativos y exportación contable en hoja de cálculo.
            </p>
        </div>
        <button type="button" @click="exportExcel()"
                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
            Exportar contabilidad (.xlsx)
        </button>
    </div>

    <!-- Banner -->
    <div x-show="banner" x-cloak
         class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-semibold flex justify-between items-center">
        <span x-text="banner"></span>
        <button type="button" @click="banner = ''" class="underline text-xs">Cerrar</button>
    </div>

    <!-- 5 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800">
            <p class="text-xs font-semibold text-slate-500">Ventas brutas</p>
            <p class="text-xl font-extrabold font-mono tabular-nums mt-1 text-slate-900 dark:text-white" x-text="money(summary.revenue)"></p>
        </div>
        <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800">
            <p class="text-xs font-semibold text-slate-500">Ganancia bruta</p>
            <p class="text-xl font-extrabold font-mono tabular-nums mt-1 text-sky-600 dark:text-sky-400" x-text="money(summary.grossProfit)"></p>
        </div>
        <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800">
            <p class="text-xs font-semibold text-rose-500">Gastos operativos</p>
            <p class="text-xl font-extrabold font-mono tabular-nums mt-1 text-rose-600" x-text="`-${money(summary.totalExpenses)}`"></p>
        </div>
        <div class="p-4 bg-emerald-50/70 dark:bg-emerald-950/20 rounded-2xl border border-emerald-200 dark:border-emerald-800">
            <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">Utilidad neta real</p>
            <p class="text-xl font-extrabold font-mono tabular-nums mt-1 text-emerald-600 dark:text-emerald-400" x-text="money(summary.netProfit)"></p>
        </div>
        <div class="p-4 bg-amber-50/70 dark:bg-amber-950/20 rounded-2xl border border-amber-200 dark:border-amber-800">
            <p class="text-xs font-semibold text-amber-700 dark:text-amber-400">Saldos por cobrar</p>
            <p class="text-xl font-extrabold font-mono tabular-nums mt-1 text-amber-600 dark:text-amber-400" x-text="money(summary.pendingCredits)"></p>
        </div>
    </div>

    <!-- Main Split -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @if(auth()->user()->isAdmin())
            <form @submit.prevent="addExpense()" class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-3 text-xs h-fit">
                <h2 class="font-bold text-sm text-slate-900 dark:text-white">Registrar gasto operativo</h2>
                <div x-show="expError" class="p-2.5 bg-rose-50 text-rose-700 rounded-lg font-semibold" x-text="expError"></div>
                <div>
                    <label class="block font-semibold mb-1">Categoría</label>
                    <select x-model="newExp.category" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">
                        <option>Alquiler</option>
                        <option>Servicios Básicos</option>
                        <option>Sueldos y Comisiones</option>
                        <option>Logística y Transporte</option>
                        <option>Otros Gastos</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Concepto</label>
                    <input type="text" x-model="newExp.description" required placeholder="Ej. Pago de flete aduanero"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                </div>
                <div>
                    <label class="block font-semibold mb-1">Monto (USD)</label>
                    <input type="number" step="0.01" min="0.01" x-model.number="newExp.amount" required placeholder="0.00"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono tabular-nums">
                </div>
                <div>
                    <label class="block font-semibold mb-1">Fecha</label>
                    <input type="date" x-model="newExp.expense_date" required
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                </div>
                <button type="submit" class="w-full py-2.5 bg-brand hover:bg-brand-muted text-white rounded-xl font-bold transition">Guardar gasto</button>
            </form>
        @endif

        <div class="{{ auth()->user()->isAdmin() ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
            <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Listado de gastos registrados</h2>
                <span class="text-xs text-slate-400 font-mono tabular-nums" x-text="`${expenses.length} registros`"></span>
            </div>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-[11px] font-semibold text-slate-500">
                    <tr>
                        <th class="p-3.5">Fecha</th>
                        <th class="p-3.5">Categoría</th>
                        <th class="p-3.5">Descripción</th>
                        <th class="p-3.5 text-right">Monto (USD)</th>
                        @if(auth()->user()->isAdmin())
                            <th class="p-3.5 text-right">Acción</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="e in expenses" :key="e.id">
                        <tr>
                            <td class="p-3.5 font-mono text-slate-500 whitespace-nowrap" x-text="e.expense_date"></td>
                            <td class="p-3.5 font-semibold" x-text="e.category"></td>
                            <td class="p-3.5" x-text="e.description"></td>
                            <td class="p-3.5 text-right font-mono font-bold tabular-nums text-rose-600" x-text="`-${money(e.amount)}`"></td>
                            @if(auth()->user()->isAdmin())
                                <td class="p-3.5 text-right">
                                    <button type="button" @click="deleteTarget = e" class="text-rose-600 hover:underline font-semibold text-[11px]">Eliminar</button>
                                </td>
                            @endif
                        </tr>
                    </template>
                    <tr x-show="expenses.length === 0">
                        <td colspan="{{ auth()->user()->isAdmin() ? 5 : 4 }}" class="p-10 text-center text-xs text-slate-400">
                            No hay gastos registrados todavía.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Rentabilidad Top Repuestos -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Rentabilidad por repuesto vendido (USD)</h2>
            <span class="text-xs text-slate-400 tabular-nums" x-text="`${(summary.productProfitability || []).length} ítems`"></span>
        </div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/60 text-[11px] font-semibold text-slate-500">
                <tr>
                    <th class="p-3.5">Repuesto</th>
                    <th class="p-3.5 text-center">Unidades</th>
                    <th class="p-3.5 text-right">Ingresos</th>
                    <th class="p-3.5 text-right">Costo total</th>
                    <th class="p-3.5 text-right">Utilidad</th>
                    <th class="p-3.5 text-right">Margen</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <template x-for="row in (summary.productProfitability || []).slice(0, 15)" :key="row.id">
                    <tr>
                        <td class="p-3.5 font-semibold" x-text="row.name"></td>
                        <td class="p-3.5 text-center font-mono tabular-nums" x-text="row.units_sold"></td>
                        <td class="p-3.5 text-right font-mono tabular-nums" x-text="money(row.revenue)"></td>
                        <td class="p-3.5 text-right font-mono tabular-nums text-slate-500" x-text="money(row.total_cost)"></td>
                        <td class="p-3.5 text-right font-mono font-bold tabular-nums text-emerald-600" x-text="money(row.profit)"></td>
                        <td class="p-3.5 text-right font-mono tabular-nums" x-text="`${row.margin_percent}%`"></td>
                    </tr>
                </template>
                <tr x-show="(summary.productProfitability || []).length === 0">
                    <td colspan="6" class="p-8 text-center text-xs text-slate-400">Sin ventas registradas para calcular rentabilidad.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Modal Confirmar Eliminación Gasto -->
    <div x-show="deleteTarget" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-sm p-6 border border-slate-200 dark:border-slate-800 shadow-2xl space-y-4 text-xs">
            <h3 class="font-bold text-sm text-rose-600">Eliminar gasto</h3>
            <p class="text-slate-500 dark:text-slate-400">
                ¿Confirmas eliminar el gasto <strong class="text-slate-900 dark:text-white" x-text="deleteTarget?.description"></strong>?
            </p>
            <div class="flex justify-end gap-2">
                <button type="button" @click="deleteTarget = null" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                <button type="button" @click="confirmDeleteExpense()" class="px-4 py-2 bg-rose-600 text-white rounded-xl font-bold">Eliminar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function financePage() {
    return {
        summary: {},
        expenses: [],
        banner: '',
        expError: '',
        deleteTarget: null,
        newExp: { category: 'Alquiler', description: '', amount: '', expense_date: new Date().toISOString().slice(0,10) },
        async load() {
            const [s, e] = await Promise.all([window.apiFetch('/api/finance/summary'), window.apiFetch('/api/expenses')]);
            this.summary = s;
            this.expenses = e;
        },
        async addExpense() {
            this.expError = '';
            try {
                await window.apiFetch('/api/expenses', { method: 'POST', body: JSON.stringify(this.newExp) });
                this.newExp.description = '';
                this.newExp.amount = '';
                this.banner = 'Gasto operativo guardado.';
                await this.load();
            } catch (e) {
                this.expError = e.message;
            }
        },
        async confirmDeleteExpense() {
            if (!this.deleteTarget) return;
            await window.apiFetch(`/api/expenses/${this.deleteTarget.id}`, { method: 'DELETE' });
            this.deleteTarget = null;
            this.banner = 'Gasto eliminado.';
            await this.load();
        },
        exportExcel() {
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(this.summary.productProfitability || []), 'Rentabilidad');
            XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(this.expenses), 'Gastos');
            XLSX.writeFile(wb, `Reporte_Contable_Montano_${new Date().toISOString().slice(0,10)}.xlsx`);
        }
    };
}
</script>
@endpush

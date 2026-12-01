@extends('layouts.app')
@section('title', 'Historial de Ventas · MONTAÑO TRACTOR')

@section('content')
<div x-data="salesPage()" x-init="load()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Historial de Ventas y Comprobantes
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Consulta operaciones históricas en USD ($) y gestiona anulaciones con devolución automática de stock.
            </p>
        </div>
        <div class="inline-flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-xl w-fit text-xs font-semibold">
            <button type="button" @click="status = 'all'"
                    :class="status === 'all' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                    class="px-3.5 py-1.5 rounded-lg transition">Todas</button>
            <button type="button" @click="status = 'COMPLETED'"
                    :class="status === 'COMPLETED' ? 'bg-white dark:bg-slate-900 text-emerald-600 shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                    class="px-3.5 py-1.5 rounded-lg transition">Completadas</button>
            <button type="button" @click="status = 'CANCELLED'"
                    :class="status === 'CANCELLED' ? 'bg-white dark:bg-slate-900 text-rose-600 shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                    class="px-3.5 py-1.5 rounded-lg transition">Anuladas</button>
        </div>
    </div>

    <!-- Banner -->
    <div x-show="banner" x-cloak
         class="p-3.5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 rounded-xl text-xs font-semibold flex justify-between items-center">
        <span x-text="banner"></span>
        <button type="button" @click="banner = ''" class="underline text-xs">Cerrar</button>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-semibold text-slate-500">
                <tr>
                    <th class="px-4 py-3">N° Operación</th>
                    <th class="px-4 py-3">Vendedor</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Método</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Total (USD)</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <template x-for="s in filtered()" :key="s.id">
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                        <td class="px-4 py-3 font-mono font-bold text-slate-900 dark:text-white">#SALE-<span x-text="String(s.id).padStart(5, '0')"></span></td>
                        <td class="px-4 py-3" x-text="s.seller_name"></td>
                        <td class="px-4 py-3 font-medium" x-text="s.customer_name"></td>
                        <td class="px-4 py-3 font-mono text-slate-400 whitespace-nowrap" x-text="new Date(s.created_at).toLocaleString()"></td>
                        <td class="px-4 py-3 font-mono text-[11px] uppercase" x-text="s.payment_method"></td>
                        <td class="px-4 py-3">
                            <span x-show="s.status === 'COMPLETED'" class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 text-[11px] font-semibold">Completada</span>
                            <span x-show="s.status === 'CANCELLED'" class="px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 text-[11px] font-semibold">Anulada</span>
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold tabular-nums"
                            :class="s.status === 'CANCELLED' ? 'line-through text-slate-400' : 'text-slate-900 dark:text-white'"
                            x-text="money(s.total)"></td>
                        <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                            <button type="button" @click="viewDetail(s.id)"
                                    class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-lg font-semibold text-[11px]">
                                Detalle
                            </button>
                            @if(auth()->user()->isAdmin())
                                <button type="button" x-show="s.status === 'COMPLETED'" @click="openCancel(s)"
                                        class="px-2.5 py-1 bg-rose-50 dark:bg-rose-950/40 text-rose-600 hover:bg-rose-600 hover:text-white rounded-lg font-semibold text-[11px] transition">
                                    Anular
                                </button>
                            @endif
                        </td>
                    </tr>
                </template>
                <tr x-show="filtered().length === 0">
                    <td colspan="8" class="px-4 py-12 text-center text-xs text-slate-400">
                        No hay operaciones registradas para este filtro.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Modal Detalle -->
    <div x-show="detail" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            <div class="p-5 bg-slate-950 text-white flex justify-between items-center">
                <h3 class="font-bold text-sm">Comprobante #SALE-<span x-text="detail && String(detail.id).padStart(5, '0')"></span></h3>
                <button type="button" @click="detail = null" class="text-slate-400 hover:text-white font-bold">✕</button>
            </div>
            <div class="p-6 space-y-4">
                <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800/70 text-[11px] font-semibold text-slate-500">
                            <tr>
                                <th class="p-2.5 text-left">Repuesto / Código</th>
                                <th class="p-2.5 text-center">Cant.</th>
                                <th class="p-2.5 text-right">Precio USD</th>
                                <th class="p-2.5 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <template x-for="d in (detail?.details || [])" :key="d.id">
                                <tr>
                                    <td class="p-2.5 font-semibold" x-text="d.product_name"></td>
                                    <td class="p-2.5 text-center font-mono tabular-nums" x-text="`${d.quantity} uds`"></td>
                                    <td class="p-2.5 text-right font-mono tabular-nums" x-text="money(d.unit_price)"></td>
                                    <td class="p-2.5 text-right font-mono font-bold tabular-nums" x-text="money(d.subtotal)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="flex justify-between items-center pt-2">
                    <button type="button" @click="window.print()" class="px-4 py-2 bg-slate-900 dark:bg-slate-800 text-white rounded-xl text-xs font-bold">Imprimir</button>
                    <span class="text-lg font-extrabold font-mono tabular-nums text-brand" x-text="money(detail?.total)"></span>
                </div>
            </div>
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        <!-- Modal Anular Factura -->
        <div x-show="cancelTarget" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-md p-6 space-y-4 border border-rose-200 dark:border-rose-900 shadow-2xl">
                <h3 class="font-bold text-rose-600 text-sm">Anular operación y devolver stock</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Las unidades volverán automáticamente al inventario y se excluirá el monto de la recaudación.</p>
                <div x-show="cancelError" class="p-2.5 bg-rose-50 text-rose-700 rounded-lg text-xs font-semibold" x-text="cancelError"></div>
                <select x-model="cancelReason" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold">
                    <option>Error en la digitación o productos seleccionados</option>
                    <option>Cliente canceló la operación o solicitó devolución</option>
                    <option>Corrección de datos del comprobante</option>
                    <option>Comprobante duplicado</option>
                </select>
                <textarea x-model="cancelNotes" rows="2" placeholder="Observación adicional..."
                          class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="cancelTarget = null" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold">Regresar</button>
                    <button type="button" @click="confirmCancel()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold">Confirmar anulación</button>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function salesPage() {
    return {
        sales: [],
        status: 'all',
        detail: null,
        cancelTarget: null,
        cancelReason: 'Error en la digitación o productos seleccionados',
        cancelNotes: '',
        cancelError: '',
        banner: '',
        async load() {
            this.sales = await window.apiFetch('/api/sales');
        },
        filtered() {
            return this.status === 'all' ? this.sales : this.sales.filter(s => s.status === this.status);
        },
        async viewDetail(id) {
            this.detail = await window.apiFetch(`/api/sales/${id}`);
        },
        openCancel(s) {
            this.cancelTarget = s;
            this.cancelNotes = '';
            this.cancelError = '';
        },
        async confirmCancel() {
            this.cancelError = '';
            try {
                const reason = this.cancelNotes ? `${this.cancelReason} - ${this.cancelNotes}` : this.cancelReason;
                await window.apiFetch(`/api/sales/${this.cancelTarget.id}/cancel`, { method: 'POST', body: JSON.stringify({ reason }) });
                this.banner = `Operación #SALE-${String(this.cancelTarget.id).padStart(5, '0')} anulada y stock devuelto.`;
                this.cancelTarget = null;
                await this.load();
            } catch (e) {
                this.cancelError = e.message;
            }
        }
    };
}
</script>
@endpush

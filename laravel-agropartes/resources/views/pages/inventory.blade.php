@extends('layouts.app')
@section('title', 'Kardex y Traspasos · MONTAÑO TRACTOR')

@section('content')
<div x-data="inventoryPage()" x-init="load()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Kardex Valorizado y Traspasos
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Stock físico en USD ($) distribuido por sucursal (Central, Norte y Sur) con historial auditable.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(auth()->user()->isAdmin())
                <button type="button" @click="openTransferModal()"
                        class="px-4 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
                    + Nuevo traspaso
                </button>
            @endif
            <button type="button" @click="exportExcel()"
                    class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
                Exportar Kardex (.xlsx)
            </button>
        </div>
    </div>

    <!-- Banner -->
    <div x-show="message" x-cloak
         class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-semibold flex items-center justify-between">
        <span x-text="message"></span>
        <button type="button" @click="message = ''" class="text-xs underline">Cerrar</button>
    </div>

    <!-- Tabs + Search -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="inline-flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-xl w-fit">
            <button type="button" @click="tab = 'stock'"
                    :class="tab === 'stock' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition whitespace-nowrap">
                Stock por sucursal
            </button>
            <button type="button" @click="tab = 'transfers'"
                    :class="tab === 'transfers' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition whitespace-nowrap">
                Historial traspasos
            </button>
            <button type="button" @click="tab = 'movements'"
                    :class="tab === 'movements' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition whitespace-nowrap">
                Movimientos Kardex
            </button>
        </div>

        <div x-show="tab === 'stock'" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="text" x-model="search" @input="page = 1"
                   placeholder="Buscar código, repuesto o ubicación..."
                   class="w-full sm:w-72 px-3.5 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-xs focus:ring-2 focus:ring-brand/25 focus:border-brand outline-none">
            <select x-model.number="perPage" @change="page = 1"
                    class="px-2.5 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-xs font-semibold">
                <option value="50">50</option>
                <option value="100">100</option>
                <option value="200">200</option>
            </select>
        </div>
    </div>

    <!-- Stock por Sucursal -->
    <div x-show="tab === 'stock'" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Código</th>
                        <th class="px-4 py-3">Repuesto</th>
                        <th class="px-4 py-3">Ubicación</th>
                        <th class="px-4 py-3 text-center">Central</th>
                        <th class="px-4 py-3 text-center">Norte</th>
                        <th class="px-4 py-3 text-center">Sur</th>
                        <th class="px-4 py-3 text-center">Total</th>
                        <th class="px-4 py-3 text-right">Valor costo (USD)</th>
                        @if(auth()->user()->isAdmin())
                            <th class="px-4 py-3 text-right">Acción</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="p in paginatedProducts()" :key="p.id">
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                            <td class="px-4 py-3 font-mono font-bold text-brand whitespace-nowrap" x-text="p.barcode"></td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900 dark:text-white" x-text="p.name"></p>
                                <p class="text-[11px] text-slate-400" x-text="p.brand || '-'"></p>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-600 dark:text-slate-300 whitespace-nowrap" x-text="formatLoc(p)"></td>
                            <td class="px-4 py-3 text-center font-mono tabular-nums" x-text="branchQty(p, 'Sucursal Central')"></td>
                            <td class="px-4 py-3 text-center font-mono tabular-nums" x-text="branchQty(p, 'Sucursal Norte')"></td>
                            <td class="px-4 py-3 text-center font-mono tabular-nums" x-text="branchQty(p, 'Sucursal Sur')"></td>
                            <td class="px-4 py-3 text-center font-mono font-bold tabular-nums text-slate-900 dark:text-white" x-text="p.stock"></td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-700 dark:text-slate-200" x-text="money((p.stock || 0) * (p.cost_price || 0))"></td>
                            @if(auth()->user()->isAdmin())
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button type="button" @click="openTransferModal(p)"
                                            class="px-2.5 py-1 bg-orange-50 dark:bg-orange-950/40 text-brand hover:bg-brand hover:text-white rounded-lg font-semibold text-[11px] transition">
                                        Transferir
                                    </button>
                                </td>
                            @endif
                        </tr>
                    </template>
                    <tr x-show="!loading && filteredProducts().length === 0">
                        <td colspan="{{ auth()->user()->isAdmin() ? 9 : 8 }}" class="px-4 py-10 text-center text-xs text-slate-400">
                            No se encontraron repuestos que coincidan con la búsqueda.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
            <span class="tabular-nums">
                Mostrando <strong class="text-slate-900 dark:text-white" x-text="paginatedProducts().length"></strong>
                de <strong class="text-slate-900 dark:text-white" x-text="filteredProducts().length.toLocaleString()"></strong> ítems
            </span>
            <div class="flex items-center gap-2">
                <button type="button" @click="if (page > 1) page--" :disabled="page <= 1"
                        class="px-3 py-1.5 border border-slate-200 dark:border-slate-700 rounded-lg font-semibold disabled:opacity-40">
                    Anterior
                </button>
                <span class="font-mono tabular-nums" x-text="`Página ${page} / ${totalPages()}`"></span>
                <button type="button" @click="if (page < totalPages()) page++" :disabled="page >= totalPages()"
                        class="px-3 py-1.5 border border-slate-200 dark:border-slate-700 rounded-lg font-semibold disabled:opacity-40">
                    Siguiente
                </button>
            </div>
        </div>
    </div>

    <!-- Historial Traspasos -->
    <div x-show="tab === 'transfers'" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-semibold text-slate-500">
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Repuesto</th>
                    <th class="px-4 py-3">Origen</th>
                    <th class="px-4 py-3">Destino</th>
                    <th class="px-4 py-3 text-center">Cantidad</th>
                    <th class="px-4 py-3">Responsable</th>
                    <th class="px-4 py-3">Nota</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <template x-for="t in transfers" :key="t.id">
                    <tr>
                        <td class="px-4 py-3 font-mono text-slate-500 whitespace-nowrap" x-text="new Date(t.created_at).toLocaleString()"></td>
                        <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white" x-text="`${t.product_code} · ${t.product_name}`"></td>
                        <td class="px-4 py-3" x-text="t.from_branch"></td>
                        <td class="px-4 py-3 font-semibold text-emerald-600" x-text="t.to_branch"></td>
                        <td class="px-4 py-3 text-center font-mono font-bold tabular-nums" x-text="`${t.quantity} uds`"></td>
                        <td class="px-4 py-3" x-text="t.user_name"></td>
                        <td class="px-4 py-3 text-slate-400" x-text="t.notes || '-'"></td>
                    </tr>
                </template>
                <tr x-show="transfers.length === 0">
                    <td colspan="7" class="px-4 py-10 text-center text-xs text-slate-400">
                        Todavía no hay traspasos registrados entre sucursales.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Movimientos Kardex -->
    <div x-show="tab === 'movements'" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-semibold text-slate-500">
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Repuesto</th>
                    <th class="px-4 py-3 text-center">Cantidad</th>
                    <th class="px-4 py-3">Motivo</th>
                    <th class="px-4 py-3">Usuario</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <template x-for="m in movements" :key="m.id">
                    <tr>
                        <td class="px-4 py-3 font-mono text-slate-500 whitespace-nowrap" x-text="new Date(m.created_at).toLocaleString()"></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-md font-mono font-bold text-[10px]"
                                  :class="m.type === 'IN' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' : (m.type === 'OUT' ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400')"
                                  x-text="m.type"></span>
                        </td>
                        <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white" x-text="m.product_name"></td>
                        <td class="px-4 py-3 text-center font-mono font-bold tabular-nums" x-text="`${m.quantity} uds`"></td>
                        <td class="px-4 py-3 text-slate-600 dark:text-slate-300" x-text="m.reason"></td>
                        <td class="px-4 py-3" x-text="m.user_name"></td>
                    </tr>
                </template>
                <tr x-show="movements.length === 0">
                    <td colspan="6" class="px-4 py-10 text-center text-xs text-slate-400">
                        Sin movimientos recientes en Kardex.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    @if(auth()->user()->isAdmin())
        <!-- Modal Traspaso entre Sucursales -->
        <div x-show="transferOpen" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-lg border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
                <div class="p-5 bg-slate-950 text-white flex justify-between items-center">
                    <div>
                        <h3 class="font-bold text-sm">Traspaso de Unidades entre Sucursales</h3>
                        <p class="text-[11px] text-slate-400">Mueve stock físico manteniendo trazabilidad en Kardex.</p>
                    </div>
                    <button type="button" @click="transferOpen = false" class="text-slate-400 hover:text-white text-sm font-bold">✕</button>
                </div>
                <form @submit.prevent="submitTransfer()" class="p-6 space-y-4 text-xs">
                    <div x-show="error" class="p-3 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 rounded-xl font-semibold" x-text="error"></div>

                    <div class="space-y-2">
                        <label class="block font-semibold text-slate-700 dark:text-slate-300">Buscar y seleccionar repuesto</label>
                        <input type="text" x-model="pickerSearch" placeholder="Filtrar por código o nombre..."
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs">
                        <select x-model.number="tForm.product_id"
                                class="w-full px-3 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">
                            <template x-for="p in pickerProducts()" :key="p.id">
                                <option :value="p.id" x-text="`${p.barcode} · ${p.name} (Total: ${p.stock} uds)`"></option>
                            </template>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold mb-1">Sucursal origen</label>
                            <select x-model="tForm.from_branch" class="w-full px-3 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">
                                <option value="Sucursal Central">Sucursal Central</option>
                                <option value="Sucursal Norte">Sucursal Norte</option>
                                <option value="Sucursal Sur">Sucursal Sur</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Sucursal destino</label>
                            <select x-model="tForm.to_branch" class="w-full px-3 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">
                                <option value="Sucursal Norte">Sucursal Norte</option>
                                <option value="Sucursal Sur">Sucursal Sur</option>
                                <option value="Sucursal Central">Sucursal Central</option>
                            </select>
                        </div>
                    </div>

                    <div class="p-3 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 flex justify-between items-center tabular-nums">
                        <span>Disponible en <strong x-text="tForm.from_branch"></strong>: <strong class="text-brand font-mono" x-text="availableOrigin()"></strong> uds</span>
                        <span>Destino quedará con: <strong class="text-emerald-600 font-mono" x-text="destAfter()"></strong> uds</span>
                    </div>

                    <div>
                        <label class="block font-semibold mb-1">Cantidad a transferir</label>
                        <div class="flex gap-2">
                            <input type="number" min="1" x-model.number="tForm.quantity" required
                                   class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold tabular-nums">
                            <button type="button" @click="tForm.quantity = 5" class="px-3 py-2 bg-slate-100 dark:bg-slate-800 rounded-xl font-semibold">+5</button>
                            <button type="button" @click="tForm.quantity = 10" class="px-3 py-2 bg-slate-100 dark:bg-slate-800 rounded-xl font-semibold">+10</button>
                            <button type="button" @click="tForm.quantity = Math.max(1, availableOrigin())" class="px-3 py-2 bg-orange-50 dark:bg-orange-950/40 text-brand rounded-xl font-bold">MAX</button>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold mb-1">Notas (Opcional)</label>
                        <input type="text" x-model="tForm.notes" placeholder="Ej. Reposición mostrador sucursal"
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="transferOpen = false" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                        <button type="submit" class="px-5 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl font-bold transition">Confirmar traspaso</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function inventoryPage() {
    return {
        loading: true,
        tab: 'stock',
        search: '',
        pickerSearch: '',
        page: 1,
        perPage: 50,
        products: [],
        transfers: [],
        movements: [],
        transferOpen: false,
        message: '',
        error: '',
        tForm: { product_id: 1, from_branch: 'Sucursal Central', to_branch: 'Sucursal Norte', quantity: 1, notes: '' },
        async load() {
            this.loading = true;
            try {
                const [p, t, m] = await Promise.all([
                    window.apiFetch('/api/products'),
                    window.apiFetch('/api/branches/transfers'),
                    window.apiFetch('/api/inventory/movements'),
                ]);
                this.products = p;
                this.transfers = t;
                this.movements = m;
                if (p.length && !this.tForm.product_id) this.tForm.product_id = p[0].id;
            } finally {
                this.loading = false;
            }
        },
        formatLoc(p) {
            const parts = [p.shelf, p.row_loc, p.bin, p.side].filter(Boolean);
            return parts.length ? parts.join('-') : '-';
        },
        filteredProducts() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.products;
            return this.products.filter(p =>
                (p.barcode || '').toLowerCase().includes(q) ||
                (p.name || '').toLowerCase().includes(q) ||
                (p.brand || '').toLowerCase().includes(q) ||
                this.formatLoc(p).toLowerCase().includes(q)
            );
        },
        totalPages() {
            return Math.max(1, Math.ceil(this.filteredProducts().length / this.perPage));
        },
        paginatedProducts() {
            const start = (this.page - 1) * this.perPage;
            return this.filteredProducts().slice(start, start + this.perPage);
        },
        pickerProducts() {
            const q = this.pickerSearch.trim().toLowerCase();
            const list = q
                ? this.products.filter(p => (p.barcode || '').toLowerCase().includes(q) || (p.name || '').toLowerCase().includes(q))
                : this.products;
            const top = list.slice(0, 40);
            const selected = this.selectedProd();
            if (selected && !top.some(i => i.id === selected.id)) top.unshift(selected);
            return top;
        },
        branchQty(p, branch) {
            return Number((p.branch_stocks && p.branch_stocks[branch]) || 0);
        },
        selectedProd() {
            return this.products.find(p => p.id === Number(this.tForm.product_id));
        },
        availableOrigin() {
            const p = this.selectedProd();
            return p ? this.branchQty(p, this.tForm.from_branch) : 0;
        },
        destAfter() {
            const p = this.selectedProd();
            return (p ? this.branchQty(p, this.tForm.to_branch) : 0) + Number(this.tForm.quantity || 0);
        },
        openTransferModal(p = null) {
            this.error = '';
            this.pickerSearch = '';
            this.tForm.product_id = p ? p.id : (this.products[0]?.id || 1);
            this.tForm.quantity = 1;
            this.tForm.notes = '';
            this.transferOpen = true;
        },
        async submitTransfer() {
            this.error = '';
            try {
                await window.apiFetch('/api/branches/transfer', { method: 'POST', body: JSON.stringify(this.tForm) });
                this.transferOpen = false;
                this.message = 'Traspaso ejecutado correctamente.';
                await this.load();
            } catch (e) {
                this.error = e.message;
            }
        },
        exportExcel() {
            const rows = this.filteredProducts().map(p => ({
                Codigo: p.barcode,
                Repuesto: p.name,
                Marca: p.brand,
                Ubicacion: this.formatLoc(p),
                Sucursal_Central: this.branchQty(p, 'Sucursal Central'),
                Sucursal_Norte: this.branchQty(p, 'Sucursal Norte'),
                Sucursal_Sur: this.branchQty(p, 'Sucursal Sur'),
                Total: p.stock,
                Valor_Costo_USD: Number(((p.stock || 0) * (p.cost_price || 0)).toFixed(2))
            }));
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(rows), 'Kardex');
            XLSX.writeFile(wb, `Kardex_Montano_${new Date().toISOString().slice(0,10)}.xlsx`);
        }
    };
}
</script>
@endpush

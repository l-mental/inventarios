@extends('layouts.app')
@section('title', 'Compras a Proveedores · MONTAÑO TRACTOR')

@section('content')
<div x-data="purchasesPage()" x-init="load()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Compras a Proveedores
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Ingreso de mercadería en USD ($) con actualización automática de stock y costo promedio.
            </p>
        </div>
        @if(auth()->user()->isAdmin())
            <button type="button" @click="openModal()"
                    class="px-4 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
                + Registrar compra
            </button>
        @endif
    </div>

    <!-- Banner -->
    <div x-show="banner" x-cloak
         class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-semibold flex items-center justify-between">
        <span x-text="banner"></span>
        <button type="button" @click="banner = ''" class="text-xs underline">Cerrar</button>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-semibold text-slate-500">
                <tr>
                    <th class="px-4 py-3">N° Documento</th>
                    <th class="px-4 py-3">Proveedor</th>
                    <th class="px-4 py-3">Almacén destino</th>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Total (USD)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <template x-for="p in purchases" :key="p.id">
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                        <td class="px-4 py-3 font-mono font-bold text-slate-900 dark:text-white" x-text="p.number"></td>
                        <td class="px-4 py-3 font-semibold" x-text="p.supplier_name"></td>
                        <td class="px-4 py-3 text-slate-600 dark:text-slate-300" x-text="p.warehouse"></td>
                        <td class="px-4 py-3 font-mono text-slate-500" x-text="p.purchase_date"></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 font-semibold text-[11px]"
                                  x-text="p.status === 'COMPLETED' ? 'Ingresada' : p.status"></span>
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold tabular-nums text-emerald-600 dark:text-emerald-400" x-text="money(p.total)"></td>
                    </tr>
                </template>
                <tr x-show="purchases.length === 0">
                    <td colspan="6" class="px-4 py-12 text-center text-xs text-slate-400">
                        Aún no hay compras registradas a proveedores.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    @if(auth()->user()->isAdmin())
        <!-- Modal Registrar Compra -->
        <div x-show="modal" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <form @submit.prevent="submit()" class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-2xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden text-xs">
                <div class="p-5 bg-slate-950 text-white flex justify-between items-center">
                    <div>
                        <h3 class="font-bold text-sm">Registrar Ingreso de Compra</h3>
                        <p class="text-[11px] text-slate-400">El stock y costo USD se actualizan automáticamente al guardar.</p>
                    </div>
                    <button type="button" @click="modal = false" class="text-slate-400 hover:text-white font-bold">✕</button>
                </div>

                <div class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                    <div x-show="error" class="p-3 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 rounded-xl font-semibold" x-text="error"></div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold mb-1">N° Factura / Documento</label>
                            <input type="text" x-model="form.number" required placeholder="COMP-001"
                                   class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Fecha de compra</label>
                            <input type="date" x-model="form.purchase_date" required
                                   class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Proveedor</label>
                            <select x-model.number="form.supplier_id"
                                    class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">
                                <template x-for="s in suppliers" :key="s.id">
                                    <option :value="s.id" x-text="s.name"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Sucursal ingreso</label>
                            <select x-model="form.warehouse"
                                    class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">
                                <option value="Sucursal Central">Sucursal Central</option>
                                <option value="Sucursal Norte">Sucursal Norte</option>
                                <option value="Sucursal Sur">Sucursal Sur</option>
                            </select>
                        </div>
                    </div>

                    <!-- Buscador de repuestos -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-3">
                        <p class="font-bold text-slate-800 dark:text-slate-200">Agregar ítem al ingreso</p>
                        <input type="text" x-model="pickerSearch" placeholder="Buscar por código o nombre del repuesto..."
                               class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                            <select x-model.number="draft.product_id" @change="syncDraftCost()"
                                    class="sm:col-span-6 px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">
                                <template x-for="pr in pickerProducts()" :key="pr.id">
                                    <option :value="pr.id" x-text="`${pr.barcode} · ${pr.name}`"></option>
                                </template>
                            </select>
                            <input type="number" min="1" x-model.number="draft.quantity" placeholder="Cant."
                                   class="sm:col-span-2 px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-mono text-center">
                            <input type="number" step="0.01" min="0" x-model.number="draft.unit_price" placeholder="Costo USD"
                                   class="sm:col-span-2 px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-mono text-right">
                            <button type="button" @click="addLine()"
                                    class="sm:col-span-2 px-3 py-2 bg-slate-900 dark:bg-brand text-white rounded-xl font-bold">
                                + Agregar
                            </button>
                        </div>
                    </div>

                    <!-- Ítems agregados -->
                    <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-800/60 text-[11px] font-semibold text-slate-500">
                                <tr>
                                    <th class="p-2.5">Repuesto</th>
                                    <th class="p-2.5 text-center">Cant.</th>
                                    <th class="p-2.5 text-right">Costo USD</th>
                                    <th class="p-2.5 text-right">Subtotal</th>
                                    <th class="p-2.5 text-right"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <template x-for="(item, idx) in lines" :key="idx">
                                    <tr>
                                        <td class="p-2.5 font-semibold" x-text="item.label"></td>
                                        <td class="p-2.5 text-center font-mono tabular-nums" x-text="item.quantity"></td>
                                        <td class="p-2.5 text-right font-mono tabular-nums" x-text="money(item.unit_price)"></td>
                                        <td class="p-2.5 text-right font-mono font-bold tabular-nums" x-text="money(item.quantity * item.unit_price)"></td>
                                        <td class="p-2.5 text-right">
                                            <button type="button" @click="lines.splice(idx, 1)" class="text-rose-600 font-semibold">Quitar</button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="lines.length === 0">
                                    <td colspan="5" class="p-4 text-center text-slate-400">Agrega al menos un repuesto arriba.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800">
                        <div>
                            <span class="text-slate-500">Total compra (USD):</span>
                            <span class="ml-2 text-lg font-extrabold font-mono tabular-nums text-emerald-600" x-text="money(linesTotal())"></span>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" @click="modal = false" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                            <button type="submit" class="px-5 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl font-bold transition">Guardar compra</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function purchasesPage() {
    return {
        purchases: [],
        suppliers: [],
        products: [],
        pickerSearch: '',
        modal: false,
        banner: '',
        error: '',
        form: { number: 'COMP-001', supplier_id: 1, warehouse: 'Sucursal Central', purchase_date: new Date().toISOString().slice(0,10) },
        draft: { product_id: 1, quantity: 5, unit_price: 0 },
        lines: [],
        async load() {
            const [pu, su, pr] = await Promise.all([
                window.apiFetch('/api/purchases'),
                window.apiFetch('/api/suppliers'),
                window.apiFetch('/api/products'),
            ]);
            this.purchases = pu;
            this.suppliers = su;
            this.products = pr;
            if (su.length) this.form.supplier_id = su[0].id;
            if (pr.length) {
                this.draft.product_id = pr[0].id;
                this.syncDraftCost();
            }
        },
        pickerProducts() {
            const q = this.pickerSearch.trim().toLowerCase();
            const list = q
                ? this.products.filter(p => (p.barcode || '').toLowerCase().includes(q) || (p.name || '').toLowerCase().includes(q))
                : this.products;
            return list.slice(0, 40);
        },
        syncDraftCost() {
            const p = this.products.find(i => i.id === Number(this.draft.product_id));
            if (p) this.draft.unit_price = Number(p.cost_price || p.price || 0);
        },
        openModal() {
            this.error = '';
            this.pickerSearch = '';
            this.lines = [];
            this.form.number = `COMP-${String(this.purchases.length + 1).padStart(3, '0')}`;
            this.modal = true;
        },
        addLine() {
            const p = this.products.find(i => i.id === Number(this.draft.product_id));
            if (!p || this.draft.quantity < 1) return;
            this.lines.push({
                product_id: p.id,
                label: `${p.barcode} · ${p.name}`,
                quantity: Number(this.draft.quantity),
                unit_price: Number(this.draft.unit_price || 0),
            });
        },
        linesTotal() {
            return this.lines.reduce((acc, i) => acc + i.quantity * i.unit_price, 0);
        },
        async submit() {
            this.error = '';
            if (this.lines.length === 0) {
                this.error = 'Agrega al menos un repuesto antes de guardar la compra.';
                return;
            }
            try {
                await window.apiFetch('/api/purchases', {
                    method: 'POST',
                    body: JSON.stringify({
                        ...this.form,
                        total: Number(this.linesTotal().toFixed(2)),
                        details: this.lines.map(l => ({ product_id: l.product_id, quantity: l.quantity, unit_price: l.unit_price }))
                    })
                });
                this.modal = false;
                this.banner = `Compra ${this.form.number} registrada e inventario actualizado.`;
                await this.load();
            } catch (e) {
                this.error = e.message;
            }
        }
    };
}
</script>
@endpush

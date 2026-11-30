@extends('layouts.app')
@section('title', 'Cotizaciones PDF · MONTAÑO TRACTOR')

@section('content')
<div x-data="quotationsPage()" x-init="load()" class="space-y-5">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black uppercase italic tracking-tight">Ventana de Cotizaciones PDF</h2>
            <p class="text-xs text-slate-500">Emisión oficial Montaño Tractor en Dólares ($ USD), correlativo desde N° 11505, edición de precios y envío WhatsApp.</p>
        </div>
        <div class="flex gap-2 text-xs font-black uppercase">
            <button @click="tab = 'new'" :class="tab === 'new' ? 'bg-brand text-white shadow' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800'" class="px-4 py-2.5 rounded-xl">
                Nueva Cotización
            </button>
            <button @click="tab = 'saved'" :class="tab === 'saved' ? 'bg-slate-950 text-white shadow' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800'" class="px-4 py-2.5 rounded-xl">
                Guardadas (<span x-text="savedQuotes.length"></span>)
            </button>
        </div>
    </div>

    <div x-show="banner" x-cloak class="p-3 bg-emerald-50 border border-emerald-300 text-emerald-700 rounded-xl text-xs font-bold" x-text="banner"></div>

    <!-- TAB: NUEVA COTIZACIÓN -->
    <div x-show="tab === 'new'" class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <!-- Izquierda: Datos + Buscador + T.C. Interno -->
        <div class="xl:col-span-5 space-y-4 text-xs">
            <!-- Datos Cliente y Documento -->
            <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="font-black uppercase text-xs text-brand">Datos de Cotización</h3>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-950 text-white font-mono font-black text-[11px]">N° <span x-text="form.quoteNumber"></span></span>
                </div>

                <select x-model="selectedCustomerId" @change="applyCustomer()" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-xl font-bold">
                    <option value="">-- Seleccionar Cliente Guardado o Llenar Manual --</option>
                    <template x-for="c in customers" :key="c.id">
                        <option :value="c.id" x-text="`${c.name}${c.phone ? ' (' + c.phone + ')' : ''}`"></option>
                    </template>
                </select>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">N° Cotización</label>
                        <input type="text" x-model="form.quoteNumber" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-xl font-mono font-black">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Validez</label>
                        <input type="text" x-model="form.validityLabel" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-xl font-bold">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Cliente / Razón Social</label>
                    <input type="text" x-model="form.customerName" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-xl font-bold">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">NIT / C.I.</label>
                        <input type="text" x-model="form.customerNit" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-xl font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Cel / WhatsApp</label>
                        <input type="text" x-model="form.customerPhone" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-xl font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Modelo Tractor</label>
                        <input type="text" x-model="form.tractorModel" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-xl font-bold uppercase">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Condición Venta</label>
                        <input type="text" x-model="form.saleCondition" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-xl">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Observaciones</label>
                    <textarea rows="2" x-model="form.observations" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-xl"></textarea>
                </div>
            </div>

            @if(auth()->user()->isAdmin())
                <!-- T.C. Interno (Solo Admin/Admin2, nunca en PDF) -->
                <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/25 border border-amber-300 dark:border-amber-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-black uppercase text-amber-800 dark:text-amber-300">T.C. Interno (Solo esta cotización)</span>
                        <span class="px-2 py-0.5 rounded bg-amber-200/70 dark:bg-amber-900 text-amber-900 dark:text-amber-200 text-[9px] font-black uppercase">Oculto en PDF</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="r in [6.96, 7.50, 8.50, 9.50, 10.50, 11.00]" :key="r">
                            <button type="button" @click="form.exchangeRate = r"
                                    :class="Number(form.exchangeRate) === r ? 'bg-amber-600 text-white' : 'bg-white dark:bg-slate-900 text-amber-900 dark:text-amber-200 border border-amber-300'"
                                    class="px-2.5 py-1 rounded-lg font-mono font-black text-[10px]" x-text="r.toFixed(2)"></button>
                        </template>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" step="0.01" min="0.01" x-model.number="form.exchangeRate"
                               class="px-3 py-2 bg-white dark:bg-slate-900 border border-amber-300 rounded-xl font-mono font-black">
                        <select x-model="form.rateMode" class="px-2.5 py-2 bg-white dark:bg-slate-900 border border-amber-300 rounded-xl font-bold text-[11px]">
                            <option value="proportional">Escalar (T.C. / 6.96)</option>
                            <option value="inverse">Inverso (6.96 / T.C.)</option>
                            <option value="direct">Multiplicar (× T.C.)</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="applyInternalRate()" class="py-2 bg-amber-600 hover:bg-amber-500 text-white rounded-xl font-black uppercase text-[10px]">
                            Aplicar a esta cotización
                        </button>
                        <button type="button" @click="restoreBasePrices()" class="py-2 bg-white dark:bg-slate-900 border border-amber-300 text-amber-900 dark:text-amber-200 rounded-xl font-black uppercase text-[10px]">
                            Restaurar Base
                        </button>
                    </div>
                </div>
            @endif

            <!-- Agregar Repuestos del Catálogo -->
            <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-2.5">
                <h3 class="font-black uppercase text-xs">Agregar Repuestos (4,220 ítems)</h3>
                <input type="text" x-model="prodSearch" placeholder="Buscar código, OEM o nombre..."
                       class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-xl font-bold">
                <div class="max-h-56 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="p in matchingProducts()" :key="p.id">
                        <div @click="addProduct(p)" class="py-2 px-1 flex items-center justify-between gap-2 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60 rounded-lg">
                            <div class="min-w-0">
                                <p class="font-bold truncate"><span class="font-mono text-brand" x-text="p.barcode"></span> · <span x-text="p.name"></span></p>
                                <p class="text-[10px] text-slate-400" x-text="`${p.brand} · Stock: ${p.stock}`"></p>
                            </div>
                            <span class="font-mono font-black text-emerald-600 shrink-0" x-text="money(p.price)"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Derecha: Tabla editable + Preview Hoja Montaño + Acciones -->
        <div class="xl:col-span-7 space-y-4 text-xs">
            <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-black uppercase text-xs">Ítems en Cotización (Edición directa USD)</h3>
                    <div class="flex items-center gap-1.5">
                        <input type="number" step="0.01" min="0" x-model.number="targetTotal" placeholder="Total objetivo $"
                               class="w-32 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-800 border rounded-lg font-mono text-right font-bold">
                        <button type="button" @click="scaleTotal()" class="px-3 py-1.5 bg-slate-900 text-white rounded-lg font-black uppercase text-[10px]">
                            Modificar Total ($)
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto border rounded-xl">
                    <table class="w-full text-left">
                        <thead class="bg-slate-100 dark:bg-slate-800 text-[10px] font-black uppercase text-slate-500">
                            <tr>
                                <th class="p-2.5">Cód.</th>
                                <th class="p-2.5">Descripción</th>
                                <th class="p-2.5 text-center">Cant.</th>
                                <th class="p-2.5 text-right">Precio ($)</th>
                                <th class="p-2.5 text-right">Subtotal</th>
                                <th class="p-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <template x-if="!form.items.length">
                                <tr><td colspan="6" class="p-8 text-center text-slate-400 font-bold">Agrega repuestos desde el buscador izquierdo.</td></tr>
                            </template>
                            <template x-for="(it, idx) in form.items" :key="idx">
                                <tr>
                                    <td class="p-2 font-mono font-bold text-brand" x-text="it.code"></td>
                                    <td class="p-2 font-bold" x-text="it.description"></td>
                                    <td class="p-2 text-center">
                                        <input type="number" min="0.01" step="0.01" x-model.number="it.quantity" class="w-16 px-1.5 py-1 text-center font-mono border rounded bg-slate-50 dark:bg-slate-800">
                                    </td>
                                    <td class="p-2 text-right">
                                        <input type="number" min="0" step="0.01" x-model.number="it.unitPrice" class="w-24 px-2 py-1 text-right font-mono font-black border rounded bg-slate-50 dark:bg-slate-800">
                                    </td>
                                    <td class="p-2 text-right font-mono font-black text-emerald-600" x-text="money(it.quantity * it.unitPrice)"></td>
                                    <td class="p-2 text-right">
                                        <button @click="form.items.splice(idx, 1)" class="text-rose-500 font-black">✕</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Descuento ($)</label>
                        <input type="number" step="0.01" min="0" x-model.number="form.discount" class="w-full px-3 py-2 border rounded-xl font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Pagado ($)</label>
                        <input type="number" step="0.01" min="0" x-model.number="form.paidAmount" class="w-full px-3 py-2 border rounded-xl font-mono font-bold">
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950 text-white text-right">
                        <p class="text-[9px] font-black uppercase text-slate-400">TOTAL USD</p>
                        <p class="text-xl font-black font-mono text-emerald-400" x-text="`${money(totalUsd())} USD`"></p>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700">
                    <p class="text-[11px] font-black uppercase" x-text="`SON: ${window.MontanoPdf.numeroALetrasDolares(totalUsd())}`"></p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <button @click="saveAndDownload()" :disabled="!form.items.length || saving"
                            class="py-3 bg-brand hover:bg-brand-muted text-white rounded-xl font-black uppercase tracking-wider disabled:opacity-40">
                        Guardar & Descargar PDF
                    </button>
                    <button @click="openPdf()" :disabled="!form.items.length"
                            class="py-3 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-black uppercase tracking-wider disabled:opacity-40">
                        Abrir / Imprimir PDF
                    </button>
                    <button @click="shareWa()" :disabled="!form.items.length"
                            class="py-3 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-black uppercase tracking-wider disabled:opacity-40">
                        Enviar PDF WhatsApp
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB: GUARDADAS -->
    <div x-show="tab === 'saved'" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto shadow-sm">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/70 text-[10px] font-black uppercase text-slate-400">
                <tr>
                    <th class="p-4">N° Cotización</th>
                    <th class="p-4">Cliente</th>
                    <th class="p-4">Vendedor</th>
                    <th class="p-4">Tractor</th>
                    <th class="p-4 text-center">Ítems</th>
                    <th class="p-4 text-right">Total USD</th>
                    <th class="p-4 text-right">Acciones PDF</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <template x-for="q in savedQuotes" :key="q.id">
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                        <td class="p-4 font-mono font-black text-brand" x-text="`N° ${q.quote_number}`"></td>
                        <td class="p-4 font-bold" x-text="q.customer_name"></td>
                        <td class="p-4" x-text="q.seller_name"></td>
                        <td class="p-4 font-bold uppercase text-[11px]" x-text="q.tractor_model"></td>
                        <td class="p-4 text-center font-mono" x-text="q.details?.length || 0"></td>
                        <td class="p-4 text-right font-mono font-black text-emerald-600" x-text="`${money(q.total)} USD`"></td>
                        <td class="p-4 text-right space-x-1 whitespace-nowrap">
                            <button @click="downloadSaved(q)" class="px-3 py-1.5 bg-slate-900 text-white rounded-lg text-[10px] font-black uppercase">PDF</button>
                            <button @click="waSaved(q)" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-[10px] font-black uppercase">WhatsApp</button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
@include('partials.quotation-pdf-script')
<script>
function quotationsPage() {
    return {
        tab: 'new',
        products: [],
        customers: [],
        savedQuotes: [],
        selectedCustomerId: '',
        prodSearch: '',
        targetTotal: '',
        saving: false,
        banner: '',
        form: {
            quoteNumber: '11505',
            customerName: 'CLIENTE GENERAL',
            customerCode: 'S/N',
            customerNit: 'S/N',
            customerPhone: 'S/N',
            customerCity: 'SANTA CRUZ / BOLIVIA',
            customerEmail: 'S/N',
            tractorModel: 'REPUESTOS',
            saleCondition: 'Stock',
            validityLabel: '7 días',
            observations: '',
            exchangeRate: window.EXCHANGE_RATE || 6.96,
            rateMode: 'proportional',
            discount: 0,
            paidAmount: 0,
            items: [],
        },
        async load() {
            window.MontanoPdf.preloadAssets();
            const [p, c, qs] = await Promise.all([
                window.apiFetch('/api/products'),
                window.apiFetch('/api/customers'),
                window.apiFetch('/api/quotations'),
            ]);
            this.products = p;
            this.customers = c;
            this.savedQuotes = qs;
            this.form.quoteNumber = this.nextNumber(qs);
        },
        nextNumber(qs) {
            let maxN = 11504;
            (qs || []).forEach(q => {
                const n = Number(q.quote_number);
                if (Number.isFinite(n) && n > maxN) maxN = n;
            });
            return String(maxN + 1);
        },
        matchingProducts() {
            const q = this.prodSearch.trim().toLowerCase();
            return this.products.filter(p => !q || [p.barcode, p.oem_codes, p.name, p.brand].some(v => (v || '').toLowerCase().includes(q))).slice(0, 35);
        },
        applyCustomer() {
            const c = this.customers.find(x => String(x.id) === String(this.selectedCustomerId));
            if (!c) return;
            this.form.customerName = c.name;
            this.form.customerCode = `CLI-${String(c.id).padStart(3, '0')}`;
            this.form.customerPhone = c.phone || 'S/N';
            this.form.customerCity = c.address || 'SANTA CRUZ / BOLIVIA';
            this.form.customerEmail = c.email || 'S/N';
        },
        addProduct(p) {
            const existing = this.form.items.find(i => i.id === p.id);
            if (existing) existing.quantity++;
            else {
                this.form.items.push({
                    id: p.id,
                    code: p.barcode || 'S/C',
                    description: p.name,
                    quantity: 1,
                    unitPrice: Number(p.price || 0),
                    basePrice: Number(p.price || 0),
                });
            }
        },
        applyInternalRate() {
            if (!window.IS_ADMIN) return;
            const rate = Number(this.form.exchangeRate || 6.96);
            this.form.items = this.form.items.map(it => ({
                ...it,
                unitPrice: window.MontanoPdf.computeRateAdjustedPrice(it.basePrice, rate, this.form.rateMode, 6.96),
            }));
        },
        restoreBasePrices() {
            this.form.exchangeRate = 6.96;
            this.form.items = this.form.items.map(it => ({ ...it, unitPrice: Number(it.basePrice || 0) }));
        },
        scaleTotal() {
            const target = Number(this.targetTotal);
            const sub = this.subtotalUsd();
            if (!Number.isFinite(target) || target < 0 || sub <= 0) return;
            const ratio = (target + Number(this.form.discount || 0)) / sub;
            this.form.items = this.form.items.map(it => ({ ...it, unitPrice: Math.max(0, Number((it.unitPrice * ratio).toFixed(2))) }));
        },
        subtotalUsd() {
            return this.form.items.reduce((s, it) => s + Number(it.quantity || 0) * Number(it.unitPrice || 0), 0);
        },
        totalUsd() {
            return Math.max(0, this.subtotalUsd() - Number(this.form.discount || 0));
        },
        payloadFromForm() {
            const total = this.totalUsd();
            return {
                quoteNumber: this.form.quoteNumber,
                dateFormatted: new Date().toLocaleDateString('es-BO'),
                customerName: this.form.customerName,
                customerCode: this.form.customerCode,
                customerNit: this.form.customerNit,
                customerPhone: this.form.customerPhone,
                customerAddress: this.form.customerCity,
                customerEmail: this.form.customerEmail,
                sellerName: window.USER_NAME || 'Ventas Mostrador',
                items: this.form.items.map(it => ({
                    code: it.code,
                    quantity: Number(it.quantity || 1),
                    description: it.description,
                    unitPrice: Number(it.unitPrice || 0),
                    subtotal: Number((Number(it.quantity || 1) * Number(it.unitPrice || 0)).toFixed(2)),
                })),
                observations: this.form.observations,
                tractorModel: this.form.tractorModel,
                saleCondition: this.form.saleCondition,
                validityLabel: this.form.validityLabel,
                subtotal: this.subtotalUsd(),
                discount: Number(this.form.discount || 0),
                total,
                paidAmount: Number(this.form.paidAmount || 0),
                balanceAmount: Math.max(0, total - Number(this.form.paidAmount || 0)),
            };
        },
        async persist() {
            const res = await window.apiFetch('/api/quotations', {
                method: 'POST',
                body: JSON.stringify({
                    quote_number: this.form.quoteNumber,
                    customer_id: this.selectedCustomerId ? Number(this.selectedCustomerId) : null,
                    customer_name: this.form.customerName,
                    customer_code: this.form.customerCode,
                    customer_nit: this.form.customerNit,
                    customer_phone: this.form.customerPhone,
                    customer_city: this.form.customerCity,
                    customer_email: this.form.customerEmail,
                    tractor_model: this.form.tractorModel,
                    sale_condition: this.form.saleCondition,
                    validity_label: this.form.validityLabel,
                    observations: this.form.observations,
                    exchange_rate: window.IS_ADMIN ? Number(this.form.exchangeRate || 6.96) : 6.96,
                    subtotal: this.subtotalUsd(),
                    discount_amount: Number(this.form.discount || 0),
                    paid_amount: Number(this.form.paidAmount || 0),
                    total: this.totalUsd(),
                    items: this.form.items.map(it => ({
                        id: it.id,
                        code: it.code,
                        name: it.description,
                        quantity: Number(it.quantity || 1),
                        price: Number(it.unitPrice || 0),
                    })),
                })
            });
            this.savedQuotes = await window.apiFetch('/api/quotations');
            return res.quote_number || this.form.quoteNumber;
        },
        async saveAndDownload() {
            this.saving = true;
            try {
                const qNum = await this.persist();
                this.form.quoteNumber = qNum;
                await window.MontanoPdf.download(this.payloadFromForm());
                this.banner = `Cotización N° ${qNum} guardada y PDF descargado.`;
                this.form.items = [];
                this.form.quoteNumber = this.nextNumber(this.savedQuotes);
            } finally {
                this.saving = false;
            }
        },
        async openPdf() {
            await window.MontanoPdf.openPdf(this.payloadFromForm());
        },
        async shareWa() {
            const qNum = await this.persist();
            this.form.quoteNumber = qNum;
            await window.MontanoPdf.shareWhatsApp(this.payloadFromForm(), this.form.customerPhone);
            this.banner = `Cotización N° ${qNum} lista para WhatsApp.`;
        },
        payloadFromSaved(q) {
            return {
                quoteNumber: q.quote_number,
                dateFormatted: new Date(q.created_at).toLocaleDateString('es-BO'),
                customerName: q.customer_name,
                customerCode: q.customer_code,
                customerNit: q.customer_nit,
                customerPhone: q.customer_phone,
                customerAddress: q.customer_city,
                customerEmail: q.customer_email,
                sellerName: q.seller_name,
                items: (q.details || []).map(d => ({
                    code: d.product_code || '-',
                    quantity: Number(d.quantity || 1),
                    description: d.product_name || 'Repuesto',
                    unitPrice: Number(d.unit_price || 0),
                    subtotal: Number(d.subtotal || 0),
                })),
                observations: q.observations,
                tractorModel: q.tractor_model,
                saleCondition: q.sale_condition,
                validityLabel: q.validity_label,
                subtotal: Number(q.subtotal || q.total || 0),
                discount: Number(q.discount_amount || 0),
                total: Number(q.total || 0),
                paidAmount: Number(q.paid_amount || 0),
                balanceAmount: Math.max(0, Number(q.total || 0) - Number(q.paid_amount || 0)),
            };
        },
        async downloadSaved(q) { await window.MontanoPdf.download(this.payloadFromSaved(q)); },
        async waSaved(q) { await window.MontanoPdf.shareWhatsApp(this.payloadFromSaved(q), q.customer_phone); }
    };
}
</script>
@endpush

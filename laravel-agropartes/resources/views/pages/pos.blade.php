@extends('layouts.app')
@section('title', 'POS Mostrador · MONTAÑO TRACTOR')

@section('content')
<div x-data="posPage()" x-init="load()" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <!-- Izquierda: Buscador y Catálogo USD -->
    <div class="lg:col-span-8 space-y-4">
        <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-3">
            <div class="flex flex-wrap gap-2.5 items-center justify-between">
                <input type="text" x-model="search"
                       placeholder="Buscar entre 4,220 repuestos por código, OEM, nombre, proveedor o estante..."
                       class="flex-1 min-w-[240px] px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-medium focus:border-brand outline-none">
                <div class="flex items-center gap-2 text-xs shrink-0">
                    <span class="px-3 py-2 rounded-xl font-semibold border tabular-nums"
                          :class="cashSession ? 'bg-emerald-50 border-emerald-200 text-emerald-700 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-300' : 'bg-rose-50 border-rose-200 text-rose-700 dark:bg-rose-950/30 dark:border-rose-800 dark:text-rose-300'">
                        <span x-text="cashSession ? `Caja: ${money(cashSession.expected_amount)}` : 'Caja cerrada'"></span>
                    </span>
                    @if(auth()->user()->isAdmin())
                        <button type="button" @click="cashModal = true"
                                class="px-3.5 py-2 bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 text-white rounded-xl font-bold whitespace-nowrap">
                            Arqueo de caja
                        </button>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-xl">
                    <button type="button" @click="brand = ''"
                            :class="brand === '' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition">Todas</button>
                    <template x-for="b in ['MASSEY FERGUSON','NEW HOLLAND','FIAT','VALMET VALTRA','UNIVERSAL','GENERAL']" :key="b">
                        <button type="button" @click="brand = b"
                                :class="brand === b ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition" x-text="b"></button>
                    </template>
                </div>
                <span class="text-xs text-slate-400 tabular-nums" x-text="`${visibleProducts().length} de ${filteredProducts().length.toLocaleString()} ítems`"></span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3 max-h-[68vh] overflow-y-auto pr-1">
            <template x-if="loading">
                <div class="col-span-full py-12 text-center text-xs text-slate-400">Cargando catálogo de repuestos...</div>
            </template>
            <template x-if="!loading && visibleProducts().length === 0">
                <div class="col-span-full py-12 text-center text-xs text-slate-400 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800">
                    No se encontraron repuestos que coincidan con tu búsqueda.
                </div>
            </template>
            <template x-for="p in visibleProducts()" :key="p.id">
                <button type="button" @click="addToCart(p)"
                        class="text-left p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 hover:border-brand transition flex flex-col justify-between group">
                    <div class="w-full space-y-1.5">
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span class="font-mono font-bold text-brand" x-text="p.barcode || 'S/C'"></span>
                            <span class="text-slate-400 truncate max-w-[120px]" x-text="p.brand"></span>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900 dark:text-white line-clamp-2 group-hover:text-brand transition" x-text="p.name"></h3>
                        <p class="text-[11px] text-slate-400 font-mono truncate">
                            <span x-show="p.location_code" class="text-amber-600 dark:text-amber-400 font-semibold" x-text="p.location_code + ' · '"></span>
                            <span x-text="p.oem_codes || 'Sin OEM'"></span>
                        </p>
                    </div>
                    <div class="w-full mt-3 pt-2.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <span class="text-sm font-extrabold font-mono tabular-nums text-emerald-600 dark:text-emerald-400" x-text="`${money(p.price)} USD`"></span>
                        <span class="text-[11px] font-semibold tabular-nums"
                              :class="p.stock > 0 ? 'text-slate-600 dark:text-slate-300' : 'text-rose-600'"
                              x-text="`${p.stock} ${p.unit_type}`"></span>
                    </div>
                </button>
            </template>
        </div>
    </div>

    <!-- Derecha: Carrito de Cotización -->
    <div class="lg:col-span-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex flex-col justify-between space-y-4 h-fit sticky top-4">
        <div class="space-y-3">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="font-bold text-sm text-slate-900 dark:text-white">Mostrador de cotización</h2>
                    <p class="text-[11px] text-slate-400">Lista base en USD ($) · PDF emitido en Bs</p>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <button type="button" @click="openSavedQuotes()" class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg font-semibold hover:text-brand">
                        Guardadas
                    </button>
                    <button type="button" @click="cart = []" class="font-semibold text-rose-600 hover:underline">Vaciar</button>
                </div>
            </div>

            <select x-model="customerId"
                    class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-medium">
                <option value="">Cliente general (Mostrador)</option>
                <template x-for="c in customers" :key="c.id">
                    <option :value="c.id" x-text="`${c.name}${c.phone ? ' · ' + c.phone : ''}`"></option>
                </template>
            </select>

            <div class="divide-y divide-slate-100 dark:divide-slate-800 max-h-72 overflow-y-auto">
                <template x-if="!cart.length">
                    <div class="py-10 text-center text-xs text-slate-400">
                        Selecciona repuestos del catálogo para armar la cotización.
                    </div>
                </template>
                <template x-for="(item, idx) in cart" :key="item.id">
                    <div class="py-2.5 space-y-1.5 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-slate-900 dark:text-white leading-snug" x-text="item.name"></p>
                                <p class="text-[11px] text-slate-400 font-mono" x-text="`${item.barcode} · Stock: ${item.stock}`"></p>
                            </div>
                            <button type="button" @click="cart.splice(idx, 1)" class="text-slate-400 hover:text-rose-500 font-bold px-1">Quitar</button>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1">
                                <button type="button" @click="changeQty(idx, -1)" class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-slate-800 font-bold">-</button>
                                <input type="number" min="1" step="1" x-model.number="item.quantity"
                                       class="w-12 text-center font-mono font-bold tabular-nums bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg py-1">
                                <button type="button" @click="changeQty(idx, 1)" class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-slate-800 font-bold">+</button>
                            </div>
                            <div class="flex items-center gap-1">
                                <span class="text-[11px] text-slate-400">$</span>
                                <input type="number" step="0.01" min="0" x-model.number="item.price"
                                       class="w-20 px-2 py-1 text-right font-mono font-bold tabular-nums bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg">
                            </div>
                            <span class="font-mono font-bold tabular-nums text-emerald-600 dark:text-emerald-400 text-right w-20" x-text="money(item.price * item.quantity)"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="space-y-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            <div class="p-3.5 rounded-xl bg-slate-950 text-white flex justify-between items-center">
                <div>
                    <p class="text-[11px] text-slate-400 font-medium">Total base catálogo</p>
                    <p class="text-xs text-orange-400 font-semibold tabular-nums" x-text="`${cart.length} ítem(s) en USD`"></p>
                </div>
                <span class="text-xl font-extrabold font-mono tabular-nums text-emerald-400" x-text="`${money(cartTotal())} USD`"></span>
            </div>

            <div x-show="feedback" x-cloak class="p-3 rounded-xl text-xs font-semibold"
                 :class="feedbackType === 'ok' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'"
                 x-text="feedback"></div>

            <button type="button" @click="openQuoteModal()" :disabled="!cart.length"
                    class="w-full py-3 bg-brand hover:bg-brand-muted text-white rounded-xl text-xs font-bold disabled:opacity-40 transition">
                Cotizar en PDF (Bs · T.C. y WhatsApp)
            </button>

            <a href="{{ route('quotations') }}"
               class="block w-full py-2.5 text-center bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-xl text-xs font-semibold transition">
                Abrir ventana completa de cotizaciones
            </a>
        </div>
    </div>

    <!-- Modal Cotización PDF en Bolivianos -->
    <div x-show="quoteModal" x-cloak class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm z-50 flex items-center justify-center p-2 sm:p-4 overflow-y-auto">
        <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-6xl max-h-[94vh] flex flex-col border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-slate-950 text-white flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 class="font-bold text-sm text-orange-400">
                        Generar cotización oficial PDF · N° <span class="font-mono" x-text="quote.quoteNumber"></span>
                    </h3>
                    <p class="text-xs text-slate-400">Precios convertidos a Bolivianos (Bs) desde USD según T.C. interno (el T.C. no se imprime en el PDF).</p>
                </div>
                <button type="button" @click="quoteModal = false" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-semibold">Cerrar</button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-5 space-y-4 text-xs">
                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-3">
                        <h4 class="font-bold text-brand">Datos del cliente y documento</h4>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">N° Cotización</label>
                                <input type="text" x-model="quote.quoteNumber" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">Validez</label>
                                <input type="text" x-model="quote.validityLabel" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-medium">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 mb-1">Cliente</label>
                            <input type="text" x-model="quote.customerName" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">Código cliente</label>
                                <input type="text" x-model="quote.customerCode" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">NIT / C.I.</label>
                                <input type="text" x-model="quote.customerNit" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">Cel / WhatsApp</label>
                                <input type="text" x-model="quote.customerPhone" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">Ciudad / Dir.</label>
                                <input type="text" x-model="quote.customerCity" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">Modelo del tractor</label>
                                <input type="text" x-model="quote.tractorModel" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold uppercase">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">Condición de venta</label>
                                <input type="text" x-model="quote.saleCondition" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 mb-1">Observaciones</label>
                            <textarea rows="2" x-model="quote.observations" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl"></textarea>
                        </div>
                    </div>

                    @if(auth()->user()->isAdmin())
                        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/25 border border-amber-300 dark:border-amber-800 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-amber-800 dark:text-amber-300">T.C. interno (USD → Bs)</span>
                                <span class="text-[11px] font-semibold text-amber-700 dark:text-amber-400">Oculto en PDF</span>
                            </div>
                            <p class="text-[11px] text-amber-800/80 dark:text-amber-200/80">
                                Precio Bs = Catálogo ($) × T.C. solo para esta cotización.
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="r in [6.96, 7.50, 8.50, 9.50, 10.50, 11.00]" :key="r">
                                    <button type="button" @click="quote.exchangeRate = r; applyInternalRate()"
                                            :class="Number(quote.exchangeRate) === r ? 'bg-amber-600 text-white' : 'bg-white dark:bg-slate-900 text-amber-900 dark:text-amber-200 border border-amber-300'"
                                            class="px-2.5 py-1 rounded-lg font-mono font-bold tabular-nums text-[11px]" x-text="r.toFixed(2)"></button>
                                </template>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" step="0.01" min="0.01" x-model.number="quote.exchangeRate" @input="applyInternalRate()"
                                       class="px-3 py-2 bg-white dark:bg-slate-900 border border-amber-300 rounded-xl font-mono font-bold tabular-nums">
                                <button type="button" @click="restoreBasePrices()"
                                        class="py-2 bg-white dark:bg-slate-900 border border-amber-300 text-amber-900 dark:text-amber-200 rounded-xl font-bold text-[11px]">
                                    Restaurar base
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="lg:col-span-7 space-y-4 text-xs">
                    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-700 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="font-bold text-slate-900 dark:text-white">Detalle en Bolivianos (Bs)</h4>
                            <div class="flex items-center gap-1.5">
                                <input type="number" step="0.01" min="0" x-model.number="targetTotalInput" placeholder="Nuevo total Bs"
                                       class="w-32 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg font-mono text-right font-bold tabular-nums">
                                <button type="button" @click="scaleTotal()" class="px-3 py-1.5 bg-slate-900 text-white rounded-lg font-bold text-[11px]">
                                    Ajustar total (Bs)
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                            <table class="w-full text-left">
                                <thead class="bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-500">
                                    <tr>
                                        <th class="p-2.5">Cód.</th>
                                        <th class="p-2.5">Descripción</th>
                                        <th class="p-2.5 text-center">Cant.</th>
                                        <th class="p-2.5 text-right">Precio (Bs)</th>
                                        <th class="p-2.5 text-right">Total Bs</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    <template x-for="(it, i) in quote.items" :key="i">
                                        <tr>
                                            <td class="p-2 font-mono font-bold text-brand" x-text="it.code"></td>
                                            <td class="p-2">
                                                <p class="font-semibold" x-text="it.description"></p>
                                                <p class="text-[11px] font-mono text-slate-400 tabular-nums" x-text="`Lista: $${Number(it.basePrice || 0).toFixed(2)} USD`"></p>
                                            </td>
                                            <td class="p-2 text-center">
                                                <input type="number" min="0.01" step="0.01" x-model.number="it.quantity"
                                                       class="w-16 px-1.5 py-1 text-center font-mono tabular-nums border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800">
                                            </td>
                                            <td class="p-2 text-right">
                                                <input type="number" min="0" step="0.01" x-model.number="it.unitPrice"
                                                       class="w-24 px-2 py-1 text-right font-mono font-bold tabular-nums border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800">
                                            </td>
                                            <td class="p-2 text-right font-mono font-bold tabular-nums text-emerald-600" x-text="moneyBs(it.quantity * it.unitPrice)"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">Descuento (Bs)</label>
                                <input type="number" step="0.01" min="0" x-model.number="quote.discount" class="w-full px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold tabular-nums bg-white dark:bg-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">Pagado / Anticipo (Bs)</label>
                                <input type="number" step="0.01" min="0" x-model.number="quote.paidAmount" class="w-full px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold tabular-nums bg-white dark:bg-slate-900">
                            </div>
                            <div class="p-3 rounded-xl bg-slate-950 text-white flex flex-col justify-center text-right">
                                <span class="text-[11px] text-slate-400 tabular-nums">TOTAL Bs · Saldo: <span x-text="moneyBs(quoteBalance())"></span></span>
                                <span class="text-lg font-extrabold font-mono tabular-nums text-emerald-400" x-text="moneyBs(quoteTotal())"></span>
                            </div>
                        </div>
                        <p class="text-[11px] font-bold text-slate-500 uppercase" x-text="`SON: ${window.MontanoPdf.numeroALetrasBolivianos(quoteTotal())}`"></p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <button type="button" @click="saveAndDownloadPdf()" :disabled="savingQuote"
                                class="py-3 bg-brand hover:bg-brand-muted text-white rounded-xl font-bold">
                            Guardar y descargar PDF
                        </button>
                        <button type="button" @click="previewPdfTab()"
                                class="py-3 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-bold">
                            Abrir / Imprimir PDF
                        </button>
                        <button type="button" @click="sendWhatsAppPdf()"
                                class="py-3 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold">
                            Enviar PDF WhatsApp
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Cotizaciones Guardadas -->
    <div x-show="savedModal" x-cloak class="fixed inset-0 bg-slate-950/60 z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-3xl max-h-[85vh] flex flex-col border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center">
                <h3 class="font-bold text-sm">Cotizaciones guardadas (Bs)</h3>
                <button type="button" @click="savedModal = false" class="text-xs font-semibold text-slate-400">Cerrar</button>
            </div>
            <div class="p-4 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                <template x-for="q in savedQuotes" :key="q.id">
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-bold">N° <span class="font-mono text-brand" x-text="q.quote_number"></span> · <span x-text="q.customer_name"></span></p>
                            <p class="text-[11px] text-slate-400" x-text="`${q.details?.length || 0} ítem(s) · ${new Date(q.created_at).toLocaleString()}`"></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-bold tabular-nums text-emerald-600" x-text="moneyBs(Number(q.total) * (q.currency_mode === 'USD' ? (q.exchange_rate || 6.96) : 1))"></span>
                            <button type="button" @click="downloadSavedQuote(q)" class="px-3 py-1.5 bg-slate-900 text-white rounded-lg font-bold text-[11px]">PDF</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        <!-- Modal Arqueo Caja Completo (Apertura, Movimientos, Cierre) -->
        <div x-show="cashModal" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-xl border border-slate-200 dark:border-slate-800 p-6 space-y-4 text-xs max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center">
                    <h3 class="font-bold text-sm text-slate-900 dark:text-white">Arqueo de caja (USD)</h3>
                    <button type="button" @click="cashModal = false" class="text-slate-400 hover:text-slate-700 font-semibold">Cerrar</button>
                </div>
                <template x-if="!cashSession">
                    <div class="space-y-3">
                        <label class="block font-semibold">Monto inicial de apertura ($ USD)</label>
                        <input type="number" step="0.01" x-model.number="openAmt" class="w-full px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-mono tabular-nums bg-slate-50 dark:bg-slate-800">
                        <button type="button" @click="openCash()" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold">Abrir turno de caja</button>
                    </div>
                </template>
                <template x-if="cashSession">
                    <div class="space-y-4">
                        <div class="grid grid-cols-3 gap-2.5">
                            <div class="p-3 bg-slate-50 dark:bg-slate-800 rounded-xl">
                                <p class="text-[11px] text-slate-500">Apertura</p>
                                <p class="font-mono font-bold tabular-nums mt-0.5" x-text="money(cashSession.opening_amount)"></p>
                            </div>
                            <div class="p-3 bg-slate-50 dark:bg-slate-800 rounded-xl">
                                <p class="text-[11px] text-slate-500">Ingresos / Salidas</p>
                                <p class="font-mono font-bold tabular-nums mt-0.5" x-text="`+${money(cashSession.extra_income)} / -${money(cashSession.extra_expense)}`"></p>
                            </div>
                            <div class="p-3 bg-emerald-50 dark:bg-emerald-950/30 rounded-xl">
                                <p class="text-[11px] text-emerald-700 dark:text-emerald-300">Esperado</p>
                                <p class="font-mono font-bold tabular-nums text-emerald-600 mt-0.5" x-text="money(cashSession.expected_amount)"></p>
                            </div>
                        </div>

                        <form @submit.prevent="addCashMove()" class="p-3.5 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-200 dark:border-slate-700 space-y-2.5">
                            <p class="font-bold text-slate-700 dark:text-slate-200">Registrar movimiento de caja</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <select x-model="moveForm.type" class="px-2.5 py-2 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900">
                                    <option value="EXPENSE">Salida (-)</option>
                                    <option value="INCOME">Ingreso (+)</option>
                                </select>
                                <input type="number" step="0.01" min="0.01" required x-model.number="moveForm.amount" placeholder="Monto USD"
                                       class="px-2.5 py-2 border border-slate-200 dark:border-slate-700 rounded-lg font-mono tabular-nums bg-white dark:bg-slate-900">
                                <input type="text" required x-model="moveForm.reason" placeholder="Motivo (ej. Flete)"
                                       class="px-2.5 py-2 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900">
                            </div>
                            <button type="submit" class="px-4 py-1.5 bg-slate-900 text-white rounded-lg font-bold">Registrar movimiento</button>
                        </form>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-2.5">
                            <label class="block font-semibold">Monto real contado al cierre ($ USD)</label>
                            <div class="flex gap-2">
                                <input type="number" step="0.01" x-model.number="closeAmt" class="flex-1 px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-mono tabular-nums bg-slate-50 dark:bg-slate-800">
                                <button type="button" @click="closeCash()" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold">Cerrar caja</button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
@include('partials.quotation-pdf-script')
<script>
function posPage() {
    return {
        loading: true,
        products: [],
        customers: [],
        savedQuotes: [],
        cashSession: null,
        search: '',
        brand: '',
        cart: [],
        customerId: '',
        feedback: '',
        feedbackType: 'ok',
        cashModal: false,
        quoteModal: false,
        savedModal: false,
        savingQuote: false,
        targetTotalInput: '',
        openAmt: 500,
        closeAmt: 0,
        moveForm: { type: 'EXPENSE', amount: '', reason: '' },
        quote: {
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
            discount: 0,
            paidAmount: 0,
            items: [],
        },
        async load() {
            this.loading = true;
            window.MontanoPdf.preloadAssets();
            try {
                const [p, c, cash, qs] = await Promise.all([
                    window.apiFetch('/api/products'),
                    window.apiFetch('/api/customers'),
                    window.apiFetch('/api/cash/current'),
                    window.apiFetch('/api/quotations'),
                ]);
                this.products = p;
                this.customers = c;
                this.cashSession = cash.session;
                this.closeAmt = cash.session ? cash.session.expected_amount : 0;
                this.savedQuotes = qs;
                this.quote.quoteNumber = this.computeNextQuoteNumber(qs);
            } finally {
                this.loading = false;
            }
        },
        computeNextQuoteNumber(qs) {
            let maxN = 11504;
            (qs || []).forEach(q => {
                const n = Number(q.quote_number);
                if (Number.isFinite(n) && n > maxN) maxN = n;
            });
            return String(maxN + 1);
        },
        filteredProducts() {
            const q = this.search.trim().toLowerCase();
            return this.products.filter(p => {
                const mBrand = !this.brand || p.brand === this.brand;
                if (!mBrand) return false;
                if (!q) return true;
                return [p.barcode, p.oem_codes, p.name, p.supplier_name, p.location_code].some(v => (v || '').toLowerCase().includes(q));
            });
        },
        visibleProducts() { return this.filteredProducts().slice(0, 60); },
        addToCart(p) {
            const existing = this.cart.find(i => i.id === p.id);
            if (existing) existing.quantity++;
            else {
                this.cart.push({
                    id: p.id,
                    barcode: p.barcode || 'S/C',
                    name: p.name,
                    price: Number(p.price || 0),
                    basePrice: Number(p.price || 0),
                    stock: p.stock,
                    quantity: 1
                });
            }
        },
        changeQty(idx, delta) {
            const item = this.cart[idx];
            const next = item.quantity + delta;
            if (next <= 0) this.cart.splice(idx, 1);
            else item.quantity = next;
        },
        cartTotal() {
            return this.cart.reduce((s, i) => s + Number(i.price || 0) * Number(i.quantity || 0), 0);
        },
        openQuoteModal() {
            const cust = this.customers.find(c => String(c.id) === String(this.customerId));
            const baseRate = Number(window.EXCHANGE_RATE || 6.96) || 6.96;
            this.quote = {
                quoteNumber: this.computeNextQuoteNumber(this.savedQuotes),
                customerName: cust ? cust.name : 'CLIENTE GENERAL',
                customerCode: cust ? `CLI-${String(cust.id).padStart(3, '0')}` : 'S/N',
                customerNit: 'S/N',
                customerPhone: (cust && cust.phone) || 'S/N',
                customerCity: (cust && cust.address) || 'SANTA CRUZ / BOLIVIA',
                customerEmail: (cust && cust.email) || 'S/N',
                tractorModel: 'REPUESTOS',
                saleCondition: 'Stock',
                validityLabel: '7 días',
                observations: '',
                exchangeRate: baseRate,
                discount: 0,
                paidAmount: 0,
                items: this.cart.map(c => {
                    const baseUsd = Number(c.price ?? c.basePrice ?? 0);
                    return {
                        id: c.id,
                        code: c.barcode,
                        description: c.name,
                        quantity: Number(c.quantity || 1),
                        basePrice: baseUsd,
                        unitPrice: window.MontanoPdf.computeRateAdjustedPrice(baseUsd, baseRate, 'direct', baseRate),
                    };
                }),
            };
            this.targetTotalInput = '';
            this.quoteModal = true;
        },
        applyInternalRate() {
            if (!window.IS_ADMIN) return;
            const rate = Number(this.quote.exchangeRate || 6.96);
            if (!Number.isFinite(rate) || rate <= 0) return;
            this.quote.items = this.quote.items.map(it => ({
                ...it,
                unitPrice: window.MontanoPdf.computeRateAdjustedPrice(it.basePrice, rate, 'direct', 6.96),
            }));
        },
        restoreBasePrices() {
            const baseRate = Number(window.EXCHANGE_RATE || 6.96) || 6.96;
            this.quote.exchangeRate = baseRate;
            this.quote.items = this.quote.items.map(it => ({
                ...it,
                unitPrice: window.MontanoPdf.computeRateAdjustedPrice(it.basePrice, baseRate, 'direct', baseRate),
            }));
        },
        scaleTotal() {
            const target = Number(this.targetTotalInput);
            const currentSub = this.quoteSubtotal();
            if (!Number.isFinite(target) || target < 0 || currentSub <= 0) return;
            const ratio = (target + Number(this.quote.discount || 0)) / currentSub;
            this.quote.items = this.quote.items.map(it => ({
                ...it,
                unitPrice: Math.max(0, Number((it.unitPrice * ratio).toFixed(2))),
            }));
        },
        quoteSubtotal() {
            return this.quote.items.reduce((s, it) => s + Number(it.quantity || 0) * Number(it.unitPrice || 0), 0);
        },
        quoteTotal() {
            return Math.max(0, this.quoteSubtotal() - Number(this.quote.discount || 0));
        },
        quoteBalance() {
            return Math.max(0, this.quoteTotal() - Number(this.quote.paidAmount || 0));
        },
        buildPdfPayload() {
            return {
                quoteNumber: this.quote.quoteNumber,
                dateFormatted: new Date().toLocaleDateString('es-BO'),
                customerName: this.quote.customerName,
                customerCode: this.quote.customerCode,
                customerNit: this.quote.customerNit,
                customerPhone: this.quote.customerPhone,
                customerAddress: this.quote.customerCity,
                customerEmail: this.quote.customerEmail,
                sellerName: window.USER_NAME || 'Ventas Mostrador',
                items: this.quote.items.map(it => ({
                    code: it.code,
                    quantity: Number(it.quantity || 1),
                    description: it.description,
                    unitPrice: Number(it.unitPrice || 0),
                    subtotal: Number((Number(it.quantity || 1) * Number(it.unitPrice || 0)).toFixed(2)),
                })),
                observations: this.quote.observations,
                tractorModel: this.quote.tractorModel,
                saleCondition: this.quote.saleCondition,
                validityLabel: this.quote.validityLabel,
                subtotal: this.quoteSubtotal(),
                discount: Number(this.quote.discount || 0),
                total: this.quoteTotal(),
                paidAmount: Number(this.quote.paidAmount || 0),
                balanceAmount: this.quoteBalance(),
                companyPhone: window.APP_SETTINGS.phone,
                companyWebsite: window.APP_SETTINGS.company_website,
            };
        },
        async persistQuoteRecord() {
            const res = await window.apiFetch('/api/quotations', {
                method: 'POST',
                body: JSON.stringify({
                    quote_number: this.quote.quoteNumber,
                    customer_id: this.customerId ? Number(this.customerId) : null,
                    customer_name: this.quote.customerName,
                    customer_code: this.quote.customerCode,
                    customer_nit: this.quote.customerNit,
                    customer_phone: this.quote.customerPhone,
                    customer_city: this.quote.customerCity,
                    customer_email: this.quote.customerEmail,
                    tractor_model: this.quote.tractorModel,
                    sale_condition: this.quote.saleCondition,
                    validity_label: this.quote.validityLabel,
                    observations: this.quote.observations,
                    exchange_rate: window.IS_ADMIN ? Number(this.quote.exchangeRate || 6.96) : (window.EXCHANGE_RATE || 6.96),
                    currency_mode: 'BOB',
                    subtotal: this.quoteSubtotal(),
                    discount_amount: Number(this.quote.discount || 0),
                    paid_amount: Number(this.quote.paidAmount || 0),
                    total: this.quoteTotal(),
                    items: this.quote.items.map(it => ({
                        id: it.id,
                        code: it.code,
                        name: it.description,
                        quantity: Number(it.quantity || 1),
                        price: Number(it.unitPrice || 0),
                    })),
                })
            });
            this.savedQuotes = await window.apiFetch('/api/quotations');
            return res.quote_number || this.quote.quoteNumber;
        },
        async saveAndDownloadPdf() {
            this.savingQuote = true;
            try {
                const qNum = await this.persistQuoteRecord();
                this.quote.quoteNumber = qNum;
                await window.MontanoPdf.download(this.buildPdfPayload());
                this.feedbackType = 'ok';
                this.feedback = `Cotización N° ${qNum} guardada en Bs y PDF descargado.`;
                this.quoteModal = false;
                this.cart = [];
            } catch (e) {
                this.feedbackType = 'err';
                this.feedback = e.message;
            } finally {
                this.savingQuote = false;
            }
        },
        async previewPdfTab() { await window.MontanoPdf.openPdf(this.buildPdfPayload()); },
        async sendWhatsAppPdf() {
            const qNum = await this.persistQuoteRecord();
            this.quote.quoteNumber = qNum;
            await window.MontanoPdf.shareWhatsApp(this.buildPdfPayload(), this.quote.customerPhone);
            this.feedbackType = 'ok';
            this.feedback = `Cotización N° ${qNum} lista para WhatsApp.`;
        },
        async openSavedQuotes() {
            this.savedQuotes = await window.apiFetch('/api/quotations');
            this.savedModal = true;
        },
        async downloadSavedQuote(q) {
            const rate = Number(q.exchange_rate || 6.96) || 6.96;
            const mult = q.currency_mode === 'USD' ? rate : 1;
            const totalBob = Number((Number(q.total || 0) * mult).toFixed(2));
            const paidBob = Number((Number(q.paid_amount || 0) * mult).toFixed(2));
            await window.MontanoPdf.download({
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
                    unitPrice: Number((Number(d.unit_price || 0) * mult).toFixed(2)),
                    subtotal: Number((Number(d.subtotal || 0) * mult).toFixed(2)),
                })),
                observations: q.observations,
                tractorModel: q.tractor_model,
                saleCondition: q.sale_condition,
                validityLabel: q.validity_label,
                subtotal: Number((Number(q.subtotal || q.total || 0) * mult).toFixed(2)),
                discount: Number((Number(q.discount_amount || 0) * mult).toFixed(2)),
                total: totalBob,
                paidAmount: paidBob,
                balanceAmount: Math.max(0, Number((totalBob - paidBob).toFixed(2))),
            });
        },
        async openCash() {
            await window.apiFetch('/api/cash/open', { method: 'POST', body: JSON.stringify({ opening_amount: this.openAmt }) });
            this.cashModal = false;
            await this.load();
        },
        async addCashMove() {
            await window.apiFetch('/api/cash/movement', { method: 'POST', body: JSON.stringify(this.moveForm) });
            this.moveForm.amount = '';
            this.moveForm.reason = '';
            await this.load();
        },
        async closeCash() {
            await window.apiFetch('/api/cash/close', { method: 'POST', body: JSON.stringify({ closing_amount: this.closeAmt, expected_amount: this.cashSession.expected_amount }) });
            this.cashModal = false;
            await this.load();
        }
    };
}
</script>
@endpush

@extends('layouts.app')
@section('title', 'POS Mostrador · MONTAÑO TRACTOR')

@section('content')
<div x-data="posPage()" x-init="load()" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <!-- Buscador & Catálogo POS -->
    <div class="lg:col-span-8 space-y-4">
        <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3">
            <div class="flex flex-wrap gap-2 items-center justify-between">
                <input type="text" x-model="search" placeholder="Buscar entre 4,220 repuestos por código, OEM, nombre, proveedor o estante..."
                       class="flex-1 min-w-[240px] px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold focus:border-brand outline-none">
                <div class="flex items-center gap-2 text-xs">
                    <span class="px-3 py-2 rounded-xl font-black uppercase border"
                          :class="cashSession ? 'bg-emerald-50 border-emerald-200 text-emerald-700 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-300' : 'bg-rose-50 border-rose-200 text-rose-700'">
                        <span x-text="cashSession ? `Caja USD (${money(cashSession.expected_amount)})` : 'Caja Cerrada'"></span>
                    </span>
                    @if(auth()->user()->isAdmin())
                        <button @click="cashModal = true" class="px-3 py-2 bg-slate-950 hover:bg-slate-800 text-white rounded-xl font-black uppercase text-[10px]">
                            Arqueo Caja
                        </button>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-1.5">
                    <button @click="brand = ''" :class="brand === '' ? 'bg-brand text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'" class="px-3 py-1 rounded-lg text-[10px] font-black uppercase">Todas</button>
                    <template x-for="b in ['MASSEY FERGUSON','NEW HOLLAND','FIAT','VALMET VALTRA','UNIVERSAL','GENERAL','TODOS']" :key="b">
                        <button @click="brand = b" :class="brand === b ? 'bg-brand text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'" class="px-3 py-1 rounded-lg text-[10px] font-black uppercase" x-text="b"></button>
                    </template>
                </div>
                <span class="text-[10px] font-black uppercase text-slate-400" x-text="`Mostrando ${visibleProducts().length} de ${filteredProducts().length} ítems`"></span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3 max-h-[68vh] overflow-y-auto pr-1">
            <template x-for="p in visibleProducts()" :key="p.id">
                <div @click="addToCart(p)"
                     class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 hover:border-brand cursor-pointer transition shadow-sm flex flex-col justify-between group">
                    <div>
                        <div class="flex justify-between items-center text-[10px] font-black uppercase gap-2">
                            <span class="font-mono text-brand" x-text="p.barcode || 'S/C'"></span>
                            <div class="flex items-center gap-1">
                                <span x-show="p.location_code" class="px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-mono text-[9px]" x-text="p.location_code"></span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 truncate max-w-[95px]" x-text="p.brand"></span>
                            </div>
                        </div>
                        <h4 class="text-xs font-bold mt-2 line-clamp-2 group-hover:text-brand transition" x-text="p.name"></h4>
                        <p class="text-[10px] text-slate-400 truncate mt-1 font-mono" x-text="p.oem_codes || 'Sin OEM registrado'"></p>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <span class="text-sm font-black font-mono text-emerald-600" x-text="`${money(p.price)} USD`"></span>
                        <span class="text-[10px] font-black px-2 py-0.5 rounded-lg"
                              :class="p.stock > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-rose-50 text-rose-600 dark:bg-rose-950/40'"
                              x-text="`${p.stock} ${p.unit_type}`"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Panel Carrito / Cotización Rápida (USD) -->
    <div class="lg:col-span-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex flex-col justify-between space-y-4 h-fit sticky top-4 shadow-sm">
        <div class="space-y-3">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="font-black uppercase text-sm">Mostrador de Cotización</h3>
                    <p class="text-[10px] text-slate-400 font-bold uppercase">Precios editables en $ USD</p>
                </div>
                <div class="flex items-center gap-2">
                    <button @click="openSavedQuotes()" class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg text-[10px] font-black uppercase hover:text-brand">
                        Guardadas
                    </button>
                    <button @click="cart = []" class="text-[10px] font-black text-rose-500 uppercase">Vaciar</button>
                </div>
            </div>

            <select x-model="customerId" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold">
                <option value="">Cliente General (Mostrador)</option>
                <template x-for="c in customers" :key="c.id">
                    <option :value="c.id" x-text="`${c.name}${c.phone ? ' · ' + c.phone : ''}`"></option>
                </template>
            </select>

            <div class="divide-y divide-slate-100 dark:divide-slate-800 max-h-72 overflow-y-auto">
                <template x-if="!cart.length">
                    <div class="py-10 text-center text-xs text-slate-400 font-bold">
                        Haz clic en cualquier repuesto del catálogo para agregarlo a la cotización.
                    </div>
                </template>
                <template x-for="(item, idx) in cart" :key="item.id">
                    <div class="py-2.5 space-y-1.5 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold leading-snug" x-text="item.name"></p>
                                <p class="text-[10px] text-slate-400 font-mono" x-text="`Cód: ${item.barcode} · Stock: ${item.stock}`"></p>
                            </div>
                            <button @click="cart.splice(idx, 1)" class="text-rose-500 font-black px-1">✕</button>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1">
                                <button @click="changeQty(idx, -1)" class="w-6 h-6 rounded bg-slate-100 dark:bg-slate-800 font-black">-</button>
                                <input type="number" min="1" step="1" x-model.number="item.quantity" class="w-11 text-center font-mono font-bold bg-slate-50 dark:bg-slate-800 rounded py-0.5">
                                <button @click="changeQty(idx, 1)" class="w-6 h-6 rounded bg-slate-100 dark:bg-slate-800 font-black">+</button>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-[10px] font-bold text-slate-400">$</span>
                                <input type="number" step="0.01" min="0" x-model.number="item.price"
                                       class="w-20 px-2 py-1 text-right font-mono font-black bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg">
                            </div>
                            <span class="font-mono font-black text-emerald-600 text-right w-20" x-text="money(item.price * item.quantity)"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="space-y-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            <div class="p-3.5 rounded-2xl bg-slate-950 text-white flex justify-between items-center">
                <div>
                    <p class="text-[10px] uppercase font-black tracking-widest text-slate-400">Total Cotización</p>
                    <p class="text-[10px] text-orange-400 font-bold" x-text="`${cart.length} ítem(s) · Siempre en USD`"></p>
                </div>
                <span class="text-xl font-black font-mono text-emerald-400" x-text="`${money(cartTotal())} USD`"></span>
            </div>

            <div x-show="feedback" x-cloak class="p-2.5 rounded-xl text-xs font-bold"
                 :class="feedbackType === 'ok' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'"
                 x-text="feedback"></div>

            <button @click="openQuoteModal()" :disabled="!cart.length"
                    class="w-full py-3.5 bg-brand hover:bg-brand-muted text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-lg shadow-orange-600/20 disabled:opacity-40 transition">
                Cotizar en PDF (USD · Editar Precios & WhatsApp)
            </button>

            <a href="{{ route('quotations') }}"
               class="block w-full py-2.5 text-center bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-xl text-[11px] font-black uppercase tracking-wider transition">
                Abrir Ventana Completa Cotizaciones
            </a>
        </div>
    </div>

    <!-- Modal Fullscreen Cotización PDF Montaño -->
    <div x-show="quoteModal" x-cloak class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm z-50 flex items-center justify-center p-2 sm:p-4 overflow-y-auto">
        <div class="bg-white dark:bg-slate-900 rounded-3xl w-full max-w-6xl max-h-[94vh] flex flex-col border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            <div class="px-5 py-4 bg-slate-950 text-white flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 class="font-black uppercase text-sm tracking-wider text-orange-400">
                        Generar Cotización Oficial PDF · N° <span x-text="quote.quoteNumber"></span>
                    </h3>
                    <p class="text-[11px] text-slate-400">Documento siempre en Dólares Americanos ($ USD). El tipo de cambio interno jamás aparece en el PDF.</p>
                </div>
                <button @click="quoteModal = false" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-black uppercase">Cerrar ✕</button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Columna Izquierda: Datos & T.C. Interno -->
                <div class="lg:col-span-5 space-y-4 text-xs">
                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-3">
                        <h4 class="font-black uppercase text-[11px] text-brand">Datos del Cliente & Documento</h4>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">N° Cotización</label>
                                <input type="text" x-model="quote.quoteNumber" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border rounded-xl font-mono font-black">
                            </div>
                            <div>
                                <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">Validez</label>
                                <input type="text" x-model="quote.validityLabel" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border rounded-xl font-bold">
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">Cliente</label>
                            <input type="text" x-model="quote.customerName" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border rounded-xl font-bold">
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">Código Cliente</label>
                                <input type="text" x-model="quote.customerCode" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border rounded-xl font-mono">
                            </div>
                            <div>
                                <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">NIT / C.I.</label>
                                <input type="text" x-model="quote.customerNit" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border rounded-xl font-mono">
                            </div>
                            <div>
                                <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">Cel / WhatsApp</label>
                                <input type="text" x-model="quote.customerPhone" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border rounded-xl font-mono">
                            </div>
                            <div>
                                <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">Ciudad / Dir.</label>
                                <input type="text" x-model="quote.customerCity" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border rounded-xl">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">Modelo del Tractor</label>
                                <input type="text" x-model="quote.tractorModel" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border rounded-xl font-bold uppercase">
                            </div>
                            <div>
                                <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">Condiciones Venta</label>
                                <input type="text" x-model="quote.saleCondition" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border rounded-xl">
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">Observaciones</label>
                            <textarea rows="2" x-model="quote.observations" class="w-full px-3 py-2 bg-white dark:bg-slate-900 border rounded-xl"></textarea>
                        </div>
                    </div>

                    @if(auth()->user()->isAdmin())
                        <!-- Control Interno T.C. (SOLO ADMIN, NO SALE EN PDF) -->
                        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/25 border border-amber-300 dark:border-amber-800 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-black uppercase text-amber-800 dark:text-amber-300">T.C. Interno (Solo esta cotización)</span>
                                <span class="px-2 py-0.5 rounded bg-amber-200/70 dark:bg-amber-900 text-amber-900 dark:text-amber-200 text-[9px] font-black uppercase">No sale en PDF</span>
                            </div>
                            <p class="text-[11px] text-amber-800/80 dark:text-amber-200/80">
                                Ajusta los precios únicamente para esta cotización sin alterar el catálogo general.
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="r in [6.96, 7.50, 8.50, 9.50, 10.50, 11.00]" :key="r">
                                    <button type="button" @click="quote.exchangeRate = r"
                                            :class="Number(quote.exchangeRate) === r ? 'bg-amber-600 text-white' : 'bg-white dark:bg-slate-900 text-amber-900 dark:text-amber-200 border border-amber-300'"
                                            class="px-2.5 py-1 rounded-lg font-mono font-black text-[10px]" x-text="r.toFixed(2)"></button>
                                </template>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" step="0.01" min="0.01" x-model.number="quote.exchangeRate"
                                       class="px-3 py-2 bg-white dark:bg-slate-900 border border-amber-300 rounded-xl font-mono font-black">
                                <select x-model="quote.rateMode" class="px-2.5 py-2 bg-white dark:bg-slate-900 border border-amber-300 rounded-xl font-bold text-[11px]">
                                    <option value="proportional">Escalar (T.C. / 6.96)</option>
                                    <option value="inverse">Inverso (6.96 / T.C.)</option>
                                    <option value="direct">Multiplicar (× T.C.)</option>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="applyInternalRate()" class="py-2 bg-amber-600 hover:bg-amber-500 text-white rounded-xl font-black uppercase text-[10px]">
                                    Aplicar T.C. a ítems
                                </button>
                                <button type="button" @click="restoreBasePrices()" class="py-2 bg-white dark:bg-slate-900 border border-amber-300 text-amber-900 dark:text-amber-200 rounded-xl font-black uppercase text-[10px]">
                                    Restaurar Base
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Columna Derecha: Ítems editables & Totales & Botones PDF -->
                <div class="lg:col-span-7 space-y-4 text-xs">
                    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-700 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="font-black uppercase text-[11px]">Detalle de Ítems (Edita Precio $ directamente)</h4>
                            <div class="flex items-center gap-1.5">
                                <input type="number" step="0.01" min="0" x-model.number="targetTotalInput" placeholder="Nuevo Total $"
                                       class="w-28 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-800 border rounded-lg font-mono text-right font-bold">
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
                                        <th class="p-2.5 text-right">Total USD</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <template x-for="(it, i) in quote.items" :key="i">
                                        <tr>
                                            <td class="p-2 font-mono font-bold text-brand" x-text="it.code"></td>
                                            <td class="p-2 font-bold" x-text="it.description"></td>
                                            <td class="p-2 text-center">
                                                <input type="number" min="0.01" step="0.01" x-model.number="it.quantity"
                                                       class="w-16 px-1.5 py-1 text-center font-mono border rounded bg-slate-50 dark:bg-slate-800">
                                            </td>
                                            <td class="p-2 text-right">
                                                <input type="number" min="0" step="0.01" x-model.number="it.unitPrice"
                                                       class="w-24 px-2 py-1 text-right font-mono font-black border rounded bg-slate-50 dark:bg-slate-800">
                                            </td>
                                            <td class="p-2 text-right font-mono font-black text-emerald-600" x-text="money(it.quantity * it.unitPrice)"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                            <div>
                                <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">Descuento ($)</label>
                                <input type="number" step="0.01" min="0" x-model.number="quote.discount" class="w-full px-3 py-2 border rounded-xl font-mono font-bold">
                            </div>
                            <div>
                                <label class="block font-bold text-[10px] uppercase text-slate-400 mb-1">Pagado / Anticipo ($)</label>
                                <input type="number" step="0.01" min="0" x-model.number="quote.paidAmount" class="w-full px-3 py-2 border rounded-xl font-mono font-bold">
                            </div>
                            <div class="p-3 rounded-xl bg-slate-950 text-white flex flex-col justify-center text-right">
                                <span class="text-[9px] uppercase font-black text-slate-400">TOTAL USD (Saldo: <span x-text="money(quoteBalance())"></span>)</span>
                                <span class="text-lg font-black font-mono text-emerald-400" x-text="`${money(quoteTotal())} USD`"></span>
                            </div>
                        </div>
                        <p class="text-[11px] font-bold text-slate-500 uppercase" x-text="`SON: ${window.MontanoPdf.numeroALetrasDolares(quoteTotal())}`"></p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <button type="button" @click="saveAndDownloadPdf()" :disabled="savingQuote"
                                class="py-3 bg-brand hover:bg-brand-muted text-white rounded-xl font-black uppercase tracking-wider shadow">
                            Guardar & Descargar PDF
                        </button>
                        <button type="button" @click="previewPdfTab()"
                                class="py-3 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-black uppercase tracking-wider">
                            Abrir / Imprimir PDF
                        </button>
                        <button type="button" @click="sendWhatsAppPdf()"
                                class="py-3 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-black uppercase tracking-wider">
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
            <div class="p-4 border-b flex justify-between items-center">
                <h3 class="font-black uppercase text-sm">Cotizaciones Guardadas (USD)</h3>
                <button @click="savedModal = false" class="font-bold">✕</button>
            </div>
            <div class="p-4 overflow-y-auto divide-y text-xs">
                <template x-for="q in savedQuotes" :key="q.id">
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-black">N° <span class="font-mono text-brand" x-text="q.quote_number"></span> · <span x-text="q.customer_name"></span></p>
                            <p class="text-[11px] text-slate-400" x-text="`${q.details?.length || 0} ítem(s) · ${new Date(q.created_at).toLocaleString()}`"></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-black text-emerald-600" x-text="`${money(q.total)} USD`"></span>
                            <button @click="downloadSavedQuote(q)" class="px-3 py-1.5 bg-slate-900 text-white rounded-lg font-black uppercase text-[10px]">PDF</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        <!-- Modal Arqueo Caja (Solo Admin / Admin2) -->
        <div x-show="cashModal" x-cloak class="fixed inset-0 bg-slate-950/60 z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-md p-6 space-y-4">
                <div class="flex justify-between items-center">
                    <h3 class="font-black uppercase text-sm">Arqueo de Caja (USD)</h3>
                    <button @click="cashModal = false">✕</button>
                </div>
                <template x-if="!cashSession">
                    <div class="space-y-3 text-xs">
                        <label class="block font-bold">Monto Inicial Apertura ($ USD)</label>
                        <input type="number" step="0.01" x-model.number="openAmt" class="w-full px-3 py-2 border rounded-lg font-mono">
                        <button @click="openCash()" class="w-full py-2.5 bg-emerald-600 text-white rounded-lg font-black uppercase">Abrir Caja USD</button>
                    </div>
                </template>
                <template x-if="cashSession">
                    <div class="space-y-3 text-xs">
                        <div class="p-3 bg-slate-50 dark:bg-slate-800 rounded-xl space-y-1">
                            <p>Apertura: <strong x-text="money(cashSession.opening_amount)"></strong></p>
                            <p>Movimientos / Ingresos: <strong x-text="money(cashSession.extra_income)"></strong></p>
                            <p>Esperado en Caja: <strong class="text-emerald-600" x-text="money(cashSession.expected_amount)"></strong></p>
                        </div>
                        <label class="block font-bold">Monto Real al Cierre ($ USD)</label>
                        <input type="number" step="0.01" x-model.number="closeAmt" class="w-full px-3 py-2 border rounded-lg font-mono">
                        <button @click="closeCash()" class="w-full py-2.5 bg-rose-600 text-white rounded-lg font-black uppercase">Cerrar Turno de Caja</button>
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
            rateMode: 'proportional',
            discount: 0,
            paidAmount: 0,
            items: [],
        },
        async load() {
            window.MontanoPdf.preloadAssets();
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
        visibleProducts() {
            return this.filteredProducts().slice(0, 60);
        },
        addToCart(p) {
            const existing = this.cart.find(i => i.id === p.id);
            if (existing) {
                existing.quantity++;
            } else {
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
                exchangeRate: window.EXCHANGE_RATE || 6.96,
                rateMode: 'proportional',
                discount: 0,
                paidAmount: 0,
                items: this.cart.map(c => ({
                    id: c.id,
                    code: c.barcode,
                    description: c.name,
                    quantity: Number(c.quantity || 1),
                    unitPrice: Number(c.price || 0),
                    basePrice: Number(c.basePrice ?? c.price ?? 0),
                })),
            };
            this.targetTotalInput = '';
            this.quoteModal = true;
        },
        applyInternalRate() {
            if (!window.IS_ADMIN) return;
            const rate = Number(this.quote.exchangeRate || 6.96);
            this.quote.items = this.quote.items.map(it => ({
                ...it,
                unitPrice: window.MontanoPdf.computeRateAdjustedPrice(it.basePrice, rate, this.quote.rateMode, 6.96),
            }));
        },
        restoreBasePrices() {
            this.quote.exchangeRate = 6.96;
            this.quote.items = this.quote.items.map(it => ({
                ...it,
                unitPrice: Number(it.basePrice || 0),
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
                    exchange_rate: window.IS_ADMIN ? Number(this.quote.exchangeRate || 6.96) : 6.96,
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
                this.feedback = `Cotización N° ${qNum} guardada y PDF descargado.`;
                this.quoteModal = false;
                this.cart = [];
            } catch (e) {
                this.feedbackType = 'err';
                this.feedback = e.message;
            } finally {
                this.savingQuote = false;
            }
        },
        async previewPdfTab() {
            await window.MontanoPdf.openPdf(this.buildPdfPayload());
        },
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
            });
        },
        async openCash() {
            await window.apiFetch('/api/cash/open', { method: 'POST', body: JSON.stringify({ opening_amount: this.openAmt }) });
            this.cashModal = false;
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

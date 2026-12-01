@extends('layouts.app')
@section('title', 'Cotizaciones PDF · MONTAÑO TRACTOR')

@section('content')
<div x-data="quotationsPage()" x-init="load()" class="space-y-5">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Cotizaciones Oficiales PDF
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Catálogo en USD ($) <span aria-hidden="true">·</span> Proformas emitidas en Bolivianos (Bs) desde N° 11505
                <span aria-hidden="true">·</span> Tipo de cambio interno oculto en PDF
            </p>
        </div>
        <div class="inline-flex p-1 bg-slate-200/70 dark:bg-slate-800 rounded-xl text-xs font-semibold">
            <button type="button" @click="tab = 'new'"
                    :class="tab === 'new' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                    class="px-4 py-2 rounded-lg transition whitespace-nowrap">
                Nueva cotización
            </button>
            <button type="button" @click="tab = 'saved'"
                    :class="tab === 'saved' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                    class="px-4 py-2 rounded-lg transition whitespace-nowrap">
                Historial (<span class="font-mono tabular-nums" x-text="savedQuotes.length"></span>)
            </button>
        </div>
    </div>

    <div x-show="banner" x-cloak class="p-3.5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 rounded-xl text-xs font-semibold flex items-center justify-between">
        <span x-text="banner"></span>
        <button type="button" @click="banner = ''" class="text-xs font-bold opacity-70 hover:opacity-100">Cerrar</button>
    </div>

    <!-- TAB: NUEVA COTIZACIÓN -->
    <div x-show="tab === 'new'" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Columna Izquierda: Formulario + T.C. + Buscador + Ítems -->
        <div class="xl:col-span-6 space-y-4 text-xs">
            <!-- Datos Cliente y Documento -->
            <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-sm text-slate-900 dark:text-white">Datos del cliente y documento</h2>
                    <span class="font-mono font-bold text-brand tabular-nums">N° <span x-text="form.quoteNumber"></span></span>
                </div>

                <select x-model="selectedCustomerId" @change="applyCustomer()"
                        class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-medium">
                    <option value="">-- Seleccionar cliente guardado o llenar manual --</option>
                    <template x-for="c in customers" :key="c.id">
                        <option :value="c.id" x-text="`${c.name}${c.phone ? ' (' + c.phone + ')' : ''}`"></option>
                    </template>
                </select>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">N° Cotización</label>
                        <input type="text" x-model="form.quoteNumber" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Tiempo de validez</label>
                        <input type="text" x-model="form.validityLabel" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Cliente / Razón Social</label>
                    <input type="text" x-model="form.customerName" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Código</label>
                        <input type="text" x-model="form.customerCode" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">NIT / C.I.</label>
                        <input type="text" x-model="form.customerNit" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Cel / WhatsApp</label>
                        <input type="text" x-model="form.customerPhone" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Ciudad / Dir.</label>
                        <input type="text" x-model="form.customerCity" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Modelo tractor</label>
                        <input type="text" x-model="form.tractorModel" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold uppercase">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Condición venta</label>
                        <input type="text" x-model="form.saleCondition" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Observaciones (Obs:)</label>
                    <input type="text" x-model="form.observations" placeholder="Ej. ENTREGA INMEDIATA / PROFORMA OVERHAUL"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                </div>
            </div>

            @if(auth()->user()->isAdmin())
                <!-- T.C. Interno (Solo Admin / Admin2, nunca sale en PDF) -->
                <div class="p-4 rounded-2xl bg-amber-50/80 dark:bg-amber-950/25 border border-amber-300 dark:border-amber-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-amber-900 dark:text-amber-300">Tipo de cambio interno (USD → Bs)</span>
                        <span class="text-[11px] font-semibold text-amber-700 dark:text-amber-400">No sale en PDF</span>
                    </div>
                    <p class="text-[11px] text-amber-800/80 dark:text-amber-200/80">
                        Multiplica cada precio base en USD por el T.C. que elijas únicamente para esta cotización (no altera el catálogo).
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="r in [6.96, 7.50, 8.50, 9.50, 10.50, 11.00]" :key="r">
                            <button type="button" @click="form.exchangeRate = r; applyInternalRate()"
                                    :class="Number(form.exchangeRate) === r ? 'bg-amber-600 text-white' : 'bg-white dark:bg-slate-900 text-amber-900 dark:text-amber-200 border border-amber-300'"
                                    class="px-2.5 py-1 rounded-lg font-mono font-bold tabular-nums text-[11px]" x-text="r.toFixed(2)"></button>
                        </template>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" step="0.01" min="0.01" x-model.number="form.exchangeRate" @input="applyInternalRate()"
                               class="px-3 py-2 bg-white dark:bg-slate-900 border border-amber-300 rounded-xl font-mono font-bold tabular-nums">
                        <button type="button" @click="restoreBasePrices()"
                                class="py-2 bg-white dark:bg-slate-900 border border-amber-300 text-amber-900 dark:text-amber-200 rounded-xl font-bold text-[11px]">
                            Restaurar T.C. base
                        </button>
                    </div>
                </div>
            @endif

            <!-- Agregar Repuestos -->
            <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-2.5">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 dark:text-white">Agregar repuestos (Lista USD)</h3>
                    <span class="text-[11px] text-slate-400 tabular-nums" x-text="`${products.length.toLocaleString()} disponibles`"></span>
                </div>
                <input type="text" x-model="prodSearch" placeholder="Buscar por código, OEM, nombre o marca..."
                       class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-medium">
                <div class="max-h-52 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 border border-slate-100 dark:border-slate-800 rounded-xl">
                    <template x-for="p in matchingProducts()" :key="p.id">
                        <button type="button" @click="addProduct(p)"
                                class="w-full py-2 px-3 flex items-center justify-between gap-2 text-left hover:bg-slate-50 dark:hover:bg-slate-800/60 transition">
                            <div class="min-w-0">
                                <p class="font-semibold truncate text-slate-900 dark:text-white">
                                    <span class="font-mono text-brand" x-text="p.barcode"></span> · <span x-text="p.name"></span>
                                </p>
                                <p class="text-[11px] text-slate-400" x-text="`${p.brand} · Stock: ${p.stock}`"></p>
                            </div>
                            <span class="font-mono font-bold tabular-nums text-emerald-600 shrink-0" x-text="`${money(p.price)} USD`"></span>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Ítems Seleccionados + Totales -->
            <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-bold text-slate-900 dark:text-white">Detalle cotizado (Precios en Bs)</h3>
                    <div class="flex items-center gap-1.5">
                        <input type="number" step="0.01" min="0" x-model.number="targetTotal" placeholder="Nuevo total Bs"
                               class="w-32 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg font-mono text-right font-bold tabular-nums">
                        <button type="button" @click="scaleTotal()" class="px-3 py-1.5 bg-slate-900 text-white rounded-lg font-bold text-[11px]">
                            Modificar total (Bs)
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-[11px] font-bold text-slate-500">
                            <tr>
                                <th class="p-2.5">Cód.</th>
                                <th class="p-2.5">Descripción</th>
                                <th class="p-2.5 text-center">Cant.</th>
                                <th class="p-2.5 text-right">Precio (Bs)</th>
                                <th class="p-2.5 text-right">Subtotal Bs</th>
                                <th class="p-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <template x-if="!form.items.length">
                                <tr><td colspan="6" class="p-8 text-center text-slate-400">Agrega repuestos desde el buscador superior.</td></tr>
                            </template>
                            <template x-for="(it, idx) in form.items" :key="idx">
                                <tr>
                                    <td class="p-2 font-mono font-bold text-brand" x-text="it.code"></td>
                                    <td class="p-2">
                                        <p class="font-semibold text-slate-900 dark:text-white" x-text="it.description"></p>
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
                                    <td class="p-2 text-right">
                                        <button type="button" @click="form.items.splice(idx, 1)" class="text-slate-400 hover:text-rose-600 font-bold">Quitar</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Descuento (Bs)</label>
                        <input type="number" step="0.01" min="0" x-model.number="form.discount"
                               class="w-full px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold tabular-nums bg-white dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Pagado / Adelanto (Bs)</label>
                        <input type="number" step="0.01" min="0" x-model.number="form.paidAmount"
                               class="w-full px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold tabular-nums bg-white dark:bg-slate-900">
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950 text-white text-right">
                        <p class="text-[11px] text-slate-400">TOTAL Bs</p>
                        <p class="text-lg font-extrabold font-mono tabular-nums text-emerald-400" x-text="moneyBs(totalBob())"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <button type="button" @click="saveAndDownload()" :disabled="!form.items.length || saving"
                            class="py-3 bg-brand hover:bg-brand-muted text-white rounded-xl font-bold disabled:opacity-40 transition">
                        Guardar y descargar PDF
                    </button>
                    <button type="button" @click="openPdf()" :disabled="!form.items.length"
                            class="py-3 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-bold disabled:opacity-40 transition">
                        Abrir / Imprimir PDF
                    </button>
                    <button type="button" @click="shareWa()" :disabled="!form.items.length"
                            class="py-3 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold disabled:opacity-40 transition">
                        Enviar PDF WhatsApp
                    </button>
                </div>
            </div>
        </div>

        <!-- Columna Derecha: Vista Previa Hoja Oficial Montaño Tractor (Bs, sin T.C.) -->
        <div class="xl:col-span-6 space-y-3">
            <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 flex items-center justify-between text-xs">
                <div>
                    <p class="font-bold text-slate-900 dark:text-white">Vista previa formato oficial PDF</p>
                    <p class="text-[11px] text-slate-400">Hoja carta · Bolivianos (Bs) · Sin tipo de cambio visible</p>
                </div>
                <span class="font-mono font-bold text-brand tabular-nums">N° <span x-text="form.quoteNumber"></span></span>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-300 bg-white shadow-sm">
                <div class="min-w-[560px] bg-white text-slate-900 p-6 sm:p-7 text-[11px] leading-snug">
                    <!-- Header -->
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div class="flex-1 text-center pt-2">
                            <h2 class="text-3xl font-extrabold tracking-tight text-black">COTIZACIÓN</h2>
                        </div>
                        <div class="border border-slate-700 rounded-lg px-4 py-3 text-center shrink-0">
                            <p class="font-bold text-xs text-black font-mono">
                                N° COTIZACIÓN : <span x-text="form.quoteNumber"></span>
                            </p>
                        </div>
                    </div>

                    <!-- Customer Box + Logo -->
                    <div class="grid grid-cols-12 gap-4 items-center mb-4">
                        <div class="col-span-9 border border-slate-700 rounded-lg p-3 grid grid-cols-2 gap-x-4 gap-y-1 text-[10px]">
                            <div class="space-y-1">
                                <p><span class="font-bold">Cliente:</span> <span x-text="(form.customerName || 'CLIENTE GENERAL').toUpperCase()"></span></p>
                                <p><span class="font-bold">Código Cliente:</span> <span x-text="form.customerCode || 'S/N'"></span></p>
                                <p><span class="font-bold">NIT/C.I. R.S.:</span> <span x-text="form.customerNit || 'S/N'"></span></p>
                                <p><span class="font-bold">Cel-Tel:</span> <span x-text="form.customerPhone || 'S/N'"></span></p>
                            </div>
                            <div class="space-y-1">
                                <p><span class="font-bold">Fecha:</span> <span x-text="new Date().toLocaleDateString('es-BO')"></span></p>
                                <p><span class="font-bold">Dirección / Ciudad:</span> <span x-text="(form.customerCity || 'SANTA CRUZ / BOLIVIA').toUpperCase()"></span></p>
                                <p><span class="font-bold">Correo:</span> <span x-text="form.customerEmail || 'S/N'"></span></p>
                                <p><span class="font-bold">Vendedor:</span> <span>{{ auth()->user()->full_name }}</span></p>
                            </div>
                        </div>
                        <div class="col-span-3 flex items-center justify-center">
                            <img src="{{ asset('assets/montano_logo.png') }}" alt="Montaño Tractor" class="w-24 h-auto object-contain">
                        </div>
                    </div>

                    <!-- Salutation -->
                    <div class="border border-slate-700 rounded-md px-3 py-1.5 mb-3 text-[10px]">
                        <p class="font-bold">De nuestras consideraciones:</p>
                        <p>A continuación presentamos nuestra oferta para la provisión de los siguientes repuestos:</p>
                    </div>

                    <!-- Detail Table -->
                    <div class="border border-slate-800 overflow-hidden mb-3">
                        <div class="bg-[#4b4b4b] text-white font-bold text-center py-1 text-[10px] tracking-wide">
                            DETALLE DE COTIZACIÓN
                        </div>
                        <table class="w-full border-collapse text-[10px]">
                            <thead>
                                <tr class="bg-[#cdcdcd] font-bold text-black">
                                    <th class="border border-slate-700 py-1 px-1.5 text-center w-10">ITEM</th>
                                    <th class="border border-slate-700 py-1 px-1.5 text-center w-16">CÓDIGO</th>
                                    <th class="border border-slate-700 py-1 px-1.5 text-center w-16">CANTIDAD</th>
                                    <th class="border border-slate-700 py-1 px-2 text-center">DESCRIPCIÓN</th>
                                    <th class="border border-slate-700 py-1 px-1.5 text-right w-20">PRECIO (Bs)</th>
                                    <th class="border border-slate-700 py-1 px-1.5 text-right w-20">TOTAL Bs</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(r, i) in previewRows()" :key="i">
                                    <tr class="h-6">
                                        <td class="border border-slate-700 px-1.5 text-center" x-text="i + 1"></td>
                                        <td class="border border-slate-700 px-1.5 text-center font-mono" x-text="r.description ? r.code : ''"></td>
                                        <td class="border border-slate-700 px-1.5 text-center tabular-nums" x-text="r.description ? r.quantity : ''"></td>
                                        <td class="border border-slate-700 px-2 text-left uppercase" x-text="r.description || ''"></td>
                                        <td class="border border-slate-700 px-1.5 text-right font-mono tabular-nums" x-text="r.description ? Number(r.unitPrice || 0).toFixed(2) : ''"></td>
                                        <td class="border border-slate-700 px-1.5 text-right font-mono font-bold tabular-nums" x-text="r.description ? (Number(r.quantity) * Number(r.unitPrice)).toFixed(2) : ''"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <!-- Lower Split -->
                    <div class="grid grid-cols-12 gap-4 items-start">
                        <div class="col-span-7 space-y-2.5 text-[9.5px]">
                            <p>Obs: <span x-text="form.observations || 'SIN OBSERVACIONES'"></span></p>
                            <p class="font-bold uppercase pt-2" x-text="`SON: ${window.MontanoPdf.numeroALetrasBolivianos(totalBob())}`"></p>
                            <div class="border-b border-slate-700 pb-0.5 w-60">
                                <p class="font-bold">MODELO DEL TRACTOR</p>
                                <p class="uppercase" x-text="form.tractorModel || 'REPUESTOS'"></p>
                            </div>
                            <div class="border-b border-slate-700 pb-0.5 w-60">
                                <p class="font-bold">CONDICIONES DE VENTA (STOCK O PEDIDO)</p>
                                <p x-text="form.saleCondition || 'Stock'"></p>
                            </div>
                            <div class="border-b border-red-700 pb-0.5 w-60 text-red-700">
                                <p class="font-bold">TIEMPO DE VALIDEZ</p>
                                <p x-text="form.validityLabel || '7 días'"></p>
                            </div>
                            <p class="font-bold text-[8.5px] pt-1">*PRECIOS SUJETOS A CAMBIO SIN PREVIO AVISO*</p>
                        </div>

                        <div class="col-span-5 space-y-4">
                            <div class="border border-slate-700 text-[10px]">
                                <div class="flex justify-between px-2.5 py-1 bg-[#e8e8e8] border-b border-slate-700 font-bold">
                                    <span>SUBTOTAL Bs</span>
                                    <span class="font-mono tabular-nums" x-text="subtotalBob().toFixed(2)"></span>
                                </div>
                                <div class="flex justify-between px-2.5 py-1 bg-[#e0e0e0] border-b border-slate-700 font-bold">
                                    <span>DESCUENTO Bs</span>
                                    <span class="font-mono tabular-nums" x-text="Number(form.discount || 0).toFixed(2)"></span>
                                </div>
                                <div class="flex justify-between px-2.5 py-1 bg-[#cccccc] border-b border-slate-700 font-bold">
                                    <span>TOTAL Bs</span>
                                    <span class="font-mono tabular-nums" x-text="totalBob().toFixed(2)"></span>
                                </div>
                                <div class="flex justify-between px-2.5 py-1 bg-[#fcf0cc] border-b border-slate-700 font-bold">
                                    <span>PAGADO Bs</span>
                                    <span class="font-mono tabular-nums" x-text="Number(form.paidAmount || 0).toFixed(2)"></span>
                                </div>
                                <div class="flex justify-between px-2.5 py-1 bg-[#cfecf4] font-bold">
                                    <span>SALDO Bs</span>
                                    <span class="font-mono tabular-nums" x-text="balanceBob().toFixed(2)"></span>
                                </div>
                            </div>

                            <div class="text-center space-y-1 text-[8.5px] text-slate-800 pt-2">
                                <img src="{{ asset('assets/fiatagri_logo.png') }}" alt="FIATAGRI" class="w-20 h-auto object-contain mx-auto mb-1.5">
                                <p class="uppercase font-medium" x-text="window.APP_SETTINGS.address || 'AV. BLANCO GALINDO - KM6 URBANIZACIÓN SAUSALITO'"></p>
                                <p class="font-medium" x-text="window.APP_SETTINGS.phone || '70748998 - 71438265'"></p>
                                <p class="font-medium" x-text="window.APP_SETTINGS.company_website || 'www.montanotractor.com'"></p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 pt-2">
                        <img src="{{ asset('assets/brands_strip.png') }}" alt="Marcas de Tractores" class="w-full h-auto object-contain">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB: HISTORIAL GUARDADAS -->
    <div x-show="tab === 'saved'" x-cloak class="space-y-4">
        <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <input type="text" x-model="historySearch" placeholder="Buscar por N° cotización, cliente o modelo de tractor..."
                   class="flex-1 min-w-[240px] px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-medium">
            <span class="text-xs text-slate-500 tabular-nums" x-text="`${filteredSaved().length} proformas registradas`"></span>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/70 text-[11px] font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">N° Cotización</th>
                        <th class="px-4 py-3">Cliente</th>
                        <th class="px-4 py-3">Vendedor</th>
                        <th class="px-4 py-3">Tractor</th>
                        <th class="px-4 py-3 text-center">Ítems</th>
                        <th class="px-4 py-3 text-right">Total Bs</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-if="filteredSaved().length === 0">
                        <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">No hay cotizaciones guardadas que coincidan con tu búsqueda.</td></tr>
                    </template>
                    <template x-for="q in filteredSaved()" :key="q.id">
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="px-4 py-3 font-mono font-bold text-brand tabular-nums" x-text="`N° ${q.quote_number}`"></td>
                            <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white" x-text="q.customer_name"></td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300" x-text="q.seller_name"></td>
                            <td class="px-4 py-3 font-medium uppercase text-[11px]" x-text="q.tractor_model"></td>
                            <td class="px-4 py-3 text-center font-mono tabular-nums" x-text="q.details?.length || 0"></td>
                            <td class="px-4 py-3 text-right font-mono font-bold tabular-nums text-emerald-600"
                                x-text="moneyBs(Number(q.total) * (q.currency_mode === 'USD' ? (q.exchange_rate || 6.96) : 1))"></td>
                            <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" @click="loadIntoEditor(q)" class="px-2.5 py-1.5 bg-slate-100 dark:bg-slate-800 hover:text-brand rounded-lg font-semibold text-[11px]">Cargar</button>
                                <button type="button" @click="downloadSaved(q)" class="px-2.5 py-1.5 bg-slate-900 text-white rounded-lg font-bold text-[11px]">PDF</button>
                                <button type="button" @click="waSaved(q)" class="px-2.5 py-1.5 bg-emerald-600 text-white rounded-lg font-bold text-[11px]">WhatsApp</button>
                                @if(auth()->user()->isAdmin())
                                    <button type="button" @click="deleteTarget = q" class="px-2 py-1.5 text-rose-600 hover:underline font-semibold text-[11px]">Eliminar</button>
                                @endif
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        <!-- Confirmar Eliminar Cotización -->
        <div x-show="deleteTarget" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-md border border-slate-200 dark:border-slate-800 p-6 space-y-4 text-xs">
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">Eliminar cotización</h3>
                <p class="text-slate-500">¿Confirmas eliminar la cotización <strong class="font-mono text-brand" x-text="`N° ${deleteTarget?.quote_number}`"></strong>?</p>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="deleteTarget = null" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                    <button type="button" @click="confirmDelete()" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold">Eliminar</button>
                </div>
            </div>
        </div>
    @endif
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
        historySearch: '',
        targetTotal: '',
        saving: false,
        banner: '',
        deleteTarget: null,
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
        filteredSaved() {
            const q = this.historySearch.trim().toLowerCase();
            if (!q) return this.savedQuotes;
            return this.savedQuotes.filter(item =>
                [item.quote_number, item.customer_name, item.tractor_model, item.seller_name].some(v => String(v || '').toLowerCase().includes(q))
            );
        },
        previewRows() {
            const rows = this.form.items.map(it => ({ ...it }));
            while (rows.length < 5) rows.push({ code: '', quantity: '', description: '', unitPrice: 0 });
            return rows;
        },
        applyCustomer() {
            const c = this.customers.find(x => String(x.id) === String(this.selectedCustomerId));
            if (!c) return;
            this.form.customerName = c.name;
            this.form.customerCode = `CLI-${String(c.id).padStart(3, '0')}`;
            this.form.customerNit = c.ci_nit || c.ci_extra || 'S/N';
            this.form.customerPhone = c.phone || 'S/N';
            this.form.customerCity = c.address || 'SANTA CRUZ / BOLIVIA';
            this.form.customerEmail = c.email || 'S/N';
        },
        addProduct(p) {
            const rate = Number(this.form.exchangeRate || window.EXCHANGE_RATE || 6.96) || 6.96;
            const baseUsd = Number(p.price || 0);
            const existing = this.form.items.find(i => i.id === p.id);
            if (existing) existing.quantity++;
            else {
                this.form.items.push({
                    id: p.id,
                    code: p.barcode || 'S/C',
                    description: p.name,
                    quantity: 1,
                    basePrice: baseUsd,
                    unitPrice: window.MontanoPdf.computeRateAdjustedPrice(baseUsd, rate, 'direct', 6.96),
                });
            }
        },
        applyInternalRate() {
            if (!window.IS_ADMIN) return;
            const rate = Number(this.form.exchangeRate || 6.96);
            if (!Number.isFinite(rate) || rate <= 0) return;
            this.form.items = this.form.items.map(it => ({
                ...it,
                unitPrice: window.MontanoPdf.computeRateAdjustedPrice(it.basePrice, rate, 'direct', 6.96),
            }));
        },
        restoreBasePrices() {
            const baseRate = Number(window.EXCHANGE_RATE || 6.96) || 6.96;
            this.form.exchangeRate = baseRate;
            this.form.items = this.form.items.map(it => ({
                ...it,
                unitPrice: window.MontanoPdf.computeRateAdjustedPrice(it.basePrice, baseRate, 'direct', baseRate),
            }));
        },
        scaleTotal() {
            const target = Number(this.targetTotal);
            const sub = this.subtotalBob();
            if (!Number.isFinite(target) || target < 0 || sub <= 0) return;
            const ratio = (target + Number(this.form.discount || 0)) / sub;
            this.form.items = this.form.items.map(it => ({ ...it, unitPrice: Math.max(0, Number((it.unitPrice * ratio).toFixed(2))) }));
        },
        subtotalBob() {
            return this.form.items.reduce((s, it) => s + Number(it.quantity || 0) * Number(it.unitPrice || 0), 0);
        },
        totalBob() {
            return Math.max(0, this.subtotalBob() - Number(this.form.discount || 0));
        },
        balanceBob() {
            return Math.max(0, this.totalBob() - Number(this.form.paidAmount || 0));
        },
        payloadFromForm() {
            const total = this.totalBob();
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
                subtotal: this.subtotalBob(),
                discount: Number(this.form.discount || 0),
                total,
                paidAmount: Number(this.form.paidAmount || 0),
                balanceAmount: this.balanceBob(),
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
                    exchange_rate: window.IS_ADMIN ? Number(this.form.exchangeRate || 6.96) : (window.EXCHANGE_RATE || 6.96),
                    currency_mode: 'BOB',
                    subtotal: this.subtotalBob(),
                    discount_amount: Number(this.form.discount || 0),
                    paid_amount: Number(this.form.paidAmount || 0),
                    total: this.totalBob(),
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
                this.banner = `Cotización N° ${qNum} guardada en Bs y PDF descargado.`;
                this.form.items = [];
                this.form.quoteNumber = this.nextNumber(this.savedQuotes);
            } finally {
                this.saving = false;
            }
        },
        async openPdf() { await window.MontanoPdf.openPdf(this.payloadFromForm()); },
        async shareWa() {
            const qNum = await this.persist();
            this.form.quoteNumber = qNum;
            await window.MontanoPdf.shareWhatsApp(this.payloadFromForm(), this.form.customerPhone);
            this.banner = `Cotización N° ${qNum} lista para WhatsApp.`;
        },
        loadIntoEditor(q) {
            const rate = Number(q.exchange_rate || 6.96) || 6.96;
            const mult = q.currency_mode === 'USD' ? rate : 1;
            this.form.quoteNumber = this.nextNumber(this.savedQuotes);
            this.form.customerName = q.customer_name || 'CLIENTE GENERAL';
            this.form.customerCode = q.customer_code || 'S/N';
            this.form.customerNit = q.customer_nit || 'S/N';
            this.form.customerPhone = q.customer_phone || 'S/N';
            this.form.customerCity = q.customer_city || 'SANTA CRUZ / BOLIVIA';
            this.form.customerEmail = q.customer_email || 'S/N';
            this.form.tractorModel = q.tractor_model || 'REPUESTOS';
            this.form.saleCondition = q.sale_condition || 'Stock';
            this.form.validityLabel = q.validity_label || '7 días';
            this.form.observations = q.observations || '';
            this.form.exchangeRate = rate;
            this.form.discount = Number((Number(q.discount_amount || 0) * mult).toFixed(2));
            this.form.paidAmount = 0;
            this.form.items = (q.details || []).map(d => {
                const prod = this.products.find(p => p.id === d.product_id);
                const unitBs = Number((Number(d.unit_price || 0) * mult).toFixed(2));
                return {
                    id: d.product_id,
                    code: d.product_code || prod?.barcode || '-',
                    description: d.product_name || prod?.name || 'Repuesto',
                    quantity: Number(d.quantity || 1),
                    basePrice: prod ? Number(prod.price) : Number((unitBs / rate).toFixed(2)),
                    unitPrice: unitBs,
                };
            });
            this.tab = 'new';
            this.banner = `Proforma N° ${q.quote_number} cargada como plantilla para nueva cotización N° ${this.form.quoteNumber}.`;
        },
        payloadFromSaved(q) {
            const rate = Number(q.exchange_rate || 6.96) || 6.96;
            const mult = q.currency_mode === 'USD' ? rate : 1;
            const totalBob = Number((Number(q.total || 0) * mult).toFixed(2));
            const paidBob = Number((Number(q.paid_amount || 0) * mult).toFixed(2));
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
            };
        },
        async downloadSaved(q) { await window.MontanoPdf.download(this.payloadFromSaved(q)); },
        async waSaved(q) { await window.MontanoPdf.shareWhatsApp(this.payloadFromSaved(q), q.customer_phone); },
        async confirmDelete() {
            if (!this.deleteTarget) return;
            await window.apiFetch(`/api/quotations/${this.deleteTarget.id}`, { method: 'DELETE' });
            this.banner = `Cotización N° ${this.deleteTarget.quote_number} eliminada.`;
            this.deleteTarget = null;
            this.savedQuotes = await window.apiFetch('/api/quotations');
        }
    };
}
</script>
@endpush

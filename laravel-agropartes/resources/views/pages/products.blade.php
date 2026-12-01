@extends('layouts.app')
@section('title', 'Catálogo y Ubicaciones · MONTAÑO TRACTOR')

@section('content')
<div x-data="productsPage()" x-init="load()" class="space-y-5">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Catálogo de Repuestos y Ubicaciones
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                <span class="font-mono font-bold text-slate-700 dark:text-slate-200 tabular-nums" x-text="items.length.toLocaleString()"></span> repuestos activos
                <span aria-hidden="true">·</span> Precios en USD ($)
                <span aria-hidden="true">·</span> Estante / Fila / Casillero / Lado
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="exportExcel()"
                    class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
                Exportar Excel (.xlsx)
            </button>
            @if(auth()->user()->isAdmin())
                <button type="button" @click="migrateModal = true; importPreview = []; parsedImport = []"
                        class="px-4 py-2 bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
                    Migración masiva Excel
                </button>
                <button type="button" @click="openCreate()"
                        class="px-4 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
                    + Nuevo repuesto
                </button>
            @endif
        </div>
    </div>

    <div x-show="banner" x-cloak class="p-3.5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 rounded-xl text-xs font-semibold flex items-center justify-between">
        <span x-text="banner"></span>
        <button type="button" @click="banner = ''" class="text-xs font-bold opacity-70 hover:opacity-100">Cerrar</button>
    </div>

    <!-- Filtros -->
    <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <input type="text" x-model="filters.search" @input="page = 1"
               placeholder="Buscar por código, OEM, nombre, proveedor o ubicación..."
               class="lg:col-span-2 px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-medium focus:border-brand outline-none">
        <select x-model="filters.brand" @change="page = 1"
                class="px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-medium">
            <option value="">Todas las marcas</option>
            <template x-for="b in uniqueBrands()" :key="b"><option :value="b" x-text="b"></option></template>
        </select>
        <select x-model="filters.category" @change="page = 1"
                class="px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-medium">
            <option value="">Todas las categorías</option>
            <template x-for="c in uniqueCategories()" :key="c"><option :value="c" x-text="c"></option></template>
        </select>
        <select x-model="filters.shelf" @change="page = 1"
                class="px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-medium">
            <option value="">Todos los estantes</option>
            <template x-for="sh in uniqueShelves()" :key="sh"><option :value="sh" x-text="sh"></option></template>
        </select>
        <select x-model="filters.status" @change="page = 1"
                class="px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-medium">
            <option value="">Todo estado stock</option>
            <option value="normal">Normal</option>
            <option value="bajo">Stock bajo</option>
            <option value="sin_stock">Sin stock</option>
        </select>
    </div>

    <!-- Paginación -->
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
        <p class="text-slate-500 dark:text-slate-400">
            Mostrando <span class="font-bold text-slate-900 dark:text-white tabular-nums" x-text="paged().length"></span> de
            <span class="font-bold text-slate-900 dark:text-white tabular-nums" x-text="filtered().length.toLocaleString()"></span> resultados
        </p>
        <div class="flex items-center gap-2">
            <select x-model.number="perPage" @change="page = 1"
                    class="px-2.5 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg font-medium">
                <option value="50">50 por pág.</option>
                <option value="100">100 por pág.</option>
                <option value="200">200 por pág.</option>
            </select>
            <button type="button" @click="page = Math.max(1, page - 1)" :disabled="page <= 1"
                    class="px-3 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg font-bold disabled:opacity-40">
                Anterior
            </button>
            <span class="font-mono font-bold tabular-nums px-1" x-text="`${page} / ${totalPages()}`"></span>
            <button type="button" @click="page = Math.min(totalPages(), page + 1)" :disabled="page >= totalPages()"
                    class="px-3 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg font-bold disabled:opacity-40">
                Siguiente
            </button>
        </div>
    </div>

    <!-- Tabla Principal -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/70 text-[11px] font-bold text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Código / OEM</th>
                        <th class="px-4 py-3">Descripción</th>
                        <th class="px-4 py-3">Ubicación</th>
                        <th class="px-4 py-3">Marca / Cat.</th>
                        <th class="px-4 py-3">Proveedor</th>
                        <th class="px-4 py-3 text-right">Compra ($)</th>
                        <th class="px-4 py-3 text-right">Venta ($)</th>
                        <th class="px-4 py-3 text-center">Stock</th>
                        <th class="px-4 py-3 text-center">Estado</th>
                        @if(auth()->user()->isAdmin())<th class="px-4 py-3 text-right">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-if="loading">
                        <tr><td colspan="10" class="px-4 py-10 text-center text-slate-400">Cargando catálogo de repuestos...</td></tr>
                    </template>
                    <template x-if="!loading && paged().length === 0">
                        <tr><td colspan="10" class="px-4 py-10 text-center text-slate-400">No se encontraron repuestos con los filtros actuales.</td></tr>
                    </template>
                    <template x-for="p in paged()" :key="p.id">
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="px-4 py-2.5 align-top">
                                <span class="font-mono font-bold text-brand" x-text="p.barcode || 'S/C'"></span>
                                <p class="text-[11px] font-mono text-slate-400 max-w-[170px] truncate" :title="p.oem_codes" x-text="p.oem_codes"></p>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-slate-100 max-w-[260px]" x-text="p.name"></td>
                            <td class="px-4 py-2.5 font-mono text-[11px]">
                                <span class="text-slate-800 dark:text-amber-300 font-semibold" x-text="p.location_code || 'Sin asignar'"></span>
                            </td>
                            <td class="px-4 py-2.5">
                                <p class="font-semibold text-slate-700 dark:text-slate-200" x-text="p.brand"></p>
                                <p class="text-[11px] text-slate-400" x-text="p.category"></p>
                            </td>
                            <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300" x-text="p.supplier_name"></td>
                            <td class="px-4 py-2.5 text-right font-mono tabular-nums text-slate-500" x-text="money(p.cost_price)"></td>
                            <td class="px-4 py-2.5 text-right font-mono tabular-nums font-bold text-emerald-600 dark:text-emerald-400" x-text="`${money(p.price)} USD`"></td>
                            <td class="px-4 py-2.5 text-center font-mono tabular-nums font-bold" x-text="p.stock"></td>
                            <td class="px-4 py-2.5 text-center font-semibold">
                                <span x-show="p.stock_status === 'sin_stock'" class="text-rose-600 dark:text-rose-400">Sin stock</span>
                                <span x-show="p.stock_status === 'bajo'" class="text-amber-600 dark:text-amber-400">Bajo</span>
                                <span x-show="p.stock_status === 'normal'" class="text-emerald-600 dark:text-emerald-400">Normal</span>
                            </td>
                            @if(auth()->user()->isAdmin())
                                <td class="px-4 py-2.5 text-right whitespace-nowrap space-x-2">
                                    <button type="button" @click="openEdit(p)" class="text-slate-600 dark:text-slate-300 hover:text-brand font-semibold">Editar</button>
                                    <button type="button" @click="askRemove(p)" class="text-rose-600 hover:underline font-semibold">Baja</button>
                                </td>
                            @endif
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Crear / Editar -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-2xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h3 class="font-bold text-sm text-slate-900 dark:text-white" x-text="form.id ? 'Editar repuesto y ubicación' : 'Nuevo repuesto'"></h3>
                <button type="button" @click="modalOpen = false" class="text-xs font-semibold text-slate-400 hover:text-slate-700">Cerrar</button>
            </div>
            <form @submit.prevent="save()" class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs max-h-[82vh] overflow-y-auto">
                <div>
                    <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Código interno</label>
                    <input type="text" x-model="form.barcode" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Marca</label>
                    <input type="text" x-model="form.brand" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Nombre del repuesto</label>
                    <input type="text" x-model="form.name" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">OEM / Equivalencias</label>
                    <input type="text" x-model="form.oem_codes" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                </div>

                <!-- Ubicación 4 campos -->
                <div class="sm:col-span-2 p-4 rounded-xl bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800 space-y-2.5">
                    <p class="font-bold text-amber-800 dark:text-amber-300">Ubicación física en almacén (4 campos)</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-medium mb-1">Estante</label>
                            <input type="text" x-model="form.location_shelf" placeholder="Ej. E4" class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium mb-1">Fila</label>
                            <input type="text" x-model="form.location_row" placeholder="Ej. F3" class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium mb-1">Casillero</label>
                            <input type="text" x-model="form.location_bin" placeholder="Ej. C2" class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium mb-1">Lado</label>
                            <input type="text" x-model="form.location_side" placeholder="Ej. A / B" class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg font-mono">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Categoría</label>
                    <input type="text" x-model="form.category" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Proveedor</label>
                    <input type="text" x-model="form.supplier_name" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Precio compra ($ USD)</label>
                    <input type="number" step="0.01" min="0" x-model.number="form.cost_price" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono tabular-nums">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Precio venta ($ USD)</label>
                    <input type="number" step="0.01" min="0" x-model.number="form.price" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono tabular-nums">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Stock total</label>
                    <input type="number" min="0" x-model.number="form.stock" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono tabular-nums">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Stock mínimo (acepta 0)</label>
                    <input type="number" min="0" x-model.number="form.min_stock" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono tabular-nums">
                </div>
                <div class="sm:col-span-2 flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                    <button type="submit" class="px-5 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl font-bold">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Confirmar Baja -->
    <div x-show="deleteTarget" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-md border border-slate-200 dark:border-slate-800 p-6 space-y-4 text-xs">
            <h3 class="font-bold text-sm text-slate-900 dark:text-white">Desactivar repuesto</h3>
            <p class="text-slate-500">¿Confirmas dar de baja el código <strong class="font-mono text-slate-900 dark:text-white" x-text="deleteTarget?.barcode"></strong> (<span x-text="deleteTarget?.name"></span>)?</p>
            <div class="flex justify-end gap-2">
                <button type="button" @click="deleteTarget = null" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                <button type="button" @click="confirmRemove()" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold">Desactivar</button>
            </div>
        </div>
    </div>

    <!-- Modal Migración Masiva Excel/CSV -->
    <div x-show="migrateModal" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-2xl border border-slate-200 dark:border-slate-800 shadow-2xl p-6 space-y-4 text-xs">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">Migración masiva desde Excel / CSV</h3>
                <button type="button" @click="migrateModal = false" class="text-slate-400 hover:text-slate-700 font-semibold">Cerrar</button>
            </div>
            <p class="text-slate-500 leading-relaxed">
                Acepta archivos <code class="font-mono">.xlsx</code> o <code class="font-mono">.csv</code> con columnas como
                <strong class="text-slate-800 dark:text-slate-200">Codigo, Nombre/Descripcion, Estante, Fila, Casillero, Lado</strong> (o <strong class="text-slate-800 dark:text-slate-200">Ubicacion</strong> tipo <code class="font-mono">E7-F0-C1-B</code>), <strong class="text-slate-800 dark:text-slate-200">Precio USD, Stock/Cantidad, OEM</strong>.
            </p>
            <input type="file" accept=".xlsx,.xls,.csv" @change="handleExcelUpload($event)"
                   class="w-full p-3 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl font-medium">
            <label class="flex items-center gap-2 font-semibold">
                <input type="checkbox" x-model="onlyLocations">
                <span>Actualizar únicamente ubicaciones (Estante, Fila, Casillero, Lado)</span>
            </label>
            <div x-show="parsedImport.length" class="space-y-2">
                <p class="font-semibold text-slate-700 dark:text-slate-200">
                    Filas detectadas: <span class="font-mono font-bold text-brand tabular-nums" x-text="parsedImport.length.toLocaleString()"></span>
                </p>
                <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-x-auto max-h-44">
                    <table class="w-full text-left text-[11px]">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-slate-500">
                            <tr><th class="p-2">Código</th><th class="p-2">Descripción</th><th class="p-2">Ubicación</th><th class="p-2 text-right">Precio USD</th><th class="p-2 text-right">Stock</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <template x-for="(r, idx) in importPreview" :key="idx">
                                <tr>
                                    <td class="p-2 font-mono font-bold text-brand" x-text="r.barcode || '-'"></td>
                                    <td class="p-2 truncate max-w-[200px]" x-text="r.name || '-'"></td>
                                    <td class="p-2 font-mono" x-text="[r.location_shelf, r.location_row, r.location_bin, r.location_side].filter(Boolean).join('-') || '-'"></td>
                                    <td class="p-2 text-right font-mono tabular-nums" x-text="r.price !== undefined ? money(r.price) : '-'"></td>
                                    <td class="p-2 text-right font-mono tabular-nums" x-text="r.stock !== undefined ? r.stock : '-'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="migrateModal = false" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                <button type="button" @click="runMigration()" :disabled="!parsedImport.length || migrating"
                        class="px-5 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl font-bold disabled:opacity-40">
                    <span x-text="migrating ? 'Importando...' : 'Ejecutar migración'"></span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function productsPage() {
    return {
        loading: true,
        items: [],
        modalOpen: false,
        migrateModal: false,
        migrating: false,
        onlyLocations: false,
        parsedImport: [],
        importPreview: [],
        deleteTarget: null,
        banner: '',
        page: 1,
        perPage: 50,
        filters: { search: '', brand: '', category: '', shelf: '', status: '' },
        form: {},
        async load() {
            this.loading = true;
            try {
                this.items = await window.apiFetch('/api/products');
            } finally {
                this.loading = false;
            }
        },
        uniqueBrands() { return [...new Set(this.items.map(i => i.brand).filter(Boolean))].sort(); },
        uniqueCategories() { return [...new Set(this.items.map(i => i.category).filter(Boolean))].sort(); },
        uniqueShelves() { return [...new Set(this.items.map(i => i.location_shelf).filter(Boolean))].sort(); },
        filtered() {
            const q = this.filters.search.trim().toLowerCase();
            return this.items.filter(p => {
                const matchSearch = !q || [p.barcode, p.oem_codes, p.name, p.brand, p.supplier_name, p.location_code].some(v => (v || '').toLowerCase().includes(q));
                const matchBrand = !this.filters.brand || p.brand === this.filters.brand;
                const matchCat = !this.filters.category || p.category === this.filters.category;
                const matchSh = !this.filters.shelf || p.location_shelf === this.filters.shelf;
                const matchSt = !this.filters.status || p.stock_status === this.filters.status;
                return matchSearch && matchBrand && matchCat && matchSh && matchSt;
            });
        },
        totalPages() { return Math.max(1, Math.ceil(this.filtered().length / this.perPage)); },
        paged() {
            const start = (this.page - 1) * this.perPage;
            return this.filtered().slice(start, start + this.perPage);
        },
        openCreate() {
            this.form = { barcode: '', oem_codes: '', name: '', category: 'MOTOR', brand: 'GENERAL', unit_type: 'UNIDAD', supplier_name: 'GENERAL', location_shelf: '', location_row: '', location_bin: '', location_side: '', cost_price: 0, price: 0, stock: 0, min_stock: 0 };
            this.modalOpen = true;
        },
        openEdit(p) {
            this.form = { ...p };
            this.modalOpen = true;
        },
        async save() {
            const url = this.form.id ? `/api/products/${this.form.id}` : '/api/products';
            const method = this.form.id ? 'PUT' : 'POST';
            await window.apiFetch(url, { method, body: JSON.stringify(this.form) });
            this.modalOpen = false;
            this.banner = 'Repuesto guardado correctamente.';
            await this.load();
        },
        askRemove(p) { this.deleteTarget = p; },
        async confirmRemove() {
            if (!this.deleteTarget) return;
            await window.apiFetch(`/api/products/${this.deleteTarget.id}`, { method: 'DELETE' });
            this.banner = `Repuesto ${this.deleteTarget.barcode || this.deleteTarget.name} desactivado.`;
            this.deleteTarget = null;
            await this.load();
        },
        parseNum(val) {
            if (val === undefined || val === null || val === '') return undefined;
            const cleaned = String(val).replace(/USD|\$|Bs|,/gi, '').trim();
            const n = Number(cleaned);
            return Number.isFinite(n) ? n : undefined;
        },
        handleExcelUpload(ev) {
            const file = ev.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                const wb = XLSX.read(e.target.result, { type: 'array' });
                const ws = wb.Sheets[wb.SheetNames[0]];
                const rows = XLSX.utils.sheet_to_json(ws, { defval: '' });
                this.parsedImport = rows.map(r => {
                    const norm = {};
                    Object.keys(r).forEach(k => { norm[k.trim().toLowerCase()] = r[k]; });
                    let shelf = String(norm.estante || norm.location_shelf || '').trim();
                    let row = String(norm.fila || norm.location_row || '').trim();
                    let bin = String(norm.casillero || norm.location_bin || '').trim();
                    let side = String(norm.lado || norm.location_side || '').trim();
                    const combinedLoc = String(norm.ubicacion || norm['ubicación'] || '').trim();
                    if (!shelf && combinedLoc && combinedLoc.toUpperCase() !== 'LIBRE') {
                        const parts = combinedLoc.split('-').map(s => s.trim()).filter(Boolean);
                        shelf = parts[0] || '';
                        row = parts[1] || '';
                        bin = parts[2] || '';
                        side = parts[3] || '';
                    }
                    return {
                        barcode: String(norm.codigo || norm.barcode || norm.cod || norm['código'] || '').trim(),
                        name: String(norm.nombre || norm.name || norm.descripcion || norm['descripción'] || '').trim(),
                        oem_codes: String(norm.oem || norm.oem_codes || norm.equivalencias || '').trim(),
                        category: String(norm.categoria || norm['categoría'] || norm.category || '').trim(),
                        brand: String(norm.marca || norm.brand || norm.aplicacion || norm['aplicación'] || '').trim(),
                        supplier_name: String(norm.proveedor || norm.supplier_name || '').trim(),
                        location_shelf: shelf,
                        location_row: row,
                        location_bin: bin,
                        location_side: side,
                        price: this.parseNum(norm.precio ?? norm['precio usd'] ?? norm.price ?? norm.precio_venta_usd),
                        cost_price: this.parseNum(norm.costo ?? norm['costo usd'] ?? norm.cost_price),
                        stock: this.parseNum(norm.stock ?? norm.cantidad ?? norm.stock_total) !== undefined
                            ? Math.max(0, Math.round(this.parseNum(norm.stock ?? norm.cantidad ?? norm.stock_total)))
                            : undefined,
                    };
                }).filter(x => x.barcode || x.name);
                this.importPreview = this.parsedImport.slice(0, 5);
            };
            reader.readAsArrayBuffer(file);
        },
        async runMigration() {
            this.migrating = true;
            try {
                const res = await window.apiFetch('/api/products/bulk-migrate', {
                    method: 'POST',
                    body: JSON.stringify({ items: this.parsedImport, only_locations: this.onlyLocations })
                });
                this.migrateModal = false;
                this.parsedImport = [];
                this.importPreview = [];
                this.banner = `Migración completada: ${res.updated} actualizados, ${res.created} creados, ${res.skipped} omitidos.`;
                await this.load();
            } finally {
                this.migrating = false;
            }
        },
        exportExcel() {
            const rows = this.filtered().map(p => ({
                Codigo: p.barcode,
                OEM_Equivalencias: p.oem_codes,
                Nombre: p.name,
                Estante: p.location_shelf || '',
                Fila: p.location_row || '',
                Casillero: p.location_bin || '',
                Lado: p.location_side || '',
                Categoria: p.category,
                Marca: p.brand,
                Unidad: p.unit_type,
                Proveedor: p.supplier_name,
                Precio_Compra_USD: p.cost_price,
                Precio_Venta_USD: p.price,
                Stock_Total: p.stock,
                Stock_Minimo: p.min_stock,
                Estado_Stock: p.stock_status
            }));
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(rows), 'Repuestos_USD');
            XLSX.writeFile(wb, `Catalogo_Montano_USD_${new Date().toISOString().slice(0,10)}.xlsx`);
        }
    };
}
</script>
@endpush

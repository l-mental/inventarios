@extends('layouts.app')
@section('title', 'Catálogo 4,220 Repuestos & Ubicaciones · MONTAÑO TRACTOR')

@section('content')
<div x-data="productsPage()" x-init="load()" class="space-y-5">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black uppercase italic tracking-tight">Catálogo de Repuestos & Ubicaciones</h2>
            <p class="text-xs text-slate-500">
                <span x-text="`${items.length.toLocaleString()} repuestos activos`"></span> · Precios siempre en USD ($), ubicaciones de almacén (Estante/Fila/Casillero/Lado) y migración Excel.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button @click="exportExcel()" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-black uppercase">
                Exportar Excel (.xlsx)
            </button>
            @if(auth()->user()->isAdmin())
                <button @click="migrateModal = true" class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-black uppercase">
                    Migración Masiva Excel
                </button>
                <button @click="openCreate()" class="px-4 py-2.5 bg-brand hover:bg-brand-muted text-white rounded-xl text-xs font-black uppercase">
                    + Nuevo Repuesto
                </button>
            @endif
        </div>
    </div>

    <div x-show="banner" x-cloak class="p-3 bg-emerald-50 border border-emerald-300 text-emerald-700 rounded-xl text-xs font-bold" x-text="banner"></div>

    <!-- Filtros -->
    <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <input type="text" x-model="filters.search" @input="page = 1" placeholder="Buscar código, OEM, nombre o ubicación..."
               class="lg:col-span-2 px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-bold">
        <select x-model="filters.brand" @change="page = 1" class="px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-bold">
            <option value="">Todas las Marcas</option>
            <template x-for="b in uniqueBrands()" :key="b"><option :value="b" x-text="b"></option></template>
        </select>
        <select x-model="filters.category" @change="page = 1" class="px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-bold">
            <option value="">Todas las Categorías</option>
            <template x-for="c in uniqueCategories()" :key="c"><option :value="c" x-text="c"></option></template>
        </select>
        <select x-model="filters.shelf" @change="page = 1" class="px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-bold">
            <option value="">Todos los Estantes</option>
            <template x-for="sh in uniqueShelves()" :key="sh"><option :value="sh" x-text="sh"></option></template>
        </select>
        <select x-model="filters.status" @change="page = 1" class="px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-bold">
            <option value="">Todo Estado Stock</option>
            <option value="normal">Normal</option>
            <option value="bajo">Stock Bajo</option>
            <option value="sin_stock">Sin Stock</option>
        </select>
    </div>

    <!-- Barra Paginación -->
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
        <p class="font-bold text-slate-500">
            Mostrando <span class="text-slate-900 dark:text-white font-black" x-text="paged().length"></span> de
            <span class="text-slate-900 dark:text-white font-black" x-text="filtered().length.toLocaleString()"></span> resultados
        </p>
        <div class="flex items-center gap-2">
            <select x-model.number="perPage" @change="page = 1" class="px-2.5 py-1.5 bg-white dark:bg-slate-900 border rounded-lg font-bold">
                <option value="50">50 / pág</option>
                <option value="100">100 / pág</option>
                <option value="200">200 / pág</option>
            </select>
            <button @click="page = Math.max(1, page - 1)" :disabled="page <= 1" class="px-3 py-1.5 bg-white dark:bg-slate-900 border rounded-lg font-black disabled:opacity-40">←</button>
            <span class="font-mono font-bold" x-text="`${page} / ${totalPages()}`"></span>
            <button @click="page = Math.min(totalPages(), page + 1)" :disabled="page >= totalPages()" class="px-3 py-1.5 bg-white dark:bg-slate-900 border rounded-lg font-black disabled:opacity-40">→</button>
        </div>
    </div>

    <!-- Tabla Completa -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/70 text-[10px] font-black uppercase text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Código / OEM</th>
                        <th class="px-4 py-3">Nombre</th>
                        <th class="px-4 py-3">Ubicación (Estante-Fila-Cas-Lado)</th>
                        <th class="px-4 py-3">Marca / Cat.</th>
                        <th class="px-4 py-3">Proveedor</th>
                        <th class="px-4 py-3 text-right">P. Compra ($)</th>
                        <th class="px-4 py-3 text-right">P. Venta ($)</th>
                        <th class="px-4 py-3 text-center">Stock</th>
                        <th class="px-4 py-3 text-center">Estado</th>
                        @if(auth()->user()->isAdmin())<th class="px-4 py-3 text-right">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="p in paged()" :key="p.id">
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 align-top">
                                <span class="font-mono font-black text-brand" x-text="p.barcode || 'S/C'"></span>
                                <p class="text-[10px] text-slate-400 max-w-[170px] truncate" :title="p.oem_codes" x-text="p.oem_codes"></p>
                            </td>
                            <td class="px-4 py-3 font-bold max-w-[260px]" x-text="p.name"></td>
                            <td class="px-4 py-3">
                                <template x-if="p.location_code">
                                    <span class="px-2 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 font-mono font-black text-[10px]" x-text="p.location_code"></span>
                                </template>
                                <template x-if="!p.location_code">
                                    <span class="text-[10px] text-slate-400">Sin asignar</span>
                                </template>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-black text-[10px]" x-text="p.brand"></p>
                                <p class="text-[10px] text-slate-400" x-text="p.category"></p>
                            </td>
                            <td class="px-4 py-3 text-[11px]" x-text="p.supplier_name"></td>
                            <td class="px-4 py-3 text-right font-mono" x-text="money(p.cost_price)"></td>
                            <td class="px-4 py-3 text-right font-mono font-black text-emerald-600" x-text="`${money(p.price)} USD`"></td>
                            <td class="px-4 py-3 text-center font-mono font-black" x-text="p.stock"></td>
                            <td class="px-4 py-3 text-center">
                                <span x-show="p.stock_status === 'sin_stock'" class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-black uppercase">Sin stock</span>
                                <span x-show="p.stock_status === 'bajo'" class="px-2 py-0.5 rounded bg-amber-100 text-amber-700 text-[10px] font-black uppercase">Bajo</span>
                                <span x-show="p.stock_status === 'normal'" class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-black uppercase">Normal</span>
                            </td>
                            @if(auth()->user()->isAdmin())
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <button @click="openEdit(p)" class="px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded font-bold hover:text-brand">Editar</button>
                                    <button @click="remove(p)" class="px-2 py-1 bg-rose-50 dark:bg-rose-950/30 text-rose-600 rounded font-bold">Baja</button>
                                </td>
                            @endif
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Crear / Editar (Incluye 4 campos de Ubicación) -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-2xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <h3 class="font-black uppercase text-sm" x-text="form.id ? 'Editar Repuesto & Ubicación' : 'Nuevo Repuesto'"></h3>
                <button @click="modalOpen = false" class="text-slate-400 font-bold">✕</button>
            </div>
            <form @submit.prevent="save()" class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs max-h-[82vh] overflow-y-auto">
                <div>
                    <label class="block font-bold mb-1">Código Interno</label>
                    <input type="text" x-model="form.barcode" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg font-mono">
                </div>
                <div>
                    <label class="block font-bold mb-1">Marca</label>
                    <input type="text" x-model="form.brand" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold mb-1">Nombre del Repuesto</label>
                    <input type="text" x-model="form.name" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold mb-1">OEM / Equivalencias</label>
                    <input type="text" x-model="form.oem_codes" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg">
                </div>

                <!-- Apartado Ubicación (4 campos) -->
                <div class="sm:col-span-2 p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/25 border border-amber-200 dark:border-amber-800 space-y-2">
                    <p class="font-black uppercase text-[10px] text-amber-700 dark:text-amber-300">Ubicación Física en Almacén (4 Campos)</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold mb-1">Estante</label>
                            <input type="text" x-model="form.location_shelf" placeholder="Ej. E4" class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border rounded-lg font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold mb-1">Fila</label>
                            <input type="text" x-model="form.location_row" placeholder="Ej. F3" class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border rounded-lg font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold mb-1">Casillero</label>
                            <input type="text" x-model="form.location_bin" placeholder="Ej. C2" class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border rounded-lg font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold mb-1">Lado</label>
                            <input type="text" x-model="form.location_side" placeholder="Ej. A / B" class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border rounded-lg font-mono">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block font-bold mb-1">Categoría</label>
                    <input type="text" x-model="form.category" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg">
                </div>
                <div>
                    <label class="block font-bold mb-1">Proveedor</label>
                    <input type="text" x-model="form.supplier_name" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg">
                </div>
                <div>
                    <label class="block font-bold mb-1">Precio Compra ($ USD)</label>
                    <input type="number" step="0.01" min="0" x-model.number="form.cost_price" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg font-mono">
                </div>
                <div>
                    <label class="block font-bold mb-1">Precio Venta ($ USD)</label>
                    <input type="number" step="0.01" min="0" x-model.number="form.price" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg font-mono">
                </div>
                <div>
                    <label class="block font-bold mb-1">Stock Total</label>
                    <input type="number" min="0" x-model.number="form.stock" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg font-mono">
                </div>
                <div>
                    <label class="block font-bold mb-1">Stock Mínimo (acepta 0)</label>
                    <input type="number" min="0" x-model.number="form.min_stock" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg font-mono">
                </div>
                <div class="sm:col-span-2 flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 border rounded-lg font-bold">Cancelar</button>
                    <button type="submit" class="px-5 py-2 bg-brand text-white rounded-lg font-black uppercase">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Migración Masiva Excel/CSV -->
    <div x-show="migrateModal" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-xl border border-slate-200 dark:border-slate-800 shadow-2xl p-6 space-y-4 text-xs">
            <div class="flex items-center justify-between">
                <h3 class="font-black uppercase text-sm">Migración Masiva desde Excel / CSV</h3>
                <button @click="migrateModal = false" class="font-bold">✕</button>
            </div>
            <p class="text-slate-500">
                Sube tu archivo <code class="font-mono">.xlsx</code> o <code class="font-mono">.csv</code> con columnas como
                <strong class="text-slate-800 dark:text-slate-200">Codigo, Nombre, Estante, Fila, Casillero, Lado, Precio, Stock</strong>.
                Se empareja automáticamente por Código o Nombre sin duplicar ítems.
            </p>
            <input type="file" accept=".xlsx,.xls,.csv" @change="handleExcelUpload($event)"
                   class="w-full p-3 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl font-bold">
            <label class="flex items-center gap-2 font-bold">
                <input type="checkbox" x-model="onlyLocations">
                <span>Actualizar únicamente Ubicaciones (Estante, Fila, Casillero, Lado)</span>
            </label>
            <div x-show="parsedImport.length" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 font-bold">
                Filas detectadas listas para importar: <span class="text-brand font-mono" x-text="parsedImport.length"></span>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="migrateModal = false" class="px-4 py-2 border rounded-lg font-bold">Cancelar</button>
                <button type="button" @click="runMigration()" :disabled="!parsedImport.length || migrating"
                        class="px-5 py-2 bg-brand text-white rounded-lg font-black uppercase disabled:opacity-40">
                    <span x-text="migrating ? 'Importando...' : 'Ejecutar Migración'"></span>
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
        items: [],
        modalOpen: false,
        migrateModal: false,
        migrating: false,
        onlyLocations: false,
        parsedImport: [],
        banner: '',
        page: 1,
        perPage: 50,
        filters: { search: '', brand: '', category: '', shelf: '', status: '' },
        form: {},
        async load() {
            this.items = await window.apiFetch('/api/products');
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
        totalPages() {
            return Math.max(1, Math.ceil(this.filtered().length / this.perPage));
        },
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
            await this.load();
        },
        async remove(p) {
            if (!confirm(`¿Desactivar repuesto ${p.name}?`)) return;
            await window.apiFetch(`/api/products/${p.id}`, { method: 'DELETE' });
            await this.load();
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
                    return {
                        barcode: String(norm.codigo || norm.barcode || norm.cod || norm['código'] || '').trim(),
                        name: String(norm.nombre || norm.name || norm.descripcion || norm['descripción'] || '').trim(),
                        oem_codes: String(norm.oem || norm.oem_codes || '').trim(),
                        category: String(norm.categoria || norm.category || '').trim(),
                        brand: String(norm.marca || norm.brand || '').trim(),
                        supplier_name: String(norm.proveedor || norm.supplier_name || '').trim(),
                        location_shelf: String(norm.estante || norm.location_shelf || '').trim(),
                        location_row: String(norm.fila || norm.location_row || '').trim(),
                        location_bin: String(norm.casillero || norm.location_bin || '').trim(),
                        location_side: String(norm.lado || norm.location_side || '').trim(),
                        price: norm.precio !== undefined && norm.precio !== '' ? Number(norm.precio) : (norm.price !== undefined && norm.price !== '' ? Number(norm.price) : undefined),
                        cost_price: norm.costo !== undefined && norm.costo !== '' ? Number(norm.costo) : undefined,
                        stock: norm.stock !== undefined && norm.stock !== '' ? parseInt(norm.stock, 10) : undefined,
                    };
                }).filter(x => x.barcode || x.name);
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

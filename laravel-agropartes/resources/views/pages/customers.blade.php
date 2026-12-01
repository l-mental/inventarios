@extends('layouts.app')
@section('title', 'Clientes y Talleres · MONTAÑO TRACTOR')

@section('content')
<div x-data="customersPage()" x-init="load()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Clientes, Estancias y Talleres
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Directorio comercial con CI/NIT, teléfonos WhatsApp, ubicación e importación masiva desde Excel.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="exportExcel()"
                    class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
                Exportar Excel (.xlsx)
            </button>
            @if(auth()->user()->isAdmin())
                <button type="button" @click="openImportModal()"
                        class="px-4 py-2 bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
                    Importar Excel
                </button>
                <button type="button" @click="openNew()"
                        class="px-4 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
                    + Nuevo cliente
                </button>
            @endif
        </div>
    </div>

    <!-- Search & Count -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <input type="text" x-model="search" @input="page = 1" placeholder="Buscar por nombre, CI/NIT, teléfono o ubicación..."
               class="w-full sm:w-96 px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-xs focus:ring-2 focus:ring-brand/25 focus:border-brand outline-none">
        <span class="text-xs text-slate-500 tabular-nums">
            Mostrando <strong class="text-slate-900 dark:text-white" x-text="paginated().length"></strong> de
            <strong class="text-slate-900 dark:text-white" x-text="filtered().length.toLocaleString()"></strong> clientes
        </span>
    </div>

    <!-- Banner -->
    <div x-show="banner" x-cloak
         class="p-3.5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 rounded-xl text-xs font-semibold flex justify-between items-center">
        <span x-text="banner"></span>
        <button type="button" @click="banner = ''" class="underline text-xs">Cerrar</button>
    </div>

    <!-- Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <template x-for="c in paginated()" :key="c.id">
            <div class="p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-3">
                <div class="flex justify-between items-start gap-2">
                    <div class="min-w-0">
                        <h2 class="font-bold text-sm text-slate-900 dark:text-white truncate" x-text="c.name"></h2>
                        <p class="text-[11px] font-semibold text-amber-600 dark:text-amber-400 tabular-nums" x-text="`${c.points || 0} puntos acumulados`"></p>
                    </div>
                    @if(auth()->user()->isAdmin())
                        <button type="button" @click="openEdit(c)" class="text-xs text-slate-500 hover:text-brand font-semibold shrink-0">Editar</button>
                    @endif
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 space-y-1">
                    <p class="font-mono tabular-nums" x-text="`CI/NIT: ${c.ci_nit || 'S/N'}${c.ci_extra && c.ci_extra !== c.ci_nit ? ' · ' + c.ci_extra : ''}`"></p>
                    <p class="font-mono tabular-nums" x-text="c.phone || 'Sin teléfono'"></p>
                    <p class="truncate" x-text="c.address || 'Sin ubicación'"></p>
                    <p class="truncate" x-show="c.email" x-text="c.email"></p>
                    <p class="font-mono text-[10px] text-slate-400" x-show="c.registered_at" x-text="`Registro: ${c.registered_at}`"></p>
                </div>
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <span class="text-xs font-mono font-bold tabular-nums"
                          :class="c.credit_balance > 0 ? 'text-rose-600' : 'text-emerald-600 dark:text-emerald-400'"
                          x-text="c.credit_balance > 0 ? `Saldo: ${money(c.credit_balance)}` : 'Al día'"></span>
                    @if(auth()->user()->isAdmin())
                        <button type="button" x-show="c.credit_balance > 0" @click="openCreditModal(c)"
                                class="px-3 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-[11px] font-bold transition">
                            Registrar abono
                        </button>
                    @endif
                </div>
            </div>
        </template>
        <div x-show="filtered().length === 0" class="col-span-full p-10 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 text-center text-xs text-slate-400">
            No se encontraron clientes que coincidan con la búsqueda.
        </div>
    </div>

    <!-- Pagination -->
    <div x-show="totalPages() > 1" class="flex items-center justify-between bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 text-xs">
        <span class="text-slate-500 tabular-nums" x-text="`Página ${page} de ${totalPages()}`"></span>
        <div class="flex items-center gap-2">
            <button type="button" @click="if (page > 1) page--" :disabled="page <= 1"
                    class="px-3 py-1.5 border border-slate-200 dark:border-slate-700 rounded-lg font-semibold disabled:opacity-40">
                Anterior
            </button>
            <button type="button" @click="if (page < totalPages()) page++" :disabled="page >= totalPages()"
                    class="px-3 py-1.5 border border-slate-200 dark:border-slate-700 rounded-lg font-semibold disabled:opacity-40">
                Siguiente
            </button>
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        <!-- Modal Importar Clientes Excel -->
        <div x-show="importModal" x-cloak class="fixed inset-0 bg-slate-950/65 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-4xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden text-xs flex flex-col max-h-[90vh]">
                <div class="p-5 bg-slate-950 text-white flex justify-between items-center shrink-0">
                    <div>
                        <h3 class="font-bold text-sm">Importar Clientes desde Excel (.xlsx / .csv)</h3>
                        <p class="text-[11px] text-slate-400">Columnas detectadas: N.º, Nombre / Razón social, CI principal, Teléfono, CI adicional, Ubicación y Fechas.</p>
                    </div>
                    <button type="button" @click="importModal = false" class="text-slate-400 hover:text-white font-bold">✕</button>
                </div>

                <div class="p-6 space-y-4 overflow-y-auto flex-1">
                    <div x-show="importError" class="p-3 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 rounded-xl font-semibold" x-text="importError"></div>

                    <div class="flex flex-col sm:flex-row gap-3 items-stretch">
                        <label class="flex-1 p-4 border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-brand rounded-xl cursor-pointer bg-slate-50 dark:bg-slate-800/40 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-bold text-slate-900 dark:text-white" x-text="importFileName ? `Archivo: ${importFileName}` : 'Seleccionar archivo Excel (.xlsx, .xls, .csv)'"></p>
                                <p class="text-[11px] text-slate-500">Se limpia "N/A" en CI automáticamente y se convierten las fechas DD/MM/AAAA.</p>
                            </div>
                            <span class="px-3 py-1.5 bg-brand text-white rounded-lg font-bold shrink-0">Elegir archivo</span>
                            <input type="file" accept=".xlsx,.xls,.csv" @change="handleExcelFile($event)" class="hidden">
                        </label>
                        <button type="button" @click="downloadTemplate()"
                                class="px-4 py-3 border border-slate-200 dark:border-slate-700 rounded-xl font-bold hover:border-brand whitespace-nowrap">
                            Descargar plantilla
                        </button>
                    </div>

                    <div x-show="parsedCustomers.length > 0" class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-emerald-600" x-text="`${parsedCustomers.length.toLocaleString()} clientes válidos detectados`"></span>
                            <select x-model="importMode" class="px-3 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg font-semibold">
                                <option value="upsert">Actualizar existentes y agregar nuevos</option>
                                <option value="insert_only">Solo agregar nuevos</option>
                                <option value="replace_all">Limpiar clientes sin historial y cargar desde cero</option>
                            </select>
                        </div>
                        <div x-show="importProgress" class="p-3 rounded-xl bg-orange-50 dark:bg-orange-950/30 border border-orange-200 dark:border-orange-900 text-brand font-semibold" x-text="importProgress"></div>

                        <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-x-auto">
                            <table class="w-full text-left text-[11px]">
                                <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 font-semibold">
                                    <tr>
                                        <th class="p-2.5">Nombre / Razón social</th>
                                        <th class="p-2.5">CI / NIT</th>
                                        <th class="p-2.5">Teléfono</th>
                                        <th class="p-2.5">Ubicación</th>
                                        <th class="p-2.5">F. Registro</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    <template x-for="(r, i) in parsedCustomers.slice(0, 6)" :key="i">
                                        <tr>
                                            <td class="p-2.5 font-semibold" x-text="r.name"></td>
                                            <td class="p-2.5 font-mono" x-text="r.ci_nit || '-'"></td>
                                            <td class="p-2.5 font-mono" x-text="r.phone || '-'"></td>
                                            <td class="p-2.5" x-text="r.address || '-'"></td>
                                            <td class="p-2.5 font-mono text-slate-500" x-text="r.registered_at || '-'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="p-4 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2 shrink-0">
                    <button type="button" @click="importModal = false" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                    <button type="button" @click="submitImport()" :disabled="parsedCustomers.length === 0 || importing"
                            class="px-5 py-2 bg-brand hover:bg-brand-muted disabled:opacity-40 text-white rounded-xl font-bold">
                        <span x-text="importing ? 'Importando...' : `Importar ${parsedCustomers.length.toLocaleString()} clientes`"></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Cliente -->
        <div x-show="modal" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <form @submit.prevent="save()" class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-md border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden text-xs">
                <div class="p-5 bg-slate-950 text-white flex justify-between items-center">
                    <h3 class="font-bold text-sm" x-text="form.id ? 'Editar cliente' : 'Nuevo cliente'"></h3>
                    <button type="button" @click="modal = false" class="text-slate-400 hover:text-white font-bold">✕</button>
                </div>
                <div class="p-6 space-y-3">
                    <div x-show="formError" class="p-2.5 bg-rose-50 text-rose-700 rounded-lg font-semibold" x-text="formError"></div>
                    <div>
                        <label class="block font-semibold mb-1">Nombre / Razón social *</label>
                        <input type="text" x-model="form.name" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold mb-1">CI / NIT (principal)</label>
                            <input type="text" x-model="form.ci_nit" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">CI (adicional)</label>
                            <input type="text" x-model="form.ci_extra" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold mb-1">Teléfono WhatsApp</label>
                            <input type="text" x-model="form.phone" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Correo electrónico</label>
                            <input type="email" x-model="form.email" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Ubicación / Dirección</label>
                        <input type="text" x-model="form.address" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modal = false" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                        <button type="submit" class="px-4 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl font-bold">Guardar</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Modal Abono -->
        <div x-show="creditModal" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <form @submit.prevent="submitCreditPayment()" class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-md border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden text-xs">
                <div class="p-5 bg-slate-950 text-white flex justify-between items-center">
                    <h3 class="font-bold text-sm">Registrar abono de saldo</h3>
                    <button type="button" @click="creditModal = false" class="text-slate-400 hover:text-white font-bold">✕</button>
                </div>
                <div class="p-6 space-y-4">
                    <div x-show="creditError" class="p-2.5 bg-rose-50 text-rose-700 rounded-lg font-semibold" x-text="creditError"></div>
                    <div class="p-3 bg-slate-50 dark:bg-slate-800 rounded-xl flex justify-between">
                        <span class="text-slate-500">Saldo pendiente (USD):</span>
                        <span class="font-mono font-bold text-rose-600 tabular-nums" x-text="money(creditForm.max)"></span>
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Monto a abonar (USD)</label>
                        <input type="number" step="0.01" min="0.01" :max="creditForm.max" x-model.number="creditForm.amount" required
                               class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold tabular-nums">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="creditModal = false" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                        <button type="submit" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl font-bold">Confirmar abono</button>
                    </div>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function customersPage() {
    return {
        customers: [],
        credits: [],
        search: '',
        page: 1,
        perPage: 48,
        modal: false,
        importModal: false,
        importFileName: '',
        importMode: 'upsert',
        importError: '',
        importProgress: '',
        importing: false,
        parsedCustomers: [],
        creditModal: false,
        form: {},
        formError: '',
        creditForm: { sale_id: null, amount: 0, max: 0 },
        creditError: '',
        banner: '',
        async load() {
            const [c, cr] = await Promise.all([window.apiFetch('/api/customers'), window.apiFetch('/api/credits')]);
            this.customers = c;
            this.credits = cr;
        },
        filtered() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.customers;
            return this.customers.filter(c =>
                (c.name || '').toLowerCase().includes(q) ||
                (c.ci_nit || '').toLowerCase().includes(q) ||
                (c.ci_extra || '').toLowerCase().includes(q) ||
                (c.phone || '').toLowerCase().includes(q) ||
                (c.address || '').toLowerCase().includes(q) ||
                (c.email || '').toLowerCase().includes(q)
            );
        },
        totalPages() {
            return Math.max(1, Math.ceil(this.filtered().length / this.perPage));
        },
        paginated() {
            const start = (this.page - 1) * this.perPage;
            return this.filtered().slice(start, start + this.perPage);
        },
        openNew() { this.formError = ''; this.form = { name: '', ci_nit: '', ci_extra: '', email: '', phone: '', address: '' }; this.modal = true; },
        openEdit(c) { this.formError = ''; this.form = { ...c }; this.modal = true; },
        openImportModal() { this.importError = ''; this.importFileName = ''; this.parsedCustomers = []; this.importModal = true; },
        cleanCi(v) {
            const s = String(v ?? '').trim();
            if (!s || ['N/A', 'NA', 'S/N', 'SN', '-', '0'].includes(s.toUpperCase())) return '';
            return s;
        },
        parseDate(v) {
            if (!v) return '';
            if (typeof v === 'number' && v > 20000 && v < 90000) {
                const d = XLSX.SSF.parse_date_code(v);
                if (d && d.y) return `${String(d.y).padStart(4,'0')}-${String(d.m).padStart(2,'0')}-${String(d.d).padStart(2,'0')}`;
            }
            const m = String(v).trim().match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})/);
            if (m) return `${m[3].length === 2 ? '20' + m[3] : m[3]}-${m[2].padStart(2,'0')}-${m[1].padStart(2,'0')}`;
            return String(v).slice(0, 10);
        },
        handleExcelFile(e) {
            const file = e.target.files?.[0];
            if (!file) return;
            this.importError = '';
            this.importFileName = file.name;
            const reader = new FileReader();
            reader.onload = (evt) => {
                try {
                    const wb = XLSX.read(evt.target.result, { type: 'array' });
                    const out = [];
                    wb.SheetNames.forEach(sName => {
                        const rows = XLSX.utils.sheet_to_json(wb.Sheets[sName], { header: 1, defval: '' });
                        if (!rows.length) return;
                        let hIdx = -1;
                        let col = { name: 1, ci1: 2, phone: 3, ci2: 4, addr: 5, reg: 6 };
                        for (let r = 0; r < Math.min(rows.length, 15); r++) {
                            const norm = rows[r].map(c => String(c ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''));
                            const nameCol = norm.findIndex(h => h.includes('nombre') || h.includes('razon social'));
                            if (nameCol !== -1) {
                                hIdx = r;
                                col.name = nameCol;
                                const c1 = norm.findIndex(h => h.includes('ci') && !h.includes('adicional'));
                                const c2 = norm.findIndex(h => h.includes('adicional'));
                                const ph = norm.findIndex(h => h.includes('telefono') || h.includes('celular') || h.includes('tel'));
                                const ad = norm.findIndex(h => h.includes('ubicacion') || h.includes('direccion'));
                                const rg = norm.findIndex(h => h.includes('registro'));
                                if (c1 !== -1) col.ci1 = c1;
                                if (c2 !== -1) col.ci2 = c2;
                                if (ph !== -1) col.phone = ph;
                                if (ad !== -1) col.addr = ad;
                                if (rg !== -1) col.reg = rg;
                                break;
                            }
                        }
                        for (let i = (hIdx >= 0 ? hIdx + 1 : 0); i < rows.length; i++) {
                            const r = rows[i] || [];
                            const name = String(r[col.name] ?? '').trim();
                            if (!name || name.toUpperCase() === 'N/A' || name.toLowerCase().includes('razón social')) continue;
                            const ci1 = this.cleanCi(r[col.ci1]);
                            const ci2 = this.cleanCi(r[col.ci2]);
                            out.push({
                                name: name.toUpperCase(),
                                ci_nit: ci1 || ci2,
                                ci_extra: ci2,
                                phone: String(r[col.phone] ?? '').trim(),
                                address: String(r[col.addr] ?? '').trim().toUpperCase(),
                                registered_at: this.parseDate(r[col.reg]),
                            });
                        }
                    });
                    this.parsedCustomers = out;
                } catch (err) {
                    this.importError = 'No se pudo leer el archivo Excel/CSV.';
                }
            };
            reader.readAsArrayBuffer(file);
        },
        async submitImport() {
            this.importError = '';
            this.importing = true;
            try {
                let inserted = 0, updated = 0, skipped = 0;
                const total = this.parsedCustomers.length;
                for (let i = 0; i < total; i += 500) {
                    const chunk = this.parsedCustomers.slice(i, i + 500);
                    this.importProgress = `Importando ${Math.min(i + 500, total).toLocaleString()} de ${total.toLocaleString()} clientes...`;
                    const res = await window.apiFetch('/api/customers/bulk-migrate', {
                        method: 'POST',
                        body: JSON.stringify({
                            items: chunk,
                            mode: this.importMode,
                            clearFirst: i === 0 && this.importMode === 'replace_all'
                        })
                    });
                    inserted += Number(res.inserted || 0);
                    updated += Number(res.updated || 0);
                    skipped += Number(res.skipped || 0);
                }
                this.importModal = false;
                this.banner = `Importación completada: ${inserted} nuevos, ${updated} actualizados, ${skipped} omitidos.`;
                await this.load();
            } catch (e) {
                this.importError = e.message;
            } finally {
                this.importing = false;
                this.importProgress = '';
            }
        },
        downloadTemplate() {
            const ws = XLSX.utils.json_to_sheet([{
                'N.º': 1,
                'Nombre / Razón social': 'SILVESTRE BLASS MAMANI',
                'CI (campo principal)': 'N/A',
                'Teléfono': '72495433',
                'CI (campo adicional)': 'N/A',
                'Ubicación': 'POTOSI - UYUNI',
                'Fecha de registro': '28/11/2026',
                'Fecha de actualización': '28/11/2026',
            }]);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Clientes');
            XLSX.writeFile(wb, 'Plantilla_Clientes_Montano.xlsx');
        },
        exportExcel() {
            const rows = this.customers.map((c, idx) => ({
                'N.º': idx + 1,
                'Nombre / Razón social': c.name,
                'CI (campo principal)': c.ci_nit || 'N/A',
                'Teléfono': c.phone || '',
                'CI (campo adicional)': c.ci_extra || c.ci_nit || 'N/A',
                'Ubicación': c.address || '',
                'Fecha de registro': c.registered_at || '',
            }));
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(rows), 'Clientes');
            XLSX.writeFile(wb, `Clientes_Montano_${new Date().toISOString().slice(0,10)}.xlsx`);
        },
        async save() {
            this.formError = '';
            try {
                const url = this.form.id ? `/api/customers/${this.form.id}` : '/api/customers';
                await window.apiFetch(url, { method: this.form.id ? 'PUT' : 'POST', body: JSON.stringify(this.form) });
                this.modal = false;
                this.banner = 'Cliente guardado correctamente.';
                await this.load();
            } catch (e) {
                this.formError = e.message;
            }
        },
        openCreditModal(c) {
            const pending = this.credits.find(cr => cr.customer_id === c.id && cr.balance_due > 0);
            if (!pending) return;
            this.creditError = '';
            this.creditForm = { sale_id: pending.id, amount: pending.balance_due, max: pending.balance_due };
            this.creditModal = true;
        },
        async submitCreditPayment() {
            this.creditError = '';
            try {
                await window.apiFetch('/api/credits/pay', {
                    method: 'POST',
                    body: JSON.stringify({ sale_id: this.creditForm.sale_id, amount: Number(this.creditForm.amount), payment_method: 'CASH' })
                });
                this.creditModal = false;
                this.banner = 'Abono registrado correctamente.';
                await this.load();
            } catch (e) {
                this.creditError = e.message;
            }
        }
    };
}
</script>
@endpush

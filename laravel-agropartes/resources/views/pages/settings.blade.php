@extends('layouts.app')
@section('title', 'Configuración del Sistema · MONTAÑO TRACTOR')

@section('content')
<div x-data="settingsPage()" x-init="load()" class="max-w-3xl space-y-6">
    <!-- Header -->
    <div class="space-y-1">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
            Configuración del Sistema
        </h1>
        <p class="text-xs text-slate-500 dark:text-slate-400">
            Datos oficiales de Montaño Tractor para membrete PDF, tipo de cambio interno base (no impreso) y respaldo JSON completo.
        </p>
    </div>

    <!-- Banner -->
    <div x-show="saved" x-cloak
         class="p-3.5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 rounded-xl text-xs font-semibold">
        Configuración guardada correctamente.
    </div>

    <form @submit.prevent="save()" class="p-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-4 text-xs">
        <div>
            <label class="block font-semibold mb-1 text-slate-700 dark:text-slate-300">Nombre comercial (Membrete PDF)</label>
            <input type="text" x-model="form.company_name" required
                   class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-bold">
        </div>
        <div>
            <label class="block font-semibold mb-1 text-slate-700 dark:text-slate-300">Dirección (Pie de página PDF)</label>
            <input type="text" x-model="form.address"
                   class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold mb-1 text-slate-700 dark:text-slate-300">Teléfonos / WhatsApp</label>
                <input type="text" x-model="form.phone"
                       class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
            </div>
            <div>
                <label class="block font-semibold mb-1 text-slate-700 dark:text-slate-300">Sitio web</label>
                <input type="text" x-model="form.company_website"
                       class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block font-semibold mb-1 text-slate-700 dark:text-slate-300">NIT / RUC</label>
                <input type="text" x-model="form.company_nit"
                       class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
            </div>
            <div>
                <label class="block font-semibold mb-1 text-slate-700 dark:text-slate-300">Moneda de catálogo</label>
                <input type="text" x-model="form.currency" readonly
                       class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold text-emerald-600">
            </div>
            <div>
                <label class="block font-semibold mb-1 text-slate-700 dark:text-slate-300">T.C. interno base (Solo Admin)</label>
                <input type="number" step="0.01" min="0.01" x-model="form.exchange_rate" required
                       class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold tabular-nums">
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-[11px] text-slate-500 dark:text-slate-400">
            El catálogo mantiene sus precios base en <strong>USD ($)</strong>. Al generar cualquier cotización PDF, cada producto se convierte automáticamente a <strong>Bolivianos (Bs)</strong> usando el T.C. interno vigente sin imprimir el tipo de cambio en el documento.
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            <a href="/api/backup/download"
               class="px-4 py-2.5 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl font-semibold transition">
                Descargar respaldo JSON
            </a>
            <button type="submit"
                    class="px-5 py-2.5 bg-brand hover:bg-brand-muted text-white rounded-xl font-bold transition">
                Guardar cambios
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function settingsPage() {
    return {
        form: {
            company_name: 'MONTAÑO TRACTOR PARTES Y SERVICIOS',
            address: 'AV. BLANCO GALINDO - KM6 URBANIZACIÓN SAUSALITO',
            phone: '70748998 - 71438265',
            company_website: 'www.montanotractor.com',
            company_nit: '1028495021',
            currency: 'USD',
            exchange_rate: '6.96'
        },
        saved: false,
        async load() {
            const s = await window.apiFetch('/api/settings');
            this.form = { ...this.form, ...s, currency: 'USD' };
        },
        async save() {
            await window.apiFetch('/api/settings', { method: 'POST', body: JSON.stringify({ ...this.form, currency: 'USD' }) });
            window.EXCHANGE_RATE = Number(this.form.exchange_rate) || 6.96;
            this.saved = true;
            setTimeout(() => this.saved = false, 2500);
        }
    };
}
</script>
@endpush

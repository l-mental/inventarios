@extends('layouts.app')
@section('title', 'Configuración · MONTAÑO TRACTOR')

@section('content')
<div x-data="settingsPage()" x-init="load()" class="max-w-3xl space-y-6">
    <div>
        <h2 class="text-2xl font-black uppercase italic">Configuración del Sistema</h2>
        <p class="text-xs text-slate-500">Datos de Montaño Tractor para PDF, T.C. interno predeterminado (no impreso) y respaldo JSON.</p>
    </div>

    <div x-show="saved" x-cloak class="p-3 bg-emerald-50 border border-emerald-300 text-emerald-700 rounded-xl text-xs font-bold">
        Configuración guardada correctamente.
    </div>

    <form @submit.prevent="save()" class="p-6 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-4 text-xs">
        <div>
            <label class="block font-bold mb-1">Nombre de la Empresa</label>
            <input type="text" x-model="form.company_name" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg font-bold">
        </div>
        <div>
            <label class="block font-bold mb-1">Dirección (Pie de Cotización PDF)</label>
            <input type="text" x-model="form.address" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-bold mb-1">Teléfonos / WhatsApp</label>
                <input type="text" x-model="form.phone" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg font-mono">
            </div>
            <div>
                <label class="block font-bold mb-1">Sitio Web</label>
                <input type="text" x-model="form.company_website" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block font-bold mb-1">NIT / RUC</label>
                <input type="text" x-model="form.company_nit" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg font-mono">
            </div>
            <div>
                <label class="block font-bold mb-1">Moneda Oficial</label>
                <input type="text" x-model="form.currency" readonly class="w-full px-3 py-2 bg-slate-100 dark:bg-slate-800 border rounded-lg font-black text-emerald-600">
            </div>
            <div>
                <label class="block font-bold mb-1">T.C. Interno Base (Solo Admin)</label>
                <input type="number" step="0.01" min="0.01" x-model="form.exchange_rate" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border rounded-lg font-mono font-bold">
            </div>
        </div>
        <div class="flex flex-wrap justify-between gap-3 pt-3 border-t">
            <a href="/api/backup/download" class="px-4 py-2 border rounded-lg font-bold">Descargar Respaldo JSON</a>
            <button type="submit" class="px-5 py-2 bg-brand text-white rounded-lg font-black uppercase">Guardar Cambios</button>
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
            this.saved = true;
            setTimeout(() => this.saved = false, 2500);
        }
    };
}
</script>
@endpush

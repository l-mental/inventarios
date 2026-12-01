@extends('layouts.app')
@section('title', 'Equipo y Roles · MONTAÑO TRACTOR')

@section('content')
<div x-data="usersPage()" x-init="load()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Gestión de Usuarios y Roles
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Administra las cuentas de Administrador (Admin / Admin2) y los Vendedores de mostrador.
            </p>
        </div>
        <button type="button" @click="openNew()"
                class="px-4 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl text-xs font-bold transition whitespace-nowrap">
            + Nuevo usuario
        </button>
    </div>

    <!-- Banner -->
    <div x-show="banner" x-cloak
         class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-semibold flex justify-between items-center">
        <span x-text="banner"></span>
        <button type="button" @click="banner = ''" class="underline text-xs">Cerrar</button>
    </div>

    <!-- Role Capabilities Summary -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="p-4 rounded-2xl bg-orange-50/70 dark:bg-orange-950/20 border border-orange-200 dark:border-orange-900">
            <p class="font-bold text-brand">Admin (Principal)</p>
            <p class="text-slate-600 dark:text-slate-300 mt-1">Control total: inventario, ubicaciones, migración Excel, usuarios, T.C. interno en cotizaciones y arqueo de caja.</p>
        </div>
        <div class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900">
            <p class="font-bold text-amber-700 dark:text-amber-400">Admin2 (Secundario)</p>
            <p class="text-slate-600 dark:text-slate-300 mt-1">Mismos privilegios administrativos completos del sistema, edición de catálogo y ajuste de T.C. interno.</p>
        </div>
        <div class="p-4 rounded-2xl bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-900">
            <p class="font-bold text-sky-700 dark:text-sky-400">Vendedor</p>
            <p class="text-slate-600 dark:text-slate-300 mt-1">Consulta catálogo, ubicaciones y emite cotizaciones PDF en Bolivianos (Bs) usando el tipo de cambio base configurado.</p>
        </div>
    </div>

    <!-- Users Table -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-semibold text-slate-500">
                <tr>
                    <th class="p-4">Usuario</th>
                    <th class="p-4">Nombre completo</th>
                    <th class="p-4">Rol</th>
                    <th class="p-4 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <template x-for="u in users" :key="u.id">
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                        <td class="p-4 font-mono font-bold text-slate-900 dark:text-white" x-text="u.username"></td>
                        <td class="p-4 font-semibold" x-text="u.full_name"></td>
                        <td class="p-4">
                            <span class="px-2.5 py-0.5 rounded-md font-bold text-[11px]"
                                  :class="(u.role === 'Admin' || u.role === 'Admin2') ? 'bg-orange-50 dark:bg-orange-950/40 text-brand' : 'bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400'"
                                  x-text="u.role"></span>
                        </td>
                        <td class="p-4 text-right space-x-2 whitespace-nowrap">
                            <button type="button" @click="openEdit(u)" class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-lg font-semibold text-[11px]">
                                Editar
                            </button>
                            <button type="button" @click="askDelete(u)" class="px-2.5 py-1 bg-rose-50 dark:bg-rose-950/40 text-rose-600 hover:bg-rose-600 hover:text-white rounded-lg font-semibold text-[11px] transition">
                                Eliminar
                            </button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <!-- Modal Crear / Editar Usuario -->
    <div x-show="modal" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <form @submit.prevent="save()" class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-md border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden text-xs">
            <div class="p-5 bg-slate-950 text-white flex justify-between items-center">
                <h3 class="font-bold text-sm" x-text="form.id ? 'Editar usuario' : 'Crear usuario'"></h3>
                <button type="button" @click="modal = false" class="text-slate-400 hover:text-white font-bold">✕</button>
            </div>
            <div class="p-6 space-y-3">
                <div x-show="formError" class="p-2.5 bg-rose-50 text-rose-700 rounded-lg font-semibold" x-text="formError"></div>
                <div>
                    <label class="block font-semibold mb-1">Usuario</label>
                    <input type="text" x-model="form.username" required placeholder="ej. vendedor2"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-semibold mb-1">Nombre completo</label>
                    <input type="text" x-model="form.full_name" required placeholder="Nombre y apellido"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                </div>
                <div>
                    <label class="block font-semibold mb-1" x-text="form.id ? 'Nueva contraseña (opcional)' : 'Contraseña'"></label>
                    <input type="password" x-model="form.password" :required="!form.id" placeholder="Mínimo 4 caracteres"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl">
                </div>
                <div>
                    <label class="block font-semibold mb-1">Rol asignado</label>
                    <select x-model.number="form.role_id"
                            class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">
                        <template x-for="r in roles" :key="r.id">
                            <option :value="r.id" x-text="r.name"></option>
                        </template>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modal = false" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                    <button type="submit" class="px-4 py-2 bg-brand hover:bg-brand-muted text-white rounded-xl font-bold">Guardar</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Modal Confirmar Eliminación (sin window.confirm) -->
    <div x-show="deleteTarget" x-cloak class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-sm p-6 border border-slate-200 dark:border-slate-800 shadow-2xl space-y-4 text-xs">
            <h3 class="font-bold text-sm text-rose-600">Eliminar usuario</h3>
            <p class="text-slate-500 dark:text-slate-400">
                ¿Confirmas eliminar la cuenta <strong class="font-mono text-slate-900 dark:text-white" x-text="deleteTarget?.username"></strong>?
            </p>
            <div x-show="deleteError" class="p-2.5 bg-rose-50 text-rose-700 rounded-lg font-semibold" x-text="deleteError"></div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="deleteTarget = null" class="px-4 py-2 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold">Cancelar</button>
                <button type="button" @click="confirmRemove()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold">Eliminar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function usersPage() {
    return {
        users: [],
        roles: [],
        modal: false,
        deleteTarget: null,
        banner: '',
        formError: '',
        deleteError: '',
        form: { id: null, username: '', full_name: '', password: '', role_id: 3 },
        async load() {
            const [u, r] = await Promise.all([window.apiFetch('/api/users'), window.apiFetch('/api/roles')]);
            this.users = u;
            this.roles = r;
            if (r.length && !this.form.role_id) this.form.role_id = r[r.length - 1].id;
        },
        openNew() {
            this.formError = '';
            this.form = { id: null, username: '', full_name: '', password: '', role_id: this.roles[this.roles.length - 1]?.id || 3 };
            this.modal = true;
        },
        openEdit(u) {
            this.formError = '';
            this.form = { id: u.id, username: u.username, full_name: u.full_name, password: '', role_id: u.role_id };
            this.modal = true;
        },
        async save() {
            this.formError = '';
            try {
                const url = this.form.id ? `/api/users/${this.form.id}` : '/api/users';
                await window.apiFetch(url, {
                    method: this.form.id ? 'PUT' : 'POST',
                    body: JSON.stringify(this.form)
                });
                this.modal = false;
                this.banner = this.form.id ? 'Usuario actualizado.' : 'Usuario creado correctamente.';
                await this.load();
            } catch (e) {
                this.formError = e.message;
            }
        },
        askDelete(u) {
            this.deleteError = '';
            this.deleteTarget = u;
        },
        async confirmRemove() {
            this.deleteError = '';
            try {
                await window.apiFetch(`/api/users/${this.deleteTarget.id}`, { method: 'DELETE' });
                this.deleteTarget = null;
                this.banner = 'Usuario eliminado.';
                await this.load();
            } catch (e) {
                this.deleteError = e.message;
            }
        }
    };
}
</script>
@endpush

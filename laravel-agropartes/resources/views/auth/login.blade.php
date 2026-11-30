<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión · MONTAÑO TRACTOR PARTES Y SERVICIOS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-slate-950 text-white flex items-center justify-center p-4 sm:p-6">
<div x-data="{ username: '{{ old('username', 'admin') }}', password: 'admin123' }"
     class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-2 bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden shadow-2xl">
    <div class="p-8 lg:p-10 bg-gradient-to-br from-slate-950 via-slate-900 to-orange-950/40 flex flex-col justify-between space-y-8 border-b lg:border-b-0 lg:border-r border-slate-800">
        <div>
            <div class="flex items-center gap-3">
                <img src="{{ asset('assets/montano_logo.png') }}" alt="Montaño Tractor" class="w-14 h-14 object-contain rounded-xl bg-white p-1 shadow-lg">
                <div>
                    <span class="inline-block px-2.5 py-0.5 bg-orange-600/20 border border-orange-500/30 text-orange-400 text-[10px] font-black uppercase tracking-widest rounded-full">
                        Laravel 11 · Catálogo 4,220 Repuestos
                    </span>
                    <h1 class="text-2xl font-black uppercase italic tracking-tight mt-1.5">Montaño Tractor</h1>
                    <p class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Partes y Servicios Agrícolas</p>
                </div>
            </div>
            <p class="text-xs sm:text-sm text-slate-300 mt-5 leading-relaxed">
                Sistema integral en <strong class="text-emerald-400">Dólares Americanos ($ USD)</strong> con inventario de 4,220 repuestos OEM,
                ubicaciones de estantería (Estante/Fila/Casillero/Lado), migración masiva desde Excel y cotizaciones PDF oficiales.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800">
                <p class="font-black text-orange-400 uppercase text-[11px]">Cotizaciones PDF</p>
                <p class="text-slate-400 mt-1 text-[11px]">Correlativo desde N° 11505, edición de precios y WhatsApp.</p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800">
                <p class="font-black text-emerald-400 uppercase text-[11px]">4,220 Ítems + Ubicación</p>
                <p class="text-slate-400 mt-1 text-[11px]">Estante, Fila, Casillero y Lado + carga masiva .xlsx.</p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800">
                <p class="font-black text-sky-400 uppercase text-[11px]">T.C. Interno Admin</p>
                <p class="text-slate-400 mt-1 text-[11px]">Ajuste exclusivo en cotizaciones sin mostrarse en el PDF.</p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800">
                <p class="font-black text-amber-400 uppercase text-[11px]">Control de Roles</p>
                <p class="text-slate-400 mt-1 text-[11px]">2 Administradores (Admin / Admin2) y Vendedor mostrador.</p>
            </div>
        </div>
    </div>

    <div class="p-8 lg:p-10 flex flex-col justify-center space-y-6 bg-slate-900">
        <div>
            <h2 class="text-2xl font-black uppercase tracking-tight">Acceso al Sistema</h2>
            <p class="text-xs text-slate-400 mt-1">Ingresa con tu cuenta de administrador o vendedor de mostrador.</p>
        </div>

        @if($errors->any())
            <div class="p-3 bg-rose-950/50 border border-rose-500/40 text-rose-300 rounded-xl text-xs font-bold">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-[11px] font-black uppercase tracking-wider text-slate-400 mb-1.5">Usuario</label>
                <input type="text" name="username" x-model="username" required
                       class="w-full px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl text-sm font-bold text-white focus:border-orange-500 outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-black uppercase tracking-wider text-slate-400 mb-1.5">Contraseña</label>
                <input type="password" name="password" x-model="password" required
                       class="w-full px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl text-sm font-bold text-white focus:border-orange-500 outline-none">
            </div>
            <button type="submit" class="w-full py-3.5 bg-orange-600 hover:bg-orange-500 rounded-xl font-black uppercase tracking-widest text-xs shadow-lg shadow-orange-600/25 transition">
                Ingresar al Sistema
            </button>
        </form>

        <div class="space-y-2">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-500">Acceso rápido por rol (clic para completar)</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[11px]">
                <button type="button" @click="username='admin'; password='admin123'"
                        class="p-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-800 border border-slate-700 text-left transition">
                    <p class="font-black text-orange-400 uppercase text-[10px]">Admin 1</p>
                    <p class="font-mono text-slate-300 mt-0.5">admin / admin123</p>
                </button>
                <button type="button" @click="username='admin2'; password='admin123'"
                        class="p-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-800 border border-slate-700 text-left transition">
                    <p class="font-black text-amber-400 uppercase text-[10px]">Admin 2</p>
                    <p class="font-mono text-slate-300 mt-0.5">admin2 / admin123</p>
                </button>
                <button type="button" @click="username='vendedor'; password='vendedor123'"
                        class="p-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-800 border border-slate-700 text-left transition">
                    <p class="font-black text-sky-400 uppercase text-[10px]">Vendedor</p>
                    <p class="font-mono text-slate-300 mt-0.5">vendedor / vendedor123</p>
                </button>
            </div>
        </div>
    </div>
</div>
</body>
</html>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso · MONTAÑO TRACTOR PARTES Y SERVICIOS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        brand: { DEFAULT: '#ea580c', hover: '#c2410c' }
                    }
                }
            }
        };
    </script>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 font-sans antialiased flex items-center justify-center p-4 sm:p-8">
<div x-data="{ username: '{{ old('username', 'admin') }}', password: 'admin123', showPass: false }"
     class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-2xl">

    <!-- Panel Izquierdo: Identidad y Capacidades -->
    <div class="lg:col-span-6 p-8 sm:p-10 bg-slate-950 border-b lg:border-b-0 lg:border-r border-slate-800 flex flex-col justify-between gap-8">
        <div class="space-y-6">
            <div class="flex items-center gap-4">
                <img src="{{ asset('assets/montano_logo.png') }}" alt="Montaño Tractor"
                     class="w-14 h-14 object-contain rounded-xl bg-white p-1 border border-slate-700 shrink-0">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">MONTAÑO TRACTOR</h1>
                    <p class="text-xs font-medium text-slate-400">Partes y Servicios Agrícolas · Santa Cruz, Bolivia</p>
                </div>
            </div>

            <div class="space-y-2">
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white leading-tight text-balance">
                    Control de inventario, ubicaciones y cotizaciones PDF oficiales.
                </h2>
                <p class="text-sm text-slate-400 leading-relaxed">
                    Catálogo maestro de 4,220 repuestos OEM valorizados en <span class="text-emerald-400 font-semibold">Dólares Americanos ($ USD)</span>,
                    con emisión de proformas PDF en <span class="text-orange-400 font-semibold">Bolivianos (Bs)</span> desde el correlativo N° 11505.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div class="p-4 rounded-xl bg-slate-900/90 border border-slate-800 space-y-1">
                <p class="font-bold text-white">Cotizaciones PDF en Bs</p>
                <p class="text-slate-400 leading-relaxed">Numeración desde 11505, edición unitaria o por total y envío por WhatsApp.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-900/90 border border-slate-800 space-y-1">
                <p class="font-bold text-white">Ubicación de 4 Campos</p>
                <p class="text-slate-400 leading-relaxed">Estante, Fila, Casillero y Lado con carga masiva desde Excel.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-900/90 border border-slate-800 space-y-1">
                <p class="font-bold text-white">Tipo de Cambio Interno</p>
                <p class="text-slate-400 leading-relaxed">Ajuste exclusivo de administradores por cotización, sin imprimirse en PDF.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-900/90 border border-slate-800 space-y-1">
                <p class="font-bold text-white">Permisos por Rol</p>
                <p class="text-slate-400 leading-relaxed">2 cuentas Admin con control total y rol Vendedor para mostrador.</p>
            </div>
        </div>
    </div>

    <!-- Panel Derecho: Formulario de Acceso -->
    <div class="lg:col-span-6 p-8 sm:p-10 flex flex-col justify-center space-y-6 bg-slate-900">
        <div class="space-y-1">
            <h2 class="text-xl font-extrabold tracking-tight text-white">Iniciar sesión</h2>
            <p class="text-xs text-slate-400">Ingresa con tus credenciales de administrador o vendedor.</p>
        </div>

        @if($errors->any())
            <div class="p-3.5 bg-rose-950/60 border border-rose-500/40 text-rose-200 rounded-xl text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div class="space-y-1.5">
                <label for="username" class="block text-xs font-semibold text-slate-300">Usuario</label>
                <input id="username" type="text" name="username" x-model="username" required autocomplete="username"
                       class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-700 rounded-xl text-sm font-medium text-white focus:border-brand focus:ring-2 focus:ring-brand/25 outline-none transition">
            </div>
            <div class="space-y-1.5">
                <label for="password" class="block text-xs font-semibold text-slate-300">Contraseña</label>
                <div class="relative">
                    <input id="password" :type="showPass ? 'text' : 'password'" name="password" x-model="password" required autocomplete="current-password"
                           class="w-full px-3.5 py-2.5 pr-20 bg-slate-950 border border-slate-700 rounded-xl text-sm font-medium text-white focus:border-brand focus:ring-2 focus:ring-brand/25 outline-none transition">
                    <button type="button" @click="showPass = !showPass"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 px-2 py-1 text-[11px] font-semibold text-slate-400 hover:text-white">
                        <span x-text="showPass ? 'Ocultar' : 'Ver'"></span>
                    </button>
                </div>
            </div>
            <button type="submit"
                    class="w-full py-3 px-4 bg-brand hover:bg-brand-hover text-white rounded-xl font-bold text-sm transition shadow-lg shadow-orange-600/20">
                Ingresar al sistema
            </button>
        </form>

        <div class="pt-4 border-t border-slate-800 space-y-2.5">
            <p class="text-[11px] font-semibold text-slate-400">Accesos rápidos de demostración</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <button type="button" @click="username='admin'; password='admin123'"
                        class="p-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-800 text-left transition">
                    <p class="text-xs font-bold text-orange-400">Admin 1</p>
                    <p class="font-mono text-[11px] text-slate-400 mt-0.5 tabular-nums">admin / admin123</p>
                </button>
                <button type="button" @click="username='admin2'; password='admin123'"
                        class="p-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-800 text-left transition">
                    <p class="text-xs font-bold text-amber-400">Admin 2</p>
                    <p class="font-mono text-[11px] text-slate-400 mt-0.5 tabular-nums">admin2 / admin123</p>
                </button>
                <button type="button" @click="username='vendedor'; password='vendedor123'"
                        class="p-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-800 text-left transition">
                    <p class="text-xs font-bold text-sky-400">Vendedor</p>
                    <p class="font-mono text-[11px] text-slate-400 mt-0.5 tabular-nums">vendedor / vendedor123</p>
                </button>
            </div>
        </div>
    </div>
</div>
</body>
</html>

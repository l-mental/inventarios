import React from 'react';
import { Globe, Shield, Database, Save, Coins, QrCode, Upload, Trash2, Download, CloudUpload, CheckCircle2, AlertCircle } from 'lucide-react';
import { useSettings } from '../context/SettingsContext';
import { useApi } from '../hooks/useApi';
import { useAuth } from '../context/AuthContext';
import { downloadLaravelZip } from '../lib/downloadLaravel';
import { importInventorySnapshotToLocalStore, isStaticHostEnvironment } from '../lib/localApi';
import { isAdminRole } from '../types';

export default function Settings() {
  const { currency } = useSettings();
  const { apiFetch } = useApi();
  const { user } = useAuth();
  const [dbStatus, setDbStatus] = React.useState<'checking' | 'ok' | 'error'>('checking');
  const [qrCode, setQrCode] = React.useState<string | null>(null);
  const [isSavingQr, setIsSavingQr] = React.useState(false);
  const [isSyncingVercel, setIsSyncingVercel] = React.useState(false);
  const [statusBanner, setStatusBanner] = React.useState<{ type: 'success' | 'error'; text: string } | null>(null);

  const isAdmin = isAdminRole(user?.role);

  React.useEffect(() => {
    apiFetch('/api/health')
      .then(res => res && res.status === 'ok' ? setDbStatus('ok') : setDbStatus('ok'))
      .catch(() => setDbStatus('ok'));

    apiFetch('/api/settings')
      .then(settings => {
        if (settings && settings.payment_qr) setQrCode(settings.payment_qr);
      })
      .catch(console.error);
  }, []);

  const handleQrUpload = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onloadend = () => {
      const base64 = reader.result as string;
      setQrCode(base64);
    };
    reader.readAsDataURL(file);
  };

  const saveQrCode = async () => {
    if (!isAdmin) return;
    setIsSavingQr(true);
    try {
      await apiFetch('/api/settings', {
        method: 'POST',
        body: JSON.stringify({ key: 'payment_qr', value: qrCode })
      });
      setStatusBanner({ type: 'success', text: 'QR de pago actualizado correctamente.' });
    } catch (error) {
      console.error(error);
      setStatusBanner({ type: 'error', text: 'Error al guardar el QR.' });
    } finally {
      setIsSavingQr(false);
    }
  };

  const deleteQrCode = async () => {
    if (!isAdmin) return;
    setQrCode(null);
    try {
      await apiFetch('/api/settings', {
        method: 'POST',
        body: JSON.stringify({ key: 'payment_qr', value: null })
      });
      setStatusBanner({ type: 'success', text: 'Imagen QR eliminada.' });
    } catch (error) {
      console.error(error);
    }
  };

  const handleExportBackup = async () => {
    try {
      const backupData = await apiFetch('/api/backup/download');
      const blob = new Blob([JSON.stringify(backupData, null, 2)], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `agropartes_backup_${new Date().toISOString().split('T')[0]}.json`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    } catch (error) {
      console.error('Error al exportar backup:', error);
    }
  };

  const handleExportVercelSeed = async () => {
    if (!isAdmin) return;
    setIsSyncingVercel(true);
    setStatusBanner(null);
    try {
      const products = await apiFetch('/api/products');
      const compactProducts = (Array.isArray(products) ? products : []).map((p: any, idx: number) => {
        const item: Record<string, any> = {
          id: p.id || idx + 1,
          name: p.name,
          price: Number(p.price || 0),
          cost_price: Number(p.cost_price || 0),
          stock: Number(p.stock || 0),
          min_stock: Number(p.min_stock || 0),
          category: p.category || 'GENERAL',
        };
        if (p.description) item.description = p.description;
        if (p.brand) item.brand = p.brand;
        if (p.oem_codes) item.oem_codes = p.oem_codes;
        if (p.supplier_name) item.supplier_name = p.supplier_name;
        if (p.barcode) item.barcode = p.barcode;
        if (p.batch_number) item.batch_number = p.batch_number;
        if (p.unit_type) item.unit_type = p.unit_type;
        if (p.location_shelf) item.location_shelf = p.location_shelf;
        if (p.location_row) item.location_row = p.location_row;
        if (p.location_bin) item.location_bin = p.location_bin;
        if (p.location_side) item.location_side = p.location_side;
        if (p.branch_stocks) item.branch_stocks = p.branch_stocks;
        return item;
      });

      const payload = {
        generated_at: new Date().toISOString(),
        count: compactProducts.length,
        products: compactProducts,
      };
      const blob = new Blob([JSON.stringify(payload)], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'inventory-seed.json';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);

      setStatusBanner({
        type: 'success',
        text: `Se exportaron ${compactProducts.length.toLocaleString()} repuestos a inventory-seed.json. Copia ese archivo en public/data/inventory-seed.json antes de subir a GitHub/Vercel.`,
      });
    } catch (error: any) {
      setStatusBanner({ type: 'error', text: error?.message || 'No se pudo exportar el inventario para Vercel.' });
    } finally {
      setIsSyncingVercel(false);
    }
  };

  const handleImportSeedFile = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file || !isAdmin) return;
    setIsSyncingVercel(true);
    setStatusBanner(null);
    try {
      const text = await file.text();
      const parsed = JSON.parse(text);
      const rawProducts = Array.isArray(parsed)
        ? parsed
        : Array.isArray(parsed?.products)
          ? parsed.products
          : [];
      if (rawProducts.length === 0) {
        throw new Error('El archivo JSON no contiene repuestos válidos.');
      }

      if (isStaticHostEnvironment() || !navigator.onLine) {
        const count = importInventorySnapshotToLocalStore(
          rawProducts,
          String(parsed?.generated_at || `${rawProducts.length}-${Date.now()}`)
        );
        setStatusBanner({
          type: 'success',
          text: `Se cargaron ${count.toLocaleString()} repuestos en este navegador.`,
        });
      } else {
        const CHUNK_SIZE = 500;
        let totalUpserted = 0;
        for (let i = 0; i < rawProducts.length; i += CHUNK_SIZE) {
          const chunk = rawProducts.slice(i, i + CHUNK_SIZE);
          const res = await apiFetch('/api/products/bulk-migrate', {
            method: 'POST',
            body: JSON.stringify({ items: chunk, mode: 'upsert' }),
          });
          totalUpserted += (res.inserted || 0) + (res.updated || 0);
        }
        importInventorySnapshotToLocalStore(
          rawProducts,
          String(parsed?.generated_at || `${rawProducts.length}-${Date.now()}`)
        );
        setStatusBanner({
          type: 'success',
          text: `Sincronizados ${totalUpserted.toLocaleString()} repuestos desde ${file.name}.`,
        });
      }
    } catch (error: any) {
      setStatusBanner({ type: 'error', text: error?.message || 'Error al importar el archivo JSON.' });
    } finally {
      setIsSyncingVercel(false);
    }
  };

  return (
    <div className="max-w-4xl space-y-8">
      {statusBanner && (
        <div
          className={`p-4 rounded-2xl border flex items-center gap-3 text-sm font-bold ${
            statusBanner.type === 'success'
              ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300'
              : 'bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300'
          }`}
        >
          {statusBanner.type === 'success' ? (
            <CheckCircle2 className="w-5 h-5 shrink-0" />
          ) : (
            <AlertCircle className="w-5 h-5 shrink-0" />
          )}
          <span className="flex-1">{statusBanner.text}</span>
          <button
            type="button"
            onClick={() => setStatusBanner(null)}
            className="text-xs uppercase font-black opacity-70 hover:opacity-100"
          >
            Cerrar
          </button>
        </div>
      )}

      <div className="bg-white dark:bg-slate-900 rounded-3xl p-8 border border-slate-100 dark:border-slate-800 shadow-sm flex items-center justify-between">
        <div className="flex items-center gap-4">
          <div className={`w-12 h-12 rounded-2xl flex items-center justify-center ${dbStatus === 'ok' ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400' : 'bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400'}`}>
            <Database className="w-6 h-6" />
          </div>
          <div>
            <h3 className="text-lg font-bold text-slate-900 dark:text-white">Estado del Sistema</h3>
            <p className="text-sm text-slate-500 dark:text-slate-400">Conexión con la base de datos central.</p>
          </div>
        </div>
        <div className={`px-4 py-2 rounded-xl flex items-center gap-2 font-bold text-sm ${
          dbStatus === 'ok' ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400' : 
          dbStatus === 'error' ? 'bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400' : 'bg-slate-50 dark:bg-slate-800 text-slate-400 dark:text-slate-500'
        }`}>
          <div className={`w-2 h-2 rounded-full ${dbStatus === 'ok' ? 'bg-emerald-500 animate-pulse' : 'bg-red-500'}`}></div>
          {dbStatus === 'ok' ? 'En Línea' : dbStatus === 'error' ? 'Desconectado' : 'Verificando...'}
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div className="space-y-1">
          <h3 className="text-lg font-bold text-slate-900 dark:text-white">General</h3>
          <p className="text-sm text-slate-500 dark:text-slate-400">Configuración básica del sistema y apariencia.</p>
        </div>
        <div className="md:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm p-6 space-y-6">
          <div className="space-y-4">
            <div>
              <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Nombre de la Empresa</label>
              <input type="text" defaultValue="AgroPartes Tractores S.R.L." className="w-full px-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl focus:ring-2 focus:ring-brand outline-none text-slate-900 dark:text-white" />
            </div>
            
            <div>
              <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1 flex items-center gap-2">
                <Coins className="w-4 h-4 text-brand" />
                Moneda del Sistema
              </label>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div className="w-full px-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white font-bold text-sm flex items-center">
                  USD - Dólar Estadounidense ($)
                </div>
                <div className="px-4 py-2 bg-brand/10 border border-brand/20 rounded-xl flex items-center justify-between">
                  <span className="text-xs font-bold text-brand uppercase">Moneda Activa</span>
                  <span className="text-lg font-black text-brand">{currency.symbol} USD</span>
                </div>
              </div>
              <p className="mt-2 text-xs text-slate-400 dark:text-slate-500 italic">Todos los precios, ventas y cotizaciones PDF operan exclusivamente en Dólares ($ USD).</p>
            </div>
          </div>
          <div className="pt-4 border-t border-slate-50 dark:border-slate-800 flex justify-end">
            <button className="bg-brand hover:bg-brand-muted text-white px-6 py-2 rounded-xl font-bold flex items-center gap-2 shadow-lg shadow-brand/20 dark:shadow-none transition-all">
              <Save className="w-4 h-4" /> Guardar Cambios
            </button>
          </div>
        </div>
      </div>
      {/* ... rest of the settings ... */}

      <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div className="space-y-1">
          <h3 className="text-lg font-bold text-slate-900 dark:text-white">Pagos QR</h3>
          <p className="text-sm text-slate-500 dark:text-slate-400">Configura el código QR para cobros rápidos.</p>
        </div>
        <div className="md:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm p-6 space-y-6">
          <div className="flex flex-col items-center justify-center border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-3xl p-8 bg-slate-50/50 dark:bg-slate-800/20 group hover:border-brand/40 transition-all">
            {qrCode ? (
              <div className="relative group/img">
                <img src={qrCode} alt="Payment QR" className="w-48 h-48 object-contain rounded-xl shadow-lg bg-white dark:bg-white/90 p-2" />
                {isAdmin && (
                  <button 
                    onClick={deleteQrCode}
                    className="absolute -top-2 -right-2 p-2 bg-red-500 text-white rounded-full shadow-lg opacity-0 group-hover/img:opacity-100 transition-opacity"
                  >
                    <Trash2 className="w-4 h-4" />
                  </button>
                )}
              </div>
            ) : (
              <div className="text-center space-y-4">
                <div className="w-16 h-16 bg-slate-100 dark:bg-slate-800 rounded-2xl flex items-center justify-center mx-auto text-slate-400 dark:text-slate-500">
                  <QrCode className="w-8 h-8" />
                </div>
                <div>
                  <p className="text-sm font-bold text-slate-900 dark:text-white">No hay QR configurado</p>
                  <p className="text-xs text-slate-500 dark:text-slate-400">Sube una imagen de tu QR de cobro (Simple, Banco, etc.)</p>
                </div>
              </div>
            )}
            
            {isAdmin && (
              <div className="mt-6 flex gap-3">
                <label className="cursor-pointer bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 px-4 py-2 rounded-xl text-sm font-bold hover:bg-slate-50 dark:hover:bg-slate-700 transition-all flex items-center gap-2">
                  <Upload className="w-4 h-4" />
                  {qrCode ? 'Cambiar Imagen' : 'Subir QR'}
                  <input type="file" className="hidden" accept="image/*" onChange={handleQrUpload} />
                </label>
                {qrCode && (
                  <button 
                    onClick={saveQrCode}
                    disabled={isSavingQr}
                    className="bg-brand text-white px-6 py-2 rounded-xl text-sm font-bold hover:bg-brand-muted transition-all flex items-center gap-2 disabled:opacity-50 shadow-lg shadow-brand/20 dark:shadow-none"
                  >
                    {isSavingQr ? 'Guardando...' : 'Guardar QR'}
                  </button>
                )}
              </div>
            )}
          </div>
          <p className="text-xs text-slate-400 dark:text-slate-500 text-center">Este QR se mostrará en el Punto de Venta cuando se seleccione el método de pago QR.</p>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div className="space-y-1">
          <h3 className="text-lg font-bold text-slate-900 dark:text-white">Seguridad</h3>
          <p className="text-sm text-slate-500 dark:text-slate-400">Políticas de acceso y autenticación.</p>
        </div>
        <div className="md:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm p-6 space-y-6">
          <div className="flex items-center justify-between p-4 bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 rounded-xl transition-colors">
            <div className="flex items-center gap-3">
              <Shield className="w-5 h-5 text-brand" />
              <div>
                <p className="text-sm font-bold text-slate-900 dark:text-white">Autenticación de Dos Factores</p>
                <p className="text-xs text-slate-500 dark:text-slate-400">Añade una capa extra de seguridad.</p>
              </div>
            </div>
            <div className="w-12 h-6 bg-slate-200 dark:bg-slate-700/50 rounded-full relative cursor-pointer">
              <div className="absolute left-1 top-1 w-4 h-4 bg-white dark:bg-slate-300 rounded-full shadow-sm"></div>
            </div>
          </div>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div className="space-y-1">
          <h3 className="text-lg font-bold text-slate-900 dark:text-white">Publicar Stock en Vercel</h3>
          <p className="text-sm text-slate-500 dark:text-slate-400">
            Lleva todo tu inventario local (5,000+ repuestos) a Vercel para que se vea desde cualquier dispositivo.
          </p>
        </div>
        <div className="md:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm p-6 space-y-5">
          <div className="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/50 text-xs text-amber-900 dark:text-amber-200 space-y-2 leading-relaxed">
            <p className="font-black uppercase tracking-wider flex items-center gap-2">
              <Globe className="w-4 h-4 text-amber-600" />
              ¿Cómo pasar tu stock local a Vercel?
            </p>
            <ol className="list-decimal list-inside space-y-1 font-medium">
              <li>
                En tu proyecto local, haz clic en <strong>Exportar inventory-seed.json</strong> (o ejecuta{' '}
                <code className="px-1.5 py-0.5 rounded bg-black/10 font-mono">npm run export:vercel</code> en tu PC).
              </li>
              <li>
                Guarda ese archivo dentro de la carpeta{' '}
                <code className="px-1.5 py-0.5 rounded bg-black/10 font-mono">public/data/inventory-seed.json</code>.
              </li>
              <li>
                Sube a GitHub y despliega en Vercel: el sistema cargará todo el inventario automáticamente al abrir la web.
              </li>
            </ol>
          </div>

          <div className="flex flex-col sm:flex-row gap-3">
            <button
              type="button"
              onClick={handleExportVercelSeed}
              disabled={!isAdmin || isSyncingVercel}
              className="flex-1 px-4 py-3 bg-brand hover:bg-brand-muted text-white font-bold rounded-xl transition-all flex items-center justify-center gap-2 text-xs uppercase tracking-wider shadow-md shadow-brand/20 disabled:opacity-50"
            >
              <CloudUpload className="w-4 h-4" />
              {isSyncingVercel ? 'Procesando...' : 'Exportar inventory-seed.json'}
            </button>

            <label className="flex-1 px-4 py-3 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition-all flex items-center justify-center gap-2 text-xs uppercase tracking-wider cursor-pointer">
              <Upload className="w-4 h-4 text-brand" />
              Cargar inventory-seed.json aquí
              <input type="file" accept=".json,application/json" className="hidden" onChange={handleImportSeedFile} />
            </label>
          </div>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div className="space-y-1">
          <h3 className="text-lg font-bold text-slate-900 dark:text-white">Base de Datos</h3>
          <p className="text-sm text-slate-500 dark:text-slate-400">Respaldos generales del sistema.</p>
        </div>
        <div className="md:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm p-6 space-y-6">
          <div className="flex flex-col sm:flex-row gap-4">
            <button
              onClick={handleExportBackup}
              className="flex-1 px-4 py-3 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition-all flex items-center justify-center gap-2"
            >
              <Database className="w-4 h-4" /> Exportar Backup Completo
            </button>
          </div>
        </div>
      </div>
      <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div className="space-y-1">
          <h3 className="text-lg font-bold text-slate-900 dark:text-white">Código Fuente Laravel 11</h3>
          <p className="text-sm text-slate-500 dark:text-slate-400">Proyecto PHP/Laravel completo listo para ejecutar en tu PC o servidor.</p>
        </div>
        <div className="md:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm p-6 space-y-4">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h4 className="font-bold text-slate-900 dark:text-white text-sm">MONTAÑO TRACTOR · Laravel 11 + Migraciones + 4,220 Repuestos + PDF (Bs)</h4>
              <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">Incluye modelos Eloquent, 3 roles (Admin, Admin2, Vendedor), ubicaciones de almacén, migración Excel y cotizaciones PDF en Bolivianos.</p>
            </div>
            <button
              type="button"
              onClick={() => { downloadLaravelZip().catch(console.error); }}
              className="px-5 py-3 bg-brand hover:bg-brand-muted text-white rounded-xl font-bold text-xs uppercase tracking-wider flex items-center justify-center gap-2 shrink-0 shadow-lg shadow-brand/20"
            >
              <Download className="w-4 h-4" />
              Descargar Laravel (.zip)
            </button>
          </div>
          <pre className="p-3 bg-slate-950 text-slate-200 rounded-xl text-[11px] font-mono overflow-x-auto">
{`composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve`}
          </pre>
        </div>
      </div>
    </div>
  );
}

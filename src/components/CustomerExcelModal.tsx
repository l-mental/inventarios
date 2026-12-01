import React, { useMemo, useRef, useState } from 'react';
import * as XLSX from 'xlsx';
import { useApi } from '../hooks/useApi';
import {
  CustomerColumnMapping,
  ParsedCustomerRow,
  SkippedCustomerRow,
  detectCustomerColumnMapping,
  downloadCustomersExcelTemplate,
  parseCustomerMigrationRows,
} from '../lib/customerExcelMigration';
import {
  AlertTriangle,
  CheckCircle2,
  Download,
  FileSpreadsheet,
  Upload,
  Users,
  X,
} from 'lucide-react';

interface CustomerExcelModalProps {
  isOpen: boolean;
  onClose: () => void;
  onCompleted: (summaryText: string) => void;
}

type ImportMode = 'upsert' | 'insert_only' | 'replace_all';
const ALL_SHEETS_KEY = '__ALL_SHEETS__';

export default function CustomerExcelModal({
  isOpen,
  onClose,
  onCompleted,
}: CustomerExcelModalProps) {
  const { apiFetch } = useApi();
  const fileRef = useRef<HTMLInputElement>(null);

  const [fileName, setFileName] = useState('');
  const [workbook, setWorkbook] = useState<XLSX.WorkBook | null>(null);
  const [sheetNames, setSheetNames] = useState<string[]>([]);
  const [selectedSheet, setSelectedSheet] = useState<string>(ALL_SHEETS_KEY);
  const [headerRowIndex, setHeaderRowIndex] = useState<number>(0);
  const [mapping, setMapping] = useState<CustomerColumnMapping | null>(null);
  const [sampleHeaders, setSampleHeaders] = useState<string[]>([]);
  const [mode, setMode] = useState<ImportMode>('upsert');
  const [migrating, setMigrating] = useState(false);
  const [progress, setProgress] = useState<{ current: number; total: number; label: string } | null>(null);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const loadSheetStats = (wb: XLSX.WorkBook, sheetKey: string) => {
    const firstSheetName = sheetKey === ALL_SHEETS_KEY ? wb.SheetNames[0] : sheetKey;
    const ws = wb.Sheets[firstSheetName];
    if (!ws) return;
    const rows = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '' }) as any[][];
    const detected = detectCustomerColumnMapping(rows);
    setHeaderRowIndex(detected.headerRowIndex);
    setMapping(detected.mapping);

    const hRow = detected.headerRowIndex >= 0 ? rows[detected.headerRowIndex] || [] : rows[0] || [];
    const maxCols = Math.max(hRow.length, 8);
    const labels: string[] = [];
    for (let i = 0; i < maxCols; i++) {
      const colLetter = XLSX.utils.encode_col(i);
      const cellText = String(hRow[i] ?? '').trim();
      labels.push(cellText ? `Col ${colLetter}: ${cellText.slice(0, 26)}` : `Col ${colLetter}`);
    }
    setSampleHeaders(labels);
  };

  const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setErrorMsg(null);
    setFileName(file.name);

    const reader = new FileReader();
    reader.onload = evt => {
      try {
        const data = evt.target?.result;
        const wb = XLSX.read(data, { type: 'array' });
        setWorkbook(wb);
        setSheetNames(wb.SheetNames);
        const initialSheet = wb.SheetNames.length > 1 ? ALL_SHEETS_KEY : wb.SheetNames[0];
        setSelectedSheet(initialSheet);
        loadSheetStats(wb, initialSheet);
      } catch (err: any) {
        setErrorMsg(err?.message || 'No se pudo leer el archivo Excel/CSV.');
      }
    };
    reader.readAsArrayBuffer(file);
  };

  const parsedResult = useMemo<{
    items: ParsedCustomerRow[];
    skippedRows: SkippedCustomerRow[];
  }>(() => {
    if (!workbook || !mapping) return { items: [], skippedRows: [] };
    const targetSheets = selectedSheet === ALL_SHEETS_KEY ? sheetNames : [selectedSheet];
    const allItems: ParsedCustomerRow[] = [];
    const allSkipped: SkippedCustomerRow[] = [];

    for (const sName of targetSheets) {
      const ws = workbook.Sheets[sName];
      if (!ws) continue;
      const rows = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '' }) as any[][];
      if (rows.length === 0) continue;

      const sheetDetected = detectCustomerColumnMapping(rows);
      const sheetHeaderIdx = sName === targetSheets[0] ? headerRowIndex : sheetDetected.headerRowIndex;
      const sheetMap = sName === targetSheets[0] ? mapping : sheetDetected.mapping;

      const parsed = parseCustomerMigrationRows(rows, sheetMap, sheetHeaderIdx, sName);
      allItems.push(...parsed.items);
      allSkipped.push(...parsed.skippedRows);
    }

    return { items: allItems, skippedRows: allSkipped };
  }, [workbook, sheetNames, selectedSheet, mapping, headerRowIndex]);

  if (!isOpen) return null;

  const handleRunImport = async () => {
    const items = parsedResult.items;
    if (items.length === 0) {
      setErrorMsg('No se detectaron clientes válidos para importar. Verifica el mapeo de columnas.');
      return;
    }

    setMigrating(true);
    setErrorMsg(null);
    const BATCH_SIZE = 1000;
    const totalBatches = Math.ceil(items.length / BATCH_SIZE);
    let totalInserted = 0;
    let totalUpdated = 0;
    let totalSkipped = 0;

    try {
      for (let b = 0; b < totalBatches; b++) {
        const chunk = items.slice(b * BATCH_SIZE, (b + 1) * BATCH_SIZE);
        setProgress({
          current: b + 1,
          total: totalBatches,
          label: `Importando lote ${b + 1} de ${totalBatches} (${Math.min((b + 1) * BATCH_SIZE, items.length)} / ${items.length} clientes)...`,
        });

        const res = await apiFetch('/api/customers/bulk-import', {
          method: 'POST',
          body: JSON.stringify({
            items: chunk,
            mode,
            clearFirst: b === 0 && mode === 'replace_all',
          }),
        });

        totalInserted += Number(res.inserted || 0);
        totalUpdated += Number(res.updated || 0);
        totalSkipped += Number(res.skipped || 0);
      }

      onCompleted(
        `Clientes importados desde Excel: ${totalInserted.toLocaleString()} nuevos, ${totalUpdated.toLocaleString()} actualizados, ${totalSkipped.toLocaleString()} omitidos.`
      );
      onClose();
    } catch (err: any) {
      setErrorMsg(err?.message || 'Error durante la importación masiva de clientes.');
    } finally {
      setMigrating(false);
      setProgress(null);
    }
  };

  const mappingFields: { key: keyof CustomerColumnMapping; label: string }[] = [
    { key: 'name', label: 'Nombre / Razón social *' },
    { key: 'ciPrimary', label: 'CI (campo principal)' },
    { key: 'phone', label: 'Teléfono / WhatsApp' },
    { key: 'ciExtra', label: 'CI (campo adicional)' },
    { key: 'address', label: 'Ubicación / Dirección' },
    { key: 'registeredAt', label: 'Fecha de registro' },
    { key: 'updatedAt', label: 'Fecha de actualización' },
    { key: 'email', label: 'Correo electrónico (opcional)' },
  ];

  return (
    <div className="fixed inset-0 bg-slate-950/75 backdrop-blur-sm z-50 flex items-center justify-center p-4">
      <div className="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-5xl max-h-[92vh] shadow-2xl border border-slate-200 dark:border-slate-800 flex flex-col overflow-hidden">
        <div className="p-5 bg-slate-950 text-white flex items-center justify-between shrink-0">
          <div className="flex items-center gap-3">
            <div className="p-2.5 bg-brand rounded-xl">
              <FileSpreadsheet className="w-5 h-5" />
            </div>
            <div>
              <h3 className="font-bold text-sm uppercase tracking-wide">
                Importar Clientes desde Excel (.xlsx / .csv)
              </h3>
              <p className="text-[11px] text-slate-400">
                Detecta automáticamente: N.º, Nombre / Razón social, CI principal, Teléfono, CI adicional, Ubicación y Fechas.
              </p>
            </div>
          </div>
          <button type="button" onClick={onClose} className="p-2 text-slate-400 hover:text-white rounded-lg">
            <X className="w-5 h-5" />
          </button>
        </div>

        <div className="flex-1 overflow-y-auto p-6 space-y-5 text-xs">
          {errorMsg && (
            <div className="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 font-semibold flex items-center gap-2">
              <AlertTriangle className="w-4 h-4 shrink-0" />
              <span>{errorMsg}</span>
            </div>
          )}

          {/* Upload & Template Bar */}
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4 items-stretch">
            <div
              onClick={() => fileRef.current?.click()}
              className="md:col-span-2 p-5 border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-brand rounded-xl cursor-pointer transition bg-slate-50 dark:bg-slate-800/40 flex items-center gap-4"
            >
              <input
                ref={fileRef}
                type="file"
                accept=".xlsx,.xls,.csv"
                onChange={handleFileChange}
                className="hidden"
              />
              <div className="p-3 rounded-xl bg-brand/10 text-brand shrink-0">
                <Upload className="w-6 h-6" />
              </div>
              <div className="min-w-0">
                <p className="font-bold text-slate-900 dark:text-white truncate">
                  {fileName ? `Archivo cargado: ${fileName}` : 'Haz clic aquí para seleccionar tu Excel de Clientes (.xlsx, .xls, .csv)'}
                </p>
                <p className="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                  Limpia automáticamente "N/A" en CI y convierte fechas DD/MM/AAAA o serie de Excel.
                </p>
              </div>
            </div>

            <div className="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-800 flex flex-col justify-between gap-2">
              <div>
                <p className="font-bold text-slate-900 dark:text-white">¿Necesitas una plantilla?</p>
                <p className="text-[11px] text-slate-500">Descarga el formato exacto de 8 columnas.</p>
              </div>
              <button
                type="button"
                onClick={downloadCustomersExcelTemplate}
                className="w-full py-2 px-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-brand rounded-lg font-semibold flex items-center justify-center gap-1.5"
              >
                <Download className="w-3.5 h-3.5" />
                Descargar plantilla
              </button>
            </div>
          </div>

          {workbook && mapping && (
            <>
              {/* Sheet & Mode Controls */}
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div className="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-800 space-y-2">
                  <label className="block font-bold text-slate-700 dark:text-slate-300">Hoja del libro Excel</label>
                  <select
                    value={selectedSheet}
                    onChange={e => {
                      setSelectedSheet(e.target.value);
                      loadSheetStats(workbook, e.target.value);
                    }}
                    className="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg font-semibold"
                  >
                    {sheetNames.length > 1 && <option value={ALL_SHEETS_KEY}>Todas las hojas ({sheetNames.length})</option>}
                    {sheetNames.map(name => (
                      <option key={name} value={name}>{name}</option>
                    ))}
                  </select>
                </div>

                <div className="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-800 space-y-2">
                  <label className="block font-bold text-slate-700 dark:text-slate-300">Modo de importación</label>
                  <select
                    value={mode}
                    onChange={e => setMode(e.target.value as ImportMode)}
                    className="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg font-semibold"
                  >
                    <option value="upsert">Actualizar existentes y agregar nuevos (Recomendado)</option>
                    <option value="insert_only">Solo agregar nuevos (No modificar existentes)</option>
                    <option value="replace_all">Limpiar directorio sin historial y cargar desde cero</option>
                  </select>
                </div>
              </div>

              {/* Column Mapping */}
              <div className="p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                <div className="flex items-center justify-between">
                  <p className="font-bold text-slate-900 dark:text-white">Mapeo automático de columnas detectadas</p>
                  <span className="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                    {parsedResult.items.length.toLocaleString()} clientes listos · {parsedResult.skippedRows.length} filas omitidas
                  </span>
                </div>
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                  {mappingFields.map(f => (
                    <div key={f.key}>
                      <label className="block text-[11px] font-medium text-slate-500 mb-1">{f.label}</label>
                      <select
                        value={mapping[f.key]}
                        onChange={e => setMapping({ ...mapping, [f.key]: Number(e.target.value) })}
                        className="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-[11px] font-semibold"
                      >
                        <option value={-1}>-- No usar --</option>
                        {sampleHeaders.map((lbl, idx) => (
                          <option key={idx} value={idx}>{lbl}</option>
                        ))}
                      </select>
                    </div>
                  ))}
                </div>
              </div>

              {/* Preview Table */}
              <div className="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                <div className="px-4 py-2.5 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                  <span className="font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                    <Users className="w-4 h-4 text-brand" />
                    Vista previa (primeros 8 registros)
                  </span>
                  <span className="text-[11px] text-slate-400">Los valores "N/A" en CI se limpian automáticamente</span>
                </div>
                <div className="overflow-x-auto">
                  <table className="w-full text-left text-[11px]">
                    <thead className="bg-slate-100 dark:bg-slate-800 text-slate-500 font-semibold">
                      <tr>
                        <th className="px-3 py-2">#</th>
                        <th className="px-3 py-2">Nombre / Razón social</th>
                        <th className="px-3 py-2">CI / NIT</th>
                        <th className="px-3 py-2">Teléfono</th>
                        <th className="px-3 py-2">Ubicación</th>
                        <th className="px-3 py-2">F. Registro</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                      {parsedResult.items.slice(0, 8).map((row, idx) => (
                        <tr key={idx}>
                          <td className="px-3 py-2 font-mono text-slate-400">{row.rowNumber}</td>
                          <td className="px-3 py-2 font-bold text-slate-900 dark:text-white">{row.name}</td>
                          <td className="px-3 py-2 font-mono">{row.ci_nit || '-'}</td>
                          <td className="px-3 py-2 font-mono">{row.phone || '-'}</td>
                          <td className="px-3 py-2">{row.address || '-'}</td>
                          <td className="px-3 py-2 font-mono text-slate-500">{row.registered_at || '-'}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </>
          )}

          {progress && (
            <div className="p-4 rounded-xl bg-brand/5 border border-brand/20 space-y-2">
              <div className="flex justify-between font-bold text-brand">
                <span>{progress.label}</span>
                <span>{Math.round((progress.current / progress.total) * 100)}%</span>
              </div>
              <div className="w-full h-2 bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
                <div
                  className="h-full bg-brand transition-all duration-300"
                  style={{ width: `${(progress.current / progress.total) * 100}%` }}
                />
              </div>
            </div>
          )}
        </div>

        <div className="p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/60 flex items-center justify-end gap-3 shrink-0">
          <button
            type="button"
            onClick={onClose}
            disabled={migrating}
            className="px-4 py-2.5 border border-slate-200 dark:border-slate-700 rounded-xl font-bold text-xs text-slate-600 dark:text-slate-300"
          >
            Cancelar
          </button>
          <button
            type="button"
            onClick={handleRunImport}
            disabled={!workbook || parsedResult.items.length === 0 || migrating}
            className="px-6 py-2.5 bg-brand hover:bg-brand-muted disabled:opacity-40 text-white rounded-xl font-bold text-xs flex items-center gap-2 transition"
          >
            <CheckCircle2 className="w-4 h-4" />
            {migrating
              ? 'Importando clientes...'
              : `Importar ${parsedResult.items.length.toLocaleString()} clientes`}
          </button>
        </div>
      </div>
    </div>
  );
}

import React, { useMemo, useRef, useState } from 'react';
import * as XLSX from 'xlsx';
import { useApi } from '../hooks/useApi';
import {
  ColumnMapping,
  ParsedMigrationItem,
  SkippedMigrationRow,
  detectColumnMapping,
  formatLocationCode,
  parseMigrationRows,
} from '../lib/excelMigration';
import {
  AlertTriangle,
  CheckCircle2,
  Database,
  FileSpreadsheet,
  MapPin,
  RefreshCw,
  Upload,
  X,
} from 'lucide-react';

interface ExcelMigrationModalProps {
  isOpen: boolean;
  onClose: () => void;
  onCompleted: (summaryText: string) => void;
}

type ImportMode = 'upsert' | 'insert_only' | 'replace_all';

const ALL_SHEETS_KEY = '__ALL_SHEETS__';

export default function ExcelMigrationModal({
  isOpen,
  onClose,
  onCompleted,
}: ExcelMigrationModalProps) {
  const { apiFetch } = useApi();
  const fileRef = useRef<HTMLInputElement>(null);

  const [fileName, setFileName] = useState('');
  const [workbook, setWorkbook] = useState<XLSX.WorkBook | null>(null);
  const [sheetNames, setSheetNames] = useState<string[]>([]);
  const [selectedSheet, setSelectedSheet] = useState<string>(ALL_SHEETS_KEY);
  const [headerRowIndex, setHeaderRowIndex] = useState<number>(0);
  const [mapping, setMapping] = useState<ColumnMapping | null>(null);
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
    const detected = detectColumnMapping(rows);
    setHeaderRowIndex(detected.headerRowIndex);
    setMapping(detected.mapping);

    const hRow =
      detected.headerRowIndex >= 0
        ? rows[detected.headerRowIndex] || []
        : rows[0] || [];
    const maxCols = Math.max(hRow.length, 10);
    const labels: string[] = [];
    for (let i = 0; i < maxCols; i++) {
      const colLetter = XLSX.utils.encode_col(i);
      const cellText = String(hRow[i] ?? '').trim();
      labels.push(cellText ? `Col ${colLetter}: ${cellText.slice(0, 22)}` : `Col ${colLetter}`);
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
    items: ParsedMigrationItem[];
    skippedRows: SkippedMigrationRow[];
  }>(() => {
    if (!workbook || !mapping) return { items: [], skippedRows: [] };
    const targetSheets = selectedSheet === ALL_SHEETS_KEY ? sheetNames : [selectedSheet];
    const allItems: ParsedMigrationItem[] = [];
    const allSkipped: SkippedMigrationRow[] = [];

    for (const sName of targetSheets) {
      const ws = workbook.Sheets[sName];
      if (!ws) continue;
      const rows = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '' }) as any[][];
      if (rows.length === 0) continue;

      const sheetHeaderIdx =
        sName === targetSheets[0] ? headerRowIndex : detectColumnMapping(rows).headerRowIndex;
      const sheetMap =
        sName === targetSheets[0] ? mapping : detectColumnMapping(rows).mapping;

      const parsed = parseMigrationRows(rows, sheetMap, sheetHeaderIdx, sName);
      allItems.push(...parsed.items);
      allSkipped.push(...parsed.skippedRows);
    }

    return { items: allItems, skippedRows: allSkipped };
  }, [workbook, sheetNames, selectedSheet, mapping, headerRowIndex]);

  if (!isOpen) return null;

  const handleRunMigration = async () => {
    const items = parsedResult.items;
    if (items.length === 0) {
      setErrorMsg('No hay repuestos válidos para migrar. Revisa el mapeo de columnas.');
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
          label: `Migrando lote ${b + 1} de ${totalBatches} (${Math.min((b + 1) * BATCH_SIZE, items.length)} / ${items.length} repuestos)...`,
        });

        const res = await apiFetch('/api/products/bulk-import', {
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
        `Migración masiva completada: ${totalInserted.toLocaleString()} nuevos, ${totalUpdated.toLocaleString()} actualizados, ${totalSkipped.toLocaleString()} omitidos.`
      );
      onClose();
    } catch (err: any) {
      setErrorMsg(err?.message || 'Error durante la migración masiva.');
    } finally {
      setMigrating(false);
      setProgress(null);
    }
  };

  const mappingFields: { key: keyof ColumnMapping; label: string }[] = [
    { key: 'code', label: 'Código Interno (ej. 1012)' },
    { key: 'description', label: 'Descripción / Nombre' },
    { key: 'location', label: 'Ubicación Completa (ej. E7-F0-C1-B)' },
    { key: 'price', label: 'Precio USD (ej. USD 45,00)' },
    { key: 'stock', label: 'Cantidad / Stock' },
    { key: 'oem', label: 'Códigos OEM / Fabricante' },
    { key: 'application', label: 'Aplicación / Modelo Tractor' },
  ];

  return (
    <div className="fixed inset-0 bg-slate-950/85 backdrop-blur-md z-[130] flex items-center justify-center p-3 sm:p-5">
      <div className="bg-white dark:bg-slate-900 w-full max-w-6xl max-h-[92vh] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 flex flex-col overflow-hidden">
        {/* Header */}
        <div className="px-5 py-4 bg-slate-900 text-white flex items-center justify-between gap-3 border-b border-slate-800 shrink-0">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-brand flex items-center justify-center shadow-lg shadow-brand/25">
              <FileSpreadsheet className="w-5 h-5 text-white" />
            </div>
            <div>
              <h2 className="font-display font-black uppercase tracking-wide text-sm sm:text-base">
                Asistente de Migración Masiva Excel (5,000+ Repuestos)
              </h2>
              <p className="text-[10px] text-slate-400 uppercase tracking-widest">
                Detecta precios USD, códigos OEM, separación automática Estante-Fila-Casillero-Lado y carga por lotes rápidos
              </p>
            </div>
          </div>

          <button
            type="button"
            disabled={migrating}
            onClick={onClose}
            className="px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-[10px] font-black uppercase tracking-wider flex items-center gap-1.5 disabled:opacity-50"
          >
            <X className="w-4 h-4" />
            Cerrar
          </button>
        </div>

        {/* Body */}
        <div className="flex-1 overflow-y-auto custom-scrollbar p-4 sm:p-6 space-y-5">
          {errorMsg && (
            <div className="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-bold flex items-center gap-2">
              <AlertTriangle className="w-4 h-4 shrink-0" />
              <span>{errorMsg}</span>
            </div>
          )}

          {/* Upload Zone */}
          <div className="p-5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border-2 border-dashed border-slate-300 dark:border-slate-700 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div className="space-y-1">
              <p className="text-xs font-black uppercase text-slate-800 dark:text-white">
                {fileName ? `Archivo cargado: ${fileName}` : '1. Selecciona tu archivo Excel (.xlsx / .xls / .csv)'}
              </p>
              <p className="text-[11px] text-slate-500 dark:text-slate-400">
                Compatible con tu hoja actual (PRECIO USD, OEM, UBICACIÓN <span className="font-mono font-bold">E7-F0-C1-B</span>, Código, Descripción, Aplicación, Cantidad). Los títulos <span className="font-mono">ESTANTE X FILA Y</span> y filas <span className="font-mono">LIBRE</span> se omiten automáticamente.
              </p>
            </div>

            <div>
              <input
                ref={fileRef}
                type="file"
                accept=".xlsx,.xls,.csv"
                onChange={handleFileChange}
                className="hidden"
              />
              <button
                type="button"
                disabled={migrating}
                onClick={() => fileRef.current?.click()}
                className="px-5 py-3 bg-brand hover:bg-brand/90 text-white rounded-xl font-black uppercase tracking-wider text-xs flex items-center gap-2 shadow-lg shadow-brand/20 whitespace-nowrap disabled:opacity-50"
              >
                <Upload className="w-4 h-4" />
                {fileName ? 'Cambiar Archivo Excel' : 'Seleccionar Excel'}
              </button>
            </div>
          </div>

          {workbook && mapping && (
            <>
              {/* Sheet selector + Stats */}
              <div className="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div className="lg:col-span-4 p-4 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                  <label className="block text-[10px] font-black uppercase text-slate-400">
                    Hoja del Libro Excel ({sheetNames.length} disponibles)
                  </label>
                  <select
                    value={selectedSheet}
                    onChange={e => {
                      setSelectedSheet(e.target.value);
                      loadSheetStats(workbook, e.target.value);
                    }}
                    className="tech-input py-2 text-xs font-bold"
                  >
                    {sheetNames.length > 1 && (
                      <option value={ALL_SHEETS_KEY}>
                        Todas las hojas ({sheetNames.join(', ')})
                      </option>
                    )}
                    {sheetNames.map(s => (
                      <option key={s} value={s}>
                        Hoja: {s}
                      </option>
                    ))}
                  </select>
                </div>

                <div className="lg:col-span-8 grid grid-cols-3 gap-3">
                  <div className="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                    <p className="text-[10px] font-black uppercase text-emerald-700 dark:text-emerald-400">
                      Repuestos Listos
                    </p>
                    <p className="text-2xl font-display font-black text-emerald-700 dark:text-emerald-300 tabular-nums mt-0.5">
                      {parsedResult.items.length.toLocaleString()}
                    </p>
                  </div>
                  <div className="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
                    <p className="text-[10px] font-black uppercase text-amber-700 dark:text-amber-400">
                      Títulos / LIBRE Omitidos
                    </p>
                    <p className="text-2xl font-display font-black text-amber-700 dark:text-amber-300 tabular-nums mt-0.5">
                      {parsedResult.skippedRows.length.toLocaleString()}
                    </p>
                  </div>
                  <div className="p-4 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800">
                    <p className="text-[10px] font-black uppercase text-blue-700 dark:text-blue-400">
                      Con Ubicación (4 Partes)
                    </p>
                    <p className="text-2xl font-display font-black text-blue-700 dark:text-blue-300 tabular-nums mt-0.5">
                      {parsedResult.items.filter(i => i.location_shelf).length.toLocaleString()}
                    </p>
                  </div>
                </div>
              </div>

              {/* Column Mapping Override */}
              <div className="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <p className="text-xs font-black uppercase text-slate-800 dark:text-white">
                    2. Columnas Detectadas Automáticamente (ajusta si alguna columna difiere)
                  </p>
                  <div className="flex items-center gap-2 text-[10px] font-bold text-slate-500">
                    <span>Fila de encabezados:</span>
                    <select
                      value={headerRowIndex}
                      onChange={e => setHeaderRowIndex(Number(e.target.value))}
                      className="px-2 py-1 rounded bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 font-mono"
                    >
                      <option value={-1}>Sin encabezado (leer desde fila 1)</option>
                      {[0, 1, 2, 3, 4].map(idx => (
                        <option key={idx} value={idx}>
                          Fila {idx + 1}
                        </option>
                      ))}
                    </select>
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                  {mappingFields.map(f => (
                    <div key={f.key}>
                      <label className="block text-[9px] font-black uppercase text-slate-500 mb-1">
                        {f.label}
                      </label>
                      <select
                        value={mapping[f.key]}
                        onChange={e =>
                          setMapping(prev => (prev ? { ...prev, [f.key]: Number(e.target.value) } : prev))
                        }
                        className="tech-input py-1.5 text-xs font-semibold"
                      >
                        <option value={-1}>-- No usar --</option>
                        {sampleHeaders.map((lbl, idx) => (
                          <option key={idx} value={idx}>
                            {lbl}
                          </option>
                        ))}
                      </select>
                    </div>
                  ))}
                </div>
              </div>

              {/* Preview Table (First 12 Valid Items) */}
              <div className="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                <div className="px-4 py-2.5 bg-slate-100 dark:bg-slate-800 flex items-center justify-between">
                  <span className="text-[10px] font-black uppercase tracking-wider text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                    <MapPin className="w-3.5 h-3.5 text-brand" />
                    Vista Previa (primeros 12 repuestos procesados con Estante / Fila / Casillero / Lado)
                  </span>
                </div>
                <div className="overflow-x-auto">
                  <table className="w-full text-left border-collapse text-[11px]">
                    <thead>
                      <tr className="bg-slate-50 dark:bg-slate-900 text-slate-500 border-b border-slate-200 dark:border-slate-800">
                        <th className="px-3 py-2 font-black uppercase">Código</th>
                        <th className="px-3 py-2 font-black uppercase">Descripción</th>
                        <th className="px-3 py-2 font-black uppercase">Estante</th>
                        <th className="px-3 py-2 font-black uppercase">Fila</th>
                        <th className="px-3 py-2 font-black uppercase">Casillero</th>
                        <th className="px-3 py-2 font-black uppercase">Lado</th>
                        <th className="px-3 py-2 font-black uppercase text-right">Precio USD</th>
                        <th className="px-3 py-2 font-black uppercase text-right">Stock</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                      {parsedResult.items.slice(0, 12).map((item, idx) => (
                        <tr key={idx} className="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                          <td className="px-3 py-2 font-mono font-bold text-brand whitespace-nowrap">
                            {item.barcode}
                          </td>
                          <td className="px-3 py-2 max-w-[260px] truncate font-semibold text-slate-800 dark:text-slate-100">
                            {item.name}
                          </td>
                          <td className="px-3 py-2 font-mono font-bold">{item.location_shelf || '-'}</td>
                          <td className="px-3 py-2 font-mono font-bold">{item.location_row || '-'}</td>
                          <td className="px-3 py-2 font-mono font-bold">{item.location_bin || '-'}</td>
                          <td className="px-3 py-2 font-mono font-bold">{item.location_side || '-'}</td>
                          <td className="px-3 py-2 font-mono font-bold text-right text-emerald-600 dark:text-emerald-400">
                            ${item.price.toFixed(2)}
                          </td>
                          <td className="px-3 py-2 font-mono font-bold text-right">{item.stock}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>

              {/* Migration Mode & Launch */}
              <div className="p-4 rounded-xl bg-slate-900 text-white space-y-4">
                <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                  <button
                    type="button"
                    onClick={() => setMode('upsert')}
                    className={`p-3 rounded-xl border text-left transition-all ${
                      mode === 'upsert'
                        ? 'border-brand bg-brand/20'
                        : 'border-slate-700 bg-slate-800/60 hover:border-slate-600'
                    }`}
                  >
                    <p className="text-xs font-black uppercase">1. Actualizar / Agregar (Recomendado)</p>
                    <p className="text-[10px] text-slate-300 mt-0.5">
                      Si el código ya existe, actualiza su precio USD, stock y ubicación; si es nuevo, lo crea.
                    </p>
                  </button>

                  <button
                    type="button"
                    onClick={() => setMode('insert_only')}
                    className={`p-3 rounded-xl border text-left transition-all ${
                      mode === 'insert_only'
                        ? 'border-brand bg-brand/20'
                        : 'border-slate-700 bg-slate-800/60 hover:border-slate-600'
                    }`}
                  >
                    <p className="text-xs font-black uppercase">2. Solo Agregar Nuevos</p>
                    <p className="text-[10px] text-slate-300 mt-0.5">
                      No toca códigos ya existentes en el sistema; únicamente inserta los nuevos del Excel.
                    </p>
                  </button>

                  <button
                    type="button"
                    onClick={() => setMode('replace_all')}
                    className={`p-3 rounded-xl border text-left transition-all ${
                      mode === 'replace_all'
                        ? 'border-rose-500 bg-rose-500/20'
                        : 'border-slate-700 bg-slate-800/60 hover:border-slate-600'
                    }`}
                  >
                    <p className="text-xs font-black uppercase text-rose-300">3. Reemplazar Catálogo Inicial</p>
                    <p className="text-[10px] text-slate-300 mt-0.5">
                      Desactiva el catálogo demo anterior y carga únicamente los {parsedResult.items.length.toLocaleString()} repuestos de tu Excel.
                    </p>
                  </button>
                </div>

                {progress && (
                  <div className="space-y-1.5">
                    <div className="flex justify-between text-xs font-mono text-emerald-300">
                      <span>{progress.label}</span>
                      <span>{Math.round((progress.current / progress.total) * 100)}%</span>
                    </div>
                    <div className="w-full h-2.5 bg-slate-800 rounded-full overflow-hidden">
                      <div
                        className="h-full bg-brand transition-all"
                        style={{ width: `${Math.round((progress.current / progress.total) * 100)}%` }}
                      />
                    </div>
                  </div>
                )}

                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-slate-800">
                  <p className="text-xs text-slate-300">
                    Ejemplo primera ubicación detectada:{' '}
                    <span className="font-mono font-bold text-amber-300">
                      {parsedResult.items[0] ? formatLocationCode(parsedResult.items[0]) || 'Sin ubicación' : '-'}
                    </span>
                  </p>
                  <button
                    type="button"
                    disabled={migrating || parsedResult.items.length === 0}
                    onClick={handleRunMigration}
                    className="px-6 py-3.5 bg-brand hover:bg-brand/90 text-white rounded-xl font-black uppercase tracking-widest text-xs flex items-center justify-center gap-2 shadow-lg shadow-brand/25 disabled:opacity-50"
                  >
                    {migrating ? <RefreshCw className="w-4 h-4 animate-spin" /> : <Database className="w-4 h-4" />}
                    {migrating
                      ? 'Migrando Datos...'
                      : `Migrar ${parsedResult.items.length.toLocaleString()} Repuestos Ahora`}
                  </button>
                </div>
              </div>
            </>
          )}

          {!workbook && (
            <div className="p-4 rounded-xl bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/50 text-xs text-blue-800 dark:text-blue-200 flex items-start gap-3">
              <CheckCircle2 className="w-5 h-5 shrink-0 text-blue-600 mt-0.5" />
              <div className="space-y-1">
                <p className="font-black uppercase">¿Cómo migrar tus 5,000+ datos sin errores?</p>
                <p>
                  Solo sube tu archivo Excel tal como lo tienes en la imagen. El asistente lee los precios <span className="font-mono font-bold">USD 45,00</span>, separa automáticamente cada código <span className="font-mono font-bold">E7-F0-C1-B</span> en <strong>Estante (E7) · Fila (F0) · Casillero (C1) · Lado (B)</strong>, ignora filas vacías o separadores <span className="font-mono">ESTANTE X FILA Y</span>, y guarda todo en lotes de 1,000 registros en cuestión de segundos.
                </p>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}

import * as XLSX from 'xlsx';

export interface CustomerColumnMapping {
  rowNumber: number;
  name: number;
  ciPrimary: number;
  phone: number;
  ciExtra: number;
  address: number;
  registeredAt: number;
  updatedAt: number;
  email: number;
}

export interface ParsedCustomerRow {
  rowNumber: number;
  name: string;
  ci_nit: string;
  ci_extra: string;
  phone: string;
  address: string;
  email: string;
  registered_at: string;
  updated_at: string;
}

export interface SkippedCustomerRow {
  rowIndex: number;
  sheetName: string;
  reason: string;
}

const normalizeHeader = (val: unknown): string =>
  String(val ?? '')
    .trim()
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9]+/g, ' ')
    .trim();

export const cleanCiValue = (val: unknown): string => {
  const s = String(val ?? '').trim();
  if (!s) return '';
  const upper = s.toUpperCase();
  if (upper === 'N/A' || upper === 'NA' || upper === 'S/N' || upper === 'SN' || upper === '-' || upper === '0') {
    return '';
  }
  return s;
};

export const cleanTextValue = (val: unknown): string => {
  const s = String(val ?? '').trim();
  if (!s) return '';
  const upper = s.toUpperCase();
  if (upper === 'N/A' || upper === 'NA') return '';
  return s;
};

export const parseExcelDateToIso = (val: unknown): string => {
  if (val === null || val === undefined || val === '') return '';
  if (typeof val === 'number' && Number.isFinite(val) && val > 20000 && val < 90000) {
    const parsed = XLSX.SSF.parse_date_code(val);
    if (parsed && parsed.y && parsed.m && parsed.d) {
      return `${String(parsed.y).padStart(4, '0')}-${String(parsed.m).padStart(2, '0')}-${String(parsed.d).padStart(2, '0')}`;
    }
  }
  if (val instanceof Date && !Number.isNaN(val.getTime())) {
    return val.toISOString().slice(0, 10);
  }
  const str = String(val).trim();
  if (!str) return '';
  // DD/MM/YYYY or D/M/YYYY
  const dmy = str.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})/);
  if (dmy) {
    const dd = dmy[1].padStart(2, '0');
    const mm = dmy[2].padStart(2, '0');
    const yyyy = dmy[3].length === 2 ? `20${dmy[3]}` : dmy[3];
    return `${yyyy}-${mm}-${dd}`;
  }
  // YYYY-MM-DD
  const ymd = str.match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/);
  if (ymd) {
    return `${ymd[1]}-${ymd[2].padStart(2, '0')}-${ymd[3].padStart(2, '0')}`;
  }
  return '';
};

export function detectCustomerColumnMapping(rows: any[][]): {
  headerRowIndex: number;
  mapping: CustomerColumnMapping;
} {
  const emptyMap: CustomerColumnMapping = {
    rowNumber: -1,
    name: -1,
    ciPrimary: -1,
    phone: -1,
    ciExtra: -1,
    address: -1,
    registeredAt: -1,
    updatedAt: -1,
    email: -1,
  };

  let bestIdx = -1;
  let bestScore = 0;

  const limit = Math.min(rows.length, 20);
  for (let r = 0; r < limit; r++) {
    const row = rows[r] || [];
    let score = 0;
    for (let c = 0; c < row.length; c++) {
      const h = normalizeHeader(row[c]);
      if (!h) continue;
      if (h.includes('nombre') || h.includes('razon social') || h.includes('cliente')) score += 3;
      if (h.includes('telefono') || h.includes('celular') || h.includes('whatsapp') || h.includes('tel')) score += 2;
      if (h.includes('ubicacion') || h.includes('direccion') || h.includes('ciudad')) score += 2;
      if (h.includes('ci') || h.includes('nit') || h.includes('carnet') || h.includes('documento')) score += 2;
      if (h.includes('fecha')) score += 1;
    }
    if (score > bestScore) {
      bestScore = score;
      bestIdx = r;
    }
  }

  if (bestIdx === -1 || bestScore < 3) {
    // Fallback to exact layout from Montaño Customers Excel:
    // Col A: N.º | Col B: Nombre / Razón social | Col C: CI (campo principal) | Col D: Teléfono | Col E: CI (campo adicional) | Col F: Ubicación | Col G: Fecha de registro | Col H: Fecha de actualización
    return {
      headerRowIndex: -1,
      mapping: {
        rowNumber: 0,
        name: 1,
        ciPrimary: 2,
        phone: 3,
        ciExtra: 4,
        address: 5,
        registeredAt: 6,
        updatedAt: 7,
        email: -1,
      },
    };
  }

  const hRow = rows[bestIdx] || [];
  const mapping = { ...emptyMap };

  hRow.forEach((cell, idx) => {
    const h = normalizeHeader(cell);
    if (!h) return;

    if (h === 'n' || h === 'no' || h === 'nro' || h === 'n o' || h === 'numero' || h === 'item') {
      if (mapping.rowNumber === -1) mapping.rowNumber = idx;
      return;
    }
    if (h.includes('nombre') || h.includes('razon social') || h === 'cliente') {
      if (mapping.name === -1) mapping.name = idx;
      return;
    }
    if (h.includes('adicional') || h.includes('extra') || h.includes('secundario')) {
      if (mapping.ciExtra === -1) mapping.ciExtra = idx;
      return;
    }
    if (h.includes('ci') || h.includes('nit') || h.includes('carnet') || h.includes('documento')) {
      if (mapping.ciPrimary === -1) mapping.ciPrimary = idx;
      else if (mapping.ciExtra === -1) mapping.ciExtra = idx;
      return;
    }
    if (h.includes('telefono') || h.includes('celular') || h.includes('whatsapp') || h.includes('fono') || h === 'tel') {
      if (mapping.phone === -1) mapping.phone = idx;
      return;
    }
    if (h.includes('ubicacion') || h.includes('direccion') || h.includes('ciudad') || h.includes('lugar')) {
      if (mapping.address === -1) mapping.address = idx;
      return;
    }
    if (h.includes('actualizacion') || h.includes('modificacion')) {
      if (mapping.updatedAt === -1) mapping.updatedAt = idx;
      return;
    }
    if (h.includes('registro') || h.includes('alta') || h.includes('creacion') || h === 'fecha') {
      if (mapping.registeredAt === -1) mapping.registeredAt = idx;
      return;
    }
    if (h.includes('correo') || h.includes('email') || h.includes('mail')) {
      if (mapping.email === -1) mapping.email = idx;
    }
  });

  if (mapping.name === -1) mapping.name = 1;
  return { headerRowIndex: bestIdx, mapping };
}

export function parseCustomerMigrationRows(
  rows: any[][],
  mapping: CustomerColumnMapping,
  headerRowIndex: number,
  sheetName: string
): { items: ParsedCustomerRow[]; skippedRows: SkippedCustomerRow[] } {
  const items: ParsedCustomerRow[] = [];
  const skippedRows: SkippedCustomerRow[] = [];

  const startIdx = headerRowIndex >= 0 ? headerRowIndex + 1 : 0;
  for (let i = startIdx; i < rows.length; i++) {
    const row = rows[i] || [];
    const hasAnyValue = row.some(cell => String(cell ?? '').trim() !== '');
    if (!hasAnyValue) continue;

    const rawName = mapping.name >= 0 ? row[mapping.name] : '';
    const name = cleanTextValue(rawName);

    if (!name) {
      skippedRows.push({
        rowIndex: i + 1,
        sheetName,
        reason: 'Sin Nombre / Razón social',
      });
      continue;
    }

    // Skip repeated header lines if pasted mid-sheet
    const normName = normalizeHeader(name);
    if (normName === 'nombre razon social' || normName === 'nombre' || normName === 'cliente') {
      continue;
    }

    const ciPrimary = mapping.ciPrimary >= 0 ? cleanCiValue(row[mapping.ciPrimary]) : '';
    const ciAdditional = mapping.ciExtra >= 0 ? cleanCiValue(row[mapping.ciExtra]) : '';
    const ciNit = ciPrimary || ciAdditional;
    const ciExtra = ciAdditional && ciAdditional !== ciNit ? ciAdditional : ciAdditional;

    const phone = mapping.phone >= 0 ? cleanTextValue(row[mapping.phone]) : '';
    const address = mapping.address >= 0 ? cleanTextValue(row[mapping.address]) : '';
    const email = mapping.email >= 0 ? cleanTextValue(row[mapping.email]) : '';
    const registeredAt = mapping.registeredAt >= 0 ? parseExcelDateToIso(row[mapping.registeredAt]) : '';
    const updatedAt = mapping.updatedAt >= 0 ? parseExcelDateToIso(row[mapping.updatedAt]) : '';
    const rowNumber =
      mapping.rowNumber >= 0 && Number.isFinite(Number(row[mapping.rowNumber]))
        ? Number(row[mapping.rowNumber])
        : items.length + 1;

    items.push({
      rowNumber,
      name: name.toUpperCase(),
      ci_nit: ciNit,
      ci_extra: ciExtra,
      phone,
      address: address.toUpperCase(),
      email,
      registered_at: registeredAt,
      updated_at: updatedAt,
    });
  }

  return { items, skippedRows };
}

export function downloadCustomersExcelTemplate() {
  const sampleRows = [
    {
      'N.º': 1,
      'Nombre / Razón social': 'SILVESTRE BLASS MAMANI',
      'CI (campo principal)': 'N/A',
      'Teléfono': '72495433',
      'CI (campo adicional)': 'N/A',
      'Ubicación': 'POTOSI - UYUNI',
      'Fecha de registro': '28/11/2026',
      'Fecha de actualización': '28/11/2026',
    },
    {
      'N.º': 2,
      'Nombre / Razón social': 'NESTOR MIRABAL MAMANI',
      'CI (campo principal)': '7407178',
      'Teléfono': '+591 76143674',
      'CI (campo adicional)': '7407178',
      'Ubicación': 'SAN FRANCISCO DE ANZALDO / ORURO',
      'Fecha de registro': '14/11/2026',
      'Fecha de actualización': '14/11/2026',
    },
  ];
  const ws = XLSX.utils.json_to_sheet(sampleRows);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, 'Clientes');
  XLSX.writeFile(wb, 'Plantilla_Importacion_Clientes_Montano.xlsx');
}

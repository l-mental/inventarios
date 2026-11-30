import { TRACTOR_BRANDS } from '../data/tractorPartsCatalog';

export interface ParsedLocation {
  shelf: string;
  row: string;
  bin: string;
  side: string;
}

export interface ColumnMapping {
  price: number;
  cost: number;
  oem: number;
  location: number;
  shelf: number;
  row: number;
  bin: number;
  side: number;
  code: number;
  description: number;
  application: number;
  stock: number;
  minStock: number;
  brand: number;
  category: number;
  unit: number;
  supplier: number;
}

export interface ParsedMigrationItem {
  barcode: string;
  oem_codes: string;
  name: string;
  description: string;
  category: string;
  brand: string;
  unit_type: string;
  supplier_name: string;
  cost_price: number;
  price: number;
  stock: number;
  min_stock: number;
  location_shelf: string;
  location_row: string;
  location_bin: string;
  location_side: string;
}

export interface SkippedMigrationRow {
  sheetName: string;
  rowNum: number;
  reason: string;
  rawText: string;
}

export function formatLocationCode(loc: {
  location_shelf?: string;
  location_row?: string;
  location_bin?: string;
  location_side?: string;
}): string {
  return [loc.location_shelf, loc.location_row, loc.location_bin, loc.location_side]
    .map(v => String(v || '').trim().toUpperCase())
    .filter(Boolean)
    .join('-');
}

export function parseLocationCode(raw: unknown): ParsedLocation {
  const str = String(raw ?? '').trim().toUpperCase();
  if (!str || str === 'VACIO' || str === 'VACÍO' || str === 'LIBRE' || str === '-' || str === 'S/N') {
    return { shelf: '', row: '', bin: '', side: '' };
  }

  // Standard pattern: E7-F0-C1-B or E7/F0/C1/B or E7 F0 C1 B
  const parts = str.split(/[-/|\s]+/).map(p => p.trim()).filter(Boolean);
  if (parts.length >= 4) {
    return {
      shelf: parts[0],
      row: parts[1],
      bin: parts[2],
      side: parts.slice(3).join('-'),
    };
  }
  if (parts.length === 3) {
    return { shelf: parts[0], row: parts[1], bin: parts[2], side: '' };
  }
  if (parts.length === 2) {
    return { shelf: parts[0], row: parts[1], bin: '', side: '' };
  }
  return { shelf: parts[0] || '', row: '', bin: '', side: '' };
}

export function parseUsdPrice(raw: unknown): number {
  if (typeof raw === 'number') {
    return Number.isFinite(raw) ? Math.max(0, Number(raw.toFixed(2))) : 0;
  }
  const text = String(raw ?? '').trim().toUpperCase();
  if (!text || text === 'LIBRE' || text === 'VACIO' || text === 'VACÍO') return 0;

  // Strip USD, $, BS, spaces
  let cleaned = text.replace(/USD|\$|BS\.?|BOB|US/gi, '').replace(/\s+/g, '');
  // Keep only digits, comma, dot, minus
  cleaned = cleaned.replace(/[^0-9.,-]/g, '');
  if (!cleaned) return 0;

  // Handle European/Latam format: "1.250,50" vs "45,00" vs "45.00"
  const lastComma = cleaned.lastIndexOf(',');
  const lastDot = cleaned.lastIndexOf('.');
  if (lastComma > -1 && lastDot > -1) {
    if (lastComma > lastDot) {
      // dot is thousands, comma is decimal -> 1.250,50
      cleaned = cleaned.replace(/\./g, '').replace(',', '.');
    } else {
      // comma is thousands, dot is decimal -> 1,250.50
      cleaned = cleaned.replace(/,/g, '');
    }
  } else if (lastComma > -1) {
    // Only comma present -> treat as decimal separator (e.g. 45,00 -> 45.00)
    cleaned = cleaned.replace(',', '.');
  }

  const parsed = parseFloat(cleaned);
  return Number.isFinite(parsed) ? Math.max(0, Number(parsed.toFixed(2))) : 0;
}

export function inferBrandAndCategory(desc: string, app: string): { brand: string; category: string } {
  const combined = `${desc} ${app}`.toUpperCase();

  let brand: string = 'GENERAL';
  if (/\bFIAT\b|FIATAGRI|SERIE\s*(80|90|66|100)/.test(combined)) brand = 'FIAT';
  else if (/NEW\s*HOLLAND|\bNH\b|TD\s*5000|TL\d+|TM\d+|TS\d+/.test(combined)) brand = 'NEW HOLLAND';
  else if (/MASSEY|\bMF\b/.test(combined)) brand = 'MASSEY FERGUSON';
  else if (/VALTRA|VALMET/.test(combined)) brand = 'VALMET VALTRA';
  else if (/UNIVERSAL|UTB/.test(combined)) brand = 'UNIVERSAL';
  else if (/JOHN\s*DEERE|\bJD\b/.test(combined)) brand = 'JOHN DEERE';
  else if (/\bCASE\b|\bCNH\b/.test(combined)) brand = 'CASE IH';
  else if (/FORD/.test(combined)) brand = 'FORD';
  else if (/PERKINS/.test(combined)) brand = 'PERKINS';
  else if (/IVECO|MOTOR\s*NEF/.test(combined)) brand = 'IVECO / NEF';
  else if (/DEUTZ/.test(combined)) brand = 'DEUTZ';
  else if (/AGRALE/.test(combined)) brand = 'AGRALE';

  if (brand === 'GENERAL') {
    const foundBrand = TRACTOR_BRANDS.find(b => b !== 'TODOS' && combined.includes(b.toUpperCase()));
    if (foundBrand) brand = foundBrand;
  }

  let category: string = 'MOTOR';
  if (/EMPAQUETADURA|CULATA|JUNTA|TAPA\s*VALVULA|GOMA\s*TAPA|RETEN|COJINETE|BIELA|BANCADA|AXIAL|BUJE|ANILLA|LAMINA|INYECTOR|TOBERA|BOMBA\s*INYECTORA|PRISIONERO/.test(combined)) {
    category = 'MOTOR';
  } else if (/EMBRAGUE|DISCO|PLATO|COLLARIN|CAJA|ENGRANAJE|TRANSMISION/.test(combined)) {
    category = 'TRANSMISION';
  } else if (/HIDRAULIC|LEVANTE|DIRECCION/.test(combined)) {
    category = 'SISTEMA HIDRAULICO';
  } else if (/FILTRO/.test(combined)) {
    category = 'FILTROS';
  } else if (/FRENO|ZAPATA|CILINDRO\s*FRENO/.test(combined)) {
    category = 'FRENOS';
  } else if (/RODAMIENTO|RULEMAN|EJE\s*TRASERO|CORONA|PIÑON/.test(combined)) {
    category = 'EJE TRASERO';
  } else if (/TREN\s*DELANTERO|ROTULA|PUNTA\s*EJE|MUÑON/.test(combined)) {
    category = 'TREN DELANTERO';
  } else if (/ELECTRIC|ALTERNADOR|ARRANQUE|BENDIX|SENSOR|FOCO|FAROL/.test(combined)) {
    category = 'SISTEMA ELECTRICO';
  }

  return { brand, category };
}

function normalizeHeader(val: unknown): string {
  return String(val ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .trim()
    .toUpperCase();
}

export function detectColumnMapping(rows: any[][]): {
  headerRowIndex: number;
  mapping: ColumnMapping;
} {
  const emptyMap: ColumnMapping = {
    price: -1,
    cost: -1,
    oem: -1,
    location: -1,
    shelf: -1,
    row: -1,
    bin: -1,
    side: -1,
    code: -1,
    description: -1,
    application: -1,
    stock: -1,
    minStock: -1,
    brand: -1,
    category: -1,
    unit: -1,
    supplier: -1,
  };

  let headerRowIndex = -1;
  const maxScan = Math.min(rows.length, 12);

  for (let r = 0; r < maxScan; r++) {
    const row = rows[r] || [];
    const normalized = row.map(normalizeHeader);
    const score = normalized.filter(h =>
      /PRECIO|UBICACION|DESCRIPCION|APLICACION|CANTIDAD|CODIGO|NOMBRE|STOCK|ESTANTE|MARCA|CATEGORIA/.test(h)
    ).length;
    if (score >= 2) {
      headerRowIndex = r;
      break;
    }
  }

  const m: ColumnMapping = { ...emptyMap };

  if (headerRowIndex >= 0) {
    const headers = (rows[headerRowIndex] || []).map(normalizeHeader);
    headers.forEach((h, idx) => {
      if (!h) return;
      if (m.price === -1 && (/PRECIO.*USD|PRECIO_VENTA|PRECIO\s*VENTA|^PRECIO/.test(h))) m.price = idx;
      else if (m.cost === -1 && /PRECIO_COMPRA|PRECIO\s*COMPRA|COSTO/.test(h)) m.cost = idx;
      else if (m.oem === -1 && /OEM|EQUIVALEN|REFERENCIA/.test(h)) m.oem = idx;
      else if (m.location === -1 && /UBICACION/.test(h)) m.location = idx;
      else if (m.shelf === -1 && /^ESTANTE$/.test(h)) m.shelf = idx;
      else if (m.row === -1 && /^FILA$/.test(h)) m.row = idx;
      else if (m.bin === -1 && /^CASILLERO$/.test(h)) m.bin = idx;
      else if (m.side === -1 && /^LADO$/.test(h)) m.side = idx;
      else if (m.code === -1 && /^CODIGO$|CODIGO_INTERNO|^SKU$|^BARCODE$/.test(h)) m.code = idx;
      else if (m.description === -1 && /DESCRIPCION|^NOMBRE$|REPUESTO/.test(h)) m.description = idx;
      else if (m.application === -1 && /APLICACION|MODELO|TRACTOR/.test(h)) m.application = idx;
      else if (m.stock === -1 && /CANTIDAD|STOCK_TOTAL|STOCK\s*TOTAL|^STOCK$/.test(h)) m.stock = idx;
      else if (m.minStock === -1 && /STOCK_MINIMO|STOCK\s*MINIMO/.test(h)) m.minStock = idx;
      else if (m.brand === -1 && /^MARCA$/.test(h)) m.brand = idx;
      else if (m.category === -1 && /^CATEGORIA$/.test(h)) m.category = idx;
      else if (m.unit === -1 && /^UNIDAD$/.test(h)) m.unit = idx;
      else if (m.supplier === -1 && /^PROVEEDOR$/.test(h)) m.supplier = idx;
    });
  }

  // Heuristic pass over sample rows for unnamed/part-number headers (like 73670381DSL and 460959 - in user's Excel)
  const sampleStart = headerRowIndex >= 0 ? headerRowIndex + 1 : 0;
  const sampleRows = rows.slice(sampleStart, Math.min(rows.length, sampleStart + 35));
  const maxCols = Math.max(0, ...sampleRows.map(r => (r ? r.length : 0)));

  if (m.location === -1) {
    for (let c = 0; c < maxCols; c++) {
      const hits = sampleRows.filter(r => /^[A-Z]\d+\s*[-/]\s*[A-Z]\d+/i.test(String(r?.[c] ?? '').trim())).length;
      if (hits >= 3) {
        m.location = c;
        break;
      }
    }
  }

  if (m.price === -1) {
    for (let c = 0; c < maxCols; c++) {
      const hits = sampleRows.filter(r => /USD\s*\d/i.test(String(r?.[c] ?? '').trim())).length;
      if (hits >= 3) {
        m.price = c;
        break;
      }
    }
  }

  // If location column is found, check adjacent columns for OEM (left) and Internal Code (right)
  if (m.location >= 0) {
    if (m.code === -1 && m.location + 1 < maxCols && m.description !== m.location + 1) {
      m.code = m.location + 1;
    }
    if (m.oem === -1 && m.location - 1 >= 0 && m.price !== m.location - 1) {
      m.oem = m.location - 1;
    }
  }

  // Fallback standard 7-column Montaño Excel layout: [PRECIO USD, OEM, UBICACION, CODIGO, DESCRIPCION, APLICACION, CANTIDAD]
  if (m.description === -1 && maxCols >= 5) {
    if (m.location === 2) {
      if (m.price === -1) m.price = 0;
      if (m.oem === -1) m.oem = 1;
      if (m.code === -1) m.code = 3;
      m.description = 4;
      if (m.application === -1 && maxCols >= 6) m.application = 5;
      if (m.stock === -1 && maxCols >= 7) m.stock = 6;
    }
  }

  return { headerRowIndex, mapping: m };
}

export function parseMigrationRows(
  rows: any[][],
  mapping: ColumnMapping,
  headerRowIndex: number,
  sheetName: string
): {
  items: ParsedMigrationItem[];
  skippedRows: SkippedMigrationRow[];
} {
  const items: ParsedMigrationItem[] = [];
  const skippedRows: SkippedMigrationRow[] = [];
  const startIdx = headerRowIndex >= 0 ? headerRowIndex + 1 : 0;

  for (let i = startIdx; i < rows.length; i++) {
    const row = rows[i] || [];
    const excelRowNum = i + 1;

    const rawDesc = mapping.description >= 0 ? String(row[mapping.description] ?? '').trim() : '';
    const rawCode = mapping.code >= 0 ? String(row[mapping.code] ?? '').trim() : '';
    const rawOem = mapping.oem >= 0 ? String(row[mapping.oem] ?? '').trim() : '';
    const rawApp = mapping.application >= 0 ? String(row[mapping.application] ?? '').trim() : '';
    const rawLoc = mapping.location >= 0 ? String(row[mapping.location] ?? '').trim() : '';
    const rawPrice = mapping.price >= 0 ? row[mapping.price] : 0;
    const rawStock = mapping.stock >= 0 ? row[mapping.stock] : 0;

    // Skip blank rows
    if (!rawDesc && !rawCode && !rawOem && !rawLoc) continue;

    // Skip section dividers like "ESTANTE 7 FILA 1", "ESTANTE 7 FILA 05", or repeated headers
    const descUpper = rawDesc.toUpperCase();
    if (/^ESTANTE\s*\d+\s*FILA\s*\d+/i.test(descUpper) || /^DESCRIPCI[ÓO]N$/i.test(descUpper)) {
      skippedRows.push({
        sheetName,
        rowNum: excelRowNum,
        reason: 'Separador de Estante / Encabezado',
        rawText: rawDesc,
      });
      continue;
    }

    // Skip "LIBRE" / "CODIGO LIBRE" / "VACIO" slots with no actual part description
    if (
      !rawDesc ||
      /^(CODIGO\s*)?LIBRE$/i.test(descUpper) ||
      /^VAC[IÍ]O$/i.test(descUpper)
    ) {
      skippedRows.push({
        sheetName,
        rowNum: excelRowNum,
        reason: 'Espacio LIBRE / Sin descripción',
        rawText: rawDesc || rawCode || rawLoc,
      });
      continue;
    }

    const parsedLoc = parseLocationCode(rawLoc);
    const location_shelf = (mapping.shelf >= 0 ? String(row[mapping.shelf] ?? '').trim().toUpperCase() : '') || parsedLoc.shelf;
    const location_row = (mapping.row >= 0 ? String(row[mapping.row] ?? '').trim().toUpperCase() : '') || parsedLoc.row;
    const location_bin = (mapping.bin >= 0 ? String(row[mapping.bin] ?? '').trim().toUpperCase() : '') || parsedLoc.bin;
    const location_side = (mapping.side >= 0 ? String(row[mapping.side] ?? '').trim().toUpperCase() : '') || parsedLoc.side;

    const price = parseUsdPrice(rawPrice);
    const cost_price = mapping.cost >= 0 ? parseUsdPrice(row[mapping.cost]) : Number((price * 0.65).toFixed(2));
    const parsedStock = parseFloat(String(rawStock ?? '0').replace(',', '.'));
    const stock = Number.isFinite(parsedStock) ? Math.max(0, Math.round(parsedStock)) : 0;
    const parsedMinStock = mapping.minStock >= 0 ? parseInt(String(row[mapping.minStock] ?? '0'), 10) : 0;
    const min_stock = Number.isFinite(parsedMinStock) ? Math.max(0, parsedMinStock) : 0;

    const cleanOem = /^(VAC[IÍ]O|LIBRE|-)$/i.test(rawOem) ? '' : rawOem;
    const inferred = inferBrandAndCategory(rawDesc, rawApp);
    const brand = (mapping.brand >= 0 ? String(row[mapping.brand] ?? '').trim() : '') || inferred.brand;
    const category = (mapping.category >= 0 ? String(row[mapping.category] ?? '').trim() : '') || inferred.category;
    const unit_type = (mapping.unit >= 0 ? String(row[mapping.unit] ?? '').trim() : '') || 'UNIDAD';
    const supplier_name = (mapping.supplier >= 0 ? String(row[mapping.supplier] ?? '').trim() : '') || 'GENERAL';

    const cleanApp = /^(VAC[IÍ]O|LIBRE|-)$/i.test(rawApp) ? '' : rawApp;

    items.push({
      barcode: rawCode || `REP-${excelRowNum}`,
      oem_codes: cleanOem,
      name: rawDesc,
      description: cleanApp ? `Aplicación: ${cleanApp}` : '',
      category,
      brand,
      unit_type,
      supplier_name,
      cost_price,
      price,
      stock,
      min_stock,
      location_shelf,
      location_row,
      location_bin,
      location_side,
    });
  }

  return { items, skippedRows };
}

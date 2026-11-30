import Database from 'better-sqlite3';
import fs from 'node:fs';
import path from 'node:path';

const rootDir = process.cwd();
const dbPath = path.join(rootDir, 'sales_system.db');
const outDir = path.join(rootDir, 'public', 'data');
const outFile = path.join(outDir, 'inventory-seed.json');

if (!fs.existsSync(dbPath)) {
  console.error('No se encontró sales_system.db en la carpeta raíz del proyecto.');
  process.exit(1);
}

const db = new Database(dbPath, { readonly: true });
const rows = db.prepare('SELECT * FROM products WHERE active = 1 ORDER BY id ASC').all();

const compactProducts = rows.map((p) => {
  let branchStocks;
  if (typeof p.branch_stocks === 'string' && p.branch_stocks.trim()) {
    try {
      branchStocks = JSON.parse(p.branch_stocks);
    } catch {
      branchStocks = undefined;
    }
  } else if (p.branch_stocks && typeof p.branch_stocks === 'object') {
    branchStocks = p.branch_stocks;
  }

  const item = {
    id: p.id,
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
  if (branchStocks) item.branch_stocks = branchStocks;

  return item;
});

const outPayload = JSON.stringify({
  generated_at: new Date().toISOString(),
  count: compactProducts.length,
  products: compactProducts,
});

fs.mkdirSync(outDir, { recursive: true });
fs.writeFileSync(outFile, outPayload);

const srcSeedFile = path.join(rootDir, 'src', 'data', 'inventorySeed.json');
fs.mkdirSync(path.dirname(srcSeedFile), { recursive: true });
fs.writeFileSync(srcSeedFile, outPayload);

console.log(`Exportados ${compactProducts.length} repuestos desde sales_system.db -> public/data/inventory-seed.json y src/data/inventorySeed.json`);

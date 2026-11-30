<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::where('active', true);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('oem_codes', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('supplier_name', 'like', "%{$search}%")
                  ->orWhere('location_shelf', 'like', "%{$search}%")
                  ->orWhere('location_bin', 'like', "%{$search}%");
            });
        }

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }
        if ($brand = $request->query('brand')) {
            $query->where('brand', $brand);
        }
        if ($supplier = $request->query('supplier_name')) {
            $query->where('supplier_name', $supplier);
        }
        if ($shelf = $request->query('location_shelf')) {
            $query->where('location_shelf', $shelf);
        }

        $products = $query->orderBy('id', 'asc')->get();

        if ($stockStatus = $request->query('stock_status')) {
            $products = $products->filter(fn ($p) => $p->stock_status === $stockStatus)->values();
        }

        return response()->json($products);
    }

    public function store(Request $request)
    {
        if (!Auth::user()->isAdmin()) {
            return response()->json(['error' => 'Acceso denegado: solo administradores'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'oem_codes' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:120'],
            'unit_type' => ['nullable', 'string', 'max:50'],
            'supplier_name' => ['nullable', 'string', 'max:150'],
            'location_shelf' => ['nullable', 'string', 'max:60'],
            'location_row' => ['nullable', 'string', 'max:60'],
            'location_bin' => ['nullable', 'string', 'max:60'],
            'location_side' => ['nullable', 'string', 'max:60'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'branch_stocks' => ['nullable', 'array'],
        ]);

        $stock = (int) ($validated['stock'] ?? 0);
        $minStock = isset($validated['min_stock']) ? max(0, (int) $validated['min_stock']) : 0;
        $costPrice = isset($validated['cost_price']) ? (float) $validated['cost_price'] : round($validated['price'] * 0.65, 2);
        $branchStocks = $validated['branch_stocks'] ?? [
            'Sucursal Central' => $stock,
            'Sucursal Norte' => 0,
            'Sucursal Sur' => 0,
        ];

        $product = Product::create([
            'name' => $validated['name'],
            'barcode' => $validated['barcode'] ?: ('REP-' . rand(1000, 9999)),
            'oem_codes' => $validated['oem_codes'] ?? '',
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? 'MOTOR',
            'brand' => $validated['brand'] ?? 'GENERAL',
            'unit_type' => $validated['unit_type'] ?? 'UNIDAD',
            'supplier_name' => $validated['supplier_name'] ?? 'GENERAL',
            'location_shelf' => $validated['location_shelf'] ?: null,
            'location_row' => $validated['location_row'] ?: null,
            'location_bin' => $validated['location_bin'] ?: null,
            'location_side' => $validated['location_side'] ?: null,
            'batch_number' => $validated['supplier_name'] ?? 'GENERAL',
            'expiry_date' => '2030-12-31',
            'cost_price' => $costPrice,
            'price' => (float) $validated['price'],
            'stock' => $stock,
            'min_stock' => $minStock,
            'branch_stocks' => $branchStocks,
            'active' => true,
        ]);

        InventoryMovement::create([
            'product_id' => $product->id,
            'user_id' => Auth::id(),
            'type' => 'IN',
            'quantity' => $stock,
            'reason' => 'Stock inicial repuesto',
        ]);

        AuditLog::record(Auth::id(), 'CREATE', 'PRODUCT', $product->id, "Repuesto creado: {$product->name}");

        return response()->json(['id' => $product->id, 'product' => $product], 201);
    }

    public function update(Request $request, Product $product)
    {
        if (!Auth::user()->isAdmin()) {
            return response()->json(['error' => 'Acceso denegado: solo administradores'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'oem_codes' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:120'],
            'unit_type' => ['nullable', 'string', 'max:50'],
            'supplier_name' => ['nullable', 'string', 'max:150'],
            'location_shelf' => ['nullable', 'string', 'max:60'],
            'location_row' => ['nullable', 'string', 'max:60'],
            'location_bin' => ['nullable', 'string', 'max:60'],
            'location_side' => ['nullable', 'string', 'max:60'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'branch_stocks' => ['nullable', 'array'],
        ]);

        $oldStock = $product->stock;
        $newStock = (int) $validated['stock'];
        $minStock = array_key_exists('min_stock', $validated) && $validated['min_stock'] !== null
            ? max(0, (int) $validated['min_stock'])
            : $product->min_stock;

        $product->update([
            'name' => $validated['name'],
            'barcode' => $validated['barcode'] ?? $product->barcode,
            'oem_codes' => $validated['oem_codes'] ?? $product->oem_codes,
            'description' => $validated['description'] ?? $product->description,
            'category' => $validated['category'] ?? $product->category,
            'brand' => $validated['brand'] ?? $product->brand,
            'unit_type' => $validated['unit_type'] ?? $product->unit_type,
            'supplier_name' => $validated['supplier_name'] ?? $product->supplier_name,
            'location_shelf' => array_key_exists('location_shelf', $validated) ? ($validated['location_shelf'] ?: null) : $product->location_shelf,
            'location_row' => array_key_exists('location_row', $validated) ? ($validated['location_row'] ?: null) : $product->location_row,
            'location_bin' => array_key_exists('location_bin', $validated) ? ($validated['location_bin'] ?: null) : $product->location_bin,
            'location_side' => array_key_exists('location_side', $validated) ? ($validated['location_side'] ?: null) : $product->location_side,
            'batch_number' => $validated['supplier_name'] ?? $product->supplier_name,
            'cost_price' => $validated['cost_price'] ?? $product->cost_price,
            'price' => (float) $validated['price'],
            'stock' => $newStock,
            'min_stock' => $minStock,
            'branch_stocks' => $validated['branch_stocks'] ?? $product->branch_stocks,
        ]);

        if ($oldStock !== $newStock) {
            $diff = $newStock - $oldStock;
            InventoryMovement::create([
                'product_id' => $product->id,
                'user_id' => Auth::id(),
                'type' => $diff > 0 ? 'IN' : 'OUT',
                'quantity' => abs($diff),
                'reason' => 'Ajuste manual de stock',
            ]);
        }

        AuditLog::record(Auth::id(), 'UPDATE', 'PRODUCT', $product->id, "Repuesto actualizado: {$product->name}");

        return response()->json(['success' => true, 'product' => $product->fresh()]);
    }

    public function bulkMigrate(Request $request)
    {
        if (!Auth::user()->isAdmin()) {
            return response()->json(['error' => 'Acceso denegado: solo administradores'], 403);
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:10000'],
            'items.*.barcode' => ['nullable', 'string', 'max:100'],
            'items.*.name' => ['nullable', 'string', 'max:255'],
            'items.*.oem_codes' => ['nullable', 'string'],
            'items.*.category' => ['nullable', 'string', 'max:120'],
            'items.*.brand' => ['nullable', 'string', 'max:120'],
            'items.*.unit_type' => ['nullable', 'string', 'max:50'],
            'items.*.supplier_name' => ['nullable', 'string', 'max:150'],
            'items.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'items.*.stock' => ['nullable', 'integer', 'min:0'],
            'items.*.min_stock' => ['nullable', 'integer', 'min:0'],
            'items.*.location_shelf' => ['nullable', 'string', 'max:60'],
            'items.*.location_row' => ['nullable', 'string', 'max:60'],
            'items.*.location_bin' => ['nullable', 'string', 'max:60'],
            'items.*.location_side' => ['nullable', 'string', 'max:60'],
            'only_locations' => ['nullable', 'boolean'],
        ]);

        $onlyLocations = (bool) ($validated['only_locations'] ?? false);
        $updated = 0;
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($validated, $onlyLocations, &$updated, &$created, &$skipped) {
            $existingByCode = Product::where('active', true)
                ->whereNotNull('barcode')
                ->where('barcode', '!=', '')
                ->get()
                ->keyBy(fn ($p) => mb_strtolower(trim($p->barcode)));

            foreach ($validated['items'] as $row) {
                $code = trim((string) ($row['barcode'] ?? ''));
                $name = trim((string) ($row['name'] ?? ''));
                if ($code === '' && $name === '') {
                    $skipped++;
                    continue;
                }

                $found = $code !== '' ? ($existingByCode[mb_strtolower($code)] ?? null) : null;
                if (!$found && $name !== '') {
                    $found = Product::where('active', true)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
                }

                if ($found) {
                    $updates = [];
                    if (!empty($row['location_shelf'])) $updates['location_shelf'] = trim((string) $row['location_shelf']);
                    if (!empty($row['location_row'])) $updates['location_row'] = trim((string) $row['location_row']);
                    if (!empty($row['location_bin'])) $updates['location_bin'] = trim((string) $row['location_bin']);
                    if (!empty($row['location_side'])) $updates['location_side'] = trim((string) $row['location_side']);

                    if (!$onlyLocations) {
                        if ($name !== '') $updates['name'] = $name;
                        if (isset($row['oem_codes']) && $row['oem_codes'] !== '') $updates['oem_codes'] = (string) $row['oem_codes'];
                        if (!empty($row['category'])) $updates['category'] = (string) $row['category'];
                        if (!empty($row['brand'])) $updates['brand'] = (string) $row['brand'];
                        if (!empty($row['supplier_name'])) $updates['supplier_name'] = (string) $row['supplier_name'];
                        if (isset($row['price'])) $updates['price'] = round((float) $row['price'], 2);
                        if (isset($row['cost_price'])) $updates['cost_price'] = round((float) $row['cost_price'], 2);
                        if (isset($row['stock'])) $updates['stock'] = max(0, (int) $row['stock']);
                        if (isset($row['min_stock'])) $updates['min_stock'] = max(0, (int) $row['min_stock']);
                    }

                    if (!empty($updates)) {
                        $found->update($updates);
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } elseif (!$onlyLocations && $name !== '') {
                    $stock = max(0, (int) ($row['stock'] ?? 0));
                    $p = Product::create([
                        'barcode' => $code !== '' ? $code : ('REP-' . rand(10000, 99999)),
                        'name' => $name,
                        'oem_codes' => (string) ($row['oem_codes'] ?? ''),
                        'category' => (string) ($row['category'] ?? 'MOTOR'),
                        'brand' => (string) ($row['brand'] ?? 'GENERAL'),
                        'unit_type' => (string) ($row['unit_type'] ?? 'UNIDAD'),
                        'supplier_name' => (string) ($row['supplier_name'] ?? 'GENERAL'),
                        'location_shelf' => !empty($row['location_shelf']) ? trim((string) $row['location_shelf']) : null,
                        'location_row' => !empty($row['location_row']) ? trim((string) $row['location_row']) : null,
                        'location_bin' => !empty($row['location_bin']) ? trim((string) $row['location_bin']) : null,
                        'location_side' => !empty($row['location_side']) ? trim((string) $row['location_side']) : null,
                        'cost_price' => round((float) ($row['cost_price'] ?? 0), 2),
                        'price' => round((float) ($row['price'] ?? 0), 2),
                        'stock' => $stock,
                        'min_stock' => max(0, (int) ($row['min_stock'] ?? 0)),
                        'branch_stocks' => ['Sucursal Central' => $stock, 'Sucursal Norte' => 0, 'Sucursal Sur' => 0],
                        'active' => true,
                    ]);
                    if ($code !== '') {
                        $existingByCode[mb_strtolower($code)] = $p;
                    }
                    $created++;
                } else {
                    $skipped++;
                }
            }

            AuditLog::record(
                Auth::id(),
                'BULK_MIGRATE',
                'PRODUCT',
                null,
                "Migración masiva Excel: {$updated} actualizados, {$created} creados, {$skipped} omitidos"
            );
        });

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'created' => $created,
            'skipped' => $skipped,
        ]);
    }

    public function destroy(Product $product)
    {
        if (!Auth::user()->isAdmin()) {
            return response()->json(['error' => 'Acceso denegado: solo administradores'], 403);
        }

        $product->update(['active' => false]);
        AuditLog::record(Auth::id(), 'DELETE', 'PRODUCT', $product->id, "Repuesto desactivado ID: {$product->id}");

        return response()->json(['success' => true]);
    }
}

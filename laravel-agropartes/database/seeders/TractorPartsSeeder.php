<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TractorPartsSeeder extends Seeder
{
    public function run(): void
    {
        if (Product::count() > 0) {
            return;
        }

        $jsonPath = database_path('seeders/data/inventory-seed.json');
        $items = [];

        if (is_file($jsonPath)) {
            $decoded = json_decode(file_get_contents($jsonPath), true);
            if (is_array($decoded)) {
                $items = $decoded['products'] ?? (array_is_list($decoded) ? $decoded : []);
            }
        }

        if (empty($items)) {
            $items = [
                [
                    'barcode' => '5033',
                    'oem_codes' => '333 053 10 - 87690862',
                    'name' => 'DISCO ORGANICO C/RESORTE 11" Z10 D=28/38 EJE',
                    'category' => 'TRANSMISION',
                    'brand' => 'NEW HOLLAND',
                    'unit_type' => 'UNIDAD',
                    'supplier_name' => 'BETTY VALLE GRANDE',
                    'cost_price' => 186,
                    'price' => 223,
                    'stock' => 4,
                    'min_stock' => 1,
                    'location_shelf' => 'E4',
                    'location_row' => 'F3',
                    'location_bin' => 'C2',
                    'location_side' => 'B',
                ],
                [
                    'barcode' => '51-09415-000',
                    'oem_codes' => '51-09415-000',
                    'name' => 'CAMISA HUMEDA 115MM X 225MM NORMAL/TURBO',
                    'category' => 'MOTOR',
                    'brand' => 'FIAT',
                    'unit_type' => 'UNIDAD',
                    'supplier_name' => 'YENIPARK - DEVO',
                    'cost_price' => 43.7,
                    'price' => 65,
                    'stock' => 24,
                    'min_stock' => 2,
                    'location_shelf' => 'E7',
                    'location_row' => 'F1',
                    'location_bin' => 'C3',
                    'location_side' => 'B',
                ],
            ];
        }

        $now = now()->toDateTimeString();
        $rows = [];

        foreach ($items as $p) {
            $stock = (int) ($p['stock'] ?? 0);
            $branches = $p['branch_stocks'] ?? [
                'Sucursal Central' => $stock,
                'Sucursal Norte' => 0,
                'Sucursal Sur' => 0,
            ];
            if (!is_array($branches)) {
                $branches = ['Sucursal Central' => $stock, 'Sucursal Norte' => 0, 'Sucursal Sur' => 0];
            }

            $rows[] = [
                'barcode' => (string) ($p['barcode'] ?? ''),
                'oem_codes' => (string) ($p['oem_codes'] ?? ''),
                'name' => mb_substr((string) ($p['name'] ?? 'REPUESTO AGRÍCOLA'), 0, 250),
                'description' => isset($p['description']) ? (string) $p['description'] : null,
                'category' => (string) ($p['category'] ?? 'MOTOR'),
                'brand' => (string) ($p['brand'] ?? 'GENERAL'),
                'unit_type' => (string) ($p['unit_type'] ?? 'UNIDAD'),
                'supplier_name' => (string) ($p['supplier_name'] ?? 'GENERAL'),
                'location_shelf' => isset($p['location_shelf']) && $p['location_shelf'] !== '' ? (string) $p['location_shelf'] : null,
                'location_row' => isset($p['location_row']) && $p['location_row'] !== '' ? (string) $p['location_row'] : null,
                'location_bin' => isset($p['location_bin']) && $p['location_bin'] !== '' ? (string) $p['location_bin'] : null,
                'location_side' => isset($p['location_side']) && $p['location_side'] !== '' ? (string) $p['location_side'] : null,
                'cost_price' => round((float) ($p['cost_price'] ?? 0), 2),
                'price' => round((float) ($p['price'] ?? 0), 2),
                'stock' => $stock,
                'min_stock' => max(0, (int) ($p['min_stock'] ?? 0)),
                'branch_stocks' => json_encode($branches, JSON_UNESCAPED_UNICODE),
                'batch_number' => (string) ($p['batch_number'] ?? ($p['supplier_name'] ?? 'GENERAL')),
                'expiry_date' => '2030-12-31',
                'is_combo' => false,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::disableQueryLog();
        DB::transaction(function () use ($rows) {
            // Chunks de 30 filas (< 999 parámetros bind en SQLite y veloz en MySQL)
            foreach (array_chunk($rows, 30) as $chunk) {
                DB::table('products')->insert($chunk);
            }
        });
    }
}

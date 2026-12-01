<?php

namespace Database\Seeders;

use App\Models\CashMovement;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationDetail;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoOperationsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('username', 'admin')->first();
        if (!$admin) {
            return;
        }

        // Configuración oficial MONTAÑO TRACTOR (siempre en USD $)
        $settings = [
            'company_name' => 'MONTAÑO TRACTOR PARTES Y SERVICIOS',
            'company_nit' => '1028495021',
            'currency' => 'USD',
            'exchange_rate' => '6.96',
            'phone' => '70748998 - 71438265',
            'address' => 'AV. BLANCO GALINDO - KM6 URBANIZACIÓN SAUSALITO',
            'company_website' => 'www.montanotractor.com',
            'tax_percentage' => '13',
        ];
        foreach ($settings as $key => $value) {
            SystemSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        // Clientes de referencia
        $customers = [
            ['name' => 'Estancia Agrícola El Porvenir', 'email' => 'compras@elporvenir.bo', 'phone' => '78945612', 'address' => 'Carretera al Norte Km 32', 'points' => 240],
            ['name' => 'Taller Mecánico Diesel & Agro', 'email' => 'taller.dieselagro@gmail.com', 'phone' => '71239845', 'address' => 'Av. Cristo Redentor Km 8', 'points' => 165],
            ['name' => 'Cooperativa Cañeros Unidos', 'email' => 'logistica@canerosunidos.org', 'phone' => '68521479', 'address' => 'Zona Montero Parque Industrial', 'points' => 320],
            ['name' => 'Ing. Roberto Chávez Mendoza', 'email' => 'rchavez@agroservicios.bo', 'phone' => '74125896', 'address' => 'Av. Banzer 4to Anillo #402', 'points' => 90],
            ['name' => 'Hacienda San Ignacio S.R.L.', 'email' => 'repuestos@sanignacio.com', 'phone' => '77445566', 'address' => 'Ruta San Ignacio Km 14', 'points' => 410],
        ];
        foreach ($customers as $cust) {
            Customer::firstOrCreate(['email' => $cust['email']], $cust);
        }

        // Venta inicial de ejemplo en USD
        if (Sale::count() === 0) {
            $workshop = Customer::skip(1)->first();
            $p1 = Product::where('barcode', '5033')->first() ?? Product::first();
            $p2 = Product::where('barcode', '4995')->first() ?? Product::skip(1)->first();

            if ($p1 && $p2) {
                $total = round($p1->price + $p2->price, 2);
                $sale = Sale::create([
                    'user_id' => $admin->id,
                    'customer_id' => $workshop?->id,
                    'total' => $total,
                    'payment_method' => 'CASH',
                    'cash_amount' => $total,
                    'paid_amount' => $total,
                    'with_invoice' => true,
                    'status' => 'COMPLETED',
                ]);
                SaleDetail::create([
                    'sale_id' => $sale->id,
                    'product_id' => $p1->id,
                    'quantity' => 1,
                    'unit_price' => $p1->price,
                    'subtotal' => $p1->price,
                ]);
                SaleDetail::create([
                    'sale_id' => $sale->id,
                    'product_id' => $p2->id,
                    'quantity' => 1,
                    'unit_price' => $p2->price,
                    'subtotal' => $p2->price,
                ]);
            }
        }

        // Cotización demo histórica (#11001) para que las nuevas cotizaciones arranquen en 11505
        if (Quotation::count() === 0) {
            $firstCust = Customer::first();
            $camisa = Product::where('barcode', '51-09415-000')->first() ?? Product::first();
            $empaque = Product::where('barcode', '1017')->first() ?? Product::skip(1)->first();
            if ($camisa && $empaque) {
                $rate = 6.96;
                $pCamisaBs = round($camisa->price * $rate, 2);
                $pEmpaqueBs = round($empaque->price * $rate, 2);
                $subtotalQ = round($pCamisaBs * 4 + $pEmpaqueBs * 2, 2);
                $q = Quotation::create([
                    'quote_number' => '11001',
                    'user_id' => $admin->id,
                    'customer_id' => $firstCust?->id,
                    'customer_name' => $firstCust?->name ?? 'Estancia Agrícola El Porvenir',
                    'customer_code' => $firstCust ? 'CLI-' . str_pad((string) $firstCust->id, 3, '0', STR_PAD_LEFT) : 'S/N',
                    'customer_nit' => 'S/N',
                    'customer_phone' => $firstCust?->phone ?? '78945612',
                    'customer_city' => $firstCust?->address ?? 'SANTA CRUZ / BOLIVIA',
                    'customer_email' => $firstCust?->email ?? 'compras@elporvenir.bo',
                    'tractor_model' => 'FIAT / NEW HOLLAND',
                    'sale_condition' => 'Stock',
                    'validity_label' => '7 días',
                    'observations' => 'Proforma overhaul motor tractor agrícola',
                    'exchange_rate' => $rate,
                    'currency_mode' => 'BOB',
                    'subtotal' => $subtotalQ,
                    'discount_amount' => 0,
                    'paid_amount' => 0,
                    'total' => $subtotalQ,
                    'valid_until' => now()->addDays(7)->toDateString(),
                    'notes' => 'Proforma inicial en Bolivianos (Bs)',
                    'status' => 'PENDING',
                ]);
                QuotationDetail::create([
                    'quotation_id' => $q->id,
                    'product_id' => $camisa->id,
                    'product_code' => $camisa->barcode,
                    'quantity' => 4,
                    'unit_price' => $pCamisaBs,
                    'subtotal' => round($pCamisaBs * 4, 2),
                ]);
                QuotationDetail::create([
                    'quotation_id' => $q->id,
                    'product_id' => $empaque->id,
                    'product_code' => $empaque->barcode,
                    'quantity' => 2,
                    'unit_price' => $pEmpaqueBs,
                    'subtotal' => round($pEmpaqueBs * 2, 2),
                ]);
            }
        }

        // Gastos operativos iniciales (USD)
        if (Expense::count() === 0) {
            $today = now()->toDateString();
            Expense::create(['user_id' => $admin->id, 'category' => 'Alquiler', 'description' => 'Alquiler tienda y almacén central de repuestos agrícolas', 'amount' => 350.00, 'expense_date' => $today, 'payment_method' => 'CASH']);
            Expense::create(['user_id' => $admin->id, 'category' => 'Servicios Básicos', 'description' => 'Energía eléctrica e internet sucursal Km 6', 'amount' => 65.00, 'expense_date' => $today, 'payment_method' => 'CASH']);
            Expense::create(['user_id' => $admin->id, 'category' => 'Logística y Transporte', 'description' => 'Despacho y flete importación QTP / GB Ricambi', 'amount' => 85.00, 'expense_date' => $today, 'payment_method' => 'CASH']);
        }

        // Sesión de caja abierta inicial (USD)
        if (CashSession::count() === 0) {
            $session = CashSession::create([
                'user_id' => $admin->id,
                'opening_amount' => 500.00,
                'extra_income' => 50.00,
                'extra_expense' => 0.00,
                'notes' => 'Apertura de turno Sucursal Central (USD)',
                'status' => 'OPEN',
                'opened_at' => now(),
            ]);
            CashMovement::create([
                'session_id' => $session->id,
                'user_id' => $admin->id,
                'type' => 'INCOME',
                'amount' => 50.00,
                'reason' => 'Fondo sencillo para caja mostrador (USD)',
            ]);
        }
    }
}

# MONTAÑO TRACTOR PARTES Y SERVICIOS — Sistema POS, Inventario y Cotizaciones PDF en Laravel 11

Proyecto completo rediseñado en **Laravel 11 (PHP 8.2+)** con migraciones, seeders automáticos de los **4,220 repuestos OEM**, ubicaciones de almacén de 4 campos, roles de **2 Administradores (`Admin` / `Admin2`) + `Vendedor`**, precios 100% en **Dólares Americanos ($ USD)** y motor de **Cotizaciones PDF Montaño Tractor** iniciando en la **N° 11505**.

## Requisitos
- **PHP 8.2 o superior** (`pdo_sqlite` o `pdo_mysql`, `mbstring`, `openssl`, `json`)
- **Composer** (`https://getcomposer.org/download/`)

## Instalación Rápida (SQLite local listo para usar)
```bash
# 1. Entrar a la carpeta del proyecto
cd laravel-agropartes

# 2. Instalar dependencias de Laravel
composer install

# 3. Crear archivo de entorno y clave
cp .env.example .env
php artisan key:generate

# 4. Crear archivo SQLite (en Windows PowerShell: New-Item database\database.sqlite -ItemType File)
touch database/database.sqlite

# 5. Ejecutar migraciones y cargar los 4,220 repuestos, ubicaciones, roles y datos base
php artisan migrate --seed

# 6. Iniciar el servidor
php artisan serve
```

Abre en tu navegador: **http://127.0.0.1:8000**

## Usar con MySQL / XAMPP / Laragon
1. Crea una base de datos `agropartes_tractores` en MySQL.
2. Configura `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=agropartes_tractores
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Ejecuta `php artisan migrate:fresh --seed` y `php artisan serve`.

## Credenciales Iniciales
- **Administrador 1 (`Admin`):** usuario `admin` / clave `admin123`
- **Administrador 2 (`Admin2`):** usuario `admin2` / clave `admin123`
- **Vendedor (`Vendedor`):** usuario `vendedor` / clave `vendedor123`

## Novedades del Rediseño
- **Catálogo de 4,220 Repuestos + Ubicaciones:** Incluye `Estante`, `Fila`, `Casillero` y `Lado`, paginación rápida (50/100/200), exportación a Excel (`.xlsx`) y **Migración Masiva desde Excel/CSV** (`POST /api/products/bulk-migrate`).
- **Catálogo en USD ($) y Cotizaciones PDF en Bolivianos (Bs):** El inventario mantiene precios base en Dólares Americanos y las cotizaciones/PDF se calculan automáticamente en Bolivianos (`Bs`) con el tipo de cambio interno elegido.
- **POS Mostrador & Ventana Cotizaciones PDF (`/pos` y `/quotations`):** Formato oficial **MONTAÑO TRACTOR PARTES Y SERVICIOS** con numeración correlativa desde **N° 11505**, edición directa de precios en `Bs` por ítem o por Total (`Bs`), descarga PDF, impresión y envío por WhatsApp.
- **T.C. Interno Exclusivo Admin/Admin2:** Permite elegir el tipo de cambio de trabajo (`USD × T.C. = Bs`) únicamente dentro de la cotización activa sin modificar el catálogo global y **sin imprimirse jamás en el PDF**.
- **Directorio de Clientes + Importación Masiva Excel:** Soporta `N.º`, `Nombre / Razón social`, `CI (campo principal)`, `Teléfono`, `CI (campo adicional)`, `Ubicación` y fechas (`POST /api/customers/bulk-migrate`), con autocompletado de `NIT/C.I.` en las Cotizaciones PDF.
- **Control de Roles Estricto:** Solo `Admin` y `Admin2` pueden modificar catálogo, ubicaciones, usuarios, configuración, clientes y caja; `Vendedor` trabaja en modo cotización y consulta.

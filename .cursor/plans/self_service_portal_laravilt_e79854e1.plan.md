---
name: Self Service Portal Laravilt
overview: Plan para construir el Self Service Portal de ReadyMind usando Laravel 12 + Laravilt + Vue.js, con lógica multi-región (MX, USA, PR), módulo de clientes, gestión de licencias Microsoft Partner Center, y flujo manual para nuevos productos.
todos: []
isProject: false
---

# Plan: Self Service Portal - ReadyMind (Laravilt + Laravel 12)

## Pre-requisito: Crear aplicación Laravel e instalar Laravilt

Antes de implementar el portal, crear una aplicación Laravel nueva e instalar Laravilt:

```bash
# Crear proyecto Laravel 12
composer create-project laravel/laravel readymind-portal
cd readymind-portal

# Instalar Laravilt (desde el paquete local o packagist)
composer require laravilt/laravilt

# Ejecutar instalador interactivo (panel admin en /dashboard)
php artisan laravilt:install --path=dashboard
# Seleccionar: login, password-reset, profile, database-notifications
# Crear panel "admin" (accesible en /dashboard)
```

---

## Arquitectura general

```mermaid
flowchart TB
    subgraph Frontend [Frontend Vue + Inertia]
        AdminPanel["Panel Admin /dashboard"]
        CustomerPortal["Portal Clientes /portal"]
    end

    subgraph Auth [Autenticación]
        UserGuard["Guard: web (User)"]
        CustomerGuard["Guard: customer (Customer)"]
    end

    subgraph Backend [Backend Laravel]
        TenantModel[Tenant MX/USA/PR]
        CustomerModel[Customer]
        LicenseService[LicenseService]
    end

    subgraph External [Microsoft Partner Center]
        PCAPI["API Partner Center Sandbox"]
    end

    AdminPanel --> UserGuard
    CustomerPortal --> CustomerGuard
    UserGuard --> User[User Admin]
    CustomerGuard --> CustomerModel
    CustomerModel --> TenantModel
    LicenseService --> PCAPI
    LicenseService --> TenantModel
```

---

## 1. Migraciones y modelos

### 1.1 Tabla `tenants` (regiones)

| Campo                        | Tipo                 | Descripción                        |
| ---------------------------- | -------------------- | ---------------------------------- |
| id                           | bigint PK            |                                    |
| code                         | string(10) unique    | MX, USA, PR                        |
| name                         | string               | México, United States, Puerto Rico |
| partner_center_client_id     | string nullable      | App ID Microsoft Entra             |
| partner_center_client_secret | string nullable      | Client Secret (encriptado)         |
| partner_center_tenant_id     | string nullable      | Tenant ID para auth                |
| is_sandbox                   | boolean default true | Siempre true en Fase 1             |
| created_at, updated_at       | timestamps           |                                    |

### 1.2 Tabla `customers`

| Campo                  | Tipo            | Descripción                       |
| ---------------------- | --------------- | --------------------------------- |
| id                     | bigint PK       |                                   |
| tenant_id              | FK tenants      | Región del cliente                |
| email                  | string unique   | Login del portal                  |
| password               | string          | Hash bcrypt                       |
| name                   | string          | Nombre del cliente                |
| microsoft_tenant_id    | string nullable | GUID del tenant en Partner Center |
| remember_token         | string nullable |                                   |
| created_at, updated_at | timestamps      |                                   |

**Índice único compuesto**: `(tenant_id, email)` para permitir mismo email en distintas regiones.

### 1.3 Tabla `license_subscriptions` (cache de licencias)

Almacena datos sincronizados desde Partner Center para evitar llamadas constantes.

| Campo                   | Tipo          | Descripción                  |
| ----------------------- | ------------- | ---------------------------- |
| id                      | bigint PK     |                              |
| customer_id             | FK customers  |                              |
| partner_subscription_id | string        | ID en Partner Center         |
| offer_id                | string        | ID del producto              |
| offer_name              | string        | Nombre del producto          |
| quantity                | integer       | Cantidad actual              |
| status                  | string        | Active, Suspended, etc.      |
| raw_data                | json nullable | Respuesta completa de la API |
| synced_at               | timestamp     | Última sincronización        |
| created_at, updated_at  | timestamps    |                              |

### 1.4 Tabla `license_prices` (precios diferenciales)

| Campo                  | Tipo         | Descripción         |
| ---------------------- | ------------ | ------------------- |
| id                     | bigint PK    |                     |
| customer_id            | FK customers |                     |
| offer_id               | string       | Producto            |
| unit_price             | decimal      | Precio por licencia |
| currency               | string(3)    | USD, MXN, etc.      |
| created_at, updated_at | timestamps   |                     |

### 1.5 Tabla `product_requests` (flujo manual)

| Campo                  | Tipo          | Descripción                         |
| ---------------------- | ------------- | ----------------------------------- |
| id                     | bigint PK     |                                     |
| customer_id            | FK customers  |                                     |
| product_description    | text          | Descripción del producto solicitado |
| status                 | enum          | pending, in_progress, completed     |
| admin_notes            | text nullable |                                     |
| created_at, updated_at | timestamps    |                                     |

---

## 2. Modelos Eloquent

- **Tenant**: `hasMany(Customer)`, `hasMany` credentials para Partner Center.
- **Customer**: `belongsTo(Tenant)`, `hasMany(LicenseSubscription)`, `hasMany(ProductRequest)`, `Authenticatable` con guard `customer`.
- **LicenseSubscription**: `belongsTo(Customer)`.
- **ProductRequest**: `belongsTo(Customer)`.

---

## 3. Autenticación dual

### 3.1 Guard `customer`

En `config/auth.php`:

```php
'guards' => [
    'web' => [...],
    'customer' => [
        'driver' => 'session',
        'provider' => 'customers',
    ],
],
'providers' => [
    'customers' => [
        'driver' => 'eloquent',
        'model' => App\Models\Customer::class,
    ],
],
```

### 3.2 Modelo Customer

Implementar `Authenticatable`, `LaraviltUser` (opcional si se reutiliza auth de Laravilt) o auth básico con Fortify/Sanctum para el portal. Alternativa: usar el mismo `User` con un campo `type` (admin/customer) y scope por tenant.

**Recomendación**: Modelo `Customer` separado con guard `customer` para separación clara de responsabilidades.

---

## 4. Middleware de región

Crear `EnsureCustomerInTenant` o similar que:

1. Obtenga el `Customer` autenticado.
2. Verifique que `customer.tenant_id` coincida con el tenant de la sesión/request.
3. Inyecte el tenant en el contexto para las llamadas a Partner Center.

---

## 5. Integración Microsoft Partner Center API

### 5.1 Configuración

Archivo `config/partner_center.php`:

```php
return [
    'sandbox' => env('PARTNER_CENTER_SANDBOX', true),
    'base_url' => 'https://api.partnercenter.microsoft.com',
    'auth_url' => 'https://login.microsoftonline.com',
];
```

Variables `.env` por tenant (o en BD):

- `PARTNER_CENTER_MX_CLIENT_ID`, `PARTNER_CENTER_MX_CLIENT_SECRET`, `PARTNER_CENTER_MX_TENANT_ID`
- `PARTNER_CENTER_USA_*`, `PARTNER_CENTER_PR_*`

O almacenar en tabla `tenants` (encriptado).

### 5.2 Cliente HTTP

Crear `App\Services\PartnerCenter\PartnerCenterClient`:

- Método `getAccessToken(Tenant $tenant)`: OAuth2 client_credentials a `login.microsoftonline.com/{tenant_id}/oauth2/token` con `resource=https://api.partnercenter.microsoft.com`.
- Método `getCustomerSubscriptions(string $customerTenantId, Tenant $regionTenant)`: `GET /v1/customers/{id}/subscriptions`.
- Método `updateSubscriptionQuantity(string $customerTenantId, string $subscriptionId, int $quantity, Tenant $regionTenant)`: `PATCH /v1/customers/{id}/subscriptions/{id}` con body `{"Quantity": N}`.

**Sandbox**: Usar credenciales del Integration Sandbox de Partner Center (cuenta separada, misma URL de API). Documentación: [Test and debug with integration sandbox](https://learn.microsoft.com/en-us/partner-center/developer/test-and-debug).

### 5.3 Servicio de licencias

`App\Services\LicenseService`:

- `syncLicensesForCustomer(Customer $customer)`: Obtener subscriptions desde API, upsert en `license_subscriptions`.
- `incrementQuantity(Customer $customer, string $subscriptionId, int $delta)`: PATCH a Partner Center y actualizar cache local.

---

## 6. Panel administrativo (Laravilt)

**Ruta**: `/dashboard` (configurado con `--path=dashboard` en la instalación).

Ubicación: `app/Laravilt/Admin/`

### 6.1 Recursos

- **TenantResource**: CRUD de regiones (MX, USA, PR), credenciales encriptadas.
- **CustomerResource**: Listar clientes, filtrar por tenant, vincular `microsoft_tenant_id`.
- **ProductRequestResource**: Gestionar solicitudes manuales (pending → in_progress → completed).

### 6.2 Comandos

- `php artisan laravilt:resource admin --model=Tenant` (o equivalente).
- Crear `CustomerResource` con relación a Tenant y filtro por región.

---

## 7. Portal de clientes (Frontend Vue)

### 7.1 Panel separado

Crear segundo panel en `app/Laravilt/Portal/` o rutas Inertia independientes en `routes/web.php` bajo prefijo `/portal`, con guard `customer`.

### 7.2 Páginas Vue

| Ruta              | Componente           | Descripción                      |
| ----------------- | -------------------- | -------------------------------- |
| /portal/login     | Portal/Login.vue     | Login de clientes                |
| /portal/dashboard | Portal/Dashboard.vue | Dashboard de licencias           |
| /portal/licenses  | Portal/Licenses.vue  | Tabla de licencias con botón "+" |

### 7.3 Dashboard de licencias

- Tabla con columnas: Producto, Cantidad actual, Precio unitario (si existe), Acciones.
- Botón "+" por fila: incrementar cantidad (modal o inline).
- Botón "Solicitar nuevo producto": abre modal con formulario (descripción) que crea `ProductRequest`.
- Estilo coherente con Laravilt/Shadcn (Tailwind, componentes existentes).

### 7.4 Layout del portal

Layout específico para clientes (`PortalLayout.vue`) con sidebar simplificado y sin opciones de admin.

---

## 8. Rutas y controladores

### 8.1 Portal (guard: customer)

```
GET  /portal/login
POST /portal/login
POST /portal/logout
GET  /portal/dashboard
GET  /portal/licenses
POST /portal/licenses/{subscription}/increment
POST /portal/product-requests
```

### 8.2 API interna (para sincronización)

- Endpoint para sincronizar licencias (ej. desde job o botón en admin).
- Endpoint para incrementar cantidad (llamado desde Vue).

---

## 9. Reportes (deseable)

- Crear estructura `App\Services\ReportService` con método `generateLicenseReport(Customer|Collection $customers, string $format)`.
- Formato: PDF (DomPDF o similar) y CSV.
- En Fase 1: deshabilitar en UI (config `reports.enabled = false` o feature flag).
- Botón/acción en el panel admin (/dashboard) para generar reporte mensual cuando se habilite.

---

## 10. Testing y Sandbox

- Todas las llamadas a Partner Center deben usar credenciales del **Integration Sandbox**.
- No hay URL distinta: el sandbox es una cuenta separada con sus propias credenciales.
- Límites sandbox: 75 clientes, 5 suscripciones por cliente, 25 licencias por suscripción.

---

## 11. Orden de implementación sugerido

1. Crear app Laravel + instalar Laravilt.
2. Migraciones: tenants, customers, license_subscriptions, license_prices, product_requests.
3. Modelos y relaciones.
4. Config auth (guard customer) y rutas de login portal.
5. PartnerCenterClient y LicenseService.
6. Panel admin: TenantResource, CustomerResource, ProductRequestResource.
7. Portal frontend: Login, Dashboard, Licenses con tabla y botones.
8. Endpoints de incremento y solicitud de producto.
9. Estructura de ReportService (deshabilitada).
10. Pruebas con Sandbox.

---

## Archivos clave a crear/modificar

| Archivo                                                        | Acción                     |
| -------------------------------------------------------------- | -------------------------- |
| `database/migrations/*_create_tenants_table.php`               | Crear                      |
| `database/migrations/*_create_customers_table.php`             | Crear                      |
| `database/migrations/*_create_license_subscriptions_table.php` | Crear                      |
| `database/migrations/*_create_license_prices_table.php`        | Crear                      |
| `database/migrations/*_create_product_requests_table.php`      | Crear                      |
| `app/Models/Tenant.php`                                        | Crear                      |
| `app/Models/Customer.php`                                      | Crear                      |
| `app/Models/LicenseSubscription.php`                           | Crear                      |
| `app/Models/ProductRequest.php`                                | Crear                      |
| `config/auth.php`                                              | Modificar (guard customer) |
| `config/partner_center.php`                                    | Crear                      |
| `app/Services/PartnerCenter/PartnerCenterClient.php`           | Crear                      |
| `app/Services/LicenseService.php`                              | Crear                      |
| `app/Laravilt/Admin/Resources/Tenant/`                         | Crear                      |
| `app/Laravilt/Admin/Resources/Customer/`                       | Crear                      |
| `app/Laravilt/Admin/Resources/ProductRequest/`                 | Crear                      |
| `app/Laravilt/Portal/` o `resources/js/Pages/Portal/`          | Crear                      |
| `routes/web.php`                                               | Modificar (rutas portal)   |

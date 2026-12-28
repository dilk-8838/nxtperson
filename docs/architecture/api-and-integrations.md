# API, Route Groups & External Integrations — NxtPerson

## 1. Routing Structure
All routes are registered in **`routes/web.php`** and `routes/console.php` (no separate `routes/api.php` exists in `bootstrap/app.php`).

| Route Group | Middleware | Key Routes / Purpose |
| --- | --- | --- |
| Public Marketing & Verticals | `web` | `/`, `/about`, `/contact`, `/media`, `/careers`, `/services/{it-technology,agriculture,food-packaging}`, `/products/{it,food-packaging}`, `/products-catalogue` |
| Public Discovery | `web` | `/distributors`, `/manufacturers`, `/products`, `/mandi`, `/weather`, `/satellite`, `/services/know-your-soil`, `/policies` |
| JSON Endpoints (in `routes/web.php`) | `web`, `throttle` | `GET /api/distributors/lookup` (`throttle:60,1`), `GET /api/parcels/{parcel}` |
| Auth & Recovery | `web` | `/login`, `/register`, `/forgot-password`, `/reset-password`, `/org-recovery`, `/demo/*` (403 in prod or when `demo_mode=false`) |
| Farmer | `auth`, `active`, `role:farmer` | `/farmer/dashboard`, `/farmer/shop`, `/farmer/cart`, `/farmer/my-farm`, `/farmer/advisory` |
| Supplier & Distributor | `auth`, `active`, `role:supplier,distributor` | `/supplier/dashboard`, `/distributor/dashboard`, `/supplier/products/*` |
| FPO / Cooperative | `auth`, `active`, `role:fpo,cooperative,admin` | `/fpo/dashboard`, `/fpo/gate-entries/*`, `/fpo/collective/*` |
| Buyer | `auth`, `active`, `role:buyer` | `/buyer/dashboard` (`/buy-produce` public) |
| Enterprise Shared | `auth`, `active` | `/enterprise/*`, `/rfqs/*`, `/orders/*`, `/invoices/*`, `/disputes/*`, `/logistics/dashboard` |
| Admin | `auth`, `active`, `role:admin` | `/admin`, `/admin/distributors`, `/admin/products`, `/admin/users`, `/admin/enterprise` |

## 2. External Integrations Status
All external integrations are **inactive / unavailable stubs in production** via `AppServiceProvider::register()`:

| Interface | Production Binding | Non-Prod Binding | Config / Status |
| --- | --- | --- | --- |
| `GooglePlacesDistributorProvider` | Inactive stub (`isEnabled()=false`) | Inactive stub | `GOOGLE_PLACES_ENABLED=false` (`CR-009` pending owner approval) |
| `WeatherServiceInterface` | `UnavailableWeatherProvider` | Sample provider | Live API pending (`AUD-016`) |
| `CropAdvisoryEngineInterface` | `UnavailableCropAdvisoryEngine` | Sample provider | Live AI pending (`AUD-016`) |
| `MandiPriceServiceInterface` | `UnavailableMandiPriceProvider` | Sample provider | Live API pending (`AUD-016`) |
| `ProduceGradingServiceInterface` | `UnavailableProduceGradingProvider` | Sample provider | Live CV pending (`AUD-016`) |
| `ProducePricingServiceInterface` | `UnavailableProducePricingProvider` | Sample provider | Live feed pending (`AUD-016`) |

> **Caching Note:** Direct `env()` calls in `AppServiceProvider::boot()` (`VITE_HOT_FILE`, `APP_FORCE_HTTPS`) and route closures in `routes/web.php` currently block `config:cache` and `route:cache`.

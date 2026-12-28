# Frontend Architecture — NxtPerson Private Limited

## 1. Rendering & Build Stack
- **Server-Rendered Blade** templates under `resources/views/` (zero SPA framework required).
- **Styling:** Tailwind CSS v4 (`@tailwindcss/vite`) compiled via Vite v8 (`npm run build` → `public/build/manifest.json`).
- **Fonts:** Bundled via Vite (`Instrument Sans`) + corporate Google Fonts (`Plus Jakarta Sans`, `Caveat` fallback).
- **Key Rule:** `public/build/` is gitignored and built reproducibly on each machine (`npm run build`). Never leave `public/hot` present when verifying production builds.

## 2. Layout Hierarchy
| Layout | Purpose |
| --- | --- |
| `resources/views/layouts/app.blade.php` | Public marketing, service/product pages, catalogue, distributor directory, policies |
| `resources/views/layouts/dashboard.blade.php` | Shared authenticated enterprise dashboard shell (Admin, Buyer, Supplier, Distributor, FPO, Warehouse, Logistics, Finance) |
| `resources/views/layouts/farmer-app.blade.php` | Farmer mobile-first experience sharing `<x-navbar />` |

## 3. Shared Components (`resources/views/components/`)
- Navigation: `navbar.blade.php`, `mega-menu.blade.php`, `mobile-drawer.blade.php`, `footer.blade.php`
- Homepage: `home-carousel.blade.php` (4 slides: **Technology → Agriculture → Packaging → Collaborate**, 3.5s interval, keyboard & swipe accessible, reduced-motion aware)
- UI Primitives: `icon.blade.php`, `logo.blade.php`, `tabs.blade.php`, `badge.blade.php`, `verification-badge.blade.php`, `verified-rating-summary.blade.php`, `alert.blade.php`, `section-heading.blade.php`, `download-catalogue-cta.blade.php`
- Illustrations: `components/illustrations/{agriculture-landscape,packaging-collection,technology-architecture}.blade.php`

## 4. Mandatory Vertical Order & Theme System (`CF-005`)
1. **IT & Technology Service** — Midnight Navy / Electric Blue (`#071426`, `#102a56`, `#2563eb`)
2. **Agriculture & Agritech** — Forest Green / Sage (`#14532d`, `#15803d`, `#fafcf7`)
3. **Packaging & Paper Products** — Burnt Orange / Warm Cream (`#c65d21`, `#292524`, `#fff8ee`)

Driven centrally in:
- `config/navigation.php`
- `app/Services/CatalogueDataService.php` & `app/Services/CataloguePdfService.php`
- `app/Support/VerticalTheme.php`
- `resources/views/home.blade.php`, `components/home-carousel.blade.php`, `components/footer.blade.php`, `pages/about.blade.php`, `pages/contact.blade.php`, `pages/media/index.blade.php`

> **Pending Owner Decision (`Class F`):** `VerticalTheme::forDashboardContext('distributor')` currently maps to `'corporate'` pending owner choice vs `'agriculture'`.

## 5. Localization (`en`, `hi`, `gu`)
- Translation files: `lang/en/messages.php`, `lang/hi/messages.php`, `lang/gu/messages.php`.
- English top-level nav vertical names updated for `CF-005`. **Hindi and Gujarati vertical labels (`food_packaging`) require native-speaker review before final sign-off.**

## 6. Coverage & Acceptance Status
- Authoritative count matrix: [frontend-coverage-matrix.md](../nxtperson-agent-context/frontend-coverage-matrix.md) (`91` Class A, `2` Class B preserved, `4` Class E print/PDF, `1` Class F owner decision).
- **Automated browser verification** (360–1440px) remains **pending** outside the standard sandbox.

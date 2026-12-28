# NxtPerson Agritech — Unified Frontend Design System (`TASK UI-001`)

**Brand Identity:** Preserve the official NxtPerson logo (`<x-logo />`), corporate positioning, and EN / हिंदी (`hi`) / ગુજરાતી (`gu`) trilingual support.  
**Design Principles:** High trust, editorial clarity, sharp hierarchy, restrained surfaces — **no** excessive gradients, **no** gratuitous glassmorphism, **no** decorative animations, **no** fake testimonials/metrics.

---

## 1. Color Tokens (`resources/css/app.css` `@theme`)

| Role | Primary Token | Soft / Surface | Accent / Border | Usage |
|---|---|---|---|---|
| **Corporate Brand** | `#0c365b` (`brand-navy`) | `#eaf1f8` (`brand-navy-soft`) | `#071f37` (`brand-navy-dark`) | Global headers, footers, corporate CTAs, primary headings |
| **Agriculture Vertical** | `#00875a` (`brand-teal`) | `#e6f6ee` (`brand-teal-soft`) | `#065f46` / `#a7f3d0` | Agriculture overview, farmer/FPO tools, verified agri badges |
| **IT & Technology Vertical** | `#1d4ed8` (`brand-tech`) | `#eff6ff` (`brand-tech-soft`) | `#1e40af` / `#bfdbfe` | IT consulting, ERP, cloud, hardware catalog |
| **Food Packaging Vertical** | `#d97706` / `#ff7a00` (`brand-orange`) | `#fff4ea` (`brand-orange-soft`) | `#b45309` / `#fed7aa` | Bagasse, paper, foil, commercial packaging |
| **Neutrals & Text** | `#0f172a` (`slate-900`) | `#f8fafc` (`slate-50`) / `#ffffff` | `#e2e8f0` (`slate-200`) | Body copy `#334155`; secondary text `>= #475569` (`slate-600`) on light, `>= #cbd5e1` (`slate-300`) on `#071f37` for WCAG AA |

---

## 2. Typography, Hierarchy & Multilingual Layouts (EN / HI / GU)

- **Primary Font:** `'Plus Jakarta Sans', system-ui, sans-serif` (remove unused `Instrument Sans` / external Google font redundancies per `AUD-028`).
- **Heading Scale:** Single `<h1>` per page (`text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-[1.15]`), `<h2>` (`text-2xl sm:text-3xl font-bold`), `<h3>` (`text-lg sm:text-xl font-bold`).
- **Trilingual (EN/HI/GU) Guardrails:** Devanagari and Gujarati glyphs require `leading-relaxed` (`1.6`) on body/badges and flexible button widths (`whitespace-nowrap` only where container width is guaranteed, never truncating key CTAs).

---

## 3. Layout Grid, Surfaces, Controls & Navigation

- **Container:** `.agri-container` (`max-w-[1440px]`, fluid `clamp(1rem, 3.5vw, 3rem)` padding, `1680px` at `>=1920px`). Vertical section rhythm: `py-12 sm:py-16 lg:py-20`.
- **Cards & Surfaces:** Crisp `1px solid #e2e8f0` borders, `rounded-2xl` (`16px`) for standard cards (`rounded-xl` for controls, `rounded-lg` for badges/tables) — avoid over-rounded `rounded-3xl` everywhere. Solid `#ffffff` or `#f8fafc` surfaces; reserve `.agri-glass` strictly for sticky top navigation.
- **Buttons & Touch Targets:** Primary (`bg-[#0c365b]` or vertical accent, `min-h-[44px]`), Secondary (`border-slate-300 bg-white`), Ghost/Text. Every interactive icon button must enforce `.touch-target` (`44×44px`).
- **Forms & Validation:** Explicit `<label for="...">`, clear `focus-visible:ring-2 focus-visible:ring-offset-2`, inline field errors (`text-red-700 text-xs`), and summary `@if($errors->any())` alert banners.
- **Icons & Imagery:** Standardize all UI icons on `<x-icon />` (eliminate raw inline SVGs); serve `<picture>` with `.webp` + fallback + `loading="lazy"` on below-the-fold photography.
- **Navigation:** 8 direct items on `xl+` (`Home`, `About Us`, `Industry Service`, `Products`, `Partner / Network`, `Media`, `Career`, `Contact Us`) with `px-2 gap-1` fit-guard; clickable mega-menu column titles; route-gated homepage controls (`CR-003`).
- **Reusable Primitives to Standardize:** `<x-tabs>` (WAI-ARIA `tablist`/`tab`/`tabpanel` + arrow-key nav), `<x-verification-badge>` (`nxtperson_verified` vs `google_public`), plus existing `<x-dashboard.*>` components (`kpi-card`, `data-table`, `empty-state`, `error-state`, `loading-state`).
- **Motion & Accessibility:** Add `@media (prefers-reduced-motion: reduce)` disabling `.demo-indicator`, `.hub-pulse`, and transition animations; preserve visible `:focus-visible` rings everywhere.

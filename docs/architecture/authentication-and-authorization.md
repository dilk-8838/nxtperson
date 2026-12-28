# Authentication, Roles & Tenant Authorization — NxtPerson

## 1. Identity & Operational Context
- Auth model: `App\Models\User` (`users.role`, `users.status`, `users.otp_code`, `users.otp_expires_at`).
- Single source of truth for workspace routing and labels: `User::operationalContext()` (drives `AuthController::login()` redirects, header CTAs, and workspace badges).
- Global suspension deny-all: `Gate::before` in `app/Providers/AppServiceProvider.php` denies all abilities when `$user->isSuspended()`.
- Route middleware aliases (`bootstrap/app.php`): `active` (`EnsureActiveUser`), `role` (`EnsureRole`).

## 2. Auth & Role Selection Flow

```mermaid
flowchart LR
    Login["POST /login (AuthController)"]
    Active["EnsureActiveUser (not suspended)"]
    Ctx["User::operationalContext()"]
    Farmer["/farmer/dashboard"]
    Supplier["/supplier/dashboard"]
    Dist["/distributor/dashboard"]
    FPO["/fpo/dashboard"]
    Buyer["/buyer/dashboard"]
    Ops["/enterprise | /logistics/dashboard | /invoices"]
    Admin["/admin"]

    Login --> Active --> Ctx
    Ctx -->|farmer| Farmer
    Ctx -->|supplier| Supplier
    Ctx -->|distributor| Dist
    Ctx -->|fpo/cooperative| FPO
    Ctx -->|buyer| Buyer
    Ctx -->|warehouse/logistics/finance| Ops
    Ctx -->|admin| Admin
```

## 3. Role-to-Capability Matrix
| Role | Primary Route | Membership / Tenant Scope | Notes |
| --- | --- | --- | --- |
| `farmer` | `/farmer/dashboard` | `farmer_profiles.user_id` | Shop, cart, lots, crops, soil, advisory |
| `supplier` | `/supplier/dashboard` | `supplier_members` (`supplier_organization_id`) | Catalogue, RFQs, POs, shipments |
| `distributor` | `/distributor/dashboard` | Reuses Supplier backend (`users.role === 'distributor'`) | Dashboard theme (`Class F`) pending owner choice |
| `fpo` / `cooperative` | `/fpo/dashboard` | `fpo_members` (`fpo_organization_id`) | Gate entry/exit, weighment, QA, collective lots (SoD enforced) |
| `buyer` | `/buyer/dashboard` | `buyer_profiles` / `buyer_organizations` | RFQs, POs, GRNs, invoices, disputes |
| `warehouse` | `/enterprise/warehouses/{id}` | Org membership | Inventory, GRN custody |
| `logistics` | `/logistics/dashboard` | Org membership | Shipments, dispatch evidence |
| `finance` | `/invoices` | Org membership | Invoices, payments, adjustments, refunds (CA sign-off pending) |
| `admin` | `/admin` | Platform-wide (`role:admin`) | Approvals, oversight, distributors, products, ratings |

## 4. Known Auth / Recovery Items (Queued for K6)
- `PasswordResetController::submitOrgRecovery()` safeguards.
- Quotation authorization & organization isolation.
- Purchase Order authorization checks.
- `AdminController` `orWhere` search precedence bug.
- Demo persona switching & simulated OTP are gated behind `!app()->isProduction() && config('app.demo_mode', false)`.

# Current checkpoint: 2 January 2027 (`K38-CHAT`, `K38-ABOUT`: no more numbered lists, screen-width fixes)
**After pulling: `npm run build` and `php artisan config:clear`. No migration. Full suite: `694/694` PHPUnit. Production: `NO-GO`.**

- **Chat assistant:** built at the client's request, then removed the same day at the owner's request. It is in Git history at `239e2a3` if it is wanted again.
- **Numbering removed (client request):** "01 / 02 / 03", "Step 1", "Stage 1" and "Vertical 01" labels on the public pages became icons. Do not add numbered labels again.
- **Screen widths:** every public page and every logged-in page was measured in Chromium, Firefox and WebKit. Fixed: header buttons on small phones, the footer label, long dropdown text in Safari, the profile email, order totals, quotation rows, product and notification cards.
- **Dead links:** "Buyer Dashboard" links are shown only to buyers; others get their own dashboard.

---

# Earlier on 1 January 2027 (`K38-ADMIN`: main admin, technical admin, crops and prices)
**After pulling: `php artisan migrate`, `npm run build`, `php artisan config:clear`, then once `php artisan admin:setup`.**

- **Two admin levels (owner decision):** Snehal Talati is the main admin and runs the website; Dilkhush Labana is the technical admin, for repairs. `admin:setup` creates both and prints one-time links where they choose their own passwords. Only the main admin adds or removes administrators, on `/admin/administrators`.
- **One person may approve (owner decision, changes rule 4.2 for admins only):** while no ordinary admin is active, the main admin may also give the second approval on refunds, invoice corrections and dispute settlements. Each is written to `admin_action_logs`, which the database does not let anyone edit. It ends by itself when an ordinary admin becomes active. A technical admin never decides about money. Separation of duties inside companies, warehouses and FPOs is unchanged.
- **Crops and prices:** `/admin/crops` adds, edits and hides crops, uploads photos and sets prices; the change in percent is worked out from the last price. Crops are never deleted, because lots and orders refer to them.
- **Going live** is done by Karan Bhatt and is outside this work.

---

# Earlier on 1 January 2027 (`K38-FULLTEST`: whole-site test round finished; ready for the owner's own tests)
**Full suite: `678/678` PHPUnit, `11,195` assertions; JS `1/1` file | Production: `NO-GO`. After pulling: `php artisan migrate`, `npm run build`, `php artisan config:clear`.**

- **Dead ends removed (the code existed or the rule blocked everyone):**
  - A buyer without a warehouse confirms receipt himself (`buyerConfirmsReceipt`); the invoice can then be issued. Orders with a warehouse still need a goods receipt note.
  - Accepting a quotation can send the goods to the buyer's own company warehouse (`<x-deliver-to>`), which is how the goods-receipt process is reached.
  - Advance payments can be verified on the order page.
  - FPOs can add a second person (`fpo.staff-members.store`), needed because a tester may not approve quality. A lorry leaving no longer closes an entry that still awaits a decision.
  - Either side can accept the other side's settlement offer. Same-side consent is still refused.
  - Buttons added: cart quantity, close RFQ, cancel requirement, cancel meeting.
- **Pretend features removed:** the photo scanner (`/advisory/upload`) gave every photo the same diagnosis, and two forms said "submitted" without saving. All three now lead to real forms. Still simulated and labelled so: automatic crop diagnosis and grading, satellite and weather-station readings.
- **Security:** five wrong passwords lock an account for 15 minutes per address; each public form has its own rate limit; a Content-Security-Policy is sent; phone numbers are compared as digits; a direct order cannot name another company or its stock.
- **Look:** `/crops` page added to the menu; branded error pages; no gap above the footer on About; pale text darkened and 246 form fields labelled; icons no longer squash; "Adani" removed from demo data.
- **Cleanup:** old screenshots, finished audit reports, Antigravity agent files and one-off test scripts were removed (still in Git history). The client's PDF is kept on the PC only, because this repository is public.
- **Not tested here:** Firefox and Safari, real email delivery, real SMS or payment gateways, the Windows PC itself.
- **Open:** credit/debit note series (CGST Rule 53), CA's written GST confirmation, native Hindi/Gujarati review, an order with rejected goods stays "dispatched" although it can be invoiced and paid.

---

# Earlier on 1 January 2027 (`K38-SITETEST` and `K38-ICONS`; full-site testing in progress)
**Production: `NO-GO`. After pulling: `php artisan migrate`, `npm run build`, `php artisan config:clear`.**

- **Whole-site image fault (client report):** an unlayered `height: auto` rule in `app.css`, present since the first commit, cancelled every Tailwind height on images, icons and maps. It now sits in `@layer base`.
- **Partners:** one component, `<x-partner-logos>`, fed by `config('brand.partners')`; Salesforce, Zoho, Microsoft Dynamics 365 and HubSpot added at the client's request.
- **Crashes fixed:** farmer advisory result page, advance payment on an order, `/services`.
- **Rules fixed:** a lot on sale or sold can no longer be rejected, re-graded or re-priced; steps keep their order; a farmer cannot raise an approved quantity; a private RFQ needs at least one invited seller; rejected farmers see the reason; dispute settlements are typed in rupees, not paise; price and weight boxes accept round numbers; the advisory page no longer claims a named agronomist or university verified the result.
- **Icons:** two styles behind `ICON_STYLE` (default `illustrated`). `docs/icon-styles.md` explains how to switch and how to delete the one not chosen.

---

# Earlier on 1 January 2027 (`K38-SERIES`: invoice series and account approval; ready for owner testing)
**Full suite: `661/661` PHPUnit, `10,796` assertions | Production: `NO-GO` | Local commits only, not pushed. Run `php artisan migrate` after pulling.**

- **Invoice numbers (owner confirmed):** `INV/26-27/00001`, consecutive per seller and financial year, at most 16 characters, restarting on 1 April India time. `InvoiceNumberService::next()` must run inside the transaction that creates the invoice, so a failure leaves no gap. Invoices issued earlier keep their old number. Migration `2027_01_01_000003` cannot be rolled back once the series is in use.
- **Account approval (owner decision):** every new farmer and buyer starts as `pending`, with or without a document, including farmers added by an FPO. Until an administrator approves them they can browse but not trade: the `approved` middleware guards ten routes (checkout, sell, RFQ, quotation, order, requirement, reservation). Rejected and suspended accounts are blocked too. Before this, `pending` had no effect. Accounts already marked verified stay verified.
- **New screen:** `/admin/farmers`, sharing one view with `/admin/buyers`; administrators are notified of each registration.
- **Security fix:** a direct order could name a company the seller does not belong to, or another seller's stock, so an invoice could have been issued in someone else's name. `PurchaseOrderController::assertSellerOwnsOrder` refuses both.
- **Display fixes:** headings on 15 pages showed `&amp;`; the admin advisory list showed "95% Confidence% confidence".
- **Checked:** migration up, down and up again on a temporary database with existing invoices; twelve simultaneous invoices for one seller, three times, gave 00001-00012 each time; browser registration-to-approval and purchase-to-refund journeys.
- **Open:** credit and debit notes still use random `ADJ-…` numbers of 19 characters. CGST Rule 53 asks for a similar consecutive serial; format needs owner/CA confirmation.

---

# Earlier on 1 January 2027 (`K38-LEAN` whole-code simplification; ready for owner testing)
**Full suite: `652/652` PHPUnit, `10,717` assertions; JS `8/8` | Production: `NO-GO` | Local commits only, not pushed.**

- **Method:** Ponytail's rules (`DietrichGebert/ponytail`), PHPStan + Larastan, Rector and jscpd over every PHP file, all run outside the repository. No dependency was added.
- **House style for new code:** `Reject::if($bad, 'field', 'message')` for form errors, `abort_if` / `abort_unless` / `throw_if` for the rest, `$user->isActiveInSupplier()` / `isActiveInFpo()` for membership, `ReferenceNumber::make('PO')` for references, `InAppNotification` as the notification base.
- **Fixed on the way:**
  - Accepting a quotation from a supplier company or FPO crashed (missing imports). Covered by a test that failed before the fix.
  - References used four random digits a day and would clash at around a hundred records; they now use six letters and digits.
  - Farmers without a profile were given an invented one, and blank details showed a made-up Kisan Credit Card number, survey number, land plots and a fixed "KYC Verified" badge. Pages now show real data or "Not added yet".
  - FPO weighing slips and reports printed another company's registration number when the FPO had none.
  - Adding an FPO member who did not exist created a farmer with a random phone number, and any account could be added as a farmer.
  - The gate-entry PDF button never made a PDF (its library was never installed); it now opens the print page.
- **Removed:** eleven scripts that only tested the browser test scripts.
- **Kept on purpose:** about 1,900 lines of SQLite migration and backup protection. They can go if production moves to PostgreSQL or MySQL.
- **Checked:** old and new versions side by side on the same data, 1,160 page views across all roles, identical except the farmer pages above; browser purchase-to-refund journey; eight simultaneous checkouts, three times.

---

# Earlier on 1 January 2027 (`K38-OPT` clean-up; ready for owner testing)
**Full suite: `649/649` PHPUnit, `10,683` assertions (fewer because the translation-parity tests loop over fewer keys) | Production: `NO-GO` | Local commits only, not pushed.**

- **Removed:** unreferenced views, classes, model relations, unrouted soil-test admin actions, 170 unused translation keys per language, 14 unused images (3 MB), and values that controllers calculated but no page displayed.
- **Shared code:** `App\Support\RowLock` (row locking on SQLite and server databases), `App\Support\DemoMode` (the only demo-fallback check), `app/Http/Controllers/Concerns/*` (who is acting), `Dashboard\FiltersOrderDashboard`. Use these instead of copying the blocks again.
- **Queries per page:** buyer dashboard 59 to 32, invoice page 42-48 to 22-28, printed invoice 18-20 to 11-13.
- **Two fixes found on the way:** unticking "Active" now deactivates a distributor; the printed invoice shows applied credit/debit notes, so total, settlements and balance add up.
- **How behaviour was checked:** old and new versions ran side by side on identical data; 1,147 page views across all roles plus 486 in Hindi and Gujarati matched, apart from random form keys and the distributor fix. Browser purchase-to-refund journey and eight simultaneous checkouts repeated.
- **Owner decision needed:** buyers and farmers who register without a document are marked verified at once, while those who upload one wait for review (`AuthController::register`).

---

# Earlier on 1 January 2027 (`K38-F1D` built; ready for owner testing)
**Full suite: `649/649` PHPUnit, `11,416` assertions; JS `8/8` | Production: `NO-GO` | Local commits only, not pushed.**

- **`F1D`:** `GstService` is the only GST calculator, in integer paise. Each order line uses its product's HSN and rate (admin override, else `config/tax.php` category default); CGST/SGST/IGST appear on the invoice when both states are known. Unclassified products block checkout.
- **CA evidence still missing:** the owner reports verbal CA approval but no document is on file. `config/tax.php` holds published rates as working defaults. Production refuses orders and invoices until `TAX_RULES_APPROVED=true` and `TAX_RULES_APPROVAL_REFERENCE` are set.
- **Refunds:** `POST /payments/{payment}/compensate` is removed (owner decision, 1 January 2027). Every refund needs three people.
- **Corrections:** calculation, pricing and tax corrections state whether they raise or lower the invoice. Anything a buyer issues that lowers an invoice, including write-offs, needs the seller's approval.
- **Orders list:** farmers see their own purchases; organization orders are listed only to current members.
- **Testing data:** `php artisan db:seed --class=ManualTestingSeeder` (local only).
- **Open:** CA confirmation, seller-website QR on tax invoices (`FIN-CF-003`, needs a QR library and a website field), native Hindi/Gujarati review, `OD-AUTH-001–003`, off-site backup provider, Firefox/WebKit browser runs on this revision.

---

# Earlier on 1 January 2027 (`K38-F1C`, `F2B`, `F2A`)
**Full suite: `638/638` PHPUnit, `11,297` assertions | Production: `NO-GO` | Local commits only, not pushed.**

- **`F1C` closed:** legacy cart rows always need price confirmation, a cart changed in another tab is rejected, inactive products cannot be added or ordered. Migration up/down/up rehearsed on disposable SQLite with an existing row; eight simultaneous checkouts produced one set of orders.
- **`F2B` closed (`OD-FIN-005`):** adjustments can no longer be self-applied. Dispute credit notes stay pending until someone else approves; rejection reopens the dispute; the credit note targets the disputed GRN's invoice and is never issued against a guessed invoice.
- **`F2A` closed:** payment verification, allocation, refunds and adjustments re-check state under the write lock. Cancelled invoices are never reopened, overpayment and over-crediting are refused, money reserved for a refund cannot be allocated.
- **Owner decisions (1 January 2027):** supplier minimum order quantity binds farmers; an admin-mediated dispute credit note is reviewed only by a second administrator, so production needs at least two active administrator accounts.
- **Next:** `F1D` tax and integer-paise checkout totals (needs the CA-approved values), retirement decision for `POST /payments/{payment}/compensate`, then `F2C` integration checks.

---

# Previous checkpoint — 29 December 2026 (`K28–K31` Complete Locally)
**`K28–K31` COMPLETE LOCALLY | Production: `NO-GO` | Full Report: `MASTER-K28-K31-REPORT.md` | No Git commit or push.**

- **GitHub Handover Branch:** `handover/k5-portable-development` (last local commit `089e3f79ed0fbe9974eb245c2fbbc389dc325d70`, last pushed remote SHA `3c7288d252fd91beb38064b3717d7e21d7b1f981`).
  - **Repository Visibility:** **`PUBLIC` (HTTP 200)** — explicitly **acknowledged owner choice** (do not re-raise as blocker).
- **Latest Verified Baseline (supersedes historical K5B `45` migrations / `508/509` tests):**
  - **PHPUnit:** Full run **`549/551` passed (`5,894` assertions)** + 2 updated brand-casing tests re-run **`10/10` passed (`97` assertions)** (`551` total tests verified; owner `final-preflight.ps1 -RunBrowser` captures fresh single-run baseline). Prior Step 1 owner run was `543/543` (`5,827` assertions, `55/55` Chromium smoke checks).
  - **Database Schema (disposable fresh migrated SQLite):** **`49` migrations, `112` tables (`103` app + `8` framework + `1` internal), `203` explicit indexes (`85` unique), `43` triggers, `278` foreign keys, `integrity_check=ok`, `0` FK violations**.
  - **Routes:** **`326` unique registrations** (`297` unique URIs; `330` GET/POST/PUT/PATCH/DELETE combos).
  - **Security Remediation (`K19-F` dedup):** **`21` verified resolved** (`5` Critical, `12` High, `4` Medium), `4` partially resolved, `22` open/owner/CA-gated (`47` unique tracked).
  - **Image Optimization (`K17-C`):** 27 oversized images reduced **`21.17 MB → 2.83 MB` (`-86.6%`)**; total `public/images/` **`27.36 MB → 9.02 MB` (`-18.34 MB`, `-67.0%`)**.
  - **Live `database/database.sqlite` SHA-256:** **`F38F79365419CA821D69580B7639CE278964D6391452C5C14FCCE956D5DC633C`** (`size=1,171,456`, `mtime=2026-12-29T15:55:03+05:30`, `INTEGRITY=ok`, `FK_VIOLATIONS=0`, `MIGRATIONS_COUNT=15`, `SESSIONS_MAX_ACTIVITY_IST=2026-12-29T15:55:03+05:30` — normal `SESSION_DRIVER=database` browsing writes during active `php artisan serve`; prior baseline was `A7692B81...`).
- **Client Items Completed:** `CF-001`–`CF-008`, `OBS-002` (Snehal Talati, Karan Bhatt, Dilkhush Labana `https://www.linkedin.com/in/dilkhushlabana13/`; Rajesh Talati intentionally unset), partner ordering (`i-Hub → AIC Anand Foundation/AAU → SG Pack → IFFCO → GSFC → GNFC`), WCAG 2.2 `Pause`/`Play` toggle.
- **Remaining Owner / External Gates:**
  1. Unsandboxed owner browser run: `.\scripts\run-k21-browser-suite.ps1` (`360–1440px`).
  2. CA sign-off: [docs/planning/CA-REVIEW-REQUIRED.md](file:///c:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/docs/planning/CA-REVIEW-REQUIRED.md) (`DTD-014` / `FIN-CF-001`–`005`).
  3. Missing legal PDF: `NxtPerson-Policies-and-Terms-Client-Review (1).pdf`.
  4. Off-site backup provider (`AUD-006`).
  5. Distributor verification migration (`2026_12_23_000001`) rollout on dev/review DBs (`OBS-001`).
  6. Remaining non-CA owner items: `pending`/`rejected` supplier/FPO recovery eligibility, `pending` users on open RFQs, demo routes unregistered vs 403 in prod, Hindi/Gujarati native review.
- **Consolidated Reports:** `TASK-K27B-REPORT.md`, `MASTER-BATCH-3-K23-K27.md`, `MASTER-BATCH-2-K20-K22.md`, `MASTER-BATCH-1-K17-K19.md`, `PROJECT-METRICS-VERIFIED.md`, `TASK-K16B-REPORT.md`.
## 2 January 2027: K38 follow-ups and K39

- K38-BARS, K38-FOOTER, K38-LOGOS: shared section bar on twelve pages, registered office (Anand) in the footer, Zoho and GSFC logos.
- K39-AGRITECH: an alternative farming-first look was built and deleted the same day at the owner's request; it can be restored from commit `703cf23`.
- K39-POLISH: website reviewed with a design and accessibility toolkit. No text under 12 px, labels that repeated the heading removed, skip link, correct heading order, larger tap areas, logged-in admin menu no longer overlaps at 1280 px, lighter pictures and logos.
- Kept on purpose: status labels (draft, demonstration, roadmap dates) and the Technology / Agritech / Packaging names on the About page (client feedback K4).


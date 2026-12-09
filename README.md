# BuildVest 360 ERP

BuildVest 360 is a Laravel 13 + Filament 5 construction-investment ERP for **Nurussalam Dynamic Services Limited**, built to the *BuildVest360 Developer Technical Specification and Implementation Guide*.

It manages the full lifecycle: client onboarding → smart questionnaire → measurement verification → BOQ & costing → investment & profit negotiation → legal agreement & digital signing → procurement (RFQ → quotation → PO → delivery → inventory) → monthly repayments → default monitoring → handover.

## The three portals

| Portal | URL | Who |
|---|---|---|
| Operations ERP | `/admin` | Super Admin, MD, Site Engineer, QS, Procurement, Finance, Legal, Auditor |
| Client Portal | `/client` | Clients — application, progress, repayments, signing, receipts |
| Supplier Portal | `/supplier` | Suppliers — RFQ invitations, quotations, POs, deliveries, invoices |

Navigation and permissions are scoped per role (spec section 5). The Auditor sees everything read-only; only the MD/Super Admin can approve profit margins, BOQs, variations and contracts.

## Stack

- Laravel 13, Filament 5, PHP 8.4
- MySQL 8 (dev fallback: SQLite — see `.env`)
- laravel/sanctum (mobile REST API), spatie/laravel-permission (roles), barryvdh/laravel-dompdf (agreements, receipts, notices)

## Run

```bash
composer install
php artisan migrate:fresh --seed
php artisan serve
```

> `.env` currently points at SQLite so the demo runs without MySQL. To use MySQL (XAMPP), start MySQL and restore the DB settings from `.env.backup-mysql`, then re-run `php artisan migrate:fresh --seed`.

## Demo logins (password `12345678` for all)

| Role | Email |
|---|---|
| Super Admin | admin@gmail.com |
| Managing Director | md@buildvest360.ng |
| Site Engineer | engineer@buildvest360.ng |
| Quantity Surveyor | qs@buildvest360.ng |
| Procurement Officer | procurement@buildvest360.ng |
| Finance Officer | finance@buildvest360.ng |
| Legal Officer | legal@buildvest360.ng |
| Auditor | auditor@buildvest360.ng |
| Client (full lifecycle) | musa.abdullahi@gmail.com |
| Client (counter-offer pending) | fatima.sani@gmail.com |
| Client (application submitted) | ibrahim.danladi@gmail.com |
| Supplier (awarded) | kofarruwasteel@gmail.com |
| Supplier | dalacement@gmail.com |
| Supplier | sabongarimaterials@gmail.com |

## The demo story (seeded)

**Alhaji Musa Abdullahi (Kano)** owns a duplex at carcass stage in Kwankwasiyya Estate:

1. He applied through the **Smart Questionnaire** (conditional questions — duplex → floor areas, carcass → remaining works, supplies own cement/blocks → excluded from costing).
2. The application was converted to project **PRJ-2026-0001**; the engineer verified measurements (238 m² approved vs 250 m² claimed).
3. The QS prepared an approved **BOQ** — client-supplied materials are automatically excluded from the contractor investment.
4. Musa proposed **15%** profit; the MD countered **20%**; Musa accepted → a **24-month repayment schedule** (₦500k/month on ₦12M payable) was generated automatically.
5. The **agreement** was auto-generated, legally reviewed, digitally signed by both parties (name + IP + timestamp) and activated.
6. Procurement raised an **RFQ** for roofing; three Kano suppliers quoted; **Kofar Ruwa Steel** won → PO issued → delivery verified → **inventory stocked** → supplier invoice paid.
7. Musa has paid 3 installments (auto-allocated to the schedule, PDF receipts). Outstanding: ₦10.5M.

**Hajiya Fatima Sani (Kaduna)** has a pending counter-offer (log in as her and press *Accept Company Offer*). **Malam Ibrahim Danladi (Katsina)** has a freshly submitted application (convert it from *Client Applications* in the admin panel).

## Key business rules implemented (spec section 9)

- Client proposes profit %; admin approves / counters / rejects; approval regenerates totals, schedule and agreement draft.
- Engineer-verified measurement preferred; admin approves final m².
- Client-supplied materials excluded from contractor investment costing (BOQ recalculates live).
- Cost changes after approval only via **Variation Orders** (approval adjusts the investment).
- Agreements cannot activate without legal review + admin approval + both signatures (enforced in `LegalDocument::canActivate()`).
- Payments update outstanding balances automatically and settle installments oldest-first.
- `php artisan buildvest:check-defaults` (scheduled daily) marks overdue installments and drafts **Notices of Default** after 2 missed payments; legal can escalate to Final Demand.
- Every sensitive model change is written to the immutable **audit log**.
- Clients/suppliers only ever see their own records (query scoping on every portal resource).

## REST API (Sanctum, for the Flutter apps)

```
POST /api/login {email, password}      → token
GET  /api/user
GET  /api/projects                     → own projects (client) / all (staff)
GET  /api/projects/{id}                → full detail + outstanding balance
GET  /api/projects/{id}/payments
GET  /api/projects/{id}/repayment-schedule
POST /api/payments                     → staff only
POST /api/logout
```

## PDFs

- Agreement: `GET /pdf/agreement/{id}` (also via buttons in admin + client portals)
- Receipt: `GET /pdf/receipt/{id}`
- Default notice: `GET /pdf/notice/{id}`

## Tests

```bash
php artisan test
```

Covers: every staff role can open the admin panel, all 16 admin modules render, client portal renders and is scoped, supplier portal renders, clients cannot open the admin panel, the auditor cannot create records.

## Production notes

- Set `APP_ENV=production`, `APP_DEBUG=false`, real MySQL credentials, `APP_TIMEZONE=Africa/Lagos`.
- `php artisan migrate --force && php artisan db:seed --force` (production seeding creates roles, staff and questionnaire only — no demo data).
- `php artisan storage:link` (document uploads use the public disk).
- Cron: `* * * * * php artisan schedule:run` (drives daily default monitoring).
- Queue worker recommended for notifications when email/SMS providers are wired in.

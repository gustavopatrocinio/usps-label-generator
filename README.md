# USPS Label Generator

Web app to generate, store, view and print USPS shipping labels through the EasyPost API.
Laravel + React (Inertia) + MySQL. Labels are bought in EasyPost test mode when a test API key (`EZTK...`) is used: they carry a VOID watermark and are not billed. Do not use a production key (`EZAK...`).

## Quick start

**Requirements:** PHP 8.3+ (with `pdo_mysql` and `pdo_sqlite`), Composer, Node 20.19+ or 22.12+, Docker.

### Database setup

```bash
docker compose up -d --wait
```

This starts MySQL 8 on port 3307 (bound to localhost) with the `usps_labels` database already created. The values match `.env.example`, so nothing else is needed.

Prefer your own MySQL? Create a database named `usps_labels` and edit the `DB_*` values in `.env`.

### Install and run

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Set `EASYPOST_API_KEY` in `.env` (test key from your EasyPost dashboard, starts with `EZTK`), then:

```bash
php artisan migrate
npm run dev        # terminal 1
php artisan serve  # terminal 2
```

Open http://127.0.0.1:8000, register a user and click **New label**. Sample data:

| | Name | Street | City | State | ZIP |
|---|---|---|---|---|---|
| From | Sender | 417 Montgomery Street | San Francisco | CA | 94104 |
| To | Receiver | 179 N Harbor Dr | Redondo Beach | CA | 90277 |

Package: 10 oz, 9 x 6 x 2 in.

## Assumptions and what I'd do next

### Assumptions

- The cheapest USPS rate is bought automatically, to keep the flow to one step.
- US only. The country is forced to `US` on the server. State must be a US state code and ZIP must be `12345` or `12345-6789`. US territories and military addresses are not supported.
- Addresses are not verified against a real address database, so the street is only checked for presence. EasyPost rejects what it cannot process and the error is shown to the user.
- Weight is in ounces (up to 1120, i.e. 70 lb) and dimensions in inches (up to 108 each), which are EasyPost's defaults.
- All EasyPost calls are made by the backend. A label is saved only after the purchase succeeds.
- Each user only sees their own labels. Another user's label returns 404, so its existence is not revealed.
- Label URL and metadata are stored in MySQL. Addresses and parcel are JSON snapshots, since a label is a historical record and I don't query by those fields.
- Printing opens the label in a clean window and calls the browser print dialog.
- Identical labels are allowed, since a user may legitimately ship several identical packages. The submit button is disabled while the request is in flight, and the purchase endpoint is throttled (10 requests per minute) to limit accidental double purchases.
- Registration is open and email verification is off, which is acceptable for a prototype.

### What I'd do next

This is a time-boxed prototype. In a production project I would map these concerns up front and design for them from the start, so the system is robust, scalable and easy to maintain:

- Idempotency key on the purchase, plus a "you just created an identical label" warning, to prevent accidental double purchases.
- Run the purchase as a queued job with retries and a label status (pending, purchased, failed), instead of calling EasyPost inside the request.
- Reconcile cases where the purchase succeeds but the database write fails. Today they are logged at critical level with the shipment data, so the label can be recovered manually.
- Let the user choose among rates, and verify addresses with EasyPost before creating the shipment.
- Download label files to private storage, since external URLs may expire.
- Typed address objects or columns if we need to filter or report by address.
- Error monitoring, CI, frontend tests, and email verification.

## Other relevant instructions

**Tests** (SQLite in memory, EasyPost fully faked): `php artisan test`

**Troubleshooting**
- Port 3307 already in use: change the port in `docker-compose.yml` and `DB_PORT` in `.env`.
- `Connection refused` on migrate: run `docker compose ps` and confirm MySQL is `healthy`.

**Where to look**
- `app/Services/EasyPostService.php`: the EasyPost integration.
- `app/Http/Controllers/LabelController.php`, `app/Http/Requests/StoreLabelRequest.php`, `app/Policies/LabelPolicy.php`
- `resources/js/Pages/Labels/`: the React screens.
- `tests/Feature/LabelTest.php`

Built with Cursor and Claude for speed; every change was reviewed.
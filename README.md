# TapRide Kenya

TapRide is a secure NFC-based public transport payment platform for Android passengers and conductors.

## Development state

- Laravel API and Sanctum authentication are implemented.
- Secure, short-lived, single-use NFC challenge sessions are implemented.
- Mock payment provider is enabled by default.
- Daraja sandbox/production provider integration is available behind feature configuration.
- Filament admin resources are scaffolded.
- Automated PHP tests cover token replay and the mock payment flow.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Run tests:

```bash
php artisan test --compact
```

Format PHP:

```bash
vendor/bin/pint
```

## API authentication

- `POST /api/register`
- `POST /api/login`
- `GET /api/user`
- `POST /api/logout`

Authenticated mobile requests use a Sanctum bearer token.

## NFC and payment flow

1. Passenger requests `POST /api/tap/issue`.
2. Laravel returns a random 64-character challenge token and expiry.
3. Passenger HCE device returns the challenge token through Android NFC.
4. Conductor reader calls `POST /api/tap/consume` with the token and trip ID.
5. Laravel atomically rejects expired or reused challenges.
6. Passenger calls `POST /api/payments` using the consumed challenge.
7. Laravel creates a pending payment and invokes the mock or Daraja provider.
8. Daraja callback updates the transaction only after amount and payment identifiers verify.

A payment is never marked successful by NFC or by a client response. Only an accepted, verified callback or subsequent reconciliation may set a payment to paid.

## Daraja configuration

Keep Daraja disabled until sandbox credentials are available:

```env
DARAJA_ENABLED=false
DARAJA_ENVIRONMENT=sandbox
DARAJA_CONSUMER_KEY=
DARAJA_CONSUMER_SECRET=
DARAJA_SHORT_CODE=
DARAJA_PASSKEY=
DARAJA_CALLBACK_URL=https://your-host.example/api/daraja/callback
```

Never commit credentials. A real M-Pesa STK Push must only be initiated after explicit approval for sandbox or production use.

## Filament administration

Visit `/admin`. Only users with `role=admin` can access the panel.

## Flutter Android work

The Flutter SDK is required to build the passenger and conductor applications. Both apps require real Android NFC hardware for validation. NFC emulators cannot prove HCE or reader-mode compatibility.

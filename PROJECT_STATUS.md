# Wayline travel booking backend

Reviewed 15 December 2026 against commit `8873140`.

## Current status

Wayline is a Laravel 13 backend with SQLite, a JSON API and a Blade admin panel. Local bookings simulate reservations. Provider searches do not issue tickets, PNRs or supplier reservations. No payment or refund processing is connected.

## Hotelbeds diagnosis

A signed GET to `https://api.test.hotelbeds.com/hotel-api/1.0/status` returned **HTTP 401** with **Request signature verification failed** on 15 December 2026 at 01:38:10 UTC. The service was reachable. No hotel inventory was requested.

| Check | Finding |
| --- | --- |
| Server time | Zero seconds difference from the response date |
| Settings | One definition each for `HOTELBEDS_API_KEY` and `HOTELBEDS_API_SECRET`. Both matched Laravel's runtime values. No hidden whitespace or cached configuration was found. |
| Signing | The command in `routes/console.php` sends the key and a hexadecimal SHA-256 signature calculated over the key, secret and current Unix time in seconds, in that order. This matches the [official authentication guide](https://developer.hotelbeds.com/documentation/getting-started/). |
| Remaining uncertainty | The server rejected this combination. A mismatched or outdated key and secret is a likely cause. The response cannot identify which value is wrong. |

### Restore authentication

1. Sign in to the [Hotelbeds developer dashboard](https://developer.hotelbeds.com/). Select the **Hotels TEST** application. Activities, Transfers and LIVE credentials are separate.
2. Verify both values against that same application. If they differ, update the pair together in the local `.env`. Use the original secret, not a generated signature. Keep `HOTELBEDS_BASE_URL=https://api.test.hotelbeds.com`. Never paste credentials into chat, Git or screenshots.
3. From the project root run the following commands.

```powershell
php artisan config:clear
php artisan hotelbeds:status
```

4. Expect HTTP 200 and the acceptance message. If the same 401 persists with a verified pair, ask Hotelbeds support to check the Hotels TEST application using the endpoint, UTC time and error text. Do not send the secret.

**Separate integration gap.** The Hotels page currently checks configuration. The status command tests authentication only. Even after a successful status check, hotel availability search, rate confirmation, booking and cancellation still need implementation.

## Completed work

| Area | Capabilities |
| --- | --- |
| Accounts | Registration, bearer login, profile and logout. Admin session login, role filtering, admin and traveller creation, session revocation and booking history. |
| Inventory | Filter trips by route, date, mode and seats. Admins can publish departures, update fares and availability, or remove unused trips. |
| Reservations | Create, list, inspect and cancel local bookings. Passenger names are encrypted. Cancellation restores seats before departure. |
| Admin interface | Animated Wayline login and dashboard, dark mode, expandable All Trips navigation, filters, pagination and booking details. |
| Analytics | Daily, weekly and monthly trends, transport split, top cities, interactive India map, search counts, customer rankings, repeat customers, activity, notifications and departure calendar. |
| Reports | Admin-only Excel and PDF downloads for the chosen period. Reserved and cancelled values are tracked separately. Profit is an estimate using entered costs. |
| Provider monitoring | Last observed HTTP response for up to 24 hours and RailCore quota snapshots when supplied. Opening Overview makes no provider calls. |

## API reference

Use the `/api/v1` prefix and request JSON. Account routes require a bearer token.

| Access | Routes |
| --- | --- |
| Public | `POST /register`, `POST /login`, `GET /locations`, `GET /trips?departure_date=YYYY-MM-DD`, `GET /trips/{id}` |
| Account | `GET /me`, `POST /logout`, `GET /bookings`, `POST /bookings`, `GET /bookings/{id}`, `DELETE /bookings/{id}` |
| FlightAPI | `POST /flights/offers` for one-way economy prices in INR |
| RailCore | `POST /trains/search` for train schedules by route and date. A provider NO_TRAINS_FOUND response produces an empty list. |
| Google Routes | `GET /transit/cities` and `POST /transit/search` for transit options |

Only local trip IDs can be used to create bookings. Search counts start from installation of the destination search migration. Admin searches are excluded.

## Run and verify

For the configured checkout run `php artisan serve` and open [Admin login](http://127.0.0.1:8000/admin/login). See [README.md](README.md) for fresh setup and API examples. Keep the existing APP_KEY to retain access to encrypted passenger data.

Run `php vendor/bin/phpunit --no-progress` to repeat the tests. The latest run passed 22 tests with 268 assertions. Provider tests use simulated responses. The live Hotelbeds check failed independently as described above. The latest dashboard layout has not been visually verified in a browser.

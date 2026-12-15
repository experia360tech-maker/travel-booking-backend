# Travel booking API

Laravel 13 and SQLite. Local booking simulation with optional FlightAPI price search. No payments, supplier reservations, PNRs or valid tickets. Use fictional names. Demo requests need no provider key or frontend.

## Fresh checkout

Use PHP 8.4 with PDO SQLite and Composer.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan test
php artisan serve
```

Keep the same APP_KEY after creating bookings. It encrypts passenger names. Run php artisan db:seed again to extend the sample schedule by up to 30 days from today without resetting seat counts.

## Try the account flow

Import [the Postman collection](postman/TravelBooking.postman_collection.json). Start php artisan serve on port 8000. Use the included demo credentials only on localhost. Register once per email, then start with Login on subsequent runs. The collection saves the token locally. Keep it private.

All paths below start with /api/v1. Send JSON and Accept application/json.

| Request | What happens |
| --- | --- |
| POST /register | Send name, email, password (8–72 characters) and matching password_confirmation. Laravel hashes the password. Duplicate emails return 422. |
| POST /login | Send email and password. Save the returned token. A new login replaces the previous token and expires after 24 hours. |
| GET /trips | Public search. Postman saves the first result of the most recent search for two travellers. |
| POST /bookings | Send trip_id and passengers (1–6 names). The server uses the signed-in account, checks availability and computes the fare. Each successful POST creates a new reservation. |
| GET /bookings | Lists your bookings, including cancellations, 20 per page. Use ?page=2 for the next page. |
| GET /bookings/{id} | Shows your booking and passengers. |
| DELETE /bookings/{id} | Cancels before departure and restores seats once. |
| POST /logout | Revokes the current token. Your bookings remain available after login. |

For bookings and logout send `Authorization: Bearer <token>`. Postman does this automatically. Invalid or expired credentials return 401, inaccessible bookings return 404 and unavailable seats or departed trips return 409. The previous guest tokens no longer work. Existing installations should run `php artisan migrate` and reimport the collection.

GET /api/v1/trips requires departure_date (YYYY-MM-DD in the origin city). Optional filters include mode (train, bus, flight), origin, destination and seats (1–6). Times ending in _utc use UTC. Fares are per passenger in INR paise. Each route runs both ways.

| Mode | Demo city pairs |
| --- | --- |
| train | Delhi–Jaipur, Mumbai–Pune |
| bus | Delhi–Jaipur, Bengaluru–Chennai |
| flight | Delhi–Mumbai, Delhi–Dubai, Mumbai–Singapore |

Before live sales, integrate authorized inventory and ticketing providers, fare revalidation, payment and refund handling, and safe retry handling for booking creation. AI integration is deferred.

## Optional FlightAPI search

[Register for trial credits](https://api.flightapi.io/register) and copy your dashboard key into FLIGHTAPI_KEY in the server .env. Keep it out of Postman and version control. Run `php artisan config:clear` and restart the server. Without a key this endpoint returns 503. Local demo routes remain available.

Import the updated collection and log in. Set the collection variable enableFlightAPI to the string true and send one request in the FlightAPI folder. DEL to BOM and DEL to DXB default to seven days ahead. Reset the variable to false before running the whole collection. The ordinary demo flight searches use local data.

POST /api/v1/flights/offers requires a user bearer token. Send a future date, uppercase IATA codes and 1–6 adults for one-way economy fares in INR.

```json
{"origin":"DEL","destination":"DXB","departure_date":"2027-01-10","adults":1}
```

Each [one-way provider request](https://www.flightapi.io/documentation/oneway-trip-api/) costs two credits. Check your dashboard for remaining trial credits. Successful searches are cached across accounts for ten minutes by route, date and adult count. The response contains searched_at and the lowest quoted amount per itinerary. Repeating a search after expiry uses credits again. There is no automatic purchase of credits in this project.

FlightAPI provides price comparisons only. These results cannot be sent to /bookings. The old Duffel offer recheck endpoint has been removed.

## Optional train and bus schedules in India

Google Routes provides [transit journeys](https://developers.google.com/maps/documentation/routes/transit-route) where available. These are routing suggestions for a departure time. They do not represent complete timetables, ticket inventory, live delays, confirmed fares or reservable seats. No IRCTC or bus ticketing credentials are used.

Enable Routes API in a Google Cloud project with billing, review [usage charges](https://developers.google.com/maps/documentation/routes/usage-and-billing) and configure quotas before use. Restrict a server key to Routes API and set GOOGLE_ROUTES_API_KEY in .env. Run `php artisan config:clear` and restart the server. Never put provider keys into Postman. Each schedule request can incur charges.

Reimport the collection, log in and use the Google Routes folder. Set enableTransit to true to run schedule requests and reset it after testing. Both endpoints require the user's bearer token.

- GET /api/v1/transit/cities lists the 20 supported lowercase Indian city names. This local list does not guarantee route coverage.
- POST /api/v1/transit/search accepts mode train or bus. Choose a future time within 100 days in Indian Standard Time. Example body follows.

```json
{"mode":"train","origin":"delhi","destination":"jaipur","departure_date":"2027-01-10","departure_time":"07:00"}
```

Journeys contain transit segments with provider timestamps and agency information. Walking is omitted from segments. Mixed transit modes and next-day departures are filtered out. An empty journeys array means no matching suggestion was returned. Missing credentials return 503. These endpoints never substitute demo results. Keep using /api/v1/trips for local booking tests.

## Wayline admin dashboard

For a new account, run `php artisan admin:access your-email@example.com --create` after migration and enter a private password twice. For existing accounts, run `php artisan migrate` and grant access to a registered account you control. Replace the example email with your own. Use a private password and avoid the shared Postman demo account.

```sh
php artisan admin:access your-email@example.com
```

Visit [the admin dashboard](http://127.0.0.1:8000/admin) and use that account's email and password. Laravel serves Blade templates and static assets directly. No frontend build is required. To remove access run `php artisan admin:access your-email@example.com --revoke`.

- Overview displays all-time booking totals, cancellations, reserved fare value and upcoming departures. Reserved value excludes cancelled bookings and does not represent payment receipts.
- Bookings includes passenger details and the cancellation timeline. Filter by travel mode, status, departure date at origin, customer, city or reference. All displayed timestamps use IST.
- Users links each registered account to its booking history.
- Trips lists upcoming local flights, trains and buses with remaining seats and fares. External provider search results are not persisted as reservations.

## Web app integration

Use JSON and the existing /api/v1 prefix. GET /locations returns routes (mode, origin, destination) with upcoming seats. GET /trips?departure_date=YYYY-MM-DD uses the origin's calendar date. GET /trips/{id} returns the upcoming trip, including remaining seats and fare_paise. Refresh this before checkout. POST /bookings performs the final availability check. Handle HTTP 409 by refreshing the trip. GET /me requires the bearer token and returns id, name and email.

The /admin panel uses session login. Manage upcoming trips, set available seats to zero to stop sales, or remove departures without booking history. Fare edits apply to new bookings. Booking details allow cancellation before departure. Revoking a traveller's API session permits a fresh login.

All reservations are local simulations. External search results cannot be used as trip IDs. Connect supplier availability, pricing, ticketing, cancellation and refund services before accepting live payments.

## Dashboard analytics

After pulling updates run composer install and php artisan migrate. The dashboard uses local reservations and groups them by creation time in India. Daily, weekly (Monday start) and monthly reports include the current partial period. The PDF and Excel buttons export the selected trend. The cost input stays in the browser and estimates profit using reserved value. Actual revenue, supplier expenses and refunds require a payment ledger.

Search tracking starts when the destination_searches migration is installed. Successful API searches with a destination increment an aggregate counter. City names and provider codes stay separate. Admin lookups are excluded. Provider health reflects the latest observed HTTP response for up to 24 hours. RailCore quota snapshots appear when returned in the response headers. Opening Overview never polls the providers.

The offline map uses the Natural Earth 1:110m country outline (https://www.naturalearthdata.com/) with approximate city locations. Select a marker or use the complete destination list to open matching reservations. Dark mode is local to the browser.

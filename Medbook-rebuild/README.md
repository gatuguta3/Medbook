# Service queue

Laravel REST API (`backend/`), React frontend (`frontend/`), MySQL.

## Who is served next
Only Waiting customers are ranked. Each gets an *effective* priority from their original priority and minutes since arrival: a Normal customer becomes Priority at 60 minutes and Emergency at 90; a Priority customer becomes Emergency at 45. Highest effective priority goes first, then earliest arrival, then the record created first. The result is calculated on every request and never stored.

## Run it
Needs PHP 8.3+, Composer, Node 22+ and MySQL.

```bash
mysql -u root -p -e "CREATE DATABASE service_queue"
cd backend
composer install
cp .env.example .env        # set DB_USERNAME and DB_PASSWORD
php artisan key:generate
php artisan migrate --seed  # --seed loads the assessment scenario
php artisan serve

cd ../frontend              # second terminal
npm install
npm run dev                 # http://localhost:5173
```
To see the scenario, set "Calculate queue as at" to 9 Sep 2026, 11:15 (East Africa Time).
Expected: Peter, Susan, Mary, John, Daniel.

## API
- `GET /api/queue?at=<ISO time>` (`at` optional)
- `POST /api/customers` with `name`, `service`, `priority`, optional `arrived_at`
- `PATCH /api/customers/{id}/status` with `status`: `waiting`, `being_served`, `completed`, `cancelled`

## Main decisions
- `QueueCalculator` takes the time as an argument and touches no database, so boundaries are testable.
- Effective priority is never saved, so escalation cannot stack and the original priority never changes.
- All status changes go through `QueueService`, which checks the transition table.
- A unique `serving_slot` column lets the database reject a second Being Served customer, including from simultaneous requests.
- Times are stored in UTC and shown in the browser's time zone.

## Edge cases
Exactly 59/60, 89/90 and 44/45 minutes; identical arrival times; returning to the queue keeps the original clock; future arrival times are rejected; two requests to serve at once.

## Testing
`cd backend && php artisan test` (uses in-memory SQLite). Covers the scenario, thresholds, tie-break, transitions, the one-served rule and validation.

## Limitations
- No authentication (not required).
- "As at" changes the calculation time only; it does not rebuild past statuses.
- The API allows any Waiting customer to be served; the page offers only the next one.
- No pagination and no frontend tests.

## For production
The unique column already protects the one-served rule. I would add authentication, an audit log of status changes, a test that fires concurrent requests at MySQL, and one serving slot per desk if the centre had several.

## Mobile experience
I have built mobile apps with Flutter: [Exen mobile app](https://github.com/gatuguta3/Exen-Limited-Mobile-Application), [group reservations](https://github.com/gatuguta3/Group-reservations). I would extend that using the official documentation and small practice apps.

## AI assistants used
- DeepSeek: troubleshooting and development of the first version.
- Claude: reviewed the first version and wrote this rebuild (backend, frontend, tests, README).

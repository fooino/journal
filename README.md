<img src="public/logo/taursa-lockup.png" alt="Taursa — Taurus + Ursa" width="380">

# Taursa

**If you fail to plan, you plan to fail.**

A private, local-first trading workspace for one person, on one machine. The name joins **Taurus** (the bull) and **Ursa** (the bear): both sides of the market, one disciplined process.

Most trading logs stop at “what did the trade make?”. Taursa records the full decision:

> **initial plan → every management change → final result → analysis of the person behind the numbers.**

It is built to answer questions like:

- Do I lose because my setup is bad, or because I move my stop?
- Does going risk-free improve my results, or cut my best trades short?
- Which symbols, tags, days and sessions actually pay me?
- Am I taking the trades I planned, or just pressing buttons?

The project runs on localhost and is not a SaaS. There is no registration, no password reset, no broker cloud connection, and no subscription.

> **Vibe-coded by AI agents**, directed, reviewed and owned by Sajad Sholi.

Current version: **0.3.0** (pre-1.0, actively evolving).

---

## What is inside

- Single-user login only.
- Accounts: firm, type, reference balance, derived current balance.
- Symbols: type, base/quote, contract size, point size and optional logo.
- Trade log:
  - direction, order type and lifecycle state (`planned`, `open`, `closed`, `cancelled`, `not filled`);
  - entry time/price, initial stop, initial target, lot size;
  - risk amount and risk % calculated from the **reference balance**, contract size and stop distance;
  - commission, swap, MAE and MFE;
  - notes and dynamic tags created on Enter.
- Position management timeline:
  - partial exits and full closes;
  - stop-loss moves, take-profit moves, risk-free moment;
  - full history of initial versus final state.
- Multiple screenshots per position.
- Daily notes and calendar heatmap:
  - month view with daily P&L, position count and note dots;
  - pre-session, post-session and market notes per day.
- Emotions:
  - multi-select before entry and after close;
  - performance by emotion and phase.
- Analytics, organized into tabs:
  - equity curve, drawdown, R distribution, win rate, profit factor, expectancy, streaks, hold time;
  - current period vs rolling 30/90-day baseline, with low-sample warnings;
  - performance by symbol, tag, emotion, risk band, direction, order type, weekday, close hour;
  - management comparison: moved stop vs. untouched, risk-free vs. not, partials vs. no partials;
  - MFE/MAE exit-efficiency scatter;
  - profit concentration / largest-winner dependency;
  - standard deviation, Sortino, Sharpe, Updraw/Drawdown, R:R quality and a Monte Carlo simulator.
- News timeline:
  - high-impact economic events, positions and session bands on one Chart.js timeline;
  - abstract calendar provider with Forex Factory (free, current week) and Finnhub drivers.
- MT5 **HTML** statement import:
  - Positions become closed trades with one full exit;
  - Orders provide the original stop/target and optional canceled/unfilled entries;
  - preview before writing, duplicate detection by MT5 ticket, statement timezone selection;
  - no CSV, Excel or broker sync.
- Browser-timezone display:
  - the browser sends `X-Timezone` on every Livewire request;
  - timestamps are stored in UTC and rendered in the browser timezone;
  - clicking a timestamp opens UTC, local Gregorian and Jalali values.
- Strict engineering:
  - PHP 8.5, `declare(strict_types=1)`, named arguments;
  - Laravel Pint, PHPStan level 8 (Larastan), Pest;
  - `DECIMAL(40,10)` money/price/quantity and `DECIMAL(10,5)` percentages;
  - all calculations through `fooino/core` bcmath, never floats.

---

## Stack

| Layer | Choice |
|---|---|
| Runtime | PHP 8.5 |
| Backend | Laravel 13 |
| Frontend | Livewire 4, Alpine.js, Tailwind CSS 4, Chart.js |
| Database | MySQL 9.7 (`DECIMAL(40,10)` / `DECIMAL(10,5)`) |
| Cache / queue | Redis (configured; Taursa remains usable without a worker) |
| Auth | Laravel Fortify, login only |
| Design | Dark-only, neon orange `#FF6B00`, sharp buttons, iOS-inspired grouped surfaces |
| Domain support | [`fooino/core`](https://packagist.org/packages/fooino/core) for math and date conversion |

---

## Local setup

Prerequisites: PHP 8.5 with `bcmath`, `intl`, `pdo_mysql`, `dom`, `mbstring`, `zip`, `gd`; Composer 2; Node 22+; MySQL 9; Redis (or set `CACHE_STORE=database` and `QUEUE_CONNECTION=database`).

```bash
cp .env.example .env
# set DB_* to your local MySQL credentials and create the database:
mysql -uroot -p -e "CREATE DATABASE journal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

composer install
./bin/taursa key:generate
./bin/taursa migrate --seed
./bin/taursa storage:link
npm install
npm run build
```

Then start the app:

```bash
./bin/taursa serve
# http://localhost:8000
```

`bin/taursa` exports the project `.env` before running Artisan. Use it if your shell has globally exported `APP_ENV`/`DB_*` values, which take precedence over `.env` in Laravel.

The seed creates one login and a starter symbol library. The credentials live in [`database/seeders/UserSeeder.php`](database/seeders/UserSeeder.php). There is intentionally no registration or password-reset flow.

### Useful commands

```bash
./vendor/bin/pest --parallel --tia  # fast Pest run (uses journal_testing)
composer lint                      # Pint
composer types:check               # PHPStan level 8
composer test                      # lint check + PHPStan + Pest
npm run build                      # production frontend assets
./bin/taursa news:sync --force    # refresh high-impact economic events
./bin/taursa schedule:work        # optional: run the 30-minute news scheduler
./bin/taursa migrate              # apply additive migrations
```

Tests use a separate `journal_testing` MySQL database. They never touch the `journal` MySQL database (legacy storage name retained).

---

## Importing a MetaTrader 5 statement

1. In MT5: **History** → right-click → **Report** → **HTML**.
2. In Taursa: **Import statement**.
3. Upload the `.html`, choose the destination account, and select the **statement timezone** (MT5 timestamps are broker server time, not necessarily UTC).
4. Review the preview: positions, orders, duplicates, unresolved symbols and the converted UTC range.
5. Import. Re-importing the same file skips existing tickets.

The importer reads the **Positions** table for closed results and the **Orders** table for original stops/targets and canceled/unfilled orders. See [`docs/MT5_IMPORT.md`](docs/MT5_IMPORT.md) for the exact mapping and current limitations.

---

## Economic calendar

The timeline uses a provider contract with two drivers:

- **forexfactory** — free current-week JSON feed, the default. It is enough for ongoing logging but does not backfill old weeks.
- **finnhub** — kept as a driver, but the economic-calendar endpoint requires a paid Finnhub plan; the current key receives HTTP 403.

Switch the driver in `.env` with `ECONOMIC_CALENDAR_DRIVER`. The timeline refreshes at most once per 30 minutes; `./bin/taursa schedule:work` runs the scheduled refresh, and opening the timeline also refreshes a stale cache. Events are stored in UTC; sessions and timestamps are rendered in your timezone. See [`docs/NEWS_TIMELINE.md`](docs/NEWS_TIMELINE.md).

## Rename note

The product, package, commands and user-facing copy are now **Taursa**. The MySQL database, test database, `daily_journals` table and `journal_date` column keep their original names so the existing data and migrations remain intact. `DailyJournal` is a legacy internal model name; you will never see it in the UI.

## Data and precision rules

- Money, prices, lots, PnL and R multiples: `DECIMAL(40,10)`.
- Percentages such as risk %: `DECIMAL(10,5)`.
- Arithmetic uses bcmath through `Fooino\Core\Facades\Math`; values are wrapped in an immutable `Decimal` value object. Floats only appear when handing numbers to Chart.js for drawing.
- All timestamps are stored as UTC `datetime`.
- The user timezone is **not persisted**. The browser sends `X-Timezone`; `TimezoneContext` resolves it per request, with a cookie/config fallback for the first page load.
- Initial plan values are preserved separately from current values. Partial exits are first-class rows. Cached result fields are recomputed centrally by `RecalculateTradeResultAction`.

---

## Architecture at a glance

```
app/
├── Actions/            write use cases (create, update, exit, move stop, import…)
├── Domain/             pure typed domain: Decimal, DTOs, calculators, contracts
├── Enums/              backed enums for every finite state
├── Livewire/           presentation + orchestration only
├── Models/             Eloquent persistence + typed casts
├── Queries/            read models for lists and analytics
├── Services/           analytics, chart data, MT5 parsing/import, timeline
├── Support/            timezone context, presentation helpers
└── View/               typed view components
```

The domain never depends on Livewire, HTTP or Blade. Livewire components validate input, call an action/query, and render a DTO or model. The interfaces that matter (`RiskCalculator`, `PnlCalculator`, `StatementParser`) are bound in `DomainServiceProvider`.

More detail: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) · [`docs/DATA_MODEL.md`](docs/DATA_MODEL.md) · [`docs/METRICS.md`](docs/METRICS.md) · [`docs/NEWS_TIMELINE.md`](docs/NEWS_TIMELINE.md).

---

## Versioning and data safety

The project is on **0.x** until the data model and workflow are frozen. A **1.0.0** release is a deliberate milestone; after that, changes must not destroy existing trade data. See [`docs/VERSIONING.md`](docs/VERSIONING.md).

Rules already in force:

- destructive Artisan commands (`migrate:fresh`, `db:wipe`) are blocked when the default connection points at the `journal` MySQL database (legacy storage name retained);
- never run `migrate:fresh` against the `journal` MySQL database (legacy storage name retained) after entering real data;
- prefer additive migrations; discuss breaking schema changes before 1.0;
- trades are soft-deleted;
- accounts and symbols with history are archived/deactivated, not deleted;
- tests use `journal_testing`;
- back up before schema work:

```bash
mkdir -p storage/backups
mysqldump -uroot -p journal > "storage/backups/taursa-$(date +%F-%H%M).sql"
```

---

## Roadmap

- **0.3.0 — Taursa rename, logo/favicon, slogan, calendar-aware package and remote URL; internal MySQL identifiers retained for data continuity. Daily notes + calendar, emotions, baseline comparison, risk bands, exit efficiency, concentration, advanced metrics/Monte Carlo, news timeline.**
- 0.3.0 — optional live MT5 bridge only if it becomes worth the complexity; editing individual exits; backup command.
- 1.0.0 — frozen data model, data-preserving upgrade path, daily-driver stability.

CSV/Excel import and the EA bridge are intentionally out of scope for now.

---

## Credits

- Product direction, requirements and review: **Sajad Sholi**.
- Code: vibe-coded by AI agents under the DeepSeek Harness, with strict architecture and tests.
- Math and date primitives: [`fooino/core`](https://packagist.org/packages/fooino/core) by Sajad Sholi.
- Design inspiration: the simplicity of iOS grouped lists, the density of a trading terminal, and the focus of a private notebook.

This is a personal tool. It is not financial advice and not a broker.

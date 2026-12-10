# Architecture

## Dependency direction

```
Livewire / Blade
      │  validates, orchestrates, renders
      ▼
Actions + Queries + Services
      │  use cases, read models, analytics
      ▼
Domain (Decimal, DTOs, calculators, contracts)
      │  pure PHP, no framework dependency beyond the math/date facade
      ▼
Eloquent models + MySQL
```

Nothing in `app/Domain` imports Livewire, HTTP, Blade or Eloquent. Presentation components never calculate PnL, risk or R multiples; they call the domain services or actions.

## Layers

### `app/Domain`

- `ValueObjects/Decimal` — immutable bcmath-backed decimal. All arithmetic goes through `Fooino\Core\Facades\Math`. Rounding is explicit; storage scales are explicit.
- `Data/` — readonly DTOs (`TradeData`, `TradeExitInput`, `RiskInput`, `PnlInput`, report rows, chart/import data).
- `Services/` — pure calculators and orchestrators:
  - `DefaultRiskCalculator`
  - `DefaultPnlCalculator`
  - `TradeResultCalculator`
  - `ExcursionCalculator`
  - `PlannedRewardRiskCalculator`
  - `TradePlanValidator`
  - `TradePlanningService`
- `Contracts/` — `RiskCalculator`, `PnlCalculator`, `StatementParser`.
- `Exceptions/` — domain errors with field context where relevant.

### `app/Actions`

Single-purpose transactional write use cases:

- `CreateTradeAction`
- `UpdateTradeAction`
- `RecordTradeExitAction`
- `MoveStopLossAction`
- `MoveTakeProfitAction`
- `RecalculateTradeResultAction`
- `DeleteTradeAction`
- `StoreTradeAttachmentsAction`, `DeleteTradeAttachmentAction`
- `SyncEconomicEventsAction` — idempotent high-impact calendar sync.

Actions accept typed DTOs, enforce domain invariants and return models or DTOs. They never read HTTP input.

### `app/Queries`

Read models:

- `TradeIndexQuery` — filtered paginated list.
- `ClosedTradeReportQuery` — flat rows and account context for analytics.

### `app/Services`

Application services around the domain:

- `AnalyticsService` — summary, equity/drawdown, R distribution, breakdowns, management comparisons.
- `ChartData` — Chart.js configuration; the only place Decimal is converted to float for display.
- `TradeTimeline` — chronological trade story.
- `AdvancedMetricsCalculator` — standard deviation, Sortino, Sharpe, Updraw/Drawdown, R:R quality.
- `MonteCarloSimulator` — resampled R-multiple paths.
- `ForexSessionResolver` — session bands in UTC.
- `Imports/Mt5` — HTML parser and importer.
- `News` — abstract `EconomicCalendarProvider` with Forex Factory (default free driver) and Finnhub adapters, plus the calendar manager.

### `app/Livewire`

Class-based Livewire components with typed properties; full-page components for routes. They orchestrate validation, call actions/queries, and pass DTOs/data to Blade. No business rules live here beyond input adaptation.

### `app/Models`

Eloquent models hold casts, relationships and tiny presentation accessors (for example `opened_at_tz`). Business logic stays out.

## Precision

- `Decimal` is built once and never mixed with floats in the accounting path.
- BC scale inside `fooino/core` is 12; storage is 10 decimals for money/price/quantity and 5 for percentages.
- A custom `AsDecimal` cast hydrates `Decimal` from MySQL and stores fixed-scale strings.
- Percentages are calculated as `risk_amount / account_balance * 100` and persisted with 5 decimals.
- `Decimal::toFloat()` is documented as chart/display-only.

## Time

- App timezone: **UTC**; MySQL connection timezone: `+00:00`.
- All `datetime` columns are UTC.
- `ResolveTimezone` middleware reads `X-Timezone`, then the `journal_timezone` cookie, then `app.display_timezone`.
- `TimezoneContext` is request-scoped and never persisted for the user.
- `LocalDateTime` converts local form input to UTC and back.
- Models expose:
  - `opened_at_local` — local Gregorian;
  - `opened_at_tz` — calendar-aware via `Fooino\Core\Facades\Date` (Jalali for Asia/Tehran);
  - `opened_at_iso` — UTC ISO for browser formatting.
- The browser adds `X-Timezone` to every Livewire request in `resources/js/app.js`; an inline head script seeds the cookie for initial server renders.

## Trade result ownership

The truth of a closed trade is the set of `trade_exits` plus the initial plan and costs. Cached fields on `trades` (`gross_pnl`, `net_pnl`, `r_multiple`, `average_exit_price`, `exited_lots`, `closed_at`) are derived and recomputed by `RecalculateTradeResultAction` whenever exits or plan values change. The UI never writes those fields directly.

## Testing

- Pest, MySQL `journal_testing`, `RefreshDatabase`.
- Domain/unit tests cover decimal behavior, risk, PnL, R, excursions, timezone conversion.
- Feature tests cover auth, library CRUD, trade lifecycle, analytics, MT5 parsing/import and screenshots.
- `tests/TestCase` forces a deterministic testing environment so host shell variables cannot redirect the test suite to the real database.
- Gates: `pint --test`, `phpstan analyse` (level 8), `pest`.

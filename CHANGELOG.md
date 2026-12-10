# Changelog

All notable changes to Taursa are recorded here. The project follows semantic versioning, with the 1.0 release reserved for the stable data model.

## [0.3.0] - 2026-12-10

### Changed

- Renamed the project, package and product surface from Journal to **Taursa** (Taurus + Ursa).
- New logo lockup, square mark, favicon set and social preview.
- Adopted the slogan **“If you fail to plan, you plan to fail.”**
- Renamed the local wrapper to `bin/taursa`, the timezone cookie to `taursa_timezone`, and frontend globals/animations to the Taursa namespace.
- Updated the Composer package to `fooino/taursa` and the GitHub remote to `fooino/taursa`.
- Kept the MySQL database name, `journal_testing`, `daily_journals` and `journal_date` as storage identifiers for data continuity.

## [0.2.1] - 2026-12-10

### Fixed

- Calendar day cells now show daily R totals in addition to net P&L and position counts.
- Refreshing the news calendar from the timeline now redraws the chart immediately.

## [0.2.0] - 2026-12-10

### Added

- Daily notes with pre-session, post-session and market notes.
- Calendar heatmap with daily P&L, position count, green/red days, best/worst day and note indicators.
- Before/after emotion system with a seeded vocabulary and multi-select chips.
- Analytics redesign with Overview, Performance, Behavior, Timing and Advanced tabs.
- Current-period versus 30/90-day baseline comparison, with low-sample warnings.
- Fixed risk bands around the 0.25% / 0.50% / 0.75% tiers.
- Exit-efficiency scatter (MFE versus realized R) and summary.
- Profit-concentration analysis: net without top 1/3/5 winners, largest-winner share, trades needed for 50%/80% of profit, Pareto chart.
- Advanced metrics: standard deviation, Sortino, Sharpe, Updraw/Drawdown, planned R:R quality buckets and Monte Carlo simulation.
- High-impact economic-event timeline with session bands, position intervals, event markers and an event list.
- Abstract economic-calendar provider with Forex Factory (free, current week) and Finnhub drivers. The provided Finnhub key does not include economic-calendar access (HTTP 403); Forex Factory is the default.
- `news:sync` command and a 30-minute scheduler entry.

### Notes

- The free Forex Factory feed covers the current week only; historical event backfill is not included.
- Session/timeframe fields are deferred to the future position-score system; the timeline derives sessions from timestamps.

## [0.1.0] - 2026-12-10

### Added

- Single-user, login-only authentication with seeded local credentials.
- Dark neon-orange, iOS-inspired custom UI kit with sharp buttons and responsive navigation.
- Accounts and symbols library with decimal-precise balances and contract specifications.
- Trade log with initial plan, current state, partial exits, stop/target moves, risk-free tracking, notes, tags and screenshots.
- Decimal value object and typed calculators for risk, PnL, R multiples and excursions using `fooino/core` bcmath.
- All timestamps stored in UTC; browser timezone via `X-Timezone` with UTC/local/Jalali timestamp popovers.
- Dashboard and analytics: equity/drawdown, R distribution, win rate, profit factor, expectancy, sample size, breakdowns and management analysis.
- MT5 HTML statement importer (Positions + Orders), preview, statement timezone, canceled orders and idempotent re-imports.
- Pest test suite against MySQL `journal_testing`, PHPStan level 8 and Pint with strict types.
- Architecture, data model, metrics, import and versioning documentation.
- GitHub Actions CI with PHP 8.5, MySQL 9 and Redis.

### Notes

- The 0.x series may still evolve. Never `migrate:fresh` after entering real data.
- CSV/Excel import and the live MT5/EA bridge are intentionally not included.

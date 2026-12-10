# Changelog

All notable changes to this journal are recorded here. The project follows semantic versioning, with the 1.0 release reserved for the stable data model.

## [0.1.0] - 2026-12-10

### Added

- Single-user, login-only authentication with seeded local credentials.
- Dark neon-orange, iOS-inspired custom UI kit with sharp buttons and responsive navigation.
- Accounts and symbols library with decimal-precise balances and contract specifications.
- Trade journal with initial plan, current state, partial exits, stop/target moves, risk-free tracking, notes, tags and screenshots.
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

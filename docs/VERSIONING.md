# Versioning and data safety

## Semver

- **0.x** — active development. The data model and UX may change. Changes must still be data-preserving whenever possible.
- **1.0.0** — the deliberately frozen, stable daily-driver release. After 1.0, existing trade data must not be lost or silently altered by an upgrade.

The current version is displayed in the sidebar and comes from `APP_VERSION` (`config('app.version')`). The current release is **0.3.0** (the Taursa rebrand).

## Non-negotiables

1. **Never run `migrate:fresh` against the production `journal` MySQL database** after entering real trades.
2. Prefer additive migrations. If a 0.x change requires a destructive migration, stop and discuss the migration path before running it.
3. Trades are soft-deleted. Accounts and symbols are archived/deactivated instead of removed when they have history.
4. Tests use `journal_testing`, never `journal`.
5. Back up before schema work:

```bash
mkdir -p storage/backups
mysqldump -uroot -p --single-transaction journal > "storage/backups/taursa-$(date +%F-%H%M).sql"
```

6. The statement file and its screenshot are local data and are ignored by git.

## Upgrade procedure for 0.x

```bash
git pull
composer install
npm ci
npm run build
./bin/taursa migrate
./bin/taursa optimize:clear
```

`migrate` only applies new migrations. Do not use `--fresh`.

## Release checklist

- `composer test` (Pint, PHPStan, Pest) passes.
- `npm run build` passes.
- changelog updated.
- A backup exists if the schema changed.
- Tag the release (`v0.1.0`, …) and push the tag.
- From 1.0, write an explicit migration note for every release.

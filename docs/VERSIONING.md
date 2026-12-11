# Versioning and data safety

## Semver

- **0.x** — active development. The data model and UX may change. Changes must still be data-preserving whenever possible.
- **1.0.0** — the deliberately frozen, stable daily-driver release. After 1.0, existing trade data must not be lost or silently altered by an upgrade.

The current version is displayed in the sidebar and comes from `APP_VERSION` (`config('app.version')`). The current release is **0.3.0** (the Taursa rebrand).

## Non-negotiables

1. **Before v1.0.0**, edit the create migrations and use `migrate:fresh --seed` freely. After v1.0.0, never run `migrate:fresh` against real data.
2. Prefer additive migrations. If a 0.x change requires a destructive migration, stop and discuss the migration path before running it.
3. Accounts, trades, symbols and tags are soft-deleted. Restore them from Trash; hard deletion is not exposed before 1.0.
4. Tests use `taursa_testing`, never `taursa`.
5. Back up before schema work:

```bash
mkdir -p storage/backups
mysqldump -uroot -p --single-transaction taursa > "storage/backups/taursa-$(date +%F-%H%M).sql"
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

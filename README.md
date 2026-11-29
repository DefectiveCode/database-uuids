<p align="center">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://defectivecode.com/logos/logo-animated-dark.png">
      <img width="450" alt="Defective Code Logo" src="https://defectivecode.com/logos/logo-animated-light.png">
    </picture>
</p>

# Database UUIDs

Database-generated UUIDs for PHP applications. The migration APIs use database defaults so that inserts work even when the writer is outside the application.

## Migration integration

- **Laravel 13:** Package discovery registers `primaryUuid(string $column = 'id', int $version = 7)` and `generatedUuid(string $column, int $version = 7)`. Both resolve the default on the Blueprint's own connection and reuse its native `uuid()` type. Continue using `foreignUuid()->constrained()`, `foreignIdFor()` with a string-key model, `uuidMorphs()`, and `nullableUuidMorphs()` for relationships.
- **Doctrine DBAL 4.4 or later:** `DoctrineUuidSchema` exposes `primaryUuid()` and `generatedUuid()` on a DBAL `Table`. Use `foreignUuid()` for a GUID column and its foreign key, or `uuid()` for a plain GUID column in a join table or other reference. These helpers use DBAL's GUID mapping.

The foundation ships no built-in generators. A request for an unregistered driver and UUID version fails before building the column. Registered expressions are trusted SQL supplied by package code.

## Installing and upgrading routines

Use an application migration to install supporting SQL before creating columns that reference it. Pin the migration to a specific script revision and add a new revision when its implementation changes. Keep shipped revisions unchanged so replaying a migration still installs the same SQL. `SqlScript` passes each statement or batch intact; omit CLI delimiters such as `GO`.

For an initial migration, run `$revision1->install($execute)` in `up()` and `$revision1->uninstall($execute)` in `down()`. In Laravel, `$execute` is `$connection->statement(...)`; in Doctrine Migrations it is `$this->addSql(...)`. Use the same connection as the dependent schema.

For a later migration, use `$upgrade = $revision2->replacing($revision1)`. Installing the upgrade runs revision 2's install SQL. Rolling it back reinstalls revision 1 instead of dropping the routine. Each revision's install SQL must be safe to run on an existing installation. The framework still handles migration history and transactions.

- **PostgreSQL:** Install a schema-qualified function and keep its signature stable. `CREATE OR REPLACE FUNCTION` can switch the implementation to a future native generator without changing table defaults or existing IDs.
- **SQL Server:** For routines the engine permits in defaults, use `CREATE OR ALTER FUNCTION` as its own batch. Keep the signature stable and verify replacement with the dependent defaults still present.
- **MySQL:** Column defaults cannot call stored functions. When a default uses inline SQL, share its source in the package; changing an existing default requires a column migration. A stored function used explicitly is a separate database object.
- **SQLite:** Built-in expressions can be used inline in column defaults, but SQLite has no server routine catalog. Changing an inline default requires a table rebuild. Extension functions must be available on the connections that use them.

Only uninstall the original routine after rolling back migrations that depend on it. Keep uninstall non-cascading so a dependency fails visibly rather than silently removing a default.

## Development

Use PHP 8.5 or newer, Composer 2, and Bun 1.4.5. Install development dependencies with the discovery hook enabled:

```sh
composer install
test -f bun.lock
bun install --frozen-lockfile
```

Run the foundation checks:

```sh
composer validate --strict
composer test -- --order-by random
composer analyse -- --no-progress
composer lint -- --test
bun --bun run format:check
bun --bun run package:check
```

Replay random test order with the reported seed by adding `--random-order-seed <seed>`. CI checks both lowest and stable Composer dependency resolutions on PHP 8.5, with randomized test order.

Use `composer lint` and `bun --bun run format` to apply formatting. Bun is pinned in `package.json`, and formatter scripts force the Bun runtime. `composer.lock` remains ignored for independent library dependency resolution.

Write any JavaScript in the package as TypeScript. The root `tsconfig.json` is strict and type-check only; run `bun --bun run typecheck` and add it to CI once the package has its first `.ts` file.

# Support Guidelines

Thanks for choosing our open source package! Please take a moment to check out these support guidelines. They'll help
you get the most out of our project.

## Community Driven Support

Our open-source project is fueled by our awesome community. If you have questions or need assistance, StackOverflow and
other online resources are your best bets.

## Bugs, and Feature Prioritization

The reality of managing an open-source project means we can't address every reported bug or feature request immediately.
We prioritize issues in the following order:

### 1. Bugs Affecting Our Paid Products

Bugs that impact our paid products will always be our top priority. In some cases, we may only address bugs that affect
us directly.

### 2. Community Pull Requests

If you've identified a bug and have a solution, please submit a pull request. After issues affecting our products, we
give the next highest priority to these community-driven fixes. Once reviewed and approved, we'll merge your solution
and credit your contribution.

### 3. Financial Support

For issues outside the mentioned categories, you can opt to fund their resolution. Each open issue is linked to an order
form where you can contribute financially. We prioritize these issues based on the funding amount provided.

### Community Contributions

Open source thrives when its community is active. Even if you're not fixing bugs, consider contributing through code
improvements, documentation updates, tutorials, or by assisting others in community channels. We highly encourage
everyone, as a community, to help support open-source work.

_To reiterate, DefectiveCode will prioritize bugs based on how they impact our paid products, community pull requests,
and the financial support received for issues._

# License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

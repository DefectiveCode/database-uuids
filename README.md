<p align="center">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://defectivecode.com/logos/logo-animated-dark.png">
      <img width="450" alt="Defective Code Logo" src="https://defectivecode.com/logos/logo-animated-light.png">
    </picture>
</p>

[English](https://www.defectivecode.com/packages/database-uuids/en) |
[العربية](https://www.defectivecode.com/packages/database-uuids/ar) |
[বাংলা](https://www.defectivecode.com/packages/database-uuids/bn) |
[Bosanski](https://www.defectivecode.com/packages/database-uuids/bs) |
[Deutsch](https://www.defectivecode.com/packages/database-uuids/de) |
[Español](https://www.defectivecode.com/packages/database-uuids/es) |
[Français](https://www.defectivecode.com/packages/database-uuids/fr) |
[हिन्दी](https://www.defectivecode.com/packages/database-uuids/hi) |
[Italiano](https://www.defectivecode.com/packages/database-uuids/it) |
[日本語](https://www.defectivecode.com/packages/database-uuids/ja) |
[한국어](https://www.defectivecode.com/packages/database-uuids/ko) |
[मराठी](https://www.defectivecode.com/packages/database-uuids/mr) |
[Português](https://www.defectivecode.com/packages/database-uuids/pt) |
[Русский](https://www.defectivecode.com/packages/database-uuids/ru) |
[Kiswahili](https://www.defectivecode.com/packages/database-uuids/sw) |
[தமிழ்](https://www.defectivecode.com/packages/database-uuids/ta) |
[తెలుగు](https://www.defectivecode.com/packages/database-uuids/te) |
[Türkçe](https://www.defectivecode.com/packages/database-uuids/tr) |
[اردو](https://www.defectivecode.com/packages/database-uuids/ur) |
[Tiếng Việt](https://www.defectivecode.com/packages/database-uuids/vi) |
[中文](https://www.defectivecode.com/packages/database-uuids/zh)

# Introduction

**Database UUIDs** lets you use a UUID primary key the way you use an auto-incrementing integer: insert a row without
an `id`, and the database assigns one. Define the key once in a Laravel or Doctrine migration. Inserts from Laravel's
query builder, Doctrine DBAL, import scripts, and SQL clients can share the same default by omitting `id`.

## Key Features

- Generate a UUIDv7 primary key, or choose UUIDv1 or UUIDv4 for a primary key or another column.
- Link related records using UUID foreign keys.
- Give an imported record the same UUIDv5 each time you receive it, using values such as its source and external ID.

## Example

Define `customers.id` with `primaryUuid()` in a Laravel or Doctrine migration. Then insert a customer without supplying
an ID:

```sql
INSERT INTO customers (name) VALUES ('Jane Smith');
```

The database assigns a UUIDv7 regardless of which client runs the insert.

# Documentation

You may read the [documentation on our website](https://www.defectivecode.com/packages/database-uuids/en).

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
everyone, as a community, to help support open-source work. See the [contributing guide](CONTRIBUTING.md) for
development setup and checks.

_To reiterate, DefectiveCode will prioritize bugs based on how they impact our paid products, community pull requests,
and the financial support received for issues._

# License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

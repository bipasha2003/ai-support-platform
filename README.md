# AI Support Platform

[![checks](https://github.com/bipasha2003/ai-support-platform/actions/workflows/tests.yml/badge.svg)](https://github.com/bipasha2003/ai-support-platform/actions/workflows/tests.yml)

A multi-tenant customer support platform built with Laravel 13. AI drafts replies from each company's own help articles, and a support agent reviews every draft before it is sent.

> **Status:** in development. Companies, staff roles, the customer portal and tickets with live updates work today. Help articles and AI drafts are next. See the [version 1 plan](docs/PLAN.md).

## How it will work

1. A company signs up, invites its support agents and writes help articles.
2. A customer opens a ticket.
3. The platform finds the relevant articles and drafts a reply that lists its sources.
4. An agent edits, approves or rejects the draft.
5. The customer sees the approved reply live, without refreshing the page.

Each company can only reach its own data.

## Run it locally

You need Docker with Docker Compose. PHP and Node are not required.

```shell
git clone https://github.com/bipasha2003/ai-support-platform.git
cd ai-support-platform
docker compose up -d
```

The first start downloads images and packages, so it takes a few minutes. Then add two demo companies with tickets:

```shell
docker compose exec app php artisan db:seed
```

Log in as `priya@shoekart.test` (admin), `arjun@shoekart.test` (agent) or `meera@greengrocer.test` (another company). Every password is `password`. Customers have no password: enter `rahul@example.test` in the portal and open the link in Mailpit.

| Address | What it is |
|---|---|
| http://localhost:8000 | The app, for support staff |
| http://localhost:8000/help/shoekart | ShoeKart's customer portal (after adding the demo data) |
| http://localhost:8026 | Mailpit, which catches every email the app sends |
| `localhost:8081` | Reverb, which sends live updates to open pages |
| `localhost:5434` | PostgreSQL (`support` / `secret`) |

If your user ID is not 1000, start with `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose up -d --build`.

## Keeping companies apart

Every company shares one database, so separation is enforced in several places:

- Queries are limited to the current company, and **fail** if no company is set.
- Saving or deleting another company's record is refused.
- Composite foreign keys stop the database itself from linking two companies' records.
- Queued jobs carry their company with them.
- Another company's address returns the same 404 as one that does not exist.

The tests in [`tests/Feature/Tenancy`](tests/Feature/Tenancy) and [`tests/Feature/Tickets`](tests/Feature/Tickets) try to break each of these rules.

## Checks

```shell
docker compose exec app composer test
```

This runs Pint (code style), PHPStan (static analysis) and Pest (tests). GitHub Actions runs the same checks on every push to `master`.

## Stack

Laravel 13, PHP 8.4, FrankenPHP, Livewire 4, PostgreSQL 17 with pgvector, Pest, PHPStan, Docker and GitHub Actions. Live updates use Reverb. A later milestone adds the Laravel AI SDK.

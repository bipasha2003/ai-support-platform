# AI Support Platform

[![checks](https://github.com/bipasha2003/ai-support-platform/actions/workflows/tests.yml/badge.svg)](https://github.com/bipasha2003/ai-support-platform/actions/workflows/tests.yml)

A multi-tenant customer support platform built with Laravel 13. AI drafts replies from each company's own help articles, and a support agent reviews every draft before it is sent.

> **Status:** in development. Sign-up, login and the project foundation work today. Tickets and AI drafts are next. See the [version 1 plan](docs/PLAN.md).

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

The first start downloads images and packages, so it takes a few minutes.

| Address | What it is |
|---|---|
| http://localhost:8000 | The app |
| http://localhost:8026 | Mailpit, which catches every email the app sends |
| `localhost:5434` | PostgreSQL (`support` / `secret`) |

If your user ID is not 1000, start with `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose up -d --build`.

## Checks

```shell
docker compose exec app composer test
```

This runs Pint (code style), PHPStan (static analysis) and Pest (tests). GitHub Actions runs the same checks on every push to `master`.

## Stack

Laravel 13, PHP 8.4, FrankenPHP, Livewire 4, PostgreSQL 17 with pgvector, Pest, PHPStan, Docker and GitHub Actions. Later milestones add the Laravel AI SDK and Reverb.
